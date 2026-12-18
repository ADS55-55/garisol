<?php

namespace App\Livewire\Ops;

use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Models\CreditDebitNote;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class NotesPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public string $type = 'credit';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $this->type = strtolower((string) request('type', 'credit')) === 'debit' ? 'debit' : 'credit';

        $invoiceId = request()->integer('invoice');
        if ($invoiceId && auth()->user()->can('accounts.create')) {
            $this->redirect(route('accounts.notes.raise', array_filter([
                'type' => $this->type,
                'invoice' => $invoiceId,
                'return_case' => request()->integer('return_case') ?: null,
            ])), navigate: true);
        }
    }

    public function render()
    {
        $noteType = $this->type === 'debit' ? NoteType::DEBIT : NoteType::CREDIT;
        $notes = CreditDebitNote::query()->where('type', $noteType)->get(['id', 'status', 'amount', 'gst_amount', 'customer_id', 'created_at']);
        $approved = $notes->where('status', NoteStatus::APPROVED->value);
        $waiting = $notes->where('status', NoteStatus::PENDING->value);
        $month = $notes->filter(fn (CreditDebitNote $note) => $note->created_at?->isSameMonth(now()));

        return view('livewire.ops.notes-page', [
            'isDebit' => $this->type === 'debit',
            'summary' => [
                'approved' => round($approved->sum(fn (CreditDebitNote $note) => (float) $note->amount + (float) $note->gst_amount), 2),
                'waiting_amount' => round($waiting->sum(fn (CreditDebitNote $note) => (float) $note->amount + (float) $note->gst_amount), 2),
                'waiting' => $waiting->count(),
                'count' => $notes->count(),
                'customers' => $notes->pluck('customer_id')->unique()->count(),
                'month' => $month->count(),
            ],
            'recent' => CreditDebitNote::query()
                ->with(['customer', 'invoice'])
                ->where('type', $noteType)
                ->latest('id')
                ->limit(5)
                ->get(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->type === 'debit' ? 'Debit Notes' : 'Credit Notes',
        ]);
    }
}
