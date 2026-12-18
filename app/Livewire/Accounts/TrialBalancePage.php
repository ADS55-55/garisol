<?php

namespace App\Livewire\Accounts;

use App\Services\Settings;
use App\Services\TrialBalanceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class TrialBalancePage extends Component
{
    public string $workspace = 'ACCOUNTS';

    #[Url]
    public string $asOn = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        if ($this->asOn === '') {
            $this->asOn = now()->timezone('Asia/Kolkata')->toDateString();
        }
    }

    public function render(TrialBalanceService $trial, Settings $settings)
    {
        $book = $trial->asOn($this->asOn);
        $difference = round($book['debit'] - $book['credit'], 2);

        return view('livewire.accounts.trial-balance-page', [
            'company' => $settings->company()['legal_name'] ?? 'Garrisol',
            'groups' => $book['groups'],
            'debit' => $book['debit'],
            'credit' => $book['credit'],
            'balanced' => abs($difference) < 0.01,
            'difference' => $difference,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Trial balance']);
    }
}
