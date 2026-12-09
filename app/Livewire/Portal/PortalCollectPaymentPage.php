<?php

namespace App\Livewire\Portal;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMode;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentCommitment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Collect payment')]
class PortalCollectPaymentPage extends Component
{
    use AuthorizesRequests;

    public Customer $customer;

    public string $amount = '';

    public string $expectedOn = '';

    public string $mode = 'CASH';

    public string $followUpOn = '';

    public string $note = '';

    public string $flash = '';

    public function mount(Customer $customer): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('view', $customer);
        $this->customer = $customer;
        $this->expectedOn = now()->addDays(7)->toDateString();
        $this->followUpOn = now()->addDays(3)->toDateString();
    }

    public function save(): void
    {
        $this->authorize('view', $this->customer);
        $this->validate([
            'amount' => 'required|numeric|min:0.01',
            'expectedOn' => 'required|date',
            'mode' => 'required|in:CASH,UPI,NEFT,CHEQUE,PDC,LC',
            'followUpOn' => 'required|date',
            'note' => 'nullable|string|max:500',
        ]);

        PaymentCommitment::query()->create([
            'customer_id' => $this->customer->id,
            'user_id' => auth()->id(),
            'amount' => $this->amount,
            'expected_on' => $this->expectedOn,
            'mode' => $this->mode,
            'follow_up_on' => $this->followUpOn,
            'note' => $this->note ?: null,
        ]);
        $this->flash = 'Commitment logged. Accounts will notify you when the receipt is confirmed.';
        $this->reset(['amount', 'note']);
    }

    public function render()
    {
        $this->authorize('view', $this->customer);
        $invoices = Invoice::query()
            ->where('customer_id', $this->customer->id)
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->latest('invoice_date')
            ->limit(30)
            ->get()
            ->filter(fn (Invoice $invoice) => $invoice->balance > 0.009)
            ->values();

        return view('livewire.portal.collect-payment-page', [
            'invoices' => $invoices,
            'modes' => PaymentMode::cases(),
            'commitments' => PaymentCommitment::query()
                ->where('customer_id', $this->customer->id)
                ->where('user_id', auth()->id())
                ->latest()
                ->limit(8)
                ->get(),
        ])->layoutData(['title' => 'Collect payment']);
    }
}
