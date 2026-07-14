<?php

namespace App\Livewire\Ops;

use App\Enums\NoteType;
use App\Http\Requests\Ops\StoreCreditDebitNoteRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\CreditDebitNote;
use App\Models\Invoice;
use App\Services\NoteService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Credit / Debit Notes')]
class NotesPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithFileUploads;
    use WithPagination;

    public string $workspace = 'OPS';

    public bool $showModal = false;

    public array $form = [];

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $evidence = [];

    public string $invoiceSearch = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $this->resetForm();
    }

    public function openModal(): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);
        $this->resetForm();
        $this->showModal = true;
    }

    public function resetForm(): void
    {
        $this->form = [
            'invoice_id' => null,
            'type' => NoteType::CREDIT->value,
            'amount' => '',
            'gst_amount' => '0',
            'reason' => '',
        ];
        $this->evidence = [];
        $this->invoiceSearch = '';
    }

    public function selectInvoice(int $id): void
    {
        $this->form['invoice_id'] = $id;
        $invoice = Invoice::find($id);
        if ($invoice) {
            $this->form['amount'] = $invoice->balance;
        }
    }

    public function save(NoteService $notes): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);

        $payload = $this->form;
        $validated = Validator::make(
            array_merge($payload, ['evidence' => $this->evidence]),
            (new StoreCreditDebitNoteRequest)->rules()
        )->validate();

        try {
            $note = $notes->submit($validated, auth()->user(), $this->evidence);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['reason' => $e->getMessage()]);
        }

        $this->flash = "Note submitted for approval (ref {$note->id}).";
        $this->showModal = false;
        $this->resetForm();
    }

    public function render()
    {
        $items = CreditDebitNote::query()
            ->with(['customer', 'invoice', 'approvalRequest'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('note_number', 'like', $term)
                    ->orWhere('reason', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', $term)));
            })
            ->latest()
            ->paginate($this->perPage);

        $invoiceOptions = collect();
        if ($this->showModal && strlen($this->invoiceSearch) >= 2) {
            $term = '%'.$this->invoiceSearch.'%';
            $invoiceOptions = Invoice::query()
                ->with('customer')
                ->where(function ($q) use ($term) {
                    $q->where('invoice_number', 'like', $term)
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term));
                })
                ->orderByDesc('invoice_date')
                ->limit(15)
                ->get();
        }

        $selectedInvoice = ! empty($this->form['invoice_id'])
            ? Invoice::with('customer')->find($this->form['invoice_id'])
            : null;

        return view('livewire.ops.notes-page', [
            'items' => $items,
            'invoiceOptions' => $invoiceOptions,
            'selectedInvoice' => $selectedInvoice,
            'types' => NoteType::cases(),
            'canCreate' => auth()->user()->can('accounts.create'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Credit / Debit Notes',
        ]);
    }
}
