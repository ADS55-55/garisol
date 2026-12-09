<?php

namespace App\Livewire\Hr;

use App\Enums\UserType;
use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\HrDocument;
use App\Models\LeaveRequest;
use App\Models\PayrollLine;
use App\Services\HrService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.garrisol')]
#[Title('My HR')]
class MePage extends Component
{
    public string $workspace = 'HR';

    #[Url]
    public string $tab = 'home';

    public string $typeId = '';

    public string $from = '';

    public string $to = '';

    public string $reason = '';

    public string $phone = '';

    public string $address = '';

    public string $emergencyName = '';

    public string $emergencyPhone = '';

    use WithFileUploads;

    public string $flash = '';

    public $attachment;

    public function mount(HrService $hr): void
    {
        abort_if(auth()->user()->user_type === UserType::AGENT, 403);
        $hr->ensureEmployees();
        abort_unless($this->employee(), 403);
        $employee = $this->employee();
        $this->phone = (string) $employee->phone;
        $this->address = (string) $employee->address;
        $this->emergencyName = (string) $employee->emergency_contact_name;
        $this->emergencyPhone = (string) $employee->emergency_contact_phone;
    }

    public function apply(HrService $hr): void
    {
        $this->validate([
            'typeId' => 'required',
            'from' => 'required|date',
            'to' => 'required|date',
            'reason' => 'required',
            'attachment' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp',
        ]);
        try {
            $hr->requestLeave($this->employee(), (int) $this->typeId, $this->from, $this->to, $this->reason, auth()->user(), $this->attachment);
            $this->flash = 'Request sent to your manager, then HR.';
            $this->reset(['from', 'to', 'reason', 'attachment']);
            $this->tab = 'leave';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function cancel(int $id, HrService $hr): void
    {
        $request = LeaveRequest::query()->where('employee_id', $this->employee()->id)->findOrFail($id);
        abort_unless($request->status === 'pending', 403);
        try {
            $hr->cancelLeave($request);
            $this->flash = 'Leave cancelled. It stays in your history.';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function acknowledgeExit(int $id, HrService $hr): void
    {
        try {
            $hr->acknowledgeExit(EmployeeExit::query()->findOrFail($id), auth()->user());
            $this->flash = 'Exit details acknowledged.';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function saveProfile(): void
    {
        $this->employee()->update([
            'phone' => $this->phone,
            'address' => $this->address,
            'emergency_contact_name' => $this->emergencyName,
            'emergency_contact_phone' => $this->emergencyPhone,
        ]);
        $this->flash = 'Profile updated.';
    }

    public function acknowledge(int $id, HrService $hr): void
    {
        $hr->acknowledge(HrDocument::query()->findOrFail($id), $this->employee());
    }

    public function render()
    {
        $employee = $this->employee()->load(['department', 'designation', 'balances.type']);
        $today = AttendanceDay::query()->where('employee_id', $employee->id)->whereDate('attendance_date', now())->first();
        $month = AttendanceDay::query()->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])->get();
        $marks = $month->keyBy(fn ($day) => $day->attendance_date->toDateString());
        $days = [];
        for ($cursor = now()->startOfMonth(); $cursor->lte(now()->startOfDay()); $cursor->addDay()) {
            $row = $marks->get($cursor->toDateString());
            $days[] = [
                'date' => $cursor->format('D d M'),
                'status' => $row->status ?? ($cursor->isSunday() ? 'W' : '—'),
                'in' => $row?->check_in ?: '—',
                'out' => $row?->check_out ?: '—',
                'late' => ($row?->status ?? '') === 'LT' ? 'Late' : '',
            ];
        }

        return view('livewire.hr.me-page', [
            'employee' => $employee,
            'today' => $today,
            'present' => $month->whereIn('status', ['P', 'LT', 'H'])->count(),
            'leaveDays' => $month->where('status', 'L')->count(),
            'late' => $month->where('status', 'LT')->count(),
            'days' => $days,
            'requests' => LeaveRequest::query()->where('employee_id', $employee->id)->with(['type', 'documents'])->latest()->get(),
            'payslips' => PayrollLine::query()->where('employee_id', $employee->id)->whereHas('run', fn ($q) => $q->where('status', 'published'))->with('run')->latest()->get(),
            'documents' => HrDocument::query()->with(['acks' => fn ($q) => $q->where('employee_id', $employee->id)])->latest()->get(),
            'types' => $employee->balances,
            'notices' => auth()->user()->notifications()->latest()->limit(6)->get(),
            'exit' => EmployeeExit::query()->where('employee_id', $employee->id)->latest()->first(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'My HR']);
    }

    private function employee(): ?Employee
    {
        return Employee::query()->where('user_id', auth()->id())->first();
    }
}
