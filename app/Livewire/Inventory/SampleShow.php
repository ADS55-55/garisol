<?php

namespace App\Livewire\Inventory;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\Sample;
use App\Services\ApprovalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Sample')]
class SampleShow extends Component
{
    public string $workspace = 'INVENTORY';

    public Sample $sample;

    public string $approveNote = '';

    /** @var array<int, string> */
    public array $approveQtys = [];

    public string $flash = '';

    public function mount(Sample $sample): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        $this->sample = $sample->load([
            'product',
            'batch.location.warehouse',
            'customer',
            'lead',
            'packSize',
            'closedBy',
        ]);
        $this->fillQtys();
    }

    public function approve(ApprovalService $approvals): void
    {
        $lines = $this->pendingLines();
        abort_unless($lines->isNotEmpty(), 422, 'Nothing left to approve.');

        $this->validate([
            'approveQtys' => ['required', 'array'],
            'approveQtys.*' => ['required', 'numeric', 'gt:0'],
        ], [
            'approveQtys.*.required' => 'Enter the quantity to issue.',
            'approveQtys.*.gt' => 'Enter the quantity to issue.',
        ]);

        $actor = auth()->user();
        $note = $this->approveNote !== '' ? $this->approveNote : null;
        $issued = 0;
        $waiting = 0;

        foreach ($lines as $line) {
            $request = $this->approvalFor($line);
            $this->authorizeApprove($request);
            $qty = (float) ($this->approveQtys[$line->id] ?? $line->qty);
            $mods = ['qty' => $qty];

            if ($request->status === ApprovalStatus::PENDING_L1) {
                $request = $approvals->approveL1($request, $actor, $note, $mods);
                $request = $request->fresh();
                if ($request->status === ApprovalStatus::PENDING_L2 && $actor->can('approveL2', $request)) {
                    $approvals->approveL2($request, $actor, $note, $mods);
                }
            } elseif ($request->status === ApprovalStatus::PENDING_L2) {
                $approvals->approveL2($request, $actor, $note, $mods);
            }

            $fresh = $request->fresh();
            if ($fresh?->status === ApprovalStatus::APPROVED) {
                $issued++;
            } else {
                $waiting++;
            }
        }

        $this->flash = $issued
            ? ($issued === 1 ? $this->sample->sample_no.' approved and issued.' : $issued.' chemicals approved and issued.')
            : ($waiting ? 'Approved. Waiting on the next level.' : 'Nothing issued.');
        $this->reload();
    }

    public function reject(ApprovalService $approvals): void
    {
        $lines = $this->pendingLines();
        abort_unless($lines->isNotEmpty(), 422, 'Nothing left to reject.');

        $this->validate([
            'approveNote' => ['required', 'string', 'max:1000'],
        ], [
            'approveNote.required' => 'Say why you are rejecting this.',
        ]);

        foreach ($lines as $line) {
            $request = $this->approvalFor($line);
            $this->authorizeApprove($request);
            $approvals->reject($request, auth()->user(), $this->approveNote);
        }

        $this->flash = $lines->count() === 1
            ? $this->sample->sample_no.' was rejected. Stock was not issued.'
            : $lines->count().' chemicals were rejected. Stock was not issued.';
        $this->reload();
    }

    public function render()
    {
        $approval = ApprovalRequest::query()
            ->with(['requestedBy', 'l1By', 'l2By'])
            ->where('type', ApprovalType::SAMPLE_ISSUE)
            ->where('entity_type', $this->sample->getMorphClass())
            ->where('entity_id', $this->sample->id)
            ->latest('id')
            ->first();

        $lines = $this->sample->groupLines();
        $pending = $lines->where('status', 'pending_approval');

        return view('livewire.inventory.sample-show', [
            'approval' => $approval,
            'lines' => $lines,
            'cost' => $lines->sum(fn (Sample $line) => (float) $line->unit_cost * (float) $line->qty),
            'canDecide' => $pending->isNotEmpty() && $this->canDecide($pending->first()),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->sample->sample_no,
        ]);
    }

    private function fillQtys(): void
    {
        $this->approveQtys = $this->sample->groupLines()
            ->where('status', 'pending_approval')
            ->mapWithKeys(fn (Sample $line) => [
                $line->id => rtrim(rtrim(number_format((float) $line->qty, 3, '.', ''), '0'), '.'),
            ])
            ->all();
    }

    private function pendingLines()
    {
        return $this->sample->groupLines()->where('status', 'pending_approval');
    }

    private function approvalFor(Sample $sample): ?ApprovalRequest
    {
        return ApprovalRequest::query()
            ->where('type', ApprovalType::SAMPLE_ISSUE)
            ->where('entity_type', $sample->getMorphClass())
            ->where('entity_id', $sample->id)
            ->latest('id')
            ->first();
    }

    private function canDecide(Sample $sample): bool
    {
        $request = $this->approvalFor($sample);
        if (! $request) {
            return false;
        }
        $user = auth()->user();

        return $user->can('approve', $request) || $user->can('inventory.edit');
    }

    private function authorizeApprove(?ApprovalRequest $request): void
    {
        abort_unless($request, 422, 'No approval request for this sample.');
        if (auth()->user()->can('approve', $request)) {
            return;
        }
        abort_unless(auth()->user()->can('inventory.edit'), 403);
    }

    private function reload(): void
    {
        $this->sample = $this->sample->fresh([
            'product',
            'batch.location.warehouse',
            'customer',
            'lead',
            'packSize',
            'closedBy',
        ]);
        $this->approveNote = '';
        $this->fillQtys();
    }
}
