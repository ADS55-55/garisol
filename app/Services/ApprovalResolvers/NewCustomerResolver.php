<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\CustomerStatus;
use App\Enums\FollowUpType;
use App\Enums\LeadStatus;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Models\Visit;
use App\Services\GradeService;
use App\Services\NumberSeriesService;
use App\Services\PricingService;
use App\Services\VisitService;
use Illuminate\Support\Facades\DB;

class NewCustomerResolver implements ApprovalResolver
{
    public function __construct(
        private readonly NumberSeriesService $numbers,
        private readonly VisitService $visits,
    ) {}

    public function resolve(ApprovalRequest $request): void
    {
        if ($request->status === ApprovalStatus::REJECTED || $request->status === ApprovalStatus::SENT_BACK) {
            $this->returnToAgent($request);

            return;
        }

        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        DB::transaction(function () use ($request) {
            $data = array_merge($request->payload ?? [], $request->resolved_value ?? []);

            if (! empty($data['customer_id'])) {
                $customer = Customer::query()->findOrFail($data['customer_id']);
                $customer->update([
                    'in_main_book' => true,
                    'status' => CustomerStatus::ACTIVE,
                    'approved_by_id' => $request->l2_by_id ?? $request->l1_by_id,
                    'approved_at' => now(),
                ]);

                if (! empty($data['lead_id'])) {
                    Lead::query()->whereKey($data['lead_id'])->update([
                        'status' => LeadStatus::CONVERTED,
                        'converted_customer_id' => $customer->id,
                    ]);
                }

                $request->forceFill([
                    'entity_type' => Customer::class,
                    'entity_id' => $customer->id,
                ])->save();

                return;
            }

            // Customer always belongs to the agent who submitted onboarding.
            $ownerId = (int) $request->requested_by_id;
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
                'grade_id' => $data['grade_id'] ?? GradeService::defaultGradeId(),
                'grade_locked' => false,
                'grade_set_by_id' => $request->l2_by_id ?? $request->l1_by_id,
                'grade_set_at' => now(),
                'grade_reason' => 'Set when the customer was approved.',
                'price_mode' => in_array($data['price_mode'] ?? 'master', ['master', 'master_custom', 'custom'], true)
                    ? $data['price_mode']
                    : 'master',
                'owner_id' => $ownerId,
                'status' => CustomerStatus::ACTIVE,
                'in_main_book' => true,
                'onboarded_from_lead_id' => $leadId,
                'approved_by_id' => $request->l2_by_id ?? $request->l1_by_id,
                'approved_at' => now(),
            ]);

            app(PricingService::class)->applyCustomerRates(
                $customer,
                (string) ($data['price_mode'] ?? 'master'),
                is_array($data['price_rates'] ?? null) ? $data['price_rates'] : [],
                User::query()->find($request->l2_by_id ?? $request->l1_by_id),
            );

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

    private function returnToAgent(ApprovalRequest $request): void
    {
        $payload = $request->payload ?? [];
        $leadId = $payload['lead_id'] ?? ($request->entity_type === Lead::class ? $request->entity_id : null);

        if (! $leadId) {
            return;
        }

        $lead = Lead::query()->find($leadId);
        if (! $lead) {
            return;
        }

        $note = trim((string) ($request->l2_note ?: $request->l1_note ?: ''));
        $sentBack = $request->status === ApprovalStatus::SENT_BACK;
        $nextAction = $sentBack
            ? ('Fix and resubmit'.($note !== '' ? ': '.$note : ''))
            : ('Onboarding rejected'.($note !== '' ? ': '.$note : ''));

        $draft = $payload;
        unset($draft['lead_id']);
        $draft['_return'] = [
            'status' => $request->status->value,
            'approval_id' => $request->id,
            'note' => $note !== '' ? $note : null,
        ];

        $agentId = (int) ($payload['owner_id'] ?? $request->requested_by_id);
        $actor = User::query()->find($agentId) ?? $request->requestedBy;
        if (! $actor) {
            $lead->update([
                'status' => LeadStatus::OPEN,
                'onboarding_draft' => $draft,
                'onboarding_resume_step' => 4,
            ]);

            return;
        }

        DB::transaction(function () use ($lead, $draft, $request, $actor, $agentId, $nextAction, $note, $sentBack) {
            $lead->update([
                'status' => LeadStatus::OPEN,
                'onboarding_draft' => $draft,
                'onboarding_resume_step' => 4,
            ]);

            $parentVisitId = Visit::query()
                ->where('lead_id', $lead->id)
                ->latest('id')
                ->value('id');

            $this->visits->log($actor, [
                'lead_id' => $lead->id,
                'parent_visit_id' => $parentVisitId,
                'visit_type' => VisitType::FOLLOW_UP,
                'visit_date' => now(),
                'customer_response' => sprintf(
                    'NEW_CUSTOMER %s #%d%s',
                    $sentBack ? 'SENT_BACK' : 'REJECTED',
                    $request->id,
                    $note !== '' ? ' — '.$note : ''
                ),
                'outcome' => VisitOutcome::DEFERRED,
                'products_discussed' => $lead->products_discussed ?? [],
                'next_action' => $nextAction,
                'next_action_date' => now()->toDateString(),
                'follow_up_owner_id' => $agentId,
                'follow_up_type' => FollowUpType::ONBOARDING,
            ]);
        });
    }
}
