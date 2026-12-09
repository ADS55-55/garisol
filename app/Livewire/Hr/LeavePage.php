<?php

namespace App\Livewire\Hr;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\HrService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.garrisol')]
#[Title('Leave')]
class LeavePage extends Component
{
    public string $workspace = 'HR';

    public string $status = 'all';

    public string $employeeId = '';

    public string $typeId = '';

    public string $from = '';

    public string $to = '';

    public string $reason = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
    }

    public function submit(HrService $hr): void
    {
        $this->validate([
            'employeeId' => 'required',
            'typeId' => 'required',
            'from' => 'required|date',
            'to' => 'required|date',
            'reason' => 'required|string',
        ]);
        try {
            $employee = Employee::query()->findOrFail($this->employeeId);
            $hr->requestLeave($employee, (int) $this->typeId, $this->from, $this->to, $this->reason, auth()->user());
            $this->flash = 'Leave sent for approval.';
            $this->reset(['from', 'to', 'reason']);
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function cancel(int $id, HrService $hr): void
    {
        try {
            $hr->cancelLeave(LeaveRequest::query()->findOrFail($id));
            $this->flash = 'Leave cancelled.';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.hr.leave-page', [
            'requests' => LeaveRequest::query()->with(['employee', 'type', 'approval'])
                ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
                ->latest()->limit(40)->get(),
            'balances' => LeaveBalance::query()->with(['employee', 'type'])->where('year', now()->year)->get()->groupBy('employee_id'),
            'employees' => Employee::query()->where('status', '!=', 'exited')->orderBy('name')->get(),
            'types' => LeaveType::query()->where('is_active', true)->get(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Leave']);
    }
}
