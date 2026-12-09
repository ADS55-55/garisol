<?php

namespace App\Services\Reports;

use App\Models\ReportRun;
use App\Models\ReportSchedule;
use App\Models\User;
use App\Notifications\ReportNotice;
use App\Services\AuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ReportDelivery
{
    public function __construct(
        private readonly ReportData $data,
        private readonly AuditService $audit,
    ) {}

    public static function nextRun(string $frequency, string $time, ?int $weekday = null, ?int $monthDay = null): Carbon
    {
        [$hour, $minute] = array_pad(explode(':', $time), 2, '0');
        $next = now()->setTime((int) $hour, (int) $minute, 0);

        if ($frequency === 'weekly') {
            $wanted = $weekday ?: Carbon::MONDAY;
            while ((int) $next->dayOfWeekIso !== $wanted) {
                $next->addDay();
            }
        }

        if ($frequency === 'monthly') {
            $day = min($monthDay ?: 1, $next->daysInMonth);
            $next->day($day);
            if ($next->lte(now())) {
                $next->addMonthNoOverflow()->day(min($day, $next->daysInMonth));
            }
        }

        if ($next->lte(now())) {
            $next = $frequency === 'weekly' ? $next->addWeek() : $next->addDay();
        }

        return $next;
    }

    public function send(ReportSchedule $schedule, bool $test = false): ReportRun
    {
        $filters = $schedule->filters ?: ['period' => 'yesterday'];
        $preset = $filters['period'] ?? 'yesterday';
        [$from, $to] = PeriodRange::resolve($preset, $filters['from'] ?? null, $filters['to'] ?? null);
        $built = $this->data->run($schedule->report_key, [
            'from' => $from,
            'to' => $to,
            'salesperson' => $filters['salesperson'] ?? '',
            'customer' => $filters['customer'] ?? '',
        ]);
        $report = ReportCatalog::find($schedule->report_key);
        $path = $this->storeCsv($schedule->report_key, $report['columns'] ?? [], $built['rows']);
        $channels = $schedule->channels ?: ['email'];
        $emailStatus = in_array('email', $channels, true) ? 'sent' : 'skipped';
        $whatsappStatus = in_array('whatsapp', $channels, true) ? 'failed' : 'skipped';
        $error = $whatsappStatus === 'failed' ? 'WhatsApp template is not approved.' : null;

        if ($emailStatus === 'sent') {
            try {
                $this->email($schedule, $report['title'] ?? $schedule->report_key, $path, $built['rows']);
            } catch (\Throwable $e) {
                $emailStatus = 'failed';
                $error = trim(($error ? $error.' ' : '').$e->getMessage());
            }
        }

        $run = ReportRun::query()->create([
            'report_schedule_id' => $schedule->id,
            'report_key' => $schedule->report_key,
            'ran_at' => now(),
            'email_status' => $emailStatus,
            'whatsapp_status' => $whatsappStatus,
            'error' => $error,
            'row_count' => count($built['rows']),
            'file_path' => $path,
        ]);

        if (! $test) {
            $schedule->update(['next_run_at' => self::nextRun($schedule->frequency, $schedule->run_time, $schedule->weekday, $schedule->month_day)]);
        }

        if ($emailStatus === 'failed' || $whatsappStatus === 'failed') {
            $schedule->owner?->notify(new ReportNotice(
                'Report send needs attention',
                ($report['title'] ?? 'Report').': '.($error ?: 'A channel failed.'),
                route('reports.scheduled')
            ));
        }

        $this->audit->log('report_sent', ReportSchedule::class, $schedule->id, null, [
            'report' => $schedule->report_key,
            'email' => $emailStatus,
            'whatsapp' => $whatsappStatus,
            'rows' => count($built['rows']),
            'test' => $test,
        ], module: 'REPORTS', entityLabel: $report['title'] ?? $schedule->report_key);

        return $run;
    }

    public function dispatchDue(): void
    {
        ReportSchedule::query()->where('active', true)->where('next_run_at', '<=', now())->orderBy('id')->get()
            ->each(fn (ReportSchedule $schedule) => $this->send($schedule));
    }

    /**
     * @param  list<array{key:string,label:string,type:string}>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    public function storeCsv(string $key, array $columns, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_column($columns, 'label'));
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $column) {
                $line[] = $row[$column['key']] ?? '';
            }
            fputcsv($handle, $line);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        $path = 'reports/'.$key.'-'.now()->format('Ymd-His').'.csv';
        Storage::disk('local')->put($path, $csv);

        return $path;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function email(ReportSchedule $schedule, string $title, string $path, array $rows): void
    {
        $addresses = User::query()->whereIn('id', $schedule->recipient_ids ?: [])->pluck('email')->filter()->all();
        foreach (preg_split('/[,;\s]+/', (string) $schedule->extra_emails) ?: [] as $extra) {
            if (filter_var($extra, FILTER_VALIDATE_EMAIL)) {
                $addresses[] = $extra;
            }
        }
        $addresses = array_values(array_unique($addresses));
        if ($addresses === []) {
            return;
        }
        $file = Storage::disk('local')->path($path);
        $summary = count($rows).' rows · '.$title;
        Mail::raw($summary, function ($message) use ($addresses, $title, $file) {
            $message->to($addresses)->subject($title)->attach($file);
        });
    }
}
