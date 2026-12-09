<?php

namespace App\Livewire\Hr;

use App\Models\Holiday;
use App\Models\LeaveType;
use App\Services\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('HR Setup')]
class SetupPage extends Component
{
    public string $workspace = 'HR';

    public string $holidayDate = '';

    public string $holidayName = '';

    public string $shiftStart = '09:30';

    public string $shiftEnd = '18:30';

    public int $lateAfter = 10;

    public function mount(Settings $settings): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
        $rules = $settings->get('hr_rules', []);
        if (is_array($rules)) {
            $this->shiftStart = $rules['shift_start'] ?? $this->shiftStart;
            $this->shiftEnd = $rules['shift_end'] ?? $this->shiftEnd;
            $this->lateAfter = (int) ($rules['late_after'] ?? $this->lateAfter);
        }
    }

    public function saveRules(Settings $settings): void
    {
        $settings->put('hr_rules', [
            'shift_start' => $this->shiftStart,
            'shift_end' => $this->shiftEnd,
            'late_after' => $this->lateAfter,
            'week_off' => 'sunday',
        ]);
    }

    public function addHoliday(): void
    {
        $this->validate(['holidayDate' => 'required|date', 'holidayName' => 'required|string']);
        Holiday::query()->create(['holiday_date' => $this->holidayDate, 'name' => $this->holidayName]);
        $this->reset(['holidayDate', 'holidayName']);
    }

    public function render()
    {
        return view('livewire.hr.setup-page', [
            'types' => LeaveType::query()->orderBy('name')->get(),
            'holidays' => Holiday::query()->orderBy('holiday_date')->get(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'HR Setup']);
    }
}
