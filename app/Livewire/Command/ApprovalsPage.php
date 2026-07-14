<?php

namespace App\Livewire\Command;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Http\Requests\Command\ActOnApprovalRequest;
use App\Http\Requests\Command\RejectApprovalRequest;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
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

    #[Url]
    public string $typeFilter = 'ALL';

    public ?int $selectedId = null;

    public string $note = '';

    public array $modifications = [];

    public bool $showModify = false;

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ApprovalRequest::class);
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->selectedId = null;
        $this->resetPage();
    }

    public function setType(string $type): void
    {
        $this->typeFilter = $type;
        $this->selectedId = null;
        $this->resetPage();
    }

    public function select(int $id): void
    {
        $request = ApprovalRequest::findOrFail($id);
        $this->authorize('view', $request);
        $this->selectedId = $id;
        $this->note = '';
        $this->modifications = $request->payload ?? [];
        $this->showModify = false;
    }

    public function approve(ApprovalService $approvals): void
    {
        $request = $this->selectedRequest();
        $this->authorize('approve', $request);
        Validator::make(['note' => $this->note], (new ActOnApprovalRequest)->rules())->validate();

        if ($request->status === ApprovalStatus::PENDING_L1) {
            $approvals->approveL1($request, auth()->user(), $this->note ?: null);
        } else {
            $approvals->approveL2($request, auth()->user(), $this->note ?: null);
        }

        $this->flash = 'Approval recorded.';
        $this->selectedId = null;
    }

    public function approveWithModification(ApprovalService $approvals): void
    {
        $request = $this->selectedRequest();
        $this->authorize('approve', $request);
        Validator::make([
            'note' => $this->note,
            'modifications' => $this->modifications,
        ], (new ActOnApprovalRequest)->rules())->validate();

        $approvals->approveWithModification($request, auth()->user(), $this->modifications, $this->note ?: null);
        $this->flash = 'Approved with modifications.';
        $this->selectedId = null;
        $this->showModify = false;
    }

    public function reject(ApprovalService $approvals): void
    {
        $request = $this->selectedRequest();
        $this->authorize('approve', $request);
        Validator::make(['note' => $this->note], (new RejectApprovalRequest)->rules())->validate();
        $approvals->reject($request, auth()->user(), $this->note);
        $this->flash = 'Request rejected.';
        $this->selectedId = null;
    }

    public function sendBack(ApprovalService $approvals): void
    {
        $request = $this->selectedRequest();
        $this->authorize('approve', $request);
        Validator::make(['note' => $this->note], (new RejectApprovalRequest)->rules())->validate();
        $approvals->sendBack($request, auth()->user(), $this->note);
        $this->flash = 'Request sent back.';
        $this->selectedId = null;
    }

    public function render(ApprovalService $approvals)
    {
        $base = ApprovalRequest::query()->with(['requestedBy', 'l1By', 'l2By', 'entity']);

        $counts = collect(ApprovalType::cases())->mapWithKeys(function (ApprovalType $type) {
            return [
                $type->value => ApprovalRequest::query()
                    ->where('type', $type)
                    ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                    ->count(),
            ];
        })->all();
        $counts['ALL'] = array_sum($counts);

        if ($this->tab === 'history') {
            $query = (clone $base)->whereIn('status', [
                ApprovalStatus::APPROVED,
                ApprovalStatus::REJECTED,
                ApprovalStatus::SENT_BACK,
            ])->latest();
        } else {
            $query = (clone $base)->whereIn('status', [
                ApprovalStatus::PENDING_L1,
                ApprovalStatus::PENDING_L2,
            ])->oldest();
        }

        if ($this->typeFilter !== 'ALL') {
            $query->where('type', $this->typeFilter);
        }

        $items = $query->paginate(12);
        $selected = $this->selectedId
            ? ApprovalRequest::with(['requestedBy', 'l1By', 'l2By', 'entity'])->find($this->selectedId)
            : null;

        return view('livewire.command.approvals-page', [
            'items' => $items,
            'counts' => $counts,
            'types' => ApprovalType::cases(),
            'selected' => $selected,
            'escalated' => $selected ? $approvals->isEscalated($selected) : false,
            'canAct' => $selected && auth()->user()->can('approve', $selected),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Approvals',
        ]);
    }

    private function selectedRequest(): ApprovalRequest
    {
        abort_unless($this->selectedId, 404);

        return ApprovalRequest::findOrFail($this->selectedId);
    }
}
