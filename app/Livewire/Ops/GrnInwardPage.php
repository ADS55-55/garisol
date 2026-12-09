<?php

namespace App\Livewire\Ops;

use App\Http\Requests\Ops\StoreGrnRequest;
use App\Models\Grn;
use App\Models\Product;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Services\GrnService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('GRN Inward')]
class GrnInwardPage extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public string $workspace = 'INVENTORY';

    public bool $showForm = false;

    public array $header = [];

    public array $lines = [];

    public string $flash = '';

    public ?string $postedNumber = null;

    public $document = null;

    public function mount(GrnService $grns): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        $this->header = [
            'grn_number' => $grns->previewNumber(),
            'supplier_id' => null,
            'po_ref' => '',
            'supplier_invoice_no' => '',
            'supplier_invoice_date' => now()->toDateString(),
            'inspected_by' => auth()->user()->name,
            'msds_verified' => false,
            'condition_note' => '',
            'hazard_override_note' => '',
            'inward_type' => 'third_party',
            'return_invoice_id' => null,
        ];
        $this->addLine();
    }

    public function addLine(): void
    {
        $this->lines[] = [
            'product_id' => null,
            'batch_no' => '',
            'mfg_date' => '',
            'expiry_date' => '',
            'qty_received' => '',
            'qty_accepted' => '',
            'qty_rejected' => 0,
            'rate' => '',
            'location_id' => null,
            'pack_qty' => '',
            'pack_count' => '',
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        if ($this->lines === []) {
            $this->addLine();
        }
    }

    public function updatedLines($value, string $key): void
    {
        // When accepted/rejected change, keep received in sync if user edits accepted
        if (preg_match('/^(\d+)\.(qty_accepted|qty_rejected)$/', $key, $m)) {
            $i = (int) $m[1];
            $accepted = (float) ($this->lines[$i]['qty_accepted'] ?? 0);
            $rejected = (float) ($this->lines[$i]['qty_rejected'] ?? 0);
            $this->lines[$i]['qty_received'] = round($accepted + $rejected, 3);
        }
    }

    public function save(GrnService $grns): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);

        $payload = array_merge($this->header, ['lines' => $this->lines]);
        unset($payload['grn_number']);

        $validated = Validator::make($payload, (new StoreGrnRequest)->rules())->validate();

        // Product-level batch/expiry rules
        foreach ($validated['lines'] as $i => &$line) {
            $product = Product::find($line['product_id']);
            if ($product?->batch_tracked && blank($line['batch_no'] ?? null)) {
                throw ValidationException::withMessages(["lines.$i.batch_no" => 'Batch number is required for this product.']);
            }
            if ($product?->shelf_life_days && blank($line['expiry_date'] ?? null)) {
                throw ValidationException::withMessages(["lines.$i.expiry_date" => 'Expiry date is required (shelf life set).']);
            }
            if (! empty($line['pack_qty']) && ! empty($line['pack_count'])) {
                $line['packs'] = [[
                    'label' => rtrim(rtrim(number_format((float) $line['pack_qty'], 3, '.', ''), '0'), '.').' '.($product?->uom ?: 'kg'),
                    'pack_qty' => $line['pack_qty'],
                    'count' => $line['pack_count'],
                ]];
            }
        }
        unset($line);

        $this->validate(['document' => ['nullable', 'file', 'max:8192']]);

        try {
            $grn = $grns->post(array_merge($validated, [
                'hazard_override_note' => $this->header['hazard_override_note'] ?: null,
                'msds_verified' => (bool) ($this->header['msds_verified'] ?? false),
                'inspected_by' => $this->header['inspected_by'] ?? null,
                'condition_note' => $this->header['condition_note'] ?? null,
            ]), auth()->user());
            if ($this->document) {
                $path = app(\App\Services\StorageService::class)->storeUploadedFile($this->document, 'grn');
                \App\Models\Document::create([
                    'documentable_type' => $grn->getMorphClass(),
                    'documentable_id' => $grn->id,
                    'label' => 'GRN document',
                    'path' => $path,
                    'original_name' => $this->document->getClientOriginalName(),
                    'uploaded_by' => auth()->id(),
                ]);
                $this->document = null;
            }
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['hazard_override_note' => $e->getMessage()]);
        }

        $this->postedNumber = $grn->grn_number;
        $this->flash = "GRN {$grn->grn_number} posted by {$grn->enteredBy?->name}.";
        $this->showForm = false;
        $this->header['grn_number'] = $grns->previewNumber();
        $this->lines = [];
        $this->addLine();
    }

    public function render()
    {
        return view('livewire.ops.grn-inward-page', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->with('category')->orderBy('name')->get(),
            'locations' => StorageLocation::with('warehouse')->orderBy('bin_code')->get(),
            'grns' => Grn::query()->with(['supplier', 'lines', 'enteredBy'])->latest()->limit(40)->get(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Inward (GRN)']);
    }
}
