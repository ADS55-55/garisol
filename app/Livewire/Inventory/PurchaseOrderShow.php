<?php

namespace App\Livewire\Inventory;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\PurchaseOrder;
use App\Services\ApprovalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Purchase order')]
class PurchaseOrderShow extends Component
{
    public string $workspace = 'INVENTORY';

    public PurchaseOrder $order;

    public string $note = '';

    public string $flash = '';

    public function mount(PurchaseOrder $order): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        $this->order = $order->load(['supplier', 'lines.product.unit', 'creator']);
        $this->flash = session('status', '');
    }

    public function approve(ApprovalService $approvals): void
    {
        $request = $this->pendingRequest();
        abort_unless($request, 422, 'This purchase order is not waiting.');
        $this->authorizeDecision($request);

        $actor = auth()->user();
        $note = $this->note !== '' ? $this->note : null;
        if ($request->status === ApprovalStatus::PENDING_L1) {
            $request = $approvals->approveL1($request, $actor, $note);
            $request = $request->fresh();
            if ($request->status === ApprovalStatus::PENDING_L2 && $actor->can('approveL2', $request)) {
                $approvals->approveL2($request, $actor, $note);
            }
        } elseif ($request->status === ApprovalStatus::PENDING_L2) {
            $approvals->approveL2($request, $actor, $note);
        }

        $this->reload();
        $this->flash = $this->order->status === 'approved'
            ? $this->order->po_number.' is approved. Inward it from GRN.'
            : 'Approved. Waiting on the next level.';
        $this->note = '';
    }

    public function reject(ApprovalService $approvals): void
    {
        $request = $this->pendingRequest();
        abort_unless($request, 422, 'This purchase order is not waiting.');
        $this->authorizeDecision($request);
        $this->validate([
            'note' => ['required', 'string', 'max:1000'],
        ], [
            'note.required' => 'Say why you are rejecting this.',
        ]);

        $approvals->reject($request, auth()->user(), $this->note);
        $this->reload();
        $this->flash = $this->order->po_number.' was rejected.';
        $this->note = '';
    }

    public function render()
    {
        $approval = $this->latestRequest();

        return view('livewire.inventory.purchase-order-show', [
            'approval' => $approval,
            'canDecide' => $this->order->status === 'pending_approval' && $approval && $this->canDecide($approval),
            'amount' => $this->order->lines->sum(fn ($line) => (float) $line->qty * (float) $line->rate),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->order->po_number,
        ]);
    }

    private function latestRequest(): ?ApprovalRequest
    {
        return ApprovalRequest::query()
            ->where('type', ApprovalType::PURCHASE_ORDER)
            ->where('entity_type', $this->order->getMorphClass())
            ->where('entity_id', $this->order->id)
            ->latest('id')
            ->first();
    }

    private function pendingRequest(): ?ApprovalRequest
    {
        $request = $this->latestRequest();
        if (! $request || ! in_array($request->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true)) {
            return null;
        }

        return $request;
    }

    private function canDecide(ApprovalRequest $request): bool
    {
        $user = auth()->user();

        return $user->can('approve', $request) || $user->can('inventory.edit');
    }

    private function authorizeDecision(ApprovalRequest $request): void
    {
        if (auth()->user()->can('approve', $request)) {
            return;
        }
        abort_unless(auth()->user()->can('inventory.edit'), 403);
    }

    private function reload(): void
    {
        $this->order = $this->order->fresh(['supplier', 'lines.product.unit', 'creator']);
    }
}
