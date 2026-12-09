<?php

namespace App\Livewire\Buyer;

use App\Models\CustomerUpload;
use App\Models\DispatchLine;
use App\Services\AuditService;
use App\Services\StorageService;
use App\Support\BuyerScope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.buyer')]
#[Title('Documents')]
class BuyerDocumentsPage extends Component
{
    use WithFileUploads;

    public string $label = '';

    public $file;

    public string $flash = '';

    public function upload(StorageService $storage, AuditService $audit): void
    {
        $this->validate([
            'label' => 'required|string|max:120',
            'file' => 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);
        $customer = BuyerScope::customer();
        $upload = CustomerUpload::query()->create([
            'customer_id' => $customer->id,
            'label' => $this->label,
            'path' => $storage->storeUploadedFile($this->file, 'documents/customers/'.$customer->id),
            'original_name' => $this->file->getClientOriginalName(),
            'status' => 'pending',
        ]);
        $audit->logModel('buyer.document_upload', $upload);
        $this->reset(['label', 'file']);
        $this->flash = 'Uploaded. Staff will verify it in CRM.';
    }

    public function render()
    {
        $customer = BuyerScope::customer();
        $kyc = collect(['gst_cert' => 'GST certificate', 'pan' => 'PAN', 'cheque_leaf' => 'Cancelled cheque'])
            ->map(fn ($label, $collection) => [
                'label' => $label,
                'file' => $customer->getFirstMedia($collection),
                'status' => $customer->getFirstMedia($collection) ? 'Verified' : 'Not on file',
            ])->values();

        $batches = DispatchLine::query()
            ->whereHas('dispatch.salesOrder', fn ($q) => $q->where('customer_id', $customer->id))
            ->with('batch.product')
            ->get()
            ->unique('batch_id')
            ->values();

        return view('livewire.buyer.documents-page', [
            'kyc' => $kyc,
            'uploads' => CustomerUpload::query()->where('customer_id', $customer->id)->latest()->get(),
            'batches' => $batches,
        ])->layoutData(['title' => 'Documents']);
    }
}
