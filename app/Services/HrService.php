<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\AttendanceDay;
use App\Enums\DeliveryStatus;
use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Models\Document;
use App\Models\EmployeeExit;
use App\Models\Holiday;
use App\Models\HrDocument;
use App\Models\HrDocumentAck;
use App\Models\Lead;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use App\Models\Sample;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\StaffNotice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrService
{
    public function __construct(private readonly HrCalendarService $calendar) {}

    public function ensureEmployees(): void
    {
        $missing = User::query()
            ->where('user_type', '!=', UserType::AGENT)
            ->whereDoesntHave('employee')
            ->get();

        foreach ($missing as $user) {
            $code = $user->employee_code ?: 'EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
            if (Employee::query()->where('employee_code', $code)->exists()) {
                $code .= '-'.$user->id;
            }

            $employee = Employee::query()->create([
                'employee_code' => $code,
                'user_id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'department_id' => $user->department_id,
                'designation_id' => $user->designation_id,
                'branch_id' => $user->branch_id,
                'date_of_joining' => $user->joining_date,
                'employment_type' => 'full_time',
                'status' => $user->is_active ? 'active' : 'inactive',
                'salary_structure_id' => SalaryStructure::query()->value('id'),
            ]);

            $user->forceFill(['hr_profile_id' => $employee->id])->saveQuietly();
            $this->openBalances($employee);
        }

        Employee::query()->whereNotNull('user_id')->with('user')->get()->each(function (Employee $employee) {
            $managerUserId = $employee->user?->reporting_manager_id;
            if (! $managerUserId || $employee->reporting_manager_id) {
                return;
            }
            $manager = Employee::query()->where('user_id', $managerUserId)->value('id');
            if ($manager) {
                $employee->forceFill(['reporting_manager_id' => $manager])->saveQuietly();
            }
        });
    }

    public function openBalances(Employee $employee, ?int $year = null): void
    {
        $year ??= (int) now()->year;
        foreach (LeaveType::query()->where('is_active', true)->get() as $type) {
            LeaveBalance::query()->firstOrCreate(
                ['employee_id' => $employee->id, 'leave_type_id' => $type->id, 'year' => $year],
                ['entitled' => $type->days_per_year, 'accrued' => $type->days_per_year]
            );
        }
    }

    public function workingDays(Carbon $from, Carbon $to): int
    {
        return $this->calendar->workingDays($from, $to);
    }

    public function requestLeave(Employee $employee, int $typeId, string $from, string $to, string $reason, User $actor, ?UploadedFile $attachment = null): LeaveRequest
    {
        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        $days = $this->workingDays($start, $end);
        abort_if($days < 1, 422, 'That range has no working days.');
        $type = LeaveType::query()->findOrFail($typeId);
        if ((int) $type->attachment_after_days > 0 && $days >= (int) $type->attachment_after_days && ! $attachment) {
            abort(422, $type->name.' needs an attachment after '.$type->attachment_after_days.' days.');
        }

        $balance = LeaveBalance::query()->firstOrCreate(
            ['employee_id' => $employee->id, 'leave_type_id' => $typeId, 'year' => (int) $start->year],
            ['entitled' => LeaveType::query()->find($typeId)?->days_per_year ?? 0]
        );
        abort_if($balance->left() < $days, 422, 'Not enough leave balance.');

        $request = LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $typeId,
            'from_date' => $start->toDateString(),
            'to_date' => $end->toDateString(),
            'days' => $days,
            'reason' => $reason,
            'status' => 'pending',
        ]);

        $approval = app(ApprovalService::class)->create(
            ApprovalType::LEAVE,
            $actor,
            [
                'leave_request_id' => $request->id,
                'employee' => $employee->name,
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'days' => $days,
                'reason' => $reason,
            ],
            null,
            $request
        );
        $request->update(['approval_id' => $approval->id]);

        if ($attachment) {
            Document::query()->create([
                'documentable_type' => $request->getMorphClass(),
                'documentable_id' => $request->id,
                'label' => 'Leave attachment',
                'path' => app(StorageService::class)->storeUploadedFile($attachment, 'documents/leave/'.$request->id),
                'original_name' => $attachment->getClientOriginalName(),
                'uploaded_by' => $actor->id,
            ]);
        }

        return $request->fresh(['type', 'documents']);
    }

    public function applyApprovedLeave(LeaveRequest $request): void
    {
        if ($request->status === 'approved') {
            return;
        }

        $request->update(['status' => 'approved']);
        $cursor = $request->from_date->copy();
        while ($cursor->lte($request->to_date)) {
            if (! $cursor->isSunday() && ! Holiday::query()->whereDate('holiday_date', $cursor)->exists()) {
                AttendanceDay::query()->updateOrCreate(
                    ['employee_id' => $request->employee_id, 'attendance_date' => $cursor->toDateString()],
                    ['status' => 'L', 'source' => 'leave']
                );
            }
            $cursor->addDay();
        }

        $balance = LeaveBalance::query()->firstOrCreate(
            [
                'employee_id' => $request->employee_id,
                'leave_type_id' => $request->leave_type_id,
                'year' => (int) $request->from_date->year,
            ],
            ['entitled' => $request->type?->days_per_year ?? 0]
        );
        $balance->increment('used', $request->days);
    }

    public function cancelLeave(LeaveRequest $request): void
    {
        abort_unless(in_array($request->status, ['pending', 'approved'], true), 422);
        $wasPending = $request->status === 'pending';
        if ($request->status === 'approved' && $request->from_date->isFuture()) {
            AttendanceDay::query()
                ->where('employee_id', $request->employee_id)
                ->where('source', 'leave')
                ->whereBetween('attendance_date', [$request->from_date->toDateString(), $request->to_date->toDateString()])
                ->delete();
            LeaveBalance::query()
                ->where('employee_id', $request->employee_id)
                ->where('leave_type_id', $request->leave_type_id)
                ->where('year', (int) $request->from_date->year)
                ->decrement('used', $request->days);
        }
        $request->update(['status' => 'cancelled']);
        if ($wasPending && $request->approval_id) {
            $approval = ApprovalRequest::query()->find($request->approval_id);
            if ($approval && in_array($approval->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true)) {
                $approval->forceFill([
                    'status' => ApprovalStatus::REJECTED,
                    'l1_note' => $approval->l1_note ?: 'Cancelled by the employee',
                    'l1_at' => $approval->l1_at ?: now(),
                ])->save();
            }
        }
    }

    public function requestExitAck(EmployeeExit $exit, User $actor): EmployeeExit
    {
        abort_if($exit->status === 'exited', 422, 'This exit is already complete.');
        abort_if($exit->ack_requested_at, 422, 'This exit was already sent for acknowledgement.');
        $exit->loadMissing('employee.user');

        $approval = app(ApprovalService::class)->create(
            ApprovalType::EXIT_ACK,
            $actor,
            [
                'employee_exit_id' => $exit->id,
                'employee' => $exit->employee?->name,
                'resignation_date' => $exit->resignation_date?->toDateString(),
                'proposed_last_day' => $exit->proposed_last_day?->toDateString(),
                'notice_days' => $exit->notice_days,
                'exit_type' => $exit->exit_type,
            ],
            null,
            $exit
        );
        $exit->update([
            'ack_requested_at' => now(),
            'approval_id' => $approval->id,
        ]);
        $exit->employee?->user?->notify(new StaffNotice(
            'Confirm your exit',
            'HR sent your resignation details. Open My HR and acknowledge them.',
            route('me.home', ['tab' => 'me']),
        ));

        return $exit->fresh('approval');
    }

    public function acknowledgeExit(EmployeeExit $exit, User $actor): void
    {
        $exit->loadMissing('employee', 'approval');
        abort_unless($exit->employee && (int) $exit->employee->user_id === (int) $actor->id, 403);
        abort_unless($exit->ack_requested_at, 422, 'HR has not sent this exit for acknowledgement.');
        abort_if($exit->acknowledged_at, 422, 'Already acknowledged.');

        $exit->update(['acknowledged_at' => now()]);
        $approval = $exit->approval;
        if ($approval && $approval->status === ApprovalStatus::PENDING_L1) {
            app(ApprovalService::class)->approveL1($approval, $actor, 'Acknowledged by the employee');
        }
    }

    public function markAttendance(Employee $employee, string $date, string $status, ?string $in, ?string $out, string $reason, User $actor): void
    {
        abort_if(trim($reason) === '', 422, 'A reason is required.');
        AttendanceDay::query()->updateOrCreate(
            ['employee_id' => $employee->id, 'attendance_date' => $date],
            [
                'status' => $status,
                'check_in' => $in,
                'check_out' => $out,
                'source' => 'manual',
                'corrected_by' => $actor->id,
                'correction_reason' => $reason,
            ]
        );
    }

    /**
     * @return array{paid: float, lop: float}
     */
    public function monthAttendance(Employee $employee, int $month, int $year): array
    {
        $start = Carbon::create($year, $month, 1);
        $days = $this->workingDays($start, $start->copy()->endOfMonth());
        $rows = AttendanceDay::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->get();

        if ($rows->isEmpty()) {
            return ['paid' => (float) $days, 'lop' => 0.0];
        }

        $paid = 0.0;
        $lop = 0.0;
        foreach ($rows as $row) {
            $paid += match ($row->status) {
                'P', 'LT', 'L' => 1,
                'H' => 0.5,
                default => 0,
            };
            if ($row->status === 'A') {
                $lop += 1;
            }
            if ($row->status === 'H') {
                $lop += 0.5;
            }
        }

        return ['paid' => $paid, 'lop' => $lop];
    }

    public function buildPayroll(int $month, int $year, User $actor): PayrollRun
    {
        $this->ensureEmployees();
        $run = PayrollRun::query()->firstOrCreate(
            ['month' => $month, 'year' => $year],
            ['status' => 'draft', 'created_by' => $actor->id]
        );
        abort_if($run->status === 'published', 422, 'This month is already published.');

        $start = Carbon::create($year, $month, 1);
        $working = max(1, $this->workingDays($start, $start->copy()->endOfMonth()));

        foreach (Employee::query()->whereIn('status', ['active', 'notice_period'])->get() as $employee) {
            $attendance = $this->monthAttendance($employee, $month, $year);
            $monthly = (float) ($employee->structure?->monthly ?? 0);
            $gross = round($monthly * ($attendance['paid'] / $working), 2);
            $pf = $employee->pf_applicable ? round(min($gross, 15000) * 0.12, 2) : 0;
            $esi = $employee->esi_applicable && $gross <= 21000 ? round($gross * 0.0075, 2) : 0;
            $pt = $gross >= 15000 ? 200 : 0;
            PayrollLine::query()->updateOrCreate(
                ['payroll_run_id' => $run->id, 'employee_id' => $employee->id],
                [
                    'monthly' => $monthly,
                    'paid_days' => $attendance['paid'],
                    'lop_days' => $attendance['lop'],
                    'gross' => $gross,
                    'pf_ee' => $pf,
                    'pf_er' => $pf,
                    'esi_ee' => $esi,
                    'esi_er' => $esi > 0 ? round($gross * 0.0325, 2) : 0,
                    'pt' => $pt,
                    'net' => round($gross - $pf - $esi - $pt, 2),
                    'final_settlement' => $employee->status === 'notice_period',
                ]
            );
        }

        $run->update(['status' => 'review']);

        return $run->fresh('lines.employee');
    }

    public function publishPayroll(PayrollRun $run): void
    {
        $run->update(['status' => 'published', 'published_at' => now()]);
    }

    public function completeExit(EmployeeExit $exit, ?int $newOwnerId, User $actor): void
    {
        $employee = $exit->employee()->with('user')->first();
        $user = $employee?->user;
        $owns = 0;
        $openDeliveries = $employee
            ? Dispatch::query()
                ->where('assigned_employee_id', $employee->id)
                ->whereIn('delivery_status', [DeliveryStatus::ASSIGNED, DeliveryStatus::OUT_FOR_DELIVERY, DeliveryStatus::RESCHEDULED])
                ->count()
            : 0;
        if ($user) {
            $owns = Customer::query()->where('owner_id', $user->id)->count()
                + Lead::query()->where('met_by_id', $user->id)->count()
                + Visit::query()->where('follow_up_owner_id', $user->id)->whereNotNull('next_action_date')->count();
        }
        abort_if($owns > 0 && ! $newOwnerId, 422, 'Choose who takes over this person\'s customers, leads and follow-ups.');
        abort_if($openDeliveries > 0 && ! $newOwnerId, 422, 'Choose who takes over open deliveries.');
        abort_if($newOwnerId && $user && (int) $newOwnerId === (int) $user->id, 422, 'The new owner must be someone else.');

        DB::transaction(function () use ($exit, $employee, $user, $newOwnerId, $owns, $openDeliveries) {
            $notes = [];
            if ($user && $newOwnerId && $owns > 0) {
                $customers = Customer::query()->where('owner_id', $user->id)->update(['owner_id' => $newOwnerId]);
                $leads = Lead::query()->where('met_by_id', $user->id)->update(['met_by_id' => $newOwnerId]);
                $visits = Visit::query()->where('follow_up_owner_id', $user->id)->update(['follow_up_owner_id' => $newOwnerId]);
                $samples = Sample::query()->where('salesperson_name', $user->name)->whereNull('closed_at')->update(['salesperson_name' => User::query()->find($newOwnerId)?->name]);
                $notes[] = "{$customers} customers, {$leads} leads, {$visits} follow-ups, {$samples} samples";
            }
            if ($employee && $newOwnerId && $openDeliveries > 0) {
                $next = Employee::query()->where('user_id', $newOwnerId)->where('status', '!=', 'exited')->first();
                abort_unless($next, 422, 'The new owner needs an employee record to take the deliveries.');
                $moved = Dispatch::query()
                    ->where('assigned_employee_id', $employee->id)
                    ->whereIn('delivery_status', [DeliveryStatus::ASSIGNED, DeliveryStatus::OUT_FOR_DELIVERY, DeliveryStatus::RESCHEDULED])
                    ->update(['assigned_employee_id' => $next->id]);
                $notes[] = "{$moved} deliveries";
            }

            if ($user) {
                $user->forceFill(['is_active' => false])->save();
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            }

            $employee->update([
                'status' => 'exited',
                'exited_on' => $exit->actual_last_day ?: now()->toDateString(),
            ]);
            $exit->update([
                'status' => 'exited',
                'new_owner_id' => $newOwnerId,
                'actual_last_day' => $exit->actual_last_day ?: now()->toDateString(),
                'handover_note' => $notes ? implode('; ', $notes) : 'Nothing to hand over',
            ]);
        });
    }

    public function acknowledge(HrDocument $document, Employee $employee): void
    {
        HrDocumentAck::query()->updateOrCreate(
            ['hr_document_id' => $document->id, 'employee_id' => $employee->id],
            ['acknowledged_at' => now()]
        );
    }
}
