<?php

namespace App\Livewire\Hr;

use App\Models\PayrollRun;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('PF & ESI')]
class StatutoryPage extends Component
{
    public string $workspace = 'HR';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('hr.salary.view'), 403);
    }

    public function render()
    {
        $run = PayrollRun::query()->with('lines.employee')->latest('id')->first();

        return view('livewire.hr.statutory-page', ['run' => $run])
            ->layoutData(['workspace' => $this->workspace, 'title' => 'PF & ESI']);
    }
}
