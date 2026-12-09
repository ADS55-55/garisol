<?php

namespace App\Livewire\Hr;

use App\Models\EmployeeExit;
use App\Models\User;
use App\Services\HrService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.garrisol')]
#[Title('Exits & Attrition')]
class ExitsPage extends Component
{
    public string $workspace = 'HR';

    public ?int $completeId = null;

    public string $newOwnerId = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
    }

    public function sendAck(int $id, HrService $hr): void
    {
        try {
            $hr->requestExitAck(EmployeeExit::query()->findOrFail($id), auth()->user());
            $this->flash = 'Sent to the employee for acknowledgement.';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function complete(HrService $hr): void
    {
        $this->validate(['completeId' => 'required']);
        try {
            $hr->completeExit(
                EmployeeExit::query()->findOrFail($this->completeId),
                $this->newOwnerId !== '' ? (int) $this->newOwnerId : null,
                auth()->user()
            );
            $this->flash = 'Exit completed. The login is disabled and ownership has moved.';
            $this->completeId = null;
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function render()
    {
        $exits = EmployeeExit::query()->with(['employee.department', 'newOwner'])->latest()->get();
        $exited = $exits->where('status', 'exited');
        $byReason = $exited->groupBy(fn ($e) => $e->attrition_category ?: 'Not stated')->map->count();

        return view('livewire.hr.exits-page', [
            'exits' => $exits,
            'byReason' => $byReason,
            'owners' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'attrition' => $exited->count(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Exits & Attrition']);
    }
}
