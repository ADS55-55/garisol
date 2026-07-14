<?php

namespace App\Livewire\Ops;

use App\Services\ReceivablesService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Receivables')]
class ReceivablesPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    #[Url]
    public string $groupBy = 'customer';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function setGroup(string $group): void
    {
        $this->groupBy = in_array($group, ['customer', 'salesperson'], true) ? $group : 'customer';
    }

    public function openLedger(int $customerId)
    {
        return $this->redirect(route('crm.customers.show', ['customer' => $customerId, 'tab' => 'ledger']), navigate: true);
    }

    public function render(ReceivablesService $receivables)
    {
        $summary = $receivables->summary();
        $rows = $receivables->ageing($this->groupBy);
        $maxBucket = max(1, (float) $rows->max(fn ($r) => max($r['b0_15'], $r['b16_30'], $r['b31_60'], $r['b60'])));

        return view('livewire.ops.receivables-page', [
            'summary' => $summary,
            'rows' => $rows,
            'maxBucket' => $maxBucket,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Receivables',
        ]);
    }
}
