<?php

namespace App\Livewire\Hr;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Services\HrService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('HR Dashboard')]
class DashboardPage extends Component
{
    public string $workspace = 'HR';

    public function mount(HrService $hr): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
        $hr->ensureEmployees();
    }

    public function render()
    {
        $today = now()->toDateString();
        $employees = Employee::query()->with('department')->get();
        $active = $employees->whereIn('status', ['active', 'notice_period']);
        $todayRows = AttendanceDay::query()->whereDate('attendance_date', $today)->get();
        $present = $todayRows->whereIn('status', ['P', 'LT', 'H'])->count();
        $onLeave = $todayRows->where('status', 'L')->count();
        $absent = $todayRows->where('status', 'A')->count();
        $late = $todayRows->where('status', 'LT')->count();
        $byDept = $active->groupBy(fn ($e) => $e->department?->name ?? 'Unassigned')
            ->map(fn ($rows, $name) => ['name' => $name, 'count' => $rows->count()])
            ->sortByDesc('count')
            ->values();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthRows = AttendanceDay::query()->whereBetween('attendance_date', [$monthStart, $today])->get();
        $monthPresent = $monthRows->whereIn('status', ['P', 'LT', 'H'])->count();
        $monthLeave = $monthRows->where('status', 'L')->count();
        $monthAbsent = $monthRows->where('status', 'A')->count();
        $monthTotal = max(1, $monthPresent + $monthLeave + $monthAbsent);
        $fyStart = now()->month >= 4 ? Carbon::create(now()->year, 4, 1) : Carbon::create(now()->year - 1, 4, 1);
        $exits = EmployeeExit::query()->where('status', 'exited')->whereDate('actual_last_day', '>=', $fyStart)->count();
        $headcount = max(1, $active->count());
        $published = PayrollRun::query()->where('status', 'published')->latest('id')->first();

        return view('livewire.hr.dashboard-page', [
            'activeCount' => $active->count(),
            'notice' => $employees->where('status', 'notice_period')->count(),
            'joined' => $employees->filter(fn ($e) => $e->date_of_joining && $e->date_of_joining->isSameMonth(now()))->count(),
            'present' => $present,
            'onLeave' => $onLeave,
            'absent' => $absent,
            'late' => $late,
            'pendingLeave' => LeaveRequest::query()->where('status', 'pending')->count(),
            'byDept' => $byDept,
            'deptMax' => max(1, $byDept->max('count') ?? 1),
            'monthPresent' => round($monthPresent / $monthTotal * 100),
            'monthLeave' => round($monthLeave / $monthTotal * 100),
            'monthAbsent' => round($monthAbsent / $monthTotal * 100),
            'exitsFy' => $exits,
            'attrition' => round($exits / $headcount * 100, 1),
            'payslipLabel' => $published ? $published->lines()->count().' published' : 'No run yet',
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'HR Dashboard']);
    }
}
