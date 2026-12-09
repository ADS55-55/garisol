<?php

namespace App\Console\Commands;

use App\Services\GradeService;
use App\Services\Settings;
use Illuminate\Console\Command;

class RecalculateGradesCommand extends Command
{
    protected $signature = 'garrisol:recalculate-grades {--force : Run even when today is outside the schedule}';

    protected $description = 'Recalculate customer grades from billed sales and payment behaviour';

    public function handle(GradeService $grades, Settings $settings): int
    {
        if (! $this->option('force')) {
            $frequency = $settings->customers()['grade_recalc'];
            $month = (int) now()->month;
            if (now()->day !== 1) {
                $this->info('Grade recalculation runs on the 1st.');

                return self::SUCCESS;
            }
            if ($frequency === 'quarterly' && ! in_array($month, [1, 4, 7, 10], true)) {
                $this->info('Quarterly recalculation is not due this month.');

                return self::SUCCESS;
            }
        }

        $count = $grades->recalculate();
        $this->info("Updated {$count} customer grade(s).");

        return self::SUCCESS;
    }
}
