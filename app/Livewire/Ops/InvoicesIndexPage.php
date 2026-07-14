<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Invoices')]
class InvoicesIndexPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'OPS';

    public string $statusFilter = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Invoice::class);
        $this->sortField = 'invoice_date';
        $this->sortDirection = 'desc';
    }

    public function render(InvoiceService $invoices)
    {
        $allowed = ['invoice_number', 'invoice_date', 'due_date', 'grand_total', 'status'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'invoice_date';

        $items = Invoice::query()
            ->ownedBy(auth()->user())
            ->with(['customer', 'allocations'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('invoice_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('customer_code', 'like', $term)));
            })
            ->when($this->statusFilter !== '', function ($q) {
                if ($this->statusFilter === InvoiceStatus::OVERDUE->value) {
                    $q->where(function ($inner) {
                        $inner->where('status', InvoiceStatus::OVERDUE)
                            ->orWhere(function ($o) {
                                $o->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED, InvoiceStatus::OVERDUE])
                                    ->whereDate('due_date', '<', now()->toDateString());
                            });
                    });
                } else {
                    $q->where('status', $this->statusFilter);
                }
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        $uninvoiced = auth()->user()->can('invoices.create')
            ? $invoices->uninvoicedDispatchesQuery()
                ->latest('dispatch_date')
                ->limit(8)
                ->get()
            : collect();

        return view('livewire.ops.invoices-index-page', [
            'items' => $items,
            'statuses' => InvoiceStatus::cases(),
            'uninvoiced' => $uninvoiced,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Invoices',
        ]);
    }
}
