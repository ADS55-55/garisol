<?php

namespace App\Livewire\Ops;

use App\Models\PaymentReceipt;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
class CollectionHistoryPage extends Component
{
    use WithPagination;

    public string $workspace = 'ACCOUNTS';

    #[Url]
    public string $search = '';

    public ?int $viewingId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function viewReceipt(int $id): void
    {
        $this->viewingId = $id;
    }

    public function closeReceipt(): void
    {
        $this->viewingId = null;
    }

    public function render()
    {
        $term = trim($this->search);

        return view('livewire.ops.collection-history-page', [
            'rows' => PaymentReceipt::query()
                ->with(['customer', 'allocations.invoice'])
                ->withCount('allocations')
                ->when($term !== '', function ($query) use ($term) {
                    $like = '%'.$term.'%';
                    $query->where(fn ($inner) => $inner
                        ->where('receipt_number', 'like', $like)
                        ->orWhere('reference_no', 'like', $like)
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)));
                })
                ->latest('receipt_date')
                ->latest('id')
                ->paginate(20),
            'viewing' => $this->viewingId
                ? PaymentReceipt::query()->with(['customer', 'allocations.invoice'])->withCount('allocations')->find($this->viewingId)
                : null,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Collection history']);
    }
}
