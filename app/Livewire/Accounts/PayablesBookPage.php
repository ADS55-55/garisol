<?php

namespace App\Livewire\Accounts;

use App\Services\PayablesService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class PayablesBookPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function render(PayablesService $payables)
    {
        $rows = $payables->openGrnRows();
        if ($this->search !== '') {
            $term = mb_strtolower($this->search);
            $rows = $rows->filter(fn (array $row) => str_contains(mb_strtolower($row['supplier'].' '.$row['number']), $term))->values();
        }

        $people = $rows->groupBy('supplier')->map(function ($grns, string $name) {
            $grns = $grns->sortByDesc('open')->values();

            return [
                'supplier_id' => $grns->first()['supplier_id'],
                'label' => $name,
                'total' => round((float) $grns->sum('open'), 2),
                'count' => $grns->count(),
                'grns' => $grns,
            ];
        })->sortByDesc('total')->values();

        return view('livewire.accounts.payables-book-page', [
            'people' => $people,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Open balances']);
    }
}
