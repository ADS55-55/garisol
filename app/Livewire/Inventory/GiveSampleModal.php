<?php

namespace App\Livewire\Inventory;

use App\Enums\StockBatchStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\StockBatch;
use App\Services\SampleRequestService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\On;
use Livewire\Component;
use RuntimeException;

class GiveSampleModal extends Component
{
    use AuthorizesRequests;

    public bool $open = false;

    public ?int $customerId = null;

    public ?int $leadId = null;

    public ?int $productId = null;

    public ?int $batchId = null;

    public string $qty = '';

    public string $feedbackNeeded = '';

    public string $note = '';

    public string $flash = '';

    #[On('open-give-sample')]
    public function openModal(?int $customerId = null, ?int $leadId = null): void
    {
        abort_unless(
            auth()->user()->can('inventory.create')
            || auth()->user()->can('create', Lead::class)
            || auth()->user()->can('create', \App\Models\Visit::class),
            403
        );
        $this->resetForm();
        $this->customerId = $customerId;
        $this->leadId = $leadId;
        $this->open = true;
    }

    public function updatedCustomerId($value): void
    {
        if ($value) {
            $this->leadId = null;
        } else {
            $this->customerId = null;
        }
    }

    public function updatedLeadId($value): void
    {
        if ($value) {
            $this->customerId = null;
        } else {
            $this->leadId = null;
        }
    }

    public function updatedProductId(): void
    {
        $this->batchId = null;
    }

    public function submit(SampleRequestService $samples): void
    {
        abort_unless(
            auth()->user()->can('inventory.create')
            || auth()->user()->can('create', Lead::class)
            || auth()->user()->can('create', \App\Models\Visit::class),
            403
        );

        $this->validate([
            'customerId' => ['required_without:leadId', 'nullable', 'exists:customers,id'],
            'leadId' => ['required_without:customerId', 'nullable', 'exists:leads,id'],
            'productId' => ['required', 'exists:products,id'],
            'batchId' => ['required', 'exists:stock_batches,id'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'feedbackNeeded' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'customerId.required_without' => 'Choose a buyer or a lead.',
            'leadId.required_without' => 'Choose a buyer or a lead.',
            'productId.required' => 'Choose the material.',
            'batchId.required' => 'Choose a batch.',
            'qty.required' => 'Enter the quantity.',
            'feedbackNeeded.required' => 'Say what feedback you need on this sample.',
        ]);

        try {
            $sample = $samples->request(auth()->user(), [
                'customer_id' => $this->customerId,
                'lead_id' => $this->leadId,
                'product_id' => $this->productId,
                'batch_id' => $this->batchId,
                'qty' => $this->qty,
                'feedback_needed' => $this->feedbackNeeded,
                'note' => $this->note,
            ]);
        } catch (RuntimeException $e) {
            $this->addError('qty', $e->getMessage());

            return;
        }

        $this->open = false;
        $this->resetForm();
        $this->dispatch('sample-requested', sampleId: $sample->id, sampleNo: $sample->sample_no);
        session()->flash('sample_flash', $sample->sample_no.' is waiting for approval. Stock is not issued yet.');
    }

    public function render()
    {
        $batches = $this->productId
            ? StockBatch::query()
                ->with('location.warehouse')
                ->where('product_id', $this->productId)
                ->where('status', StockBatchStatus::AVAILABLE)
                ->where('qty_available', '>', 0)
                ->orderBy('expiry_date')
                ->get()
            : collect();

        return view('livewire.inventory.give-sample-modal', [
            'products' => Product::query()->where('is_active', true)->orderBy('name')->limit(200)->get(),
            'customers' => $this->customerId || $this->leadId
                ? collect()
                : Customer::query()->orderBy('name')->limit(200)->get(),
            'leads' => $this->customerId || $this->leadId
                ? collect()
                : Lead::query()->orderBy('company_name')->limit(200)->get(),
            'batches' => $batches,
            'lockedCustomer' => $this->customerId ? Customer::find($this->customerId) : null,
            'lockedLead' => $this->leadId ? Lead::find($this->leadId) : null,
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['customerId', 'leadId', 'productId', 'batchId', 'qty', 'feedbackNeeded', 'note']);
    }
}
