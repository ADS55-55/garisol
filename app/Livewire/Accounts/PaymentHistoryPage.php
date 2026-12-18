<?php

namespace App\Livewire\Accounts;

use App\Models\SupplierPayment;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
class PaymentHistoryPage extends Component
{
    use WithPagination;

    public string $workspace = 'ACCOUNTS';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        return view('livewire.accounts.payment-history-page', [
            'rows' => SupplierPayment::query()
                ->with(['supplier', 'expenseHead', 'lines'])
                ->when($term !== '', function ($query) use ($term) {
                    $like = '%'.$term.'%';
                    $query->where(fn ($inner) => $inner
                        ->where('reference', 'like', $like)
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', $like))
                        ->orWhereHas('expenseHead', fn ($head) => $head->where('name', 'like', $like)));
                })
                ->latest('payment_date')
                ->latest('id')
                ->paginate(20),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Payment history']);
    }
}
