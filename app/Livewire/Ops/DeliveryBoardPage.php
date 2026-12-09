<?php

namespace App\Livewire\Ops;

use App\Enums\DeliveryStatus;
use App\Enums\DispatchStatus;
use App\Enums\UserType;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Services\DeliveryService;
use App\Services\HrService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Deliveries')]
class DeliveryBoardPage extends Component
{
    public string $workspace = 'OPS';

    public ?int $dispatchId = null;

    public ?int $employeeId = null;

    public string $date = '';

    public string $slot = 'Morning';

    public string $instructions = '';

    public string $note = '';

    public string $flash = '';

    public function mount(HrService $hr): void
    {
        abort_unless(auth()->user()?->can('dispatch.view'), 403);
        $hr->ensureEmployees();
        $this->date = now()->toDateString();
    }

    public function pick(int $id): void
    {
        $this->dispatchId = $id;
        $row = Dispatch::query()->findOrFail($id);
        $this->employeeId = $row->assigned_employee_id;
        $this->date = $row->scheduled_on?->toDateString() ?: now()->toDateString();
        $this->slot = $row->slot ?: 'Morning';
        $this->instructions = (string) $row->delivery_instructions;
        $this->note = (string) $row->reschedule_note;
    }

    public function assign(DeliveryService $deliveries): void
    {
        abort_unless(auth()->user()?->can('dispatch.edit') || auth()->user()?->can('dispatch.create'), 403);
        $this->validate([
            'dispatchId' => 'required|integer',
            'employeeId' => 'required|integer',
            'date' => 'required|date',
            'slot' => 'nullable|string|max:40',
            'instructions' => 'nullable|string|max:1000',
        ]);
        $deliveries->assign(
            Dispatch::query()->findOrFail($this->dispatchId),
            Employee::query()->findOrFail($this->employeeId),
            $this->date,
            $this->slot,
            $this->instructions,
            auth()->user(),
        );
        $this->flash = 'Assigned.';
    }

    public function reschedule(DeliveryService $deliveries): void
    {
        abort_unless(auth()->user()?->can('dispatch.edit') || auth()->user()?->can('dispatch.create'), 403);
        $this->validate(['dispatchId' => 'required', 'date' => 'required|date', 'note' => 'required|string|max:500']);
        $deliveries->reschedule(Dispatch::query()->findOrFail($this->dispatchId), $this->date, $this->note, auth()->user());
        $this->flash = 'Rescheduled.';
    }

    public function render()
    {
        return view('livewire.ops.delivery-board-page', [
            'rows' => Dispatch::query()->with(['salesOrder.customer', 'assignee', 'invoices'])
                ->where('status', DispatchStatus::POSTED)
                ->latest('dispatch_date')->limit(80)->get(),
            'people' => Employee::query()->with('user')
                ->where('status', 'active')
                ->whereHas('user', function ($q) {
                    $q->where('user_type', UserType::DELIVERY_PERSON)
                        ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'DELIVERY'));
                })
                ->orderBy('name')->get(),
        ])->layoutData(['workspace' => 'OPS', 'title' => 'Deliveries']);
    }
}
