<?php

namespace App\Livewire\Inventory;

use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\Sample;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Sample')]
class SampleShow extends Component
{
    public string $workspace = 'INVENTORY';

    public Sample $sample;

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

        return view('livewire.inventory.sample-show', [
            'approval' => $approval,
            'lines' => $lines,
            'cost' => $lines->sum(fn (Sample $line) => (float) $line->unit_cost * (float) $line->qty),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->sample->sample_no,
        ]);
    }
}
