<?php

namespace App\Livewire\Buyer;

use App\Services\ReceivablesService;
use App\Services\Reports\PeriodRange;
use App\Support\BuyerScope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Ledger')]
class BuyerLedgerPage extends Component
{
    #[Url]
    public string $period = 'this_month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function render(ReceivablesService $receivables)
    {
        $customer = BuyerScope::customer();
        [$from, $to, $label] = PeriodRange::resolve($this->period, $this->from, $this->to);
        $ledger = collect($receivables->customerLedger($customer));
        $before = $ledger->filter(fn ($row) => ($row['date'] ?? '') < $from);
        $opening = (float) ($before->last()['balance'] ?? 0);
        $rows = $ledger->filter(fn ($row) => ($row['date'] ?? '') >= $from && ($row['date'] ?? '') <= $to)->values();
        $closing = $rows->isEmpty() ? $opening : (float) $rows->last()['balance'];

        return view('livewire.buyer.ledger-page', [
            'rows' => $rows,
            'opening' => $opening,
            'closing' => $closing,
            'label' => $label,
            'from' => $from,
            'to' => $to,
        ])->layoutData(['title' => 'Ledger']);
    }
}
