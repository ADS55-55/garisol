<?php

namespace App\Livewire\Reports;

use App\Models\ReportSchedule;
use App\Services\AuditService;
use App\Services\Reports\ReportCatalog;
use App\Services\Reports\ReportDelivery;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Scheduled reports')]
class ScheduledPage extends Component
{
    public string $workspace = 'REPORTS';

    public bool $drawer = false;

    public ?int $editing = null;

    public string $reportKey = 'c1';

    public string $period = 'yesterday';

    public string $frequency = 'daily';

    public string $runTime = '19:00';

    public string $format = 'pdf';

    public bool $email = true;

    public bool $whatsapp = false;

    public string $extraEmails = '';

    public string $whatsappNumbers = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
    }

    public function open(?int $id = null): void
    {
        $this->editing = $id;
        if ($id) {
            $row = ReportSchedule::query()->findOrFail($id);
            $this->reportKey = $row->report_key;
            $this->period = $row->filters['period'] ?? 'yesterday';
            $this->frequency = $row->frequency;
            $this->runTime = $row->run_time;
            $this->format = $row->format;
            $this->email = in_array('email', $row->channels ?: [], true);
            $this->whatsapp = in_array('whatsapp', $row->channels ?: [], true);
            $this->extraEmails = (string) $row->extra_emails;
            $this->whatsappNumbers = (string) $row->whatsapp_numbers;
        }
        $this->drawer = true;
    }

    public function save(AuditService $audit): void
    {
        $payload = [
            'report_key' => $this->reportKey,
            'filters' => ['period' => $this->period],
            'frequency' => $this->frequency,
            'run_time' => $this->runTime,
            'format' => $this->format,
            'extra_emails' => $this->extraEmails,
            'whatsapp_numbers' => $this->whatsappNumbers,
            'channels' => array_values(array_filter([$this->email ? 'email' : null, $this->whatsapp ? 'whatsapp' : null])) ?: ['email'],
            'owner_id' => auth()->id(),
            'active' => true,
            'next_run_at' => ReportDelivery::nextRun($this->frequency, $this->runTime),
        ];
        if ($this->editing) {
            $row = ReportSchedule::query()->findOrFail($this->editing);
            $row->update($payload);
        } else {
            $payload['recipient_ids'] = [auth()->id()];
            $row = ReportSchedule::query()->create($payload);
        }
        $audit->log('schedule_saved', ReportSchedule::class, $row->id, null, ['report' => $row->report_key, 'frequency' => $row->frequency], module: 'REPORTS', entityLabel: $row->report_key);
        $this->drawer = false;
        $this->flash = 'Schedule saved.';
    }

    public function toggle(int $id, AuditService $audit): void
    {
        $row = ReportSchedule::query()->findOrFail($id);
        $row->update(['active' => ! $row->active]);
        $audit->log('schedule_toggled', ReportSchedule::class, $row->id, null, ['active' => $row->active], module: 'REPORTS', entityLabel: $row->report_key);
    }

    public function test(int $id, ReportDelivery $delivery): void
    {
        $run = $delivery->send(ReportSchedule::query()->findOrFail($id), true);
        $this->flash = 'Test sent. Email '.$run->email_status.'. WhatsApp '.$run->whatsapp_status.'.';
    }

    public function render()
    {
        return view('livewire.reports.scheduled-page', [
            'rows' => ReportSchedule::query()->with('runs')->latest()->get(),
            'reports' => collect(ReportCatalog::all())->reject(fn ($r) => $r['salary'] && ! auth()->user()->can('hr.salary.view')),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Scheduled reports']);
    }
}
