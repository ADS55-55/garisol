<?php

namespace App\Http\Controllers;

use App\Enums\UserType;
use App\Models\Document;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\VisitReport;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnedDocumentController
{
    public function __invoke(Document $document): StreamedResponse
    {
        $user = auth()->user();
        $owner = $document->documentable;
        abort_unless($user && $owner, 403);

        if ($owner instanceof VisitReport) {
            $owner->loadMissing('visit');
            $allowed = $owner->visit
                && ((int) $owner->visit->by_id === (int) $user->id
                    || in_array($user->user_type, [UserType::ADMIN, UserType::SALES_HEAD], true));
            abort_unless($allowed, 403);
        } elseif ($owner instanceof LeaveRequest) {
            $employeeId = Employee::query()->where('user_id', $user->id)->value('id');
            abort_unless((int) $owner->employee_id === (int) $employeeId || $user->can('hr.view'), 403);
        } else {
            abort(404);
        }

        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name ?: $document->label);
    }
}
