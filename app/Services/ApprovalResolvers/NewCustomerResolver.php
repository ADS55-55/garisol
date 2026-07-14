<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\CustomerStatus;
use App\Enums\LeadStatus;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Visit;
use App\Services\NumberSeriesService;
use Illuminate\Support\Facades\DB;

class NewCustomerResolver implements ApprovalResolver
{
    public function __construct(private readonly NumberSeriesService $numbers) {}

    public function resolve(ApprovalRequest $request): void
    {
        if ($request->status === ApprovalStatus::REJECTED || $request->status === ApprovalStatus::SENT_BACK) {
            $leadId = $request->payload['lead_id'] ?? $request->entity_id;
            if ($leadId && $request->entity_type === Lead::class) {
                Lead::query()->whereKey($leadId)->update(['status' => LeadStatus::OPEN]);
            } elseif ($leadId) {
                Lead::query()->whereKey($leadId)->update(['status' => LeadStatus::OPEN]);
            }

            return;
        }

        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        DB::transaction(function () use ($request) {
            $data = array_merge($request->payload ?? [], $request->resolved_value ?? []);
            $ownerId = (int) ($data['owner_id'] ?? $request->requested_by_id);
            $leadId = $data['lead_id'] ?? null;

            $customer = Customer::create([
                'customer_code' => $this->numbers->next('CUSTOMER'),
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
                'credit_limit' => $data['credit_limit'] ?? 0,
                'credit_period_days' => $data['credit_period_days'] ?? 0,
                'owner_id' => $ownerId,
                'status' => CustomerStatus::ACTIVE,
                'onboarded_from_lead_id' => $leadId,
                'approved_by_id' => $request->l2_by_id ?? $request->l1_by_id,
                'approved_at' => now(),
            ]);

            foreach (['gst_cert', 'pan', 'cheque_leaf'] as $collection) {
                foreach ($request->getMedia($collection) as $media) {
                    $media->copy($customer, $collection);
                }
            }

            if ($leadId) {
                Visit::query()
                    ->where('lead_id', $leadId)
                    ->update([
                        'customer_id' => $customer->id,
                        'lead_id' => null,
                    ]);

                Lead::query()->whereKey($leadId)->update([
                    'status' => LeadStatus::CONVERTED,
                    'converted_customer_id' => $customer->id,
                ]);
            }

            $request->forceFill([
                'entity_type' => Customer::class,
                'entity_id' => $customer->id,
            ])->save();
        });
    }
}
