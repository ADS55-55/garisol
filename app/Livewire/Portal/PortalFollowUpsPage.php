<?php

namespace App\Livewire\Portal;

use App\Enums\FollowUpType;
use App\Models\PaymentCommitment;
use App\Models\Sample;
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

        $leadIds = $rows->pluck('lead_id')->filter()->unique()->values();
        $customerIds = $rows->pluck('customer_id')->filter()->unique()->values();
        $sampleQuery = Sample::query()->where(function ($q) use ($leadIds, $customerIds) {
            if ($leadIds->isNotEmpty()) {
                $q->orWhereIn('lead_id', $leadIds);
            }
            if ($customerIds->isNotEmpty()) {
                $q->orWhereIn('customer_id', $customerIds);
            }
        });
        $pendingKeys = ['lead' => [], 'customer' => []];
        $givenKeys = ['lead' => [], 'customer' => []];
        if ($leadIds->isNotEmpty() || $customerIds->isNotEmpty()) {
            foreach ((clone $sampleQuery)->where('status', 'pending_approval')->get(['lead_id', 'customer_id']) as $sample) {
                if ($sample->lead_id) {
                    $pendingKeys['lead'][(int) $sample->lead_id] = true;
                }
                if ($sample->customer_id) {
                    $pendingKeys['customer'][(int) $sample->customer_id] = true;
                }
            }
            foreach ((clone $sampleQuery)->where('sample_given', true)->get(['lead_id', 'customer_id']) as $sample) {
                if ($sample->lead_id) {
                    $givenKeys['lead'][(int) $sample->lead_id] = true;
                }
                if ($sample->customer_id) {
                    $givenKeys['customer'][(int) $sample->customer_id] = true;
                }
            }
        }

        return view('livewire.portal.follow-ups-page', [
            'rows' => $rows,
            'today' => $today,
            'counts' => $counts,
            'commitments' => $this->type === '' || $this->type === 'BILLING'
                ? PaymentCommitment::query()->where('user_id', $user->id)->with('customer')->orderBy('follow_up_on')->limit(12)->get()
                : collect(),
            'pendingSampleKeys' => $pendingKeys,
            'givenSampleKeys' => $givenKeys,
            'typeOptions' => [
                ['value' => '', 'label' => 'All'],
                ['value' => FollowUpType::VISIT->value, 'label' => 'Visit'],
                ['value' => FollowUpType::BILLING->value, 'label' => 'Billing'],
                ['value' => FollowUpType::ONBOARDING->value, 'label' => 'Onboarding'],
            ],
        ])->layoutData(['title' => 'Follow-ups']);
    }
}
