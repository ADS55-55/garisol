<?php

namespace App\Livewire\Command;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Http\Requests\Command\ActOnApprovalRequest;
use App\Http\Requests\Command\RejectApprovalRequest;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\PaymentTerm;
use App\Models\User;
use App\Services\ApprovalService;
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

        $request = $this->completeApproval($approvals);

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
            $receivables = app(\App\Services\ReceivablesService::class);
            $overdue = $customer->invoices()->where('status', '!=', \App\Enums\InvoiceStatus::CANCELLED)->whereDate('due_date', '<', now()->toDateString())->get();
            $risk = [
                'outstanding' => $receivables->customerOutstanding($customer),
                'overdue_days' => (int) ($overdue->max(fn ($invoice) => now()->diffInDays($invoice->due_date)) ?? 0),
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
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Approval #'.$this->approval->id,
        ]);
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
