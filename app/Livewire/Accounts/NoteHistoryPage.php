<?php

namespace App\Livewire\Accounts;

use App\Enums\NoteType;
use App\Models\CreditDebitNote;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
class NoteHistoryPage extends Component
{
    use WithPagination;

    public string $workspace = 'ACCOUNTS';

    public string $type = 'credit';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $this->type = strtolower((string) request('type', 'credit')) === 'debit' ? 'debit' : 'credit';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $noteType = $this->type === 'debit' ? NoteType::DEBIT : NoteType::CREDIT;
        $term = trim($this->search);

        return view('livewire.accounts.note-history-page', [
            'isDebit' => $this->type === 'debit',
            'rows' => CreditDebitNote::query()
                ->with(['customer', 'invoice'])
                ->where('type', $noteType)
                ->when($term !== '', function ($query) use ($term) {
                    $like = '%'.$term.'%';
                    $query->where(fn ($inner) => $inner
                        ->where('note_number', 'like', $like)
                        ->orWhere('reason', 'like', $like)
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like))
                        ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', $like)));
                })
                ->latest('id')
                ->paginate(20),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->type === 'debit' ? 'Debit note history' : 'Credit note history',
        ]);
    }
}
