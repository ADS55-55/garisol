<?php

namespace App\Livewire\Ops;

use App\Enums\PaymentMode;
use App\Http\Requests\Ops\StoreInvoiceFromDispatchRequest;
use App\Models\Dispatch;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Create Invoice')]
class InvoiceCreatePage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    public Dispatch $sourceDispatch;

    public string $invoice_date = '';

    public bool $cash_sale = false;

    public string $payment_mode = '';

    public string $reference_no = '';

    public string $bank_name = '';

    public string $cheque_date = '';

    public string $remarks = '';

    public function mount(Dispatch $dispatch): void
    {
        $this->authorize('create', Invoice::class);
        $this->sourceDispatch = $dispatch->load([
            'salesOrder.customer',
            'lines.salesOrderLine.product',
            'invoices',
        ]);

        if ($this->sourceDispatch->invoices->isNotEmpty()) {
            abort(422, 'Dispatch already invoiced.');
        }

        $this->invoice_date = now()->toDateString();
        $this->payment_mode = PaymentMode::CASH->value;
        if (request()->boolean('cash_sale')) {
            $this->cash_sale = true;
        }
    }

    public function save(InvoiceService $invoices): void
    {
        $this->authorize('create', Invoice::class);

        $payload = [
            'invoice_date' => $this->invoice_date,
            'cash_sale' => $this->cash_sale,
            'payment_mode' => $this->cash_sale ? $this->payment_mode : null,
            'reference_no' => $this->reference_no ?: null,
            'bank_name' => $this->bank_name ?: null,
            'cheque_date' => $this->cheque_date ?: null,
            'remarks' => $this->remarks ?: null,
        ];

        $validated = Validator::make($payload, (new StoreInvoiceFromDispatchRequest)->rules())->validate();

        try {
            if ($this->cash_sale) {
                $invoice = $invoices->cashSale($this->sourceDispatch, $validated, auth()->user());
            } else {
                $invoice = $invoices->fromDispatch($this->sourceDispatch, $validated, auth()->user());
            }
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['invoice_date' => $e->getMessage()]);
        }

        session()->flash('status', "Invoice {$invoice->invoice_number} created.");

        $this->redirect(route('ops.invoices.show', $invoice), navigate: true);
    }

    public function render(InvoiceService $invoices)
    {
        $preview = $this->previewLines();
        $customer = $this->sourceDispatch->salesOrder?->customer;
        $companyState = (string) config('garrisol.company.state_code', '33');
        $intra = $customer && $customer->state_code === $companyState;

        return view('livewire.ops.invoice-create-page', [
            'preview' => $preview,
            'customer' => $customer,
            'intra' => $intra,
            'modes' => PaymentMode::cases(),
            'creditDays' => (int) ($customer?->credit_period_days ?? 0),
            'sourceDispatch' => $this->sourceDispatch,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Invoice '.$this->sourceDispatch->dispatch_number,
        ]);
    }

    protected function previewLines(): array
    {
        $groups = [];
        foreach ($this->sourceDispatch->lines as $dl) {
            $soLine = $dl->salesOrderLine;
            $product = $soLine?->product;
            if (! $soLine || ! $product) {
                continue;
            }
            $key = $soLine->id;
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'item_code' => $product->item_code,
                    'name' => $product->name,
                    'hsn_code' => $product->hsn_code,
                    'qty' => 0.0,
                    'uom' => $soLine->uom,
                    'rate' => (float) $soLine->rate,
                    'gst_rate_pct' => (float) $soLine->gst_rate_pct,
                ];
            }
            $groups[$key]['qty'] += (float) $dl->qty;
        }

        $customer = $this->sourceDispatch->salesOrder?->customer;
        $intra = $customer && $customer->state_code === config('garrisol.company.state_code', '33');
        $taxable = 0.0;
        $gst = 0.0;
        $lines = [];

        foreach ($groups as $g) {
            $lineTaxable = round($g['qty'] * $g['rate'], 2);
            $lineGst = round($lineTaxable * $g['gst_rate_pct'] / 100, 2);
            $taxable += $lineTaxable;
            $gst += $lineGst;
            $lines[] = $g + ['taxable' => $lineTaxable, 'gst' => $lineGst];
        }

        return [
            'lines' => $lines,
            'taxable' => round($taxable, 2),
            'gst' => round($gst, 2),
            'grand' => round($taxable + $gst, 2),
            'cgst' => $intra ? round($gst / 2, 2) : 0.0,
            'sgst' => $intra ? round($gst / 2, 2) : 0.0,
            'igst' => $intra ? 0.0 : round($gst, 2),
        ];
    }
}
