<?php

namespace App\Livewire\Reports;

use App\Models\ReportSchedule;
use App\Services\Reports\ReportCatalog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Reports')]
class LibraryPage extends Component
{
    public string $workspace = 'REPORTS';

    #[Url]
    public string $q = '';

    public ?string $group = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        $this->group = match (request()->route()?->getName()) {
            'reports.sales' => 'sales',
            'reports.collections' => 'collections',
            'reports.inventory' => 'inventory',
            'reports.invoicing' => 'ops',
            'reports.hr' => 'hr',
            'reports.management' => 'management',
            default => null,
        };
    }

    public function render()
    {
        $canSalary = auth()->user()->can('hr.salary.view');
        $reports = collect(ReportCatalog::all())
            ->when(! $canSalary, fn ($rows) => $rows->reject(fn ($r) => $r['salary']))
            ->when($this->group, fn ($rows) => $rows->where('group', $this->group))
            ->when($this->q !== '', function ($rows) {
                $q = mb_strtolower($this->q);

                return $rows->filter(fn ($r) => str_contains(mb_strtolower($r['title'].' '.$r['question']), $q));
            })
            ->values();
        $scheduled = ReportSchedule::query()->where('active', true)->pluck('report_key')->all();
        $groups = ReportCatalog::groups();
        $title = $this->group ? ($groups[$this->group]['label'].' reports') : 'Reports';

        return view('livewire.reports.library-page', [
            'reports' => $reports,
            'groups' => $groups,
            'scheduled' => $scheduled,
            'grouped' => $this->group ? null : $reports->groupBy('group'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => $title]);
    }
}
