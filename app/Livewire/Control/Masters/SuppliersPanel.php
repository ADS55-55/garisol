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
use Livewire\Attributes\Url;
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

    #[Url(as: 'status', except: 'active', history: true)]
    public string $status = 'active';

    public function mount(): void
    {
        $this->authorize('viewAny', Supplier::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->perPage = 20;
        $this->normalizeStatus();
        $this->resetForm();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->normalizeStatus();
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->normalizeStatus();
        $this->resetPage();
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
        $this->normalizeStatus();

        $base = Supplier::query();
        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'no_terms' => (clone $base)->whereNull('payment_term_id')->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'terms' => (clone $base)->whereNotNull('payment_term_id')->count(),
        ];

        $allowed = ['code', 'name', 'gstin', 'is_active'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'name';

        $suppliers = Supplier::query()
            ->with('paymentTerm')
            ->withMax('grns as last_inward_at', 'created_at')
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->status === 'no_terms', fn ($q) => $q->whereNull('payment_term_id'))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($this->status === 'terms', fn ($q) => $q->whereNotNull('payment_term_id'))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('gstin', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('contact_name', 'like', $term));
            })
            ->orderBy($sort, $this->sortDirection === 'asc' ? 'asc' : 'desc')
            ->paginate($this->perPage);

        return view('livewire.control.masters.suppliers-panel', [
            'suppliers' => $suppliers,
            'counts' => $counts,
            'activeStatus' => $this->status,
            'statuses' => [
                ['key' => 'all', 'label' => 'All', 'tone' => 'all', 'icon' => 'users', 'foot' => 'All vendors'],
                ['key' => 'active', 'label' => 'Active', 'tone' => 'active', 'icon' => 'badge-check', 'foot' => 'Buying from now'],
                ['key' => 'no_terms', 'label' => 'No payment terms', 'tone' => 'hold', 'icon' => 'file-clock', 'foot' => 'No term on file'],
                ['key' => 'inactive', 'label' => 'Inactive', 'tone' => 'hold', 'icon' => 'circle-pause', 'foot' => 'Not in use'],
                ['key' => 'terms', 'label' => 'On payment terms', 'tone' => 'blacklist', 'icon' => 'wallet', 'foot' => 'Term on file'],
            ],
            'terms' => PaymentTerm::orderBy('label')->get(),
            'types' => SupplierType::cases(),
            'documents' => $this->editingId
                ? Document::where('documentable_type', (new Supplier)->getMorphClass())->where('documentable_id', $this->editingId)->latest()->get()
                : collect(),
        ]);
    }

    private function normalizeStatus(): void
    {
        if (! in_array($this->status, ['all', 'active', 'no_terms', 'inactive', 'terms'], true)) {
            $this->status = 'active';
        }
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
