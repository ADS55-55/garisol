<?php

namespace App\Livewire\Crm;

use App\Models\Visit;
use App\Services\PipelineService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Pipeline')]
class PipelinePage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CRM';

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);
    }

    public function render(PipelineService $pipeline)
    {
        return view('livewire.crm.pipeline-page', [
            'columns' => $pipeline->columns(auth()->user()),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Pipeline',
        ]);
    }
}
