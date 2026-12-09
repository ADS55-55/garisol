<?php

namespace App\Livewire\Ops;

use App\Enums\SalesOrderStatus;
use App\Models\SalesOrder;
use App\Services\InvoiceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Invoicing Queue')]
class InvoicingQueuePage extends Component
{
    public string $workspace = 'OPS';

    public string $sort = 'age';

    public array $qty = [];

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('invoices.view'), 403);
    }

    public function invoice(int $orderId, InvoiceService $invoices): void
    {
        abort_unless(auth()->user()->can('invoices.create'), 403);
        $order = SalesOrder::query()->findOrFail($orderId);
        try {
            $invoice = $invoices->fromOrder($order, $this->qty[$orderId] ?? [], auth()->user());
        } catch (\InvalidArgumentException $e) {
            $this->addError('qty.'.$orderId, $e->getMessage());

            return;
        }
        unset($this->qty[$orderId]);
        $this->flash = 'Invoice '.$invoice->invoice_number.' created.';
    }

    public function render(InvoiceService $invoices)
    {
        $orders = SalesOrder::query()
            ->whereIn('status', [SalesOrderStatus::APPROVED, SalesOrderStatus::PARTIALLY_DISPATCHED])
            ->with(['customer', 'lines.product', 'owner'])
            ->get()
            ->map(function (SalesOrder $order) use ($invoices) {
                $pendingValue = 0.0;
                $pendingQty = 0.0;
                $lines = [];
                foreach ($order->lines as $line) {
                    $pending = $invoices->pendingInvoiceQty($line);
                    if ($pending <= 0.0001) {
                        continue;
                    }
                    $pendingQty += $pending;
                    $pendingValue += $pending * (float) $line->rate;
                    $lines[] = ['line' => $line, 'pending' => $pending, 'invoiced' => round((float) $line->qty - $pending, 3)];
                    $this->qty[$order->id][$line->id] = $this->qty[$order->id][$line->id] ?? $pending;
                }

                return [
                    'order' => $order,
                    'lines' => $lines,
                    'age' => $order->order_date ? (int) $order->order_date->diffInDays(now()) : 0,
                    'pending_qty' => round($pendingQty, 3),
                    'pending_value' => round($pendingValue, 2),
                    'priority' => $order->customer?->grade?->code ?? '',
                ];
            })
            ->filter(fn ($row) => $row['pending_qty'] > 0)
            ->sortBy(match ($this->sort) {
                'value' => fn ($row) => -$row['pending_value'],
                'date' => fn ($row) => $row['order']->order_date?->timestamp ?? 0,
                default => fn ($row) => -$row['age'],
            })
            ->values();

        return view('livewire.ops.invoicing-queue-page', [
            'rows' => $orders,
            'canCreate' => auth()->user()->can('invoices.create'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Invoicing Queue']);
    }
}
