<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Enums\SalesOrderStatus;
use App\Models\SalesOrder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Invoicing')]
class InvoicingQueuePage extends Component
{
    public string $workspace = 'OPS';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('invoices.view'), 403);
        if (! in_array($this->filter, ['all', 'partial', 'invoiced'], true)) {
            $this->filter = 'all';
        }
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'partial', 'invoiced'], true) ? $filter : 'all';
    }

    public function render()
    {
        $orders = SalesOrder::query()
            ->whereIn('status', [
                SalesOrderStatus::APPROVED,
                SalesOrderStatus::PARTIALLY_DISPATCHED,
                SalesOrderStatus::DISPATCHED,
                SalesOrderStatus::INVOICED,
                SalesOrderStatus::CLOSED,
            ])
            ->with([
                'customer',
                'lines',
                'invoices' => fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED)->with('lines'),
            ])
            ->orderByDesc('order_date')
            ->get();

        $cards = $orders->map(function (SalesOrder $order) {
            $invoicedByLine = [];
            foreach ($order->invoices as $invoice) {
                foreach ($invoice->lines as $line) {
                    $invoicedByLine[$line->so_line_id] = ($invoicedByLine[$line->so_line_id] ?? 0) + (float) $line->qty;
                }
            }

            $orderedQty = 0.0;
            $invoicedQty = 0.0;
            foreach ($order->lines as $line) {
                $orderedQty += (float) $line->qty;
                $invoicedQty += $invoicedByLine[$line->id] ?? 0;
            }
            $invoicedQty = round($invoicedQty, 3);
            $pendingQty = max(0, round($orderedQty - $invoicedQty, 3));
            $state = $invoicedQty <= 0.0001
                ? 'pending'
                : ($pendingQty > 0.0001 ? 'partial' : 'invoiced');

            return [
                'order' => $order,
                'state' => $state,
                'ordered_qty' => round($orderedQty, 3),
                'invoiced_qty' => $invoicedQty,
                'pending_qty' => $pendingQty,
            ];
        });

        $counts = [
            'all' => $cards->count(),
            'partial' => $cards->where('state', 'partial')->count(),
            'invoiced' => $cards->where('state', 'invoiced')->count(),
        ];

        $visible = $this->filter === 'all'
            ? $cards
            : $cards->where('state', $this->filter)->values();

        return view('livewire.ops.invoicing-queue-page', [
            'cards' => $visible,
            'counts' => $counts,
            'canCreate' => auth()->user()->can('invoices.create'),
            'kpis' => [
                ['key' => 'all', 'label' => 'All', 'tone' => 'all', 'icon' => 'layers', 'foot' => 'Every order'],
                ['key' => 'partial', 'label' => 'Partially done', 'tone' => 'hold', 'icon' => 'file-clock', 'foot' => 'Some left to invoice'],
                ['key' => 'invoiced', 'label' => 'Fully done', 'tone' => 'active', 'icon' => 'badge-check', 'foot' => 'Nothing left'],
            ],
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Invoicing']);
    }
}
