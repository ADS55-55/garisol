<?php

namespace App\Services;

use App\Enums\FollowUpType;
use App\Enums\UserType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\FollowUpAssignedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class VisitService
{
    public function __construct(private readonly StorageService $storage) {}

    public function log(User $by, array $data, array $attachments = []): Visit
    {
        return DB::transaction(function () use ($by, $data, $attachments) {
            $products = $data['products_discussed'] ?? [];
            if (is_string($products)) {
                $products = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $products) ?: [])));
            }

            $followUpType = $data['follow_up_type'] ?? null;
            if ($followUpType !== null && ! $followUpType instanceof FollowUpType) {
                $followUpType = FollowUpType::from($followUpType);
            }
            if ($followUpType === null && ! empty($data['next_action_date'])) {
                $followUpType = ! empty($data['customer_id'])
                    ? FollowUpType::BILLING
                    : FollowUpType::VISIT;
            }

            $visit = Visit::create([
                'by_id' => $by->id,
                'customer_id' => $data['customer_id'] ?? null,
                'lead_id' => $data['lead_id'] ?? null,
                'parent_visit_id' => $data['parent_visit_id'] ?? null,
                'visit_type' => $data['visit_type'] instanceof VisitType
                    ? $data['visit_type']
                    : VisitType::from($data['visit_type']),
                'visit_date' => $data['visit_date'] ?? now(),
                'customer_response' => $data['customer_response'],
                'outcome' => $data['outcome'] instanceof VisitOutcome
                    ? $data['outcome']
                    : VisitOutcome::from($data['outcome']),
                'products_discussed' => $products ?: null,
                'next_action' => $data['next_action'] ?? null,
                'next_action_date' => $data['next_action_date'] ?? null,
                'follow_up_owner_id' => $data['follow_up_owner_id'] ?? $by->id,
                'follow_up_type' => $followUpType,
            ]);

            foreach ($attachments as $file) {
                if ($file instanceof UploadedFile) {
                    $this->storage->attachMedia($visit, $file, 'attachments');
                }
            }

            app(VisitReportService::class)->open($visit);

            return $visit->fresh(['customer', 'lead', 'by', 'report']);
        });
    }

    public function assignFollowUp(Visit $visit, User $assignee, User $assignedBy, ?string $dueDate = null): Visit
    {
        $visit->update([
            'follow_up_owner_id' => $assignee->id,
            'assigned_by_id' => $assignedBy->id,
            'next_action_date' => $dueDate ?: ($visit->next_action_date?->toDateString() ?: now()->toDateString()),
        ]);

        $assignee->notify(new FollowUpAssignedNotification($visit->fresh(['customer', 'lead', 'assignedBy'])));

        return $visit->fresh(['followUpOwner', 'assignedBy', 'customer', 'lead']);
    }

    public function reassignOwner(Visit $visit, User $owner, User $by): Visit
    {
        return $this->assignFollowUp($visit, $owner, $by, $visit->next_action_date?->toDateString());
    }

    public function moveNextActionDate(Visit $visit, Carbon|string $date): Visit
    {
        $visit->update([
            'next_action_date' => Carbon::parse($date)->toDateString(),
        ]);

        return $visit->fresh();
    }

    /**
     * Feed visibility: ADMIN/SALES_HEAD see all; others see own by_id.
     */
    public function feedQuery(User $user)
    {
        $query = Visit::query()->with(['by', 'customer', 'lead', 'followUpOwner']);

        if (in_array($user->user_type, [UserType::ADMIN, UserType::SALES_HEAD], true)) {
            return $query;
        }

        return $query->where('by_id', $user->id);
    }

    /**
     * Follow-up board: assignees see their queue; heads see all with a next_action_date.
     */
    public function followUpQuery(User $user)
    {
        $query = Visit::query()
            ->with(['by', 'customer', 'lead', 'followUpOwner'])
            ->whereNotNull('next_action_date');

        if (in_array($user->user_type, [UserType::ADMIN, UserType::SALES_HEAD], true)) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('follow_up_owner_id', $user->id)
                ->orWhere(function ($inner) use ($user) {
                    $inner->whereNull('follow_up_owner_id')->where('by_id', $user->id);
                });
        });
    }

    /**
     * @return list<Customer|Lead>
     */
    public function searchableSubjects(User $user, string $term = '', int $limit = 20): array
    {
        $customers = Customer::query()
            ->ownedBy($user)
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $like)->orWhere('customer_code', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->all();

        $leads = Lead::query()
            ->ownedBy($user)
            ->whereIn('status', [\App\Enums\LeadStatus::OPEN, \App\Enums\LeadStatus::CONVERTING])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.$term.'%';
                $q->where(fn ($inner) => $inner->where('company_name', 'like', $like)->orWhere('contact_name', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->orderBy('company_name')
            ->limit($limit)
            ->get()
            ->all();

        return ['customers' => $customers, 'leads' => $leads];
    }
}
