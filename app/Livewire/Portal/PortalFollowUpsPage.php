<?php

namespace App\Livewire\Portal;

use App\Enums\FollowUpType;
use App\Models\PaymentCommitment;
use App\Models\Visit;
use App\Services\VisitService;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Follow-ups')]
class PortalFollowUpsPage extends Component
{
    use AuthorizesRequests;

    #[Url(as: 'type', except: '')]
    public string $type = '';

    public function mount(): void
    {
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('viewAny', Visit::class);

        if ($this->type !== '' && FollowUpType::tryFrom($this->type) === null) {
            $this->type = '';
        }
    }

    public function render(VisitService $visits)
    {
        $user = auth()->user();
        $today = Carbon::today();

        $counts = [
            '' => $visits->followUpQuery($user)->count(),
            FollowUpType::VISIT->value => $visits->followUpQuery($user)->where('follow_up_type', FollowUpType::VISIT)->count(),
            FollowUpType::BILLING->value => $visits->followUpQuery($user)->where('follow_up_type', FollowUpType::BILLING)->count(),
            FollowUpType::ONBOARDING->value => $visits->followUpQuery($user)->where('follow_up_type', FollowUpType::ONBOARDING)->count(),
        ];

        $query = $visits->followUpQuery($user)->orderBy('next_action_date');
        if ($this->type !== '') {
            $query->where('follow_up_type', $this->type);
        }

        $rows = $query->get();
        foreach ($rows as $visit) {
            $this->authorize('view', $visit);
        }

        return view('livewire.portal.follow-ups-page', [
            'rows' => $rows,
            'today' => $today,
            'counts' => $counts,
            'commitments' => $this->type === '' || $this->type === 'BILLING'
                ? PaymentCommitment::query()->where('user_id', $user->id)->with('customer')->orderBy('follow_up_on')->limit(12)->get()
                : collect(),
            'typeOptions' => [
                ['value' => '', 'label' => 'All'],
                ['value' => FollowUpType::VISIT->value, 'label' => 'Visit'],
                ['value' => FollowUpType::BILLING->value, 'label' => 'Billing'],
                ['value' => FollowUpType::ONBOARDING->value, 'label' => 'Onboarding'],
            ],
        ])->layoutData(['title' => 'Follow-ups']);
    }
}
