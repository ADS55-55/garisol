<?php

namespace App\Livewire\Control\Masters;

use App\Livewire\Concerns\WithDataTable;
use App\Models\HsnCode;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class HsnCodesPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $code = '';

    public string $cgstPct = '';

    public string $sgstPct = '';

    public string $intraGstPct = '';

    public string $interGstPct = '';

    /** Which rate the user typed last. The other three follow it. */
    public string $rateSource = '';

    public string $flash = '';

    private bool $syncingRates = false;

    public function mount(): void
    {
        $this->authorize('viewAny', HsnCode::class);
        $this->sortField = 'code';
        $this->sortDirection = 'asc';
    }

    public function openCreate(): void
    {
        $this->authorize('create', HsnCode::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $hsn = HsnCode::query()->findOrFail($id);
        $this->authorize('update', $hsn);
        $this->editingId = $hsn->id;
        $this->code = $hsn->code;
        $this->cgstPct = $this->rate($hsn->cgst_pct);
        $this->sgstPct = $this->rate($hsn->sgst_pct);
        $this->intraGstPct = $this->rate($hsn->intra_gst_pct);
        $this->interGstPct = $this->rate($hsn->inter_gst_pct);
        $this->rateSource = '';
        $this->showModal = true;
    }

    public function updatedCgstPct(): void
    {
        $this->applyRate('cgst');
    }

    public function updatedSgstPct(): void
    {
        $this->applyRate('sgst');
    }

    public function updatedIntraGstPct(): void
    {
        $this->applyRate('intra');
    }

    public function updatedInterGstPct(): void
    {
        $this->applyRate('inter');
    }

    public function save(): void
    {
        $this->code = preg_replace('/\s+/', '', $this->code) ?? '';

        if ($this->rateSource !== '') {
            $this->applyRate($this->rateSource);
        }

        $validated = $this->validate([
            'code' => [
                'required',
                'digits_between:4,8',
                Rule::unique('hsn_codes', 'code')->whereNull('deleted_at')->ignore($this->editingId),
            ],
            'cgstPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'sgstPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'intraGstPct' => ['required', 'numeric', 'min:0', 'max:100'],
            'interGstPct' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'code.digits_between' => 'Enter a 4 to 8 digit HSN code.',
            'code.unique' => 'This HSN code is already in the master.',
        ], [
            'code' => 'HSN code',
            'cgstPct' => 'CGST',
            'sgstPct' => 'SGST',
            'intraGstPct' => 'intra-state GST',
            'interGstPct' => 'IGST',
        ]);

        $cgst = round((float) $validated['cgstPct'], 2);
        $sgst = round((float) $validated['sgstPct'], 2);
        $intra = round($cgst + $sgst, 2);

        $payload = [
            'code' => $validated['code'],
            'cgst_pct' => $cgst,
            'sgst_pct' => $sgst,
            'intra_gst_pct' => $intra,
            'inter_gst_pct' => $intra,
        ];

        if ($this->editingId) {
            $hsn = HsnCode::query()->findOrFail($this->editingId);
            $this->authorize('update', $hsn);
            $hsn->update($payload);
            $this->flash = 'HSN code updated.';
        } else {
            $this->authorize('create', HsnCode::class);
            HsnCode::create($payload + ['is_active' => true]);
            $this->flash = 'HSN code added.';
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $hsn = HsnCode::query()->findOrFail($id);
        $this->authorize('delete', $hsn);
        $hsn->delete();
        $this->flash = 'HSN code removed.';
    }

    public function render()
    {
        $codes = HsnCode::query()
            ->when($this->search !== '', fn ($q) => $q->where('code', 'like', '%'.$this->search.'%'))
            ->orderBy(in_array($this->sortField, ['code', 'cgst_pct', 'sgst_pct', 'intra_gst_pct', 'inter_gst_pct'], true) ? $this->sortField : 'code', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.hsn-codes-panel', compact('codes'));
    }

    private function resetForm(): void
    {
        $this->code = '';
        $this->cgstPct = '';
        $this->sgstPct = '';
        $this->intraGstPct = '';
        $this->interGstPct = '';
        $this->rateSource = '';
        $this->resetValidation();
    }

    private function applyRate(string $source): void
    {
        if ($this->syncingRates) {
            return;
        }

        $raw = match ($source) {
            'cgst' => $this->cgstPct,
            'sgst' => $this->sgstPct,
            'intra' => $this->intraGstPct,
            'inter' => $this->interGstPct,
        };

        if (trim($raw) === '' || ! is_numeric($raw)) {
            return;
        }

        $value = round((float) $raw, 2);

        if ($source === 'cgst' || $source === 'sgst') {
            $cgst = $value;
            $sgst = $value;
            $total = round($value * 2, 2);
        } else {
            $total = $value;
            $cgst = round($total / 2, 2);
            $sgst = round($total - $cgst, 2);
        }

        $this->syncingRates = true;
        $this->rateSource = $source;
        $this->cgstPct = $this->rate($cgst);
        $this->sgstPct = $this->rate($sgst);
        $this->intraGstPct = $this->rate($total);
        $this->interGstPct = $this->rate($total);
        $this->syncingRates = false;
    }

    private function rate(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}
