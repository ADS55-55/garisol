<?php

namespace App\Livewire\Accounts;

use App\Services\GstPositionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class GstPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $today = now()->timezone('Asia/Kolkata');
        if ($this->from === '') {
            $this->from = $today->copy()->startOfMonth()->toDateString();
        }
        if ($this->to === '') {
            $this->to = $today->toDateString();
        }
    }

    public function render(GstPositionService $gst)
    {
        return view('livewire.accounts.gst-page', [
            'position' => $gst->between($this->from, $this->to),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'GST']);
    }
}
