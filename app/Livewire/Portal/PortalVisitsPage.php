<?php

namespace App\Livewire\Portal;

use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Visits')]
class PortalVisitsPage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
    }

    #[On('visit-logged')]
    public function onVisitLogged(): void
    {
        $this->flash = 'Visit logged.';
        $this->resetPage();
    }

    public function render(VisitService $visits)
    {
        $user = auth()->user();

        $pinned = $visits->followUpQuery($user)
            ->where('follow_up_owner_id', $user->id)
            ->orderByRaw('CASE WHEN next_action_date < ? THEN 0 ELSE 1 END', [now()->toDateString()])
            ->orderBy('next_action_date')
            ->limit(20)
            ->get();

        foreach ($pinned as $visit) {
            $this->authorize('view', $visit);
        }

        $feed = $visits->feedQuery($user)
            ->latest('visit_date')
            ->paginate(15);

        foreach ($feed as $visit) {
            $this->authorize('view', $visit);
        }

        return view('livewire.portal.visits-page', [
            'pinned' => $pinned,
            'feed' => $feed,
        ])->layoutData(['title' => 'Visits']);
    }
}
