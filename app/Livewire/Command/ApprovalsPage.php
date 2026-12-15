<?php

namespace App\Livewire\Command;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Services\ApprovalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Approvals')]
class ApprovalsPage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $workspace = 'COMMAND';

    #[Url]
    public string $tab = 'queue';

    /** Set from CRM → My Approvals (L1). 1 shows only the level-1 queue. */
    #[Url]
    public string $level = '';

    #[Url]
    public string $typeFilter = 'ALL';

    #[Url]
    public string $requester = '';

    #[Url]
    public string $customer = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public string $flash = '';

    public ?int $rejectId = null;

    public string $rejectReason = '';

    public ?int $reviewId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ApprovalRequest::class);

        if (session()->has('approvals_flash')) {
            $this->flash = (string) session('approvals_flash');
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function setType(string $type): void
    {
        $this->typeFilter = $type;
        $this->resetPage();
    }

    public function quickApprove(int $id, ApprovalService $approvals): void
    {
        $request = ApprovalRequest::query()->findOrFail($id);
        $this->authorize('approve', $request);

        if ($request->status === ApprovalStatus::PENDING_L1) {
            $approvals->approveL1($request, auth()->user());
        } elseif ($request->status === ApprovalStatus::PENDING_L2) {
            $approvals->approveL2($request, auth()->user());
        }

        $this->flash = $request->fresh()->status === ApprovalStatus::APPROVED
            ? 'Approved and applied.'
            : 'Approved. It is now waiting on the next level.';
        $this->reviewId = null;
    }

    public function openReview(int $id): void
    {
        $request = ApprovalRequest::query()->findOrFail($id);
        $this->authorize('view', $request);
        $this->reviewId = $request->id;
    }

    public function confirmReject(ApprovalService $approvals): void
    {
        $this->validate(['rejectReason' => ['required', 'string', 'max:1000']]);
        $request = ApprovalRequest::query()->findOrFail($this->rejectId);
        $this->authorize('approve', $request);
        $approvals->reject($request, auth()->user(), $this->rejectReason);
        $this->rejectId = null;
        $this->rejectReason = '';
        $this->flash = 'Request rejected.';
    }

    public function render()
    {
        $base = ApprovalRequest::query()->with(['requestedBy', 'l1By', 'l2By', 'entity']);
        $statuses = match ($this->tab) {
            'approved', 'history' => [ApprovalStatus::APPROVED],
            'rejected' => [ApprovalStatus::REJECTED],
            'sent_back' => [ApprovalStatus::SENT_BACK],
            default => [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2],
        };

        $scoped = ApprovalRequest::query()->whereIn('status', $statuses);
        if ($this->level === '1' && $statuses === [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2]) {
            $scoped->where('status', ApprovalStatus::PENDING_L1);
        }

        $counts = collect(ApprovalType::cases())->mapWithKeys(function (ApprovalType $type) use ($scoped) {
            return [$type->value => (clone $scoped)->where('type', $type)->count()];
        })->all();
        $counts['SALES'] = ($counts[ApprovalType::PRICE_VARIANCE->value] ?? 0) + ($counts[ApprovalType::CREDIT_BREACH->value] ?? 0);
        $counts['ALL'] = array_sum($counts) - $counts['SALES'];

        $tabCounts = [
            'pending' => ApprovalRequest::query()->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])->count(),
            'approved' => ApprovalRequest::query()->where('status', ApprovalStatus::APPROVED)->count(),
            'rejected' => ApprovalRequest::query()->where('status', ApprovalStatus::REJECTED)->count(),
            'sent_back' => ApprovalRequest::query()->where('status', ApprovalStatus::SENT_BACK)->count(),
        ];

        $query = (clone $base)->whereIn('status', $statuses);
        if ($this->level === '1' && in_array(ApprovalStatus::PENDING_L1, $statuses, true)) {
            $query->where('status', ApprovalStatus::PENDING_L1);
        }
        if ($this->typeFilter === 'SALES') {
            $query->whereIn('type', [ApprovalType::PRICE_VARIANCE, ApprovalType::CREDIT_BREACH]);
        } elseif ($this->typeFilter !== 'ALL') {
            $query->where('type', $this->typeFilter);
        }
        if ($this->requester !== '') {
            $query->whereHas('requestedBy', fn ($q) => $q->where('name', 'like', '%'.$this->requester.'%'));
        }
        if ($this->customer !== '') {
            $like = '%'.$this->customer.'%';
            $ids = Customer::query()
                ->where('name', 'like', $like)
                ->orWhere('customer_code', 'like', $like)
                ->pluck('id');
            $query->where(function ($q) use ($like, $ids) {
                $q->where('payload->name', 'like', $like);
                if ($ids->isNotEmpty()) {
                    $q->orWhere(fn ($inner) => $inner->where('entity_type', Customer::class)->whereIn('entity_id', $ids));
                }
            });
        }
        if ($this->from !== '') {
            $query->whereDate('created_at', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('created_at', '<=', $this->to);
        }
        $query->when(in_array(ApprovalStatus::PENDING_L1, $statuses, true), fn ($q) => $q->oldest(), fn ($q) => $q->latest());

        return view('livewire.command.approvals-page', [
            'items' => $query->paginate(12),
            'counts' => $counts,
            'tabCounts' => $tabCounts,
            'types' => collect(ApprovalType::cases())
                ->reject(fn (ApprovalType $type) => in_array($type, [ApprovalType::PRICE_VARIANCE, ApprovalType::CREDIT_BREACH], true))
                ->values(),
            'approvals' => app(ApprovalService::class),
            'activeTab' => in_array($this->tab, ['approved', 'history'], true) ? 'approved' : (in_array($this->tab, ['rejected', 'sent_back'], true) ? $this->tab : 'pending'),
            'review' => $this->reviewId
                ? ApprovalRequest::query()->with('requestedBy')->find($this->reviewId)
                : null,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Approvals',
        ]);
    }
}
