<?php

namespace App\Livewire\Ops;

use App\Models\PaymentReceipt;
use App\Services\ReceivablesService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class ReceivablesPage extends Component
{

    public string $workspace = 'ACCOUNTS';

    public ?int $viewingId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function render(ReceivablesService $receivables)
    {
        $summary = $receivables->summary();
        $open = $receivables->ageing('customer');

        return view('livewire.ops.receivables-page', [
            'summary' => $summary,
            'openCount' => $open->count(),
            'overdue60' => round((float) $open->sum('b60'), 2),
            'chaseCount' => $open->filter(fn (array $row) => ($row['b60'] ?? 0) > 0)->count(),
            'log' => $this->collectionLog(),
            'viewing' => $this->viewingReceipt(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Receivables']);
    }

    public function closeReceipt(): void
    {
        $this->viewingId = null;
    }

    public function viewReceipt(int $id): void
    {
        $this->viewingId = $id;
    }

    private function collectionLog()
    {
        return PaymentReceipt::query()
            ->with(['customer', 'allocations.invoice'])
            ->withCount('allocations')
            ->latest('receipt_date')
            ->latest('id')
            ->limit(5)
            ->get();
    }

    private function viewingReceipt(): ?PaymentReceipt
    {
        if (! $this->viewingId) {
            return null;
        }

        return PaymentReceipt::query()
            ->with(['customer.owner', 'recordedBy', 'allocations.invoice'])
            ->withCount('allocations')
            ->find($this->viewingId);
    }
}
