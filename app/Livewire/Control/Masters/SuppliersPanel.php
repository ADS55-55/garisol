<?php

namespace App\Livewire\Control\Masters;

use App\Enums\SupplierType;
use App\Http\Requests\Control\StoreSupplierRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Document;
use App\Models\PaymentTerm;
use App\Models\Supplier;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class SuppliersPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithFileUploads;
    use WithPagination;

    public $document = null;

    public string $documentLabel = 'Agreement';

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Supplier::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Supplier::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $supplier = Supplier::findOrFail($id);
        $this->authorize('update', $supplier);
        $this->editingId = $supplier->id;
        $bank = $supplier->bank_details ?? [];
        $this->form = array_merge($supplier->only([
            'code', 'name', 'type', 'gstin', 'pan', 'address', 'delivery_address', 'contact_name',
            'phone', 'email', 'payment_term_id', 'goods_category', 'performance_notes', 'is_active',
        ]), [
            'type' => $supplier->type?->value ?? SupplierType::TRADER->value,
            'bank_name' => $bank['bank_name'] ?? '',
            'account_no' => $bank['account_no'] ?? '',
            'ifsc' => $bank['ifsc'] ?? '',
        ]);
        $this->showModal = true;
    }

    public function save(): void
    {
        $payload = $this->form;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        $payload['type'] = $payload['type'] ?: SupplierType::TRADER->value;
        if (($payload['payment_term_id'] ?? '') === '') {
            $payload['payment_term_id'] = null;
        }
        $bank = [
            'bank_name' => $payload['bank_name'] ?? null,
            'account_no' => $payload['account_no'] ?? null,
            'ifsc' => $payload['ifsc'] ?? null,
        ];
        unset($payload['bank_name'], $payload['account_no'], $payload['ifsc'], $payload['code']);
        $validated = Validator::make($payload, (new StoreSupplierRequest)->rules())->validate();
        $validated['bank_details'] = $bank;

        if ($this->editingId) {
            $supplier = Supplier::findOrFail($this->editingId);
            $this->authorize('update', $supplier);
            $supplier->update($validated);
            $this->flash = 'Vendor updated.';
        } else {
            $this->authorize('create', Supplier::class);
            $validated['code'] = $this->nextCode();
            $supplier = Supplier::create($validated);
            $this->flash = 'Vendor added.';
        }

        if ($this->document) {
            $path = $this->document->store('documents/suppliers', 'local');
            Document::create([
                'documentable_type' => $supplier->getMorphClass(),
                'documentable_id' => $supplier->id,
                'label' => $this->documentLabel ?: 'Document',
                'path' => $path,
                'original_name' => $this->document->getClientOriginalName(),
                'uploaded_by' => auth()->id(),
            ]);
            $this->document = null;
        }

        $this->showModal = false;
        $this->resetForm();
        $this->dispatch('vendors-updated');
    }

    public function delete(int $id): void
    {
        $supplier = Supplier::findOrFail($id);
        $this->authorize('delete', $supplier);
        $supplier->is_active = false;
        $supplier->save();
        $this->flash = 'Vendor deactivated.';
        $this->dispatch('vendors-updated');
    }

    public function render()
    {
        $suppliers = Supplier::query()
            ->with('paymentTerm')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('gstin', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->orderBy(in_array($this->sortField, ['name', 'gstin'], true) ? $this->sortField : 'name', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.suppliers-panel', [
            'suppliers' => $suppliers,
            'terms' => PaymentTerm::orderBy('label')->get(),
            'types' => SupplierType::cases(),
            'documents' => $this->editingId
                ? Document::where('documentable_type', (new Supplier)->getMorphClass())->where('documentable_id', $this->editingId)->latest()->get()
                : collect(),
        ]);
    }

    private function nextCode(): string
    {
        $latest = Supplier::withTrashed()->where('code', 'like', 'SUP-%')->orderByDesc('id')->value('code');
        $next = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('SUP-%04d', $next);
    }

    private function resetForm(): void
    {
        $this->form = [
            'code' => '',
            'name' => '',
            'type' => SupplierType::TRADER->value,
            'gstin' => '',
            'pan' => '',
            'address' => '',
            'delivery_address' => '',
            'contact_name' => '',
            'phone' => '',
            'email' => '',
            'payment_term_id' => null,
            'goods_category' => '',
            'performance_notes' => '',
            'bank_name' => '',
            'account_no' => '',
            'ifsc' => '',
            'is_active' => true,
        ];
    }
}
