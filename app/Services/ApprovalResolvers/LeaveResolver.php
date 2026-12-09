<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\LeaveRequest;
use App\Notifications\StaffNotice;
use App\Services\HrService;

class LeaveResolver implements ApprovalResolver
{
    public function __construct(private readonly HrService $hr) {}

    public function resolve(ApprovalRequest $request): void
    {
        $id = $request->payload['leave_request_id'] ?? null;
        $leave = $id ? LeaveRequest::query()->with('employee.user')->find($id) : null;
        if (! $leave || $leave->status === 'cancelled') {
            return;
        }

        if ($request->status === ApprovalStatus::APPROVED) {
            $this->hr->applyApprovedLeave($leave);
            $this->tell($request, $leave, 'Leave approved', 'Your leave from '.$leave->from_date?->format('d M').' to '.$leave->to_date?->format('d M').' was approved.');

            return;
        }

        if ($request->status === ApprovalStatus::REJECTED && $leave->status === 'pending') {
            $leave->update(['status' => 'rejected']);
            $note = trim((string) ($request->l2_note ?: $request->l1_note));
            $this->tell($request, $leave, 'Leave rejected', 'Your leave was rejected'.($note !== '' ? ': '.$note : '.'));
        }
    }

    private function tell(ApprovalRequest $request, LeaveRequest $leave, string $title, string $message): void
    {
        $notice = new StaffNotice($title, $message, route('me.home', ['tab' => 'leave']));
        $employeeUser = $leave->employee?->user;
        $employeeUser?->notify($notice);
        $requester = $request->requestedBy;
        if ($requester && (! $employeeUser || $requester->id !== $employeeUser->id)) {
            $requester->notify($notice);
        }
    }
}
