<?php

namespace App\Livewire\Inventory;

use App\Models\Invoice;
use App\Models\ReturnCase;
use App\Notifications\InventoryNotice;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Returns & Replacement')]
class ReturnsPage extends Component
{
    public string $workspace = 'INVENTORY';

    public bool $showForm = false;

    public string $flash = '';

    public ?int $invoiceId = null;

    public string $productLabel = '';

    public string $batchLabel = '';

    public string $qty = '';

    public string $condition = 'leaking';

    public string $reason = '';

    public bool $replacementNeeded = true;

    public string $accountsAdjustment = 'credit';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
    }

    public function openForm(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->validate([
            'invoiceId' => 'required|exists:invoices,id',
            'productLabel' => 'required|string|max:180',
            'qty' => 'required|numeric|min:0.001',
            'condition' => 'required|string',
            'reason' => 'required|string|min:3',
            'accountsAdjustment' => 'required|in:credit,debit,none',
        ]);

        $invoice = Invoice::with('customer')->findOrFail($this->invoiceId);
        $year = now()->format('y');
        $seq = ReturnCase::query()->where('case_no', 'like', 'RR-'.$year.'-%')->count() + 1;

        ReturnCase::create([
            'case_no' => sprintf('RR-%s-%04d', $year, $seq),
            'invoice_id' => $invoice->id,
            'customer_id' => $invoice->customer_id,
            'customer_name' => $invoice->customer?->name,
            'product_label' => $this->productLabel,
            'batch_label' => $this->batchLabel ?: null,
            'qty' => $this->qty,
            'condition' => $this->condition,
            'reason' => $this->reason,
            'replacement_needed' => $this->replacementNeeded,
            'accounts_adjustment' => $this->accountsAdjustment,
            'stage' => 'requested',
            'created_by' => auth()->id(),
        ]);

        $this->flash = 'Return logged against '.$invoice->invoice_number.'.';
        $this->showForm = false;
        $this->reset(['invoiceId', 'productLabel', 'batchLabel', 'qty', 'reason']);
        $this->condition = 'leaking';
        $this->replacementNeeded = true;
        $this->accountsAdjustment = 'credit';
    }

    public function advance(int $id): void
    {
        abort_unless(auth()->user()->can('inventory.edit'), 403);
        $case = ReturnCase::with('customer.owner')->findOrFail($id);
        $stages = ['requested', 'received', 'inspected', 'verified', 'replaced', 'closed'];
        $index = array_search($case->stage, $stages, true);
        if ($index === false || $index >= count($stages) - 1) {
            return;
        }
        $case->stage = $stages[$index + 1];
        $case->save();
        $this->flash = $case->case_no.' is now '.str_replace('_', ' ', $case->stage).'.';

        if (in_array($case->stage, ['received', 'replaced', 'closed'], true)) {
            $owner = $case->customer?->owner;
            if ($owner) {
                $owner->notify(new InventoryNotice(
                    'Return '.$case->case_no,
                    $case->customer_name.' — '.$case->stage.'.',
                    route('inv.returns'),
                ));
            }
        }
    }

    public function render()
    {
        return view('livewire.inventory.returns-page', [
            'cases' => ReturnCase::query()->with(['invoice', 'note'])->latest()->limit(50)->get(),
            'invoices' => Invoice::query()->with('customer')->latest('invoice_date')->limit(80)->get(),
            'stages' => ['Requested', 'Received', 'Inspected', 'Verified', 'Replaced', 'Closed'],
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Returns & Replacement']);
    }
}
