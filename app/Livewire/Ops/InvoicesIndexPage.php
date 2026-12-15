<?php

namespace App\Livewire\Ops;

use App\Enums\DispatchStatus;
use App\Enums\InvoiceStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Invoice;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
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

    #[Url(except: 'all')]
    public string $filter = 'all';

    public function mount(): void
    {
        $this->authorize('viewAny', Invoice::class);
        $this->sortField = 'invoice_date';
        $this->sortDirection = 'desc';
        $this->perPage = 20;
        if (! in_array($this->filter, ['all', 'invoiced', 'dispatched'], true)) {
            $this->filter = 'all';
        }
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $allowed = ['invoice_number', 'invoice_date', 'due_date', 'grand_total', 'status'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'invoice_date';

        $dispatched = fn ($q) => $q->whereNotNull('dispatch_id')
            ->orWhereHas('salesOrder.dispatches', fn ($d) => $d->where('status', DispatchStatus::POSTED));

        $base = Invoice::query();
        $counts = [
            'all' => (clone $base)->count(),
            'invoiced' => (clone $base)->where('status', '!=', InvoiceStatus::CANCELLED)->whereNot($dispatched)->count(),
            'dispatched' => (clone $base)->where('status', '!=', InvoiceStatus::CANCELLED)->where($dispatched)->count(),
        ];

        $rows = Invoice::query()
            ->with(['customer', 'salesOrder.dispatches', 'dispatch'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('invoice_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('customer_code', 'like', $term)));
            })
            ->when($this->filter === 'dispatched', fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED)->where($dispatched))
            ->when($this->filter === 'invoiced', fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED)->whereNot($dispatched))
            ->when($this->statusFilter !== '', function ($q) {
                if ($this->statusFilter === InvoiceStatus::OVERDUE->value) {
                    $q->where(function ($inner) {
                        $inner->where('status', InvoiceStatus::OVERDUE)
                            ->orWhere(fn ($q2) => $q2->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED, InvoiceStatus::OVERDUE])
                                    ->whereDate('due_date', '<', now()->toDateString()));
                    });
                } else {
                    $q->where('status', $this->statusFilter);
                }
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate(20);

        return view('livewire.ops.invoices-index-page', [
            'invoices' => $rows,
            'statuses' => InvoiceStatus::cases(),
            'counts' => $counts,
            'kpis' => [
                ['key' => 'all', 'label' => 'All', 'tone' => 'all', 'icon' => 'layers', 'foot' => 'Every invoice'],
                ['key' => 'invoiced', 'label' => 'Invoiced', 'tone' => 'hold', 'icon' => 'receipt', 'foot' => 'Not dispatched yet'],
                ['key' => 'dispatched', 'label' => 'Dispatched', 'tone' => 'active', 'icon' => 'truck', 'foot' => 'Already sent'],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Invoices',
        ]);
    }
}
