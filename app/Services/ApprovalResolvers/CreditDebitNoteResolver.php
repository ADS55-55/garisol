<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\CreditDebitNote;
use App\Services\NoteService;

class CreditDebitNoteResolver implements ApprovalResolver
{
    public function __construct(private readonly NoteService $notes) {}

    public function resolve(ApprovalRequest $request): void
    {
        $note = $request->entity;
        if (! $note instanceof CreditDebitNote) {
            $noteId = $request->payload['note_id'] ?? null;
            $note = $noteId ? CreditDebitNote::find($noteId) : null;
        }

        if (! $note) {
            return;
        }

        if ($request->status === ApprovalStatus::APPROVED) {
            $this->notes->activateApproved($note);

            return;
        }

        if (in_array($request->status, [ApprovalStatus::REJECTED, ApprovalStatus::SENT_BACK], true)) {
            $this->notes->reject($note);
        }
    }
}
