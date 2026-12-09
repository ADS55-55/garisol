<?php

namespace App\Livewire\Hr;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Services\HrService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Attendance')]
class AttendancePage extends Component
{
    public string $workspace = 'HR';

    public int $month;

    public int $year;

    public ?int $employeeId = null;

    public string $date = '';

    public string $status = 'P';

    public string $checkIn = '';

    public string $checkOut = '';

    public string $reason = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
        $this->month = (int) now()->month;
        $this->year = (int) now()->year;
    }

    public function edit(int $employeeId, string $date): void
    {
        $this->employeeId = $employeeId;
        $this->date = $date;
        $row = AttendanceDay::query()->where('employee_id', $employeeId)->whereDate('attendance_date', $date)->first();
        $this->status = $row->status ?? 'P';
        $this->checkIn = (string) ($row->check_in ?? '');
        $this->checkOut = (string) ($row->check_out ?? '');
        $this->reason = '';
    }

    public function save(HrService $hr): void
    {
        $this->validate(['reason' => 'required|string|max:500', 'status' => 'required']);
        $hr->markAttendance(
            Employee::query()->findOrFail($this->employeeId),
            $this->date,
            $this->status,
            $this->checkIn ?: null,
            $this->checkOut ?: null,
            $this->reason,
            auth()->user()
        );
        $this->employeeId = null;
        $this->flash = 'Correction saved.';
    }

    public function render()
    {
        $start = Carbon::create($this->year, $this->month, 1);
        $days = range(1, $start->daysInMonth);
        $employees = Employee::query()->whereIn('status', ['active', 'notice_period'])->orderBy('name')->get();
        $marks = AttendanceDay::query()
            ->whereBetween('attendance_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->get()
            ->groupBy('employee_id');

        return view('livewire.hr.attendance-page', compact('start', 'days', 'employees', 'marks'))
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Attendance']);
    }
}
