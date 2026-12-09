<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reports\PeriodRange;
use App\Services\Reports\ReportCatalog;
use App\Services\Reports\ReportData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_lists_every_report_and_each_one_runs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertCount(49, ReportCatalog::all());

        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('reports.index'))->assertOk()->assertSee('Daily sales summary');
        [$from, $to] = PeriodRange::resolve('last_week');
        $this->assertNotSame($from, PeriodRange::resolve('this_week')[0]);

        $data = app(ReportData::class);
        foreach (ReportCatalog::all() as $report) {
            $built = $data->run($report['key'], ['from' => $from, 'to' => $to, 'salesperson' => '', 'customer' => '']);
            $this->assertArrayHasKey('rows', $built, $report['key']);
        }

        $this->get(route('reports.show', 'c2'))->assertOk()->assertSee('Outstanding position');
        $this->get(route('reports.export', ['key' => 'i1', 'format' => 'excel', 'period' => 'this_month']))->assertOk();
    }
}
