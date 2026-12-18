<?php

namespace App\Livewire\Accounts;

use App\Models\SupplierPayment;
use App\Services\PayablesService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class PayablesPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function render(PayablesService $payables)
    {
        $summary = $payables->summary();

        return view('livewire.accounts.payables-page', [
            'summary' => $summary,
            'recent' => SupplierPayment::query()
                ->with(['supplier', 'expenseHead', 'lines'])
                ->latest('payment_date')
                ->latest('id')
                ->limit(5)
                ->get(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Payables']);
    }
}
