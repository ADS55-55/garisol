<?php

namespace App\Livewire\Admin;

use App\Models\LeadSource;
use App\Enums\UserType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Masters')]
class MastersPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'COMMAND';

    public ?string $panel = null;

    public function mount(): void
    {
        abort_unless(
            auth()->user()?->user_type === UserType::ADMIN
            || auth()->user()?->hasRole('ADMIN'),
            403
        );
        $this->authorize('viewAny', LeadSource::class);
    }

    public function openPanel(string $panel): void
    {
        $this->authorize('viewAny', LeadSource::class);
        $this->panel = $panel;
    }

    public function closePanel(): void
    {
        $this->panel = null;
    }

    public function render()
    {
        $cards = [
            [
                'key' => 'sources',
                'label' => 'Source types',
                'icon' => 'megaphone',
                'count' => LeadSource::count(),
                'hint' => 'Cold, referral, ads — used when meeting a new person',
            ],
        ];

        return view('livewire.admin.masters-page', [
            'cards' => $cards,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Masters',
        ]);
    }
}
