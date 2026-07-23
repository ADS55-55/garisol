<?php

namespace App\Livewire\Command;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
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

    #[Url]
    public string $typeFilter = 'ALL';

    public string $flash = '';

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

    public function render()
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

        return view('livewire.command.approvals-page', [
            'items' => $query->paginate(12),
            'counts' => $counts,
            'types' => ApprovalType::cases(),
            'approvals' => app(ApprovalService::class),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Approvals',
        ]);
    }
}
