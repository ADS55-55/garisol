<?php

namespace App\Livewire\Control;

use App\Services\Settings;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('Settings')]
class SettingsPage extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public string $workspace = 'CONTROL';

    public array $company = [];

    public array $approval = [];

    public array $visits = [];

    public array $inventory = [];

    public array $customers = [];

    public array $notifications = [];

    public $logo = null;

    public string $flash = '';

    public function mount(Settings $settings): void
    {
        abort_unless(auth()->user()?->can('settings.view'), 403);
        $company = $settings->company();
        $this->company = [
            'legal_name' => $company['legal_name'] ?? '',
            'gstin' => $company['gstin'] ?? '',
            'state_code' => $company['state_code'] ?? '33',
            'address' => $company['address'] ?? '',
            'logo' => $company['logo'] ?? '',
        ];
        $approval = $settings->approval();
        $this->approval = [
            'levels' => $approval['levels'],
            'escalation_hours' => $approval['escalation_hours'],
            'notify_requester' => $approval['notify_requester'],
        ];
        $this->visits = $settings->salesVisits();
        $this->inventory = $settings->inventory();
        $this->customers = $settings->customers();
        $this->notifications = $settings->notifications();
        foreach ($this->events() as $event) {
            $this->notifications[$event] = array_merge([
                'in_app' => true, 'email' => false, 'whatsapp' => false, 'sms' => false,
            ], $this->notifications[$event] ?? []);
        }
    }

    public function save(Settings $settings): void
    {
        abort_unless(auth()->user()?->can('settings.edit'), 403);
        $this->validate([
            'company.legal_name' => ['required', 'string', 'max:190'],
            'company.gstin' => ['nullable', 'string', 'max:15'],
            'company.state_code' => ['required', 'string', 'max:2'],
            'company.address' => ['nullable', 'string'],
            'approval.levels' => ['required', 'integer', 'in:1,2'],
            'approval.escalation_hours' => ['required', 'integer', 'min:1'],
            'visits.deadline_hours' => ['required', 'integer', 'min:1'],
            'visits.reminder_hours' => ['required', 'integer', 'min:0'],
            'inventory.near_expiry_days' => ['required', 'integer', 'min:1'],
            'inventory.slow_moving_days' => ['required', 'integer', 'min:1'],
            'inventory.sample_no_trial_days' => ['required', 'integer', 'min:1'],
            'inventory.variance_approval_pct' => ['required', 'numeric', 'min:0'],
            'inventory.picking_rule' => ['required', 'in:FEFO,FIFO'],
            'customers.dormant_days' => ['required', 'integer', 'min:1'],
            'customers.ageing_buckets' => ['required', 'string', 'max:80'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($this->logo) {
            $this->company['logo'] = $this->logo->store('company', 'public');
        }

        $existingApproval = $settings->get('approval_chain', []);
        $existingApproval = is_array($existingApproval) ? $existingApproval : [];
        $levels = (int) $this->approval['levels'] === 1 ? 1 : 2;
        $settings->put('company_profile', array_merge($settings->company(), [
            'legal_name' => $this->company['legal_name'],
            'name' => $this->company['legal_name'],
            'gstin' => $this->company['gstin'],
            'state_code' => $this->company['state_code'],
            'address' => $this->company['address'],
            'logo' => $this->company['logo'] ?? '',
        ]));
        $settings->put('approval_chain', array_merge($existingApproval, [
            'levels' => $levels,
            'mode' => $levels === 1 ? '1STEP' : '2STEP',
            'escalation_hours' => (int) $this->approval['escalation_hours'],
            'notify_requester' => (bool) ($this->approval['notify_requester'] ?? false),
        ]));
        $settings->put('sales_visits', [
            'deadline_hours' => (int) $this->visits['deadline_hours'],
            'reminder_hours' => (int) $this->visits['reminder_hours'],
            'auto_mark_overdue' => (bool) ($this->visits['auto_mark_overdue'] ?? false),
        ]);
        $settings->put('inventory_rules', [
            'near_expiry_days' => (int) $this->inventory['near_expiry_days'],
            'slow_moving_days' => (int) $this->inventory['slow_moving_days'],
            'sample_no_trial_days' => (int) $this->inventory['sample_no_trial_days'],
            'variance_approval_pct' => (float) $this->inventory['variance_approval_pct'],
            'picking_rule' => $this->inventory['picking_rule'],
        ]);
        $settings->put('customer_rules', [
            'dormant_days' => (int) $this->customers['dormant_days'],
            'ageing_buckets' => $this->customers['ageing_buckets'],
            'grade_recalc' => ($this->customers['grade_recalc'] ?? 'monthly') === 'quarterly' ? 'quarterly' : 'monthly',
        ]);
        $settings->put('notification_channels', $this->notifications);
        $this->flash = 'Settings saved.';
    }

    public function render()
    {
        return view('livewire.control.settings-page', [
            'events' => $this->events(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Settings',
        ]);
    }

    /**
     * @return list<string>
     */
    private function events(): array
    {
        return [
            'Payment received',
            'Approval decision',
            'Follow-up assigned',
            'Visit report due / overdue',
            'Sample / trial milestone',
            'PDC bounced',
            'Leave decision',
        ];
    }
}
