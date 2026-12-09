<?php

namespace App\Livewire\Accounts;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Enums\PaymentReceiptStatus;
use App\Models\CreditDebitNote;
use App\Models\Integration;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\TallyExport;
use App\Services\AuditService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
#[Title('Tally Export')]
class TallyPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public string $from = '';

    public string $to = '';

    public array $include = [
        'tax' => true,
        'cash' => true,
        'receipts' => true,
        'credit' => true,
        'debit' => true,
    ];

    public bool $duplicateReady = false;

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $today = now()->timezone('Asia/Kolkata');
        $this->from = ($today->month >= 4 ? $today->copy()->month(4)->startOfMonth() : $today->copy()->subYear()->month(4)->startOfMonth())->toDateString();
        $this->to = $today->toDateString();
    }

    public function updated(): void
    {
        $this->duplicateReady = false;
    }

    public function generate(AuditService $audit): ?StreamedResponse
    {
        abort_unless(auth()->user()->can('accounts.create') || auth()->user()->can('accounts.edit'), 403);
        $this->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $overlap = TallyExport::query()
            ->whereDate('period_from', '<=', $this->to)
            ->whereDate('period_to', '>=', $this->from)
            ->exists();

        if ($overlap && ! $this->duplicateReady) {
            $this->duplicateReady = true;
            $this->flash = 'This period overlaps an earlier export. Generate again to download it a second time.';

            return null;
        }

        $vouchers = $this->vouchers();
        $xml = $this->xml($vouchers);
        $filename = 'tally-'.$this->from.'-'.$this->to.'.xml';
        $export = TallyExport::query()->create([
            'period_from' => $this->from,
            'period_to' => $this->to,
            'voucher_count' => $vouchers->count(),
            'voucher_types' => $this->include,
            'filename' => $filename,
            'created_by' => auth()->id(),
        ]);
        $audit->logModel('tally.exported', $export, null, [
            'from' => $this->from,
            'to' => $this->to,
            'vouchers' => $vouchers->count(),
        ], 'accounts');
        $this->duplicateReady = false;
        $this->flash = '';

        return response()->streamDownload(fn () => print ($xml), $filename, ['Content-Type' => 'application/xml']);
    }

    public function render()
    {
        $groups = $this->groups();
        $mapping = Integration::query()->where('key', 'tally')->first()?->credentials ?? [];
        $missingGstin = $this->invoices()
            ->filter(fn (Invoice $invoice) => $invoice->type === InvoiceType::TAX_B2B && blank($invoice->customer?->gstin))
            ->pluck('customer.name')
            ->unique()
            ->values();

        return view('livewire.accounts.tally-page', [
            'groups' => $groups,
            'mapping' => $mapping,
            'missingGstin' => $missingGstin,
            'history' => TallyExport::query()->with('creator')->latest()->limit(12)->get(),
            'canExport' => auth()->user()->can('accounts.create') || auth()->user()->can('accounts.edit'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Tally Export']);
    }

    /**
     * @return array<string, array{label:string,count:int,value:float}>
     */
    private function groups(): array
    {
        $invoices = $this->invoices();
        $receipts = $this->receipts();
        $notes = $this->notes();

        return [
            'tax' => ['label' => 'Sales (tax invoices)', 'count' => $invoices->where('type', InvoiceType::TAX_B2B)->count(), 'value' => (float) $invoices->where('type', InvoiceType::TAX_B2B)->sum('grand_total')],
            'cash' => ['label' => 'Sales (cash memos)', 'count' => $invoices->where('type', InvoiceType::CASH)->count(), 'value' => (float) $invoices->where('type', InvoiceType::CASH)->sum('grand_total')],
            'receipts' => ['label' => 'Receipts', 'count' => $receipts->count(), 'value' => (float) $receipts->sum('amount')],
            'credit' => ['label' => 'Credit notes', 'count' => $notes->where('type', NoteType::CREDIT)->count(), 'value' => (float) $notes->where('type', NoteType::CREDIT)->sum(fn ($n) => $n->totalAmount())],
            'debit' => ['label' => 'Debit notes', 'count' => $notes->where('type', NoteType::DEBIT)->count(), 'value' => (float) $notes->where('type', NoteType::DEBIT)->sum(fn ($n) => $n->totalAmount())],
        ];
    }

    private function invoices(): Collection
    {
        return Invoice::query()
            ->with('customer')
            ->whereDate('invoice_date', '>=', $this->from)
            ->whereDate('invoice_date', '<=', $this->to)
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->get();
    }

    private function receipts(): Collection
    {
        return PaymentReceipt::query()
            ->with('customer')
            ->where('status', PaymentReceiptStatus::CLEARED)
            ->whereDate('receipt_date', '>=', $this->from)
            ->whereDate('receipt_date', '<=', $this->to)
            ->get();
    }

    private function notes(): Collection
    {
        return CreditDebitNote::query()
            ->with('customer')
            ->where('status', NoteStatus::APPROVED->value)
            ->whereDate('updated_at', '>=', $this->from)
            ->whereDate('updated_at', '<=', $this->to)
            ->get();
    }

    private function vouchers(): Collection
    {
        $rows = collect();
        $groups = $this->groups();
        if ($this->include['tax'] ?? false) {
            foreach ($this->invoices()->where('type', InvoiceType::TAX_B2B) as $invoice) {
                $rows->push($this->salesVoucher($invoice, 'Sales'));
            }
        }
        if ($this->include['cash'] ?? false) {
            foreach ($this->invoices()->where('type', InvoiceType::CASH) as $invoice) {
                $rows->push($this->salesVoucher($invoice, 'Sales'));
            }
        }
        if ($this->include['receipts'] ?? false) {
            foreach ($this->receipts() as $receipt) {
                $rows->push([
                    'type' => 'Receipt',
                    'date' => $receipt->receipt_date?->format('Ymd'),
                    'number' => $receipt->receipt_number,
                    'party' => $receipt->customer?->name ?? 'Cash',
                    'amount' => (float) $receipt->amount,
                    'narration' => trim(($receipt->mode?->value ?? '').' '.$receipt->reference_no),
                ]);
            }
        }
        if ($this->include['credit'] ?? false) {
            foreach ($this->notes()->where('type', NoteType::CREDIT) as $note) {
                $rows->push($this->noteVoucher($note, 'Credit Note'));
            }
        }
        if ($this->include['debit'] ?? false) {
            foreach ($this->notes()->where('type', NoteType::DEBIT) as $note) {
                $rows->push($this->noteVoucher($note, 'Debit Note'));
            }
        }
        unset($groups);

        return $rows;
    }

    private function salesVoucher(Invoice $invoice, string $type): array
    {
        return [
            'type' => $type,
            'date' => $invoice->invoice_date?->format('Ymd'),
            'number' => $invoice->invoice_number,
            'party' => $invoice->customer?->name ?? 'Cash',
            'gstin' => $invoice->customer?->gstin,
            'taxable' => (float) $invoice->total_taxable,
            'cgst' => (float) $invoice->cgst,
            'sgst' => (float) $invoice->sgst,
            'igst' => (float) $invoice->igst,
            'amount' => (float) $invoice->grand_total,
            'narration' => $invoice->type?->value,
        ];
    }

    private function noteVoucher(CreditDebitNote $note, string $type): array
    {
        return [
            'type' => $type,
            'date' => $note->updated_at?->format('Ymd'),
            'number' => $note->note_number,
            'party' => $note->customer?->name ?? '',
            'amount' => $note->totalAmount(),
            'narration' => $note->reason,
        ];
    }

    private function xml(Collection $vouchers): string
    {
        $mapping = Integration::query()->where('key', 'tally')->first()?->credentials ?? [];
        $sales = $mapping['sales_ledger'] ?? 'Sales GST';
        $body = '';
        foreach ($vouchers as $voucher) {
            $party = htmlspecialchars((string) $voucher['party'], ENT_XML1);
            $number = htmlspecialchars((string) $voucher['number'], ENT_XML1);
            $narration = htmlspecialchars((string) ($voucher['narration'] ?? ''), ENT_XML1);
            $amount = number_format((float) $voucher['amount'], 2, '.', '');
            $sign = in_array($voucher['type'], ['Receipt', 'Credit Note'], true) ? $amount : '-'.$amount;
            $body .= "<TALLYMESSAGE><VOUCHER VCHTYPE=\"{$voucher['type']}\" ACTION=\"Create\">"
                ."<DATE>{$voucher['date']}</DATE><VOUCHERTYPENAME>{$voucher['type']}</VOUCHERTYPENAME>"
                ."<VOUCHERNUMBER>{$number}</VOUCHERNUMBER><PARTYLEDGERNAME>{$party}</PARTYLEDGERNAME>"
                ."<NARRATION>{$narration}</NARRATION>"
                .'<ALLLEDGERENTRIES.LIST><LEDGERNAME>'.$party.'</LEDGERNAME><ISPARTYLEDGER>Yes</ISPARTYLEDGER><AMOUNT>'.$sign.'</AMOUNT></ALLLEDGERENTRIES.LIST>'
                .'<ALLLEDGERENTRIES.LIST><LEDGERNAME>'.htmlspecialchars((string) $sales, ENT_XML1).'</LEDGERNAME><AMOUNT>'.($sign[0] === '-' ? substr($sign, 1) : '-'.$sign).'</AMOUNT></ALLLEDGERENTRIES.LIST>'
                .'</VOUCHER></TALLYMESSAGE>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><ENVELOPE><HEADER><TALLYREQUEST>Import Data</TALLYREQUEST></HEADER><BODY><IMPORTDATA><REQUESTDESC><REPORTNAME>Vouchers</REPORTNAME></REQUESTDESC><REQUESTDATA>'.$body.'</REQUESTDATA></IMPORTDATA></BODY></ENVELOPE>';
    }
}
