<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitReport;
use App\Notifications\StaffNotice;
use Illuminate\Http\UploadedFile;

class VisitReportService
{
    public function __construct(
        private readonly Settings $settings,
        private readonly StorageService $storage,
    ) {}

    public function deadlineHours(): int
    {
        return max(1, $this->settings->salesVisits()['deadline_hours']);
    }

    public function reminderHours(): int
    {
        return max(1, $this->settings->salesVisits()['reminder_hours']);
    }

    public function open(Visit $visit): VisitReport
    {
        $existing = VisitReport::query()->where('visit_id', $visit->id)->first();
        if ($existing) {
            return $this->refresh($existing);
        }

        $hours = $this->deadlineHours();
        $deadline = ($visit->visit_date ?? now())->copy()->addHours($hours);
        $status = 'open';
        $overdueAt = null;
        $deadAt = null;

        if (now()->gte($deadline->copy()->addHours($hours))) {
            $status = 'dead';
            $deadAt = now();
            $overdueAt = $deadline->copy();
        } elseif (now()->gt($deadline)) {
            $status = 'overdue';
            $overdueAt = now();
        }

        $report = VisitReport::query()->create([
            'visit_id' => $visit->id,
            'deadline_at' => $deadline,
            'status' => $status,
            'overdue_at' => $overdueAt,
            'dead_at' => $deadAt,
        ]);
        $this->event($report, 'opened', null, $visit->by_id);
        if ($status === 'overdue') {
            $this->event($report, 'overdue', 'Deadline passed before a report was filed.', null);
        }
        if ($status === 'dead') {
            $this->event($report, 'dead', 'The window had already closed.', null);
        }

        return $report;
    }

    public function refresh(VisitReport $report): VisitReport
    {
        if (in_array($report->status, ['submitted', 'submitted_late'], true)) {
            return $report;
        }

        $deadline = $report->deadline_at;
        if (! $deadline) {
            return $report;
        }

        $deadLine = $deadline->copy()->addHours($this->deadlineHours());
        if (now()->gte($deadLine) && $report->status !== 'dead') {
            $report->fill(['status' => 'dead', 'dead_at' => now()])->save();
            $this->event($report, 'dead', '48 hours past the original deadline with no report.', null);
            $this->notify($report, 'Visit report is dead', 'The report window has closed. An admin can reopen it. The original deadline stays.');

            return $report;
        }

        if (now()->gt($deadline) && $report->status === 'open') {
            $report->fill(['status' => 'overdue', 'overdue_at' => now()])->save();
            $this->event($report, 'overdue', null, null);
            $this->notify($report, 'Visit report overdue', 'The report is past its deadline. File it with a reason, or it will be marked dead.');

            return $report;
        }

        if ($report->status === 'open' && $report->reminder_sent_at === null && now()->gte($deadline->copy()->subHours($this->reminderHours()))) {
            $report->forceFill(['reminder_sent_at' => now()])->save();
            $this->event($report, 'reminded', null, null);
            $this->notify($report, 'Visit report due soon', 'Your visit report is due '.$report->countdownLabel().'.');
        }

        return $report;
    }

    public function sweep(): int
    {
        $count = 0;
        VisitReport::query()
            ->whereIn('status', ['open', 'overdue'])
            ->orderBy('id')
            ->each(function (VisitReport $report) use (&$count) {
                $before = $report->status;
                $this->refresh($report);
                if ($report->status !== $before) {
                    $count++;
                }
            });

        return $count;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function submit(VisitReport $report, User $actor, string $summary, ?string $lateReason, array $files = []): VisitReport
    {
        $report->loadMissing('visit');
        abort_unless($report->visit && (int) $report->visit->by_id === (int) $actor->id, 403);
        $this->refresh($report);
        $report->refresh();
        abort_if($report->status === 'dead', 422, 'This report is dead. An admin has to reopen it.');
        abort_if(in_array($report->status, ['submitted', 'submitted_late'], true), 422, 'This report is already submitted.');

        $late = now()->gt($report->deadline_at);
        abort_if($late && blank($lateReason), 422, 'A reason is required when the report is late.');

        $report->fill([
            'summary' => $summary,
            'status' => $late ? 'submitted_late' : 'submitted',
            'submitted_at' => now(),
            'submitted_by' => $actor->id,
            'late_reason' => $late ? $lateReason : null,
        ])->save();

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $report->documents()->create([
                'label' => 'Visit report',
                'path' => $this->storage->storeUploadedFile($file, 'documents/visit-reports/'.$report->id),
                'original_name' => $file->getClientOriginalName(),
                'uploaded_by' => $actor->id,
            ]);
        }

        $this->event($report, $late ? 'submitted_late' : 'submitted', $late ? $lateReason : $summary, $actor->id);

        return $report->fresh(['documents', 'events']);
    }

    public function reopen(VisitReport $report, User $actor, string $reason): VisitReport
    {
        abort_unless($actor->user_type === UserType::ADMIN || $actor->hasRole('ADMIN'), 403);
        abort_if(trim($reason) === '', 422, 'A reason is required.');
        abort_unless(in_array($report->status, ['dead', 'overdue'], true), 422, 'Only an overdue or dead report can be reopened.');

        $report->fill([
            'status' => now()->gt($report->deadline_at) ? 'overdue' : 'open',
            'override_reason' => $reason,
            'override_by' => $actor->id,
            'override_at' => now(),
            'dead_at' => null,
        ])->save();
        $this->event($report, 'reopened', $reason, $actor->id);
        $this->notify($report, 'Visit report reopened', 'An admin reopened this report. The original deadline is unchanged. Reason: '.$reason);

        return $report->fresh('events');
    }

    private function event(VisitReport $report, string $name, ?string $reason, ?int $actorId): void
    {
        $report->events()->create([
            'event' => $name,
            'reason' => $reason,
            'actor_id' => $actorId,
            'deadline_at' => $report->deadline_at,
            'happened_at' => now(),
        ]);
    }

    private function notify(VisitReport $report, string $title, string $message): void
    {
        $report->loadMissing('visit.by');
        $report->visit?->by?->notify(new StaffNotice($title, $message, route('portal.visits')));
    }
}
