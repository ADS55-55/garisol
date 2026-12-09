<?php

namespace App\Livewire\Ops;

use App\Enums\DispatchStatus;
use App\Models\Dispatch;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Dispatch History')]
class DispatchHistoryPage extends Component
{
    use WithPagination;

    public string $workspace = 'OPS';

    public string $customer = '';

    public string $invoice = '';

    public string $batch = '';

    public string $vehicle = '';

    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('dispatch.view'), 403);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $rows = Dispatch::query()
            ->with(['salesOrder.customer', 'invoices', 'lines.invoice', 'lines.batch', 'assignee'])
            ->where('status', '!=', DispatchStatus::DRAFT)
            ->when($this->customer !== '', fn ($q) => $q->whereHas('salesOrder.customer', fn ($c) => $c->where('name', 'like', '%'.$this->customer.'%')))
            ->when($this->invoice !== '', fn ($q) => $q->whereHas('invoices', fn ($i) => $i->where('invoice_number', 'like', '%'.$this->invoice.'%')))
            ->when($this->batch !== '', fn ($q) => $q->whereHas('lines.batch', fn ($b) => $b->where('batch_no', 'like', '%'.$this->batch.'%')))
            ->when($this->vehicle !== '', fn ($q) => $q->where('vehicle_no', 'like', '%'.$this->vehicle.'%'))
            ->when($this->from !== '', fn ($q) => $q->whereDate('dispatch_date', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('dispatch_date', '<=', $this->to))
            ->latest('dispatch_date')
            ->paginate(25);

        return view('livewire.ops.dispatch-history-page', ['rows' => $rows])
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Dispatch History']);
    }
}
