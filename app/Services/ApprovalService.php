<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ApprovalResolvedNotification;
use App\Services\ApprovalResolvers\ApprovalResolver;
use App\Services\ApprovalResolvers\CreditDebitNoteResolver;
use App\Services\ApprovalResolvers\ExitAckResolver;
use App\Services\ApprovalResolvers\CreditPeriodResolver;
use App\Services\ApprovalResolvers\LeaveResolver;
use App\Services\ApprovalResolvers\NewCustomerResolver;
use App\Services\ApprovalResolvers\NullApprovalResolver;
use App\Services\ApprovalResolvers\OrderApprovalResolver;
use App\Services\ApprovalResolvers\SpecialRateResolver;
use App\Services\ApprovalResolvers\PurchaseOrderResolver;
use App\Services\ApprovalResolvers\SampleIssueResolver;
use App\Services\ApprovalResolvers\StockAdjustmentResolver;
use App\Services\ApprovalResolvers\StockWriteoffResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ApprovalService
{
    public function create(
        ApprovalType $type,
        User $requestedBy,
        array $payload,
        ?array $contextSnapshot = null,
        ?Model $entity = null,
    ): ApprovalRequest {
        return DB::transaction(function () use ($type, $requestedBy, $payload, $contextSnapshot, $entity) {
            $chain = $this->approvalChain();

            $request = new ApprovalRequest([
                'type' => $type,
                'status' => ApprovalStatus::PENDING_L1,
                'requested_by_id' => $requestedBy->id,
                'payload' => $payload,
                'context_snapshot' => $contextSnapshot,
            ]);

            if ($entity) {
                $request->entity()->associate($entity);
            }

            $request->save();

            return $request->fresh(['requestedBy', 'entity']);
        });
    }

    public function approveL1(ApprovalRequest $request, User $actor, ?string $note = null, ?array $modifications = null): ApprovalRequest
    {
        return DB::transaction(function () use ($request, $actor, $note, $modifications) {
            $request = ApprovalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request, ApprovalStatus::PENDING_L1);

            $request->l1_by_id = $actor->id;
            $request->l1_at = now();
            $request->l1_note = $note;

            if ($modifications !== null) {
                $request->resolved_value = array_merge($request->resolved_value ?? [], $modifications);
            }

            if ($this->chainMode() === '1STEP') {
                $request->status = ApprovalStatus::APPROVED;
                $request->save();

                return $this->finalize($request);
            }

            $request->status = ApprovalStatus::PENDING_L2;
            $request->save();

            return $request->fresh(['requestedBy', 'entity', 'l1By']);
        });
    }

    public function approveL2(ApprovalRequest $request, User $actor, ?string $note = null, ?array $modifications = null): ApprovalRequest
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($request, $actor, $note, $modifications) {
            $request = ApprovalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($request, ApprovalStatus::PENDING_L2);

            $request->l2_by_id = $actor->id;
            $request->l2_at = now();
            $request->l2_note = $note;

            if ($modifications !== null) {
                $request->resolved_value = array_merge($request->resolved_value ?? [], $modifications);
            }

            $request->status = ApprovalStatus::APPROVED;
            $request->save();

            return $this->finalize($request);
        });
    }

    public function reject(ApprovalRequest $request, User $actor, string $note): ApprovalRequest
    {
        if (blank($note)) {
            throw new InvalidArgumentException('A rejection note is required.');
        }

        return DB::transaction(function () use ($request, $actor, $note) {
            $request = ApprovalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertActable($request);

            if ($request->status === ApprovalStatus::PENDING_L1) {
                $request->l1_by_id = $actor->id;
                $request->l1_at = now();
                $request->l1_note = $note;
            } else {
                $this->assertAdmin($actor);
                $request->l2_by_id = $actor->id;
                $request->l2_at = now();
                $request->l2_note = $note;
            }

            $request->status = ApprovalStatus::REJECTED;
            $request->save();

            return $this->finalize($request);
        });
    }

    public function sendBack(ApprovalRequest $request, User $actor, string $note): ApprovalRequest
    {
        if (blank($note)) {
            throw new InvalidArgumentException('A send-back note is required.');
        }

        return DB::transaction(function () use ($request, $actor, $note) {
            $request = ApprovalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $this->assertActable($request);

            if ($request->status === ApprovalStatus::PENDING_L1) {
                $request->l1_by_id = $actor->id;
                $request->l1_at = now();
                $request->l1_note = $note;
            } else {
                $this->assertAdmin($actor);
                $request->l2_by_id = $actor->id;
                $request->l2_at = now();
                $request->l2_note = $note;
            }

            $request->status = ApprovalStatus::SENT_BACK;
            $request->save();

            return $this->finalize($request);
        });
    }

    public function approveWithModification(ApprovalRequest $request, User $actor, array $changes, ?string $note = null): ApprovalRequest
    {
        if ($request->status === ApprovalStatus::PENDING_L1) {
            return $this->approveL1($request, $actor, $note, $changes);
        }

        if ($request->status === ApprovalStatus::PENDING_L2) {
            return $this->approveL2($request, $actor, $note, $changes);
        }

        throw new RuntimeException('This approval is not awaiting action.');
    }

    public function isEscalated(ApprovalRequest $request): bool
    {
        if (! in_array($request->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true)) {
            return false;
        }

        $hours = (int) ($this->approvalChain()['escalation_hours'] ?? config('garrisol.approval.escalation_hours', 24));

        return $request->created_at?->lte(now()->subHours($hours)) ?? false;
    }

    public function resolverFor(ApprovalType $type): ApprovalResolver
    {
        return match ($type) {
            ApprovalType::NEW_CUSTOMER => app(NewCustomerResolver::class),
            ApprovalType::SPECIAL_RATE => app(SpecialRateResolver::class),
            ApprovalType::CREDIT_PERIOD => app(CreditPeriodResolver::class),
            ApprovalType::STOCK_WRITEOFF => app(StockWriteoffResolver::class),
            ApprovalType::STOCK_ADJUSTMENT => app(StockAdjustmentResolver::class),
            ApprovalType::SAMPLE_ISSUE => app(SampleIssueResolver::class),
            ApprovalType::PURCHASE_ORDER => app(PurchaseOrderResolver::class),
            ApprovalType::PRICE_VARIANCE, ApprovalType::CREDIT_BREACH => app(OrderApprovalResolver::class),
            ApprovalType::CREDIT_NOTE, ApprovalType::DEBIT_NOTE => app(CreditDebitNoteResolver::class),
            ApprovalType::LEAVE => app(LeaveResolver::class),
            ApprovalType::EXIT_ACK => app(ExitAckResolver::class),
            default => app(NullApprovalResolver::class),
        };
    }

    private function finalize(ApprovalRequest $request): ApprovalRequest
    {
        $request->refresh();
        $this->resolverFor($request->type)->resolve($request);

        $requester = $request->requestedBy;
        if ($requester && $request->type !== ApprovalType::LEAVE && app(\App\Services\Settings::class)->approval()['notify_requester']) {
            $requester->notify(new ApprovalResolvedNotification($request));
        }

        return $request->fresh(['requestedBy', 'entity', 'l1By', 'l2By']);
    }

    private function approvalChain(): array
    {
        $setting = Setting::query()->where('key', 'approval_chain')->value('value');

        return is_array($setting) ? $setting : [
            'mode' => config('garrisol.approval.mode', '2STEP'),
            'escalation_hours' => config('garrisol.approval.escalation_hours', 24),
        ];
    }

    private function chainMode(): string
    {
        return strtoupper((string) ($this->approvalChain()['mode'] ?? '2STEP'));
    }

    private function assertPending(ApprovalRequest $request, ApprovalStatus $expected): void
    {
        if ($request->status !== $expected) {
            throw new RuntimeException("Approval must be {$expected->value}.");
        }
    }

    private function assertActable(ApprovalRequest $request): void
    {
        if (! in_array($request->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true)) {
            throw new RuntimeException('This approval is not awaiting action.');
        }
    }

    private function assertAdmin(User $actor): void
    {
        if ($actor->user_type !== UserType::ADMIN && ! $actor->hasRole('ADMIN')) {
            throw new RuntimeException('Only ADMIN can perform L2 approval actions.');
        }
    }
}
