<?php

namespace App\Livewire\Accounts;

use App\Enums\PaymentMode;
use App\Models\ExpenseHead;
use App\Models\SupplierPayment;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class PaySundryPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public ?int $expenseHeadId = null;

    public string $amount = '';

    public string $mode = 'NEFT';

    public string $paidOn = '';

    public string $reference = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);
        $this->paidOn = now()->toDateString();
    }

    public function save(): void
    {
        $this->validate([
            'expenseHeadId' => ['required', 'exists:expense_heads,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'mode' => ['required', Rule::in(array_map(fn (PaymentMode $mode) => $mode->value, PaymentMode::cases()))],
            'paidOn' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        SupplierPayment::create([
            'supplier_id' => null,
            'kind' => 'sundry',
            'payment_date' => $this->paidOn,
            'amount' => round((float) $this->amount, 2),
            'mode' => $this->mode,
            'expense_head_id' => $this->expenseHeadId,
            'reference' => $this->reference ?: null,
            'recorded_by_id' => auth()->id(),
        ]);

        session()->flash('flash', 'Sundry expense recorded.');

        $this->redirect(route('accounts.payables'), navigate: true);
    }

    public function render()
    {
        return view('livewire.accounts.pay-sundry-page', [
            'heads' => ExpenseHead::query()->where('is_active', true)->orderBy('name')->get(),
            'modes' => PaymentMode::cases(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Sundry expense']);
    }
}
