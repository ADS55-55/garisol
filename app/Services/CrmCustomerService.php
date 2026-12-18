<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\CustomerStatus;
use App\Enums\LeadStatus;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\PaymentTerm;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CrmCustomerService
{
    public function __construct(
        private readonly NumberSeriesService $numbers,
        private readonly PricingService $pricing,
        private readonly StorageService $storage,
        private readonly ApprovalService $approvals,
    ) {}

    public function isFullAdvance(int|string|null $termId): bool
    {
        if ($termId === null || $termId === '') {
            return false;
        }

        $term = PaymentTerm::query()->find($termId);

        return $term !== null && (float) $term->advance_pct >= 100;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function onboard(User $actor, array $data, ?Lead $lead, array $files = []): Customer
    {
        abort_unless($this->isFullAdvance($data['payment_term_id'] ?? null), 422, 'CRM onboarding is 100% advance only.');

        return DB::transaction(function () use ($actor, $data, $lead, $files) {
            $attributes = [
                'name' => $data['name'],
                'gstin' => $data['gstin'] ?? null,
                'pan' => $data['pan'] ?? null,
                'msme_no' => $data['msme_no'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'state_code' => $data['state_code'] ?? config('garrisol.company.state_code', '33'),
                'contact_name' => $data['contact_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'bank_details' => $data['bank_details'] ?? null,
                'payment_term_id' => $data['payment_term_id'],
                'credit_limit' => 0,
                'credit_period_days' => 0,
                'price_mode' => in_array($data['price_mode'] ?? 'master', ['master', 'master_custom', 'custom'], true)
                    ? $data['price_mode']
                    : 'master',
                'owner_id' => $lead?->met_by_id ?: ($data['owner_id'] ?? $actor->id),
                'status' => CustomerStatus::ACTIVE,
                'in_main_book' => false,
                'onboarded_from_lead_id' => $lead?->id,
            ];

            if ($lead?->crm_customer_id) {
                $customer = Customer::query()->findOrFail($lead->crm_customer_id);
                $customer->update($attributes);
            } else {
                $customer = Customer::create($attributes + [
                    'customer_code' => $this->numbers->next('CUSTOMER'),
                    'grade_id' => null,
                    'grade_locked' => false,
                ]);
            }

            $this->pricing->applyCustomerRates(
                $customer,
                (string) ($data['price_mode'] ?? 'master'),
                is_array($data['price_rates'] ?? null) ? $data['price_rates'] : [],
                $actor,
            );

            foreach (['gst_cert' => 'gst_cert', 'pan_file' => 'pan', 'cheque_leaf' => 'cheque_leaf'] as $key => $collection) {
                $file = $files[$key] ?? null;
                if ($file instanceof UploadedFile) {
                    $this->storage->attachMedia($customer, $file, $collection);
                }
            }

            if ($lead) {
                $lead->update([
                    'promoted_at' => $lead->promoted_at ?? now(),
                    'crm_customer_id' => $customer->id,
                    'status' => LeadStatus::OPEN,
                    'onboarding_draft' => null,
                    'onboarding_resume_step' => null,
                ]);
            }

            return $customer;
        });
    }

    public function requestTransfer(User $actor, Customer $customer): ApprovalRequest
    {
        abort_if($customer->in_main_book, 422, 'This customer is already in the main book.');

        $pending = ApprovalRequest::query()
            ->where('type', ApprovalType::NEW_CUSTOMER)
            ->where('entity_type', $customer->getMorphClass())
            ->where('entity_id', $customer->id)
            ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
            ->exists();

        abort_if($pending, 422, 'A transfer is already waiting for approval.');

        $lead = Lead::query()->where('crm_customer_id', $customer->id)->first();

        $payload = [
            'customer_id' => $customer->id,
            'lead_id' => $lead?->id,
            'name' => $customer->name,
            'gstin' => $customer->gstin,
            'pan' => $customer->pan,
            'msme_no' => $customer->msme_no,
            'address' => $customer->address,
            'city' => $customer->city,
            'state_code' => $customer->state_code,
            'contact_name' => $customer->contact_name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'bank_details' => $customer->bank_details,
            'payment_term_id' => $customer->payment_term_id,
            'credit_limit' => $customer->credit_limit,
            'credit_period_days' => $customer->credit_period_days,
            'grade_id' => $customer->grade_id,
            'price_mode' => $customer->price_mode,
            'owner_id' => $customer->owner_id,
        ];

        $request = $this->approvals->create(
            ApprovalType::NEW_CUSTOMER,
            $actor,
            $payload,
            ['source' => 'crm_transfer'],
            $customer,
        );

        $lead?->update(['status' => LeadStatus::CONVERTING]);

        return $request;
    }
}
