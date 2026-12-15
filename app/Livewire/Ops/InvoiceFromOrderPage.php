<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Models\SalesOrder;
use App\Services\InvoiceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Invoice')]
class InvoiceFromOrderPage extends Component
{
    public string $workspace = 'OPS';

    public SalesOrder $order;

    public array $qty = [];

    public bool $previewing = false;

    public ?int $readyId = null;

    public string $flash = '';

    public function mount(SalesOrder $order): void
    {
        abort_unless(auth()->user()->can('invoices.view'), 403);
        $this->order = $order;
        $this->loadOrder();
        foreach ($this->lines() as $row) {
            $this->qty[$row['line']->id] = $row['pending'];
        }
    }

    public function preview(): void
    {
        abort_unless(auth()->user()->can('invoices.create'), 403);
        $draft = $this->draft();
        if ($draft['error']) {
            $this->addError('qty', $draft['error']);

            return;
        }
        $this->resetErrorBag();
        $this->previewing = true;
    }

    public function closePreview(): void
    {
        $this->previewing = false;
    }

    public function finalize(InvoiceService $invoices): void
    {
        abort_unless(auth()->user()->can('invoices.create'), 403);
        $draft = $this->draft();
        if ($draft['error']) {
            $this->addError('qty', $draft['error']);

            return;
        }
        try {
            $invoice = $invoices->fromOrder($this->order, $this->qty, auth()->user());
        } catch (\InvalidArgumentException $e) {
            $this->addError('qty', $e->getMessage());

            return;
        }

        $this->previewing = false;
        $this->readyId = $invoice->id;
        $this->loadOrder();
        foreach ($this->lines() as $row) {
            $this->qty[$row['line']->id] = $row['pending'];
        }
        $this->flash = 'Invoice '.$invoice->invoice_number.' is ready.';
    }

    public function render()
    {
        $rows = $this->lines();

        $draft = $this->previewing ? $this->draft() : null;

        return view('livewire.ops.invoice-from-order-page', [
            'rows' => $rows,
            'orderedQty' => round(collect($rows)->sum(fn ($row) => (float) $row['line']->qty), 3),
            'invoicedQty' => round(collect($rows)->sum('invoiced'), 3),
            'pendingQty' => round(collect($rows)->sum('pending'), 3),
            'canCreate' => auth()->user()->can('invoices.create'),
            'draft' => $draft,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->order->so_number,
        ]);
    }

    private function loadOrder(): void
    {
        $this->order->load([
            'customer',
            'lines.product',
            'invoices' => fn ($q) => $q
                ->where('status', '!=', InvoiceStatus::CANCELLED)
                ->orderByDesc('invoice_date')
                ->orderByDesc('id'),
            'invoices.lines.product',
        ]);
    }

    /** @return list<array{line: \App\Models\SalesOrderLine, invoiced: float, pending: float}> */
    private function lines(): array
    {
        $invoicedByLine = [];
        foreach ($this->order->invoices as $invoice) {
            foreach ($invoice->lines as $line) {
                $invoicedByLine[$line->so_line_id] = ($invoicedByLine[$line->so_line_id] ?? 0) + (float) $line->qty;
            }
        }

        $rows = [];
        foreach ($this->order->lines as $line) {
            $invoiced = round($invoicedByLine[$line->id] ?? 0, 3);
            $pending = max(0, round((float) $line->qty - $invoiced, 3));
            $rows[] = ['line' => $line, 'invoiced' => $invoiced, 'pending' => $pending];
        }

        return $rows;
    }

    /** @return array{error:?string,lines:list<array<string,mixed>>,taxable:float,cgst:float,sgst:float,igst:float,total:float,intra:bool} */
    private function draft(): array
    {
        $empty = ['error' => null, 'lines' => [], 'taxable' => 0.0, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => 0.0, 'total' => 0.0, 'intra' => true, 'mode' => 'cgst_sgst'];
        $customer = $this->order->customer;
        $companyState = (string) config('garrisol.company.state_code', '33');
        $intra = (string) ($customer?->state_code ?: $companyState) === $companyState;
        $taxMode = $this->order->tax_mode;
        $lines = [];
        $taxable = $cgst = $sgst = $igst = 0.0;

        foreach ($this->lines() as $row) {
            $want = round((float) ($this->qty[$row['line']->id] ?? 0), 3);
            if ($want <= 0) {
                continue;
            }
            if ($want - $row['pending'] > 0.0001) {
                return $empty + ['error' => 'Quantity is above what is left on '.$row['line']->product?->item_code.'.'];
            }
            $rate = (float) $row['line']->rate;
            $gstPct = (float) $row['line']->gst_rate_pct;
            $lineTaxable = round($want * $rate, 2);
            $tax = \App\Services\OrderService::applyTax($lineTaxable, $gstPct, $taxMode, $intra);
            $gst = $tax['gst'];
            $lineCgst = $tax['cgst'];
            $lineSgst = $tax['sgst'];
            $lineIgst = $tax['igst'];
            $lines[] = [
                'line' => $row['line'],
                'qty' => $want,
                'pending' => $row['pending'],
                'rate' => $rate,
                'gst_pct' => $gstPct,
                'taxable' => $lineTaxable,
                'total' => round($lineTaxable + $gst, 2),
            ];
            $taxable += $lineTaxable;
            $cgst += $lineCgst;
            $sgst += $lineSgst;
            $igst += $lineIgst;
        }

        if ($lines === []) {
            return $empty + ['error' => 'Enter a quantity on at least one line.'];
        }

        return [
            'error' => null,
            'lines' => $lines,
            'taxable' => round($taxable, 2),
            'cgst' => round($cgst, 2),
            'sgst' => round($sgst, 2),
            'igst' => round($igst, 2),
            'total' => round($taxable + $cgst + $sgst + $igst, 2),
            'intra' => $intra,
            'mode' => \App\Services\OrderService::normalizeTaxMode($taxMode, $intra),
        ];
    }
}
