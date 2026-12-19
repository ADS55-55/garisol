<?php

namespace App\Livewire\Command;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\InvoiceStatus;
use App\Http\Requests\Command\ActOnApprovalRequest;
use App\Http\Requests\Command\RejectApprovalRequest;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\PaymentTerm;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\ReceivablesService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Approval detail')]
class ApprovalDetailPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'COMMAND';

    public ApprovalRequest $approval;

    public string $note = '';

    public array $modifications = [];

    public bool $showModify = false;

    public function mount(ApprovalRequest $approval): void
    {
        $this->authorize('view', $approval);
        $this->approval = $approval->load(['requestedBy', 'l1By', 'l2By', 'media']);
        $this->modifications = $approval->payload ?? [];
    }

    public function approve(ApprovalService $approvals)
    {
        $this->authorize('approve', $this->approval);
        Validator::make(['note' => $this->note], (new ActOnApprovalRequest)->rules())->validate();

        $mods = null;
        if ($this->approval->type === ApprovalType::NEW_CUSTOMER && filled($this->modifications['grade_id'] ?? null)) {
            $mods = ['grade_id' => $this->modifications['grade_id']];
        }

        $request = $this->completeApproval($approvals, $mods);

        return $this->redirectAfterDecision($request, 'Approval recorded.');
    }

    public function approveWithModification(ApprovalService $approvals)
    {
        $this->authorize('approve', $this->approval);
        Validator::make([
            'note' => $this->note,
            'modifications' => $this->modifications,
        ], (new ActOnApprovalRequest)->rules())->validate();

        $request = $this->completeApproval($approvals, $this->modifications);

        return $this->redirectAfterDecision($request, 'Approved with modifications.');
    }

    public function reject(ApprovalService $approvals)
    {
        $this->authorize('approve', $this->approval);
        Validator::make(['note' => $this->note], (new RejectApprovalRequest)->rules())->validate();

        $request = $this->freshApproval();
        $approvals->reject($request, auth()->user(), $this->note);
        session()->flash('approvals_flash', 'Request rejected.');

        return $this->redirect(route('command.approvals', ['typeFilter' => $request->type->value]));
    }

    public function sendBack(ApprovalService $approvals)
    {
        $this->authorize('approve', $this->approval);
        Validator::make(['note' => $this->note], (new RejectApprovalRequest)->rules())->validate();

        $request = $this->freshApproval();
        $approvals->sendBack($request, auth()->user(), $this->note);
        session()->flash('approvals_flash', 'Request sent back.');

        return $this->redirect(route('command.approvals', ['typeFilter' => $request->type->value]));
    }

    public function render(ApprovalService $approvals)
    {
        $payload = $this->approval->payload ?? [];
        $context = $this->approval->context_snapshot ?? [];
        $canAct = auth()->user()->can('approve', $this->approval)
            && in_array($this->approval->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true);

        $paymentTerm = isset($payload['payment_term_id'])
            ? PaymentTerm::find($payload['payment_term_id'])
            : null;
        $owner = isset($payload['owner_id'])
            ? User::find($payload['owner_id'])
            : null;

        $documents = [
            'GST certificate' => $this->approval->getFirstMedia('gst_cert'),
            'PAN document' => $this->approval->getFirstMedia('pan'),
            'Cheque leaf' => $this->approval->getFirstMedia('cheque_leaf'),
        ];

        $customer = null;
        $customerId = $payload['customer_id'] ?? null;
        if (! $customerId && $this->approval->entity_type === Customer::class) {
            $customerId = $this->approval->entity_id;
        }
        if ($customerId) {
            $customer = Customer::query()->with(['grade', 'visits' => fn ($q) => $q->latest('visit_date')->limit(5), 'salesOrders' => fn ($q) => $q->latest('order_date')->limit(5)])->find($customerId);
        }
        $risk = null;
        if ($customer) {
            $receivables = app(ReceivablesService::class);
            $overdue = $customer->invoices()->where('status', '!=', InvoiceStatus::CANCELLED)->whereDate('due_date', '<', now()->toDateString())->get();
            $risk = [
                'outstanding' => $receivables->customerOutstanding($customer),
                'overdue_days' => max(0, (int) ($overdue->isEmpty() ? 0 : $overdue->max(fn ($invoice) => abs((int) $invoice->due_date->startOfDay()->diffInDays(now()->startOfDay()))))),
                'grade' => $customer->grade?->code,
                'bounces' => (int) ($customer->bounced_count ?? 0),
                'visits' => $customer->visits,
                'orders' => $customer->salesOrders,
                'receipts' => $customer->paymentReceipts()->latest('receipt_date')->limit(5)->get(),
            ];
        }

        return view('livewire.command.approval-detail-page', [
            'payload' => $payload,
            'context' => $context,
            'canAct' => $canAct,
            'escalated' => $approvals->isEscalated($this->approval),
            'paymentTerm' => $paymentTerm,
            'owner' => $owner,
            'documents' => $documents,
            'isNewCustomer' => $this->approval->type === ApprovalType::NEW_CUSTOMER,
            'isPending' => in_array($this->approval->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true),
            'risk' => $risk,
            'standard' => $context,
            'rows' => $this->comparisonRows($payload, $context),
            'grades' => CustomerGrade::query()->where('is_active', true)->orderBy('rank')->get(),
            'canGrade' => auth()->user()->can('customers.grade'),
            'decisionCopy' => $this->decisionCopy(),
            'isSampleIssue' => $this->approval->type === ApprovalType::SAMPLE_ISSUE,
            'headline' => $payload['name']
                ?? $payload['sample_no']
                ?? $payload['customer_name']
                ?? $context['customer_name']
                ?? $payload['so_number']
                ?? $this->approval->type->label(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Approval #'.$this->approval->id,
        ]);
    }

    private function decisionCopy(): string
    {
        return match ($this->approval->type) {
            ApprovalType::NEW_CUSTOMER => 'Approve to create the customer, or reject / send back with a note.',
            ApprovalType::PRICE_VARIANCE => 'Approve the price below floor or list, or reject / send back with a note.',
            ApprovalType::CREDIT_BREACH => 'Approve the order past the credit limit, or reject / send back with a note.',
            ApprovalType::CREDIT_PERIOD => 'Approve the new credit period or limit, or reject / send back with a note.',
            ApprovalType::SPECIAL_RATE => 'Approve the special rate, or reject / send back with a note.',
            ApprovalType::CREDIT_NOTE => 'Approve the credit note, or reject / send back with a note.',
            ApprovalType::DEBIT_NOTE => 'Approve the debit note, or reject / send back with a note.',
            ApprovalType::STOCK_WRITEOFF => 'Approve the stock write-off, or reject / send back with a note.',
            ApprovalType::STOCK_ADJUSTMENT => 'Approve the stock adjustment, or reject / send back with a note.',
            ApprovalType::SAMPLE_ISSUE => 'You can change the quantity, then approve to issue stock. Reject leaves inventory untouched.',
            ApprovalType::PURCHASE_ORDER => 'Approve the purchase order so stores can inward against it, or reject it with a note.',
            ApprovalType::LEAVE => 'Approve the leave, or reject / send back with a note.',
            ApprovalType::EXIT_ACK => 'Acknowledge the exit, or send it back with a note.',
            default => 'Approve, or reject / send back with a note.',
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $context
     * @return list<array{label:string,requested:string,standard:string}>
     */
    private function comparisonRows(array $payload, array $context): array
    {
        $money = fn ($value) => format_inr((float) ($value ?? 0));
        $rows = [];

        if ($this->approval->type === ApprovalType::PRICE_VARIANCE) {
            foreach ($payload['violations'] ?? [] as $violation) {
                $rows[] = [
                    'label' => ($violation['item_code'] ?? 'Line').' rate',
                    'requested' => $money($violation['rate'] ?? 0),
                    'standard' => 'Floor '.$money($violation['floor_price'] ?? 0).' · List '.$money($violation['effective_price'] ?? 0),
                ];
            }
        }

        if ($this->approval->type === ApprovalType::CREDIT_BREACH) {
            $rows[] = [
                'label' => 'Projected outstanding',
                'requested' => $money($context['projected_outstanding'] ?? $payload['grand_total'] ?? 0),
                'standard' => 'Current limit '.$money($context['credit_limit'] ?? 0),
            ];
        }

        if ($this->approval->type === ApprovalType::CREDIT_PERIOD) {
            $rows[] = [
                'label' => 'Credit limit',
                'requested' => $money($payload['credit_limit'] ?? 0),
                'standard' => 'Current limit '.$money($context['current_credit_limit'] ?? 0),
            ];
            $rows[] = [
                'label' => 'Credit period',
                'requested' => ($payload['credit_period_days'] ?? '—').' days',
                'standard' => 'Current period '.($context['current_credit_period_days'] ?? '—').' days',
            ];
        }

        if ($this->approval->type === ApprovalType::SAMPLE_ISSUE) {
            $qty = $payload['qty'] ?? 0;
            $unit = $payload['unit'] ?? '';
            $rows[] = [
                'label' => 'Quantity',
                'requested' => trim($qty.' '.$unit),
                'standard' => 'Available '.trim(($context['qty_available'] ?? '—').' '.$unit),
            ];
            $rows[] = [
                'label' => 'Cost',
                'requested' => $money($payload['cost'] ?? 0),
                'standard' => 'Unit '.$money($payload['unit_cost'] ?? 0),
            ];
            $rows[] = [
                'label' => 'Party',
                'requested' => ($payload['customer_name'] ?? '—').' · '.($context['party_type'] ?? ($payload['party_type'] ?? '')),
                'standard' => trim(($payload['item_code'] ?? '').' '.($payload['product_name'] ?? '')),
            ];
        }

        if ($this->approval->type === ApprovalType::SPECIAL_RATE) {
            $rows[] = [
                'label' => trim(($payload['item_code'] ?? '').' '.($payload['product_name'] ?? $context['product'] ?? 'Rate')),
                'requested' => $money($payload['special_rate'] ?? 0),
                'standard' => 'Now '.$money($payload['current_rate'] ?? $payload['standard_price'] ?? 0),
            ];
        }

        if ($rows !== []) {
            return $rows;
        }

        $labels = [
            'intra_state' => 'Supply',
            'customer_name' => 'Customer',
            'grand_total' => 'Order total',
            'credit_limit' => 'Credit limit',
            'credit_period_days' => 'Credit period',
            'special_rate' => 'Special rate',
            'standard_price' => 'List price',
            'floor_price' => 'Floor price',
        ];

        foreach ($payload as $key => $value) {
            if (is_array($value) || str_starts_with((string) $key, 'line_rate_')) {
                continue;
            }
            $shown = $key === 'intra_state'
                ? ($value ? 'Within state' : 'Inter-state')
                : (is_scalar($value) ? (string) $value : '—');
            $standard = $context[$key] ?? null;
            $rows[] = [
                'label' => $labels[$key] ?? ucfirst(str_replace('_', ' ', (string) $key)),
                'requested' => $shown,
                'standard' => is_scalar($standard) && $standard !== '' ? (string) $standard : '—',
            ];
        }

        return $rows;
    }

    /**
     * Admin Approve is a final decision: onboard the customer in one click
     * even when the chain is configured as 2STEP.
     */
    private function completeApproval(ApprovalService $approvals, ?array $modifications = null): ApprovalRequest
    {
        $request = $this->freshApproval();
        $actor = auth()->user();
        $note = $this->note ?: null;

        if ($request->status === ApprovalStatus::PENDING_L1) {
            $request = $approvals->approveL1($request, $actor, $note, $modifications);
            $request = $request->fresh();

            if ($request->status === ApprovalStatus::PENDING_L2 && $actor->can('approveL2', $request)) {
                $request = $approvals->approveL2($request, $actor, $note, $modifications);
            }
        } elseif ($request->status === ApprovalStatus::PENDING_L2) {
            $request = $approvals->approveL2($request, $actor, $note, $modifications);
        }

        return $request->fresh(['entity']);
    }

    private function redirectAfterDecision(ApprovalRequest $request, string $flash)
    {
        if (
            $request->status === ApprovalStatus::APPROVED
            && $request->type === ApprovalType::NEW_CUSTOMER
            && $request->entity_type === Customer::class
            && $request->entity_id
        ) {
            session()->flash('approvals_flash', $flash.' Customer onboarded.');

            return $this->redirect(route('crm.customers.show', $request->entity_id));
        }

        session()->flash('approvals_flash', $flash);

        return $this->redirect(route('command.approvals', ['typeFilter' => $request->type->value]));
    }

    private function freshApproval(): ApprovalRequest
    {
        return ApprovalRequest::findOrFail($this->approval->id);
    }
}
