<?php

namespace App\Livewire\Reports;

use App\Models\Customer;
use App\Models\ReportSchedule;
use App\Models\User;
use App\Services\AuditService;
use App\Services\Reports\PeriodRange;
use App\Services\Reports\ReportCatalog;
use App\Services\Reports\ReportData;
use App\Services\Reports\ReportDelivery;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Report')]
class ViewerPage extends Component
{
    public string $workspace = 'REPORTS';

    public string $key;

    #[Url]
    public string $period = 'this_month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $salesperson = '';

    #[Url]
    public string $customer = '';

    public int $page = 1;

    public bool $drawer = false;

    public string $frequency = 'daily';

    public string $runTime = '19:00';

    public string $format = 'pdf';

    public bool $email = true;

    public bool $whatsapp = false;

    public string $extraEmails = '';

    public string $whatsappNumbers = '';

    public string $flash = '';

    public function mount(string $key): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        abort_unless(ReportCatalog::find($key), 404);
        abort_if(ReportCatalog::find($key)['salary'] && ! auth()->user()->can('hr.salary.view'), 403);
        $this->key = $key;
        if (request()->filled('period')) {
            $this->period = (string) request('period');
        }
    }

    public function run(): void
    {
        $this->page = 1;
    }

    public function saveSchedule(ReportDelivery $delivery, AuditService $audit): void
    {
        $channels = array_values(array_filter([
            $this->email ? 'email' : null,
            $this->whatsapp ? 'whatsapp' : null,
        ]));
        $schedule = ReportSchedule::query()->create([
            'report_key' => $this->key,
            'filters' => ['period' => $this->period, 'from' => $this->from, 'to' => $this->to, 'salesperson' => $this->salesperson, 'customer' => $this->customer],
            'frequency' => $this->frequency,
            'run_time' => $this->runTime,
            'format' => $this->format,
            'recipient_ids' => [auth()->id()],
            'extra_emails' => $this->extraEmails,
            'whatsapp_numbers' => $this->whatsappNumbers,
            'channels' => $channels ?: ['email'],
            'owner_id' => auth()->id(),
            'active' => true,
            'next_run_at' => ReportDelivery::nextRun($this->frequency, $this->runTime),
        ]);
        $audit->log('schedule_created', ReportSchedule::class, $schedule->id, null, $schedule->only(['report_key', 'frequency', 'run_time']), module: 'REPORTS', entityLabel: $this->key);
        $this->drawer = false;
        $this->flash = 'Schedule saved. It will use these filters again at the next run.';
    }

    public function render(ReportData $data)
    {
        $report = ReportCatalog::find($this->key);
        [$from, $to, $label] = PeriodRange::resolve($this->period, $this->from ?: null, $this->to ?: null);
        $built = $data->run($this->key, [
            'from' => $from,
            'to' => $to,
            'salesperson' => $this->salesperson,
            'customer' => $this->customer,
        ]);
        $slice = array_slice($built['rows'], ($this->page - 1) * 100, 100);
        $group = ReportCatalog::groups()[$report['group']];
        $schedule = ReportSchedule::query()->where('report_key', $this->key)->where('active', true)->first();

        return view('livewire.reports.viewer-page', [
            'report' => $report,
            'group' => $group,
            'rows' => $slice,
            'totals' => $built['totals'],
            'totalRows' => count($built['rows']),
            'periodLabel' => $label,
            'schedule' => $schedule,
            'people' => User::query()->orderBy('name')->limit(80)->get(),
            'customers' => in_array('customer', $report['filters'], true) ? Customer::query()->orderBy('name')->limit(200)->get() : collect(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => $report['title']]);
    }
}
