<?php

namespace App\Notifications;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ApprovalResolvedNotification extends Notification
{
    use Queueable;

    public function __construct(public ApprovalRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $status = $this->request->status;
        $type = $this->request->type->value;
        $note = $this->request->l2_note ?: $this->request->l1_note;

        $title = match ($status) {
            ApprovalStatus::APPROVED => "{$type} approved",
            ApprovalStatus::REJECTED => "{$type} rejected",
            ApprovalStatus::SENT_BACK => "{$type} sent back",
            default => "{$type} updated",
        };

        $message = match ($status) {
            ApprovalStatus::APPROVED => "Your {$type} request #{$this->request->id} was approved.",
            ApprovalStatus::REJECTED => "Your {$type} request #{$this->request->id} was rejected".($note ? ": {$note}" : '.'),
            ApprovalStatus::SENT_BACK => "Your {$type} request #{$this->request->id} was sent back".($note ? ": {$note}" : '.'),
            default => "Your {$type} request #{$this->request->id} was updated.",
        };

        $leadId = $this->request->payload['lead_id']
            ?? ($this->request->entity_type === \App\Models\Lead::class ? $this->request->entity_id : null);

        $payload = [
            'title' => $title,
            'message' => $message,
            'approval_id' => $this->request->id,
            'type' => $type,
            'status' => $status->value,
        ];

        if ($leadId && in_array($status, [ApprovalStatus::REJECTED, ApprovalStatus::SENT_BACK], true)) {
            $payload['lead_id'] = (int) $leadId;
            $payload['url'] = route('portal.onboarding', $leadId);
        }
        if ($status === ApprovalStatus::APPROVED && $this->request->type->value === 'NEW_CUSTOMER' && $this->request->entity_id) {
            $payload['url'] = route('portal.customers.show', $this->request->entity_id);
        }

        return $payload;
    }
}
