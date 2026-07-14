<?php

namespace App\Notifications;

use App\Models\Visit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowUpAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public Visit $visit) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $subject = $this->visit->customer?->name
            ?? $this->visit->lead?->company_name
            ?? 'a visit';

        $due = $this->visit->next_action_date?->format('d M Y') ?? 'unscheduled';
        $by = $this->visit->assignedBy?->name ?? 'Sales Head';

        return [
            'title' => 'Follow-up assigned',
            'message' => "{$by} assigned you a follow-up for {$subject} due {$due}.",
            'visit_id' => $this->visit->id,
            'due_date' => $this->visit->next_action_date?->toDateString(),
        ];
    }
}
