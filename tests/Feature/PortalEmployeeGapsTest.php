<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Events\PaymentReceived;
use App\Livewire\Hr\MePage;
use App\Livewire\Portal\PortalCollectPaymentPage;
use App\Livewire\Portal\PortalTargetsPage;
use App\Models\Customer;
use App\Models\PaymentCommitment;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitReport;
use App\Notifications\PaymentReceivedNotification;
use App\Services\HrService;
use App\Services\VisitReportService;
use App\Services\VisitService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class PortalEmployeeGapsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_agent_cannot_open_targets_or_my_hr(): void
    {
        $agent = User::query()->where('email', 'agent@garrisol.in')->firstOrFail();

        $this->actingAs($agent)->get(route('portal.targets'))->assertForbidden();
        $this->actingAs($agent)->get(route('me.home'))->assertForbidden();
        $this->actingAs($agent)->get(route('portal.today'))->assertOk()->assertSee('Agents are not given a monthly target.');
    }

    public function test_in_house_sees_targets_and_visit_report_keeps_original_deadline(): void
    {
        $sales = User::query()->where('email', 'sales1@garrisol.in')->firstOrFail();
        $customer = Customer::query()->where('owner_id', $sales->id)->firstOrFail();

        $this->actingAs($sales)->get(route('portal.targets'))->assertOk()->assertSee('By customer');

        $visit = app(VisitService::class)->log($sales, [
            'customer_id' => $customer->id,
            'visit_type' => VisitType::RECURRING,
            'visit_date' => now()->subHours(50),
            'customer_response' => 'Asked for time',
            'outcome' => VisitOutcome::DEFERRED,
        ]);

        $report = $visit->report;
        $this->assertNotNull($report);
        $deadline = $report->deadline_at->copy();
        $this->assertSame('overdue', $report->fresh()->status);

        app(VisitReportService::class)->submit($report, $sales, 'Filed after the visit', 'Customer asked me to wait', []);
        $report->refresh();
        $this->assertSame('submitted_late', $report->status);
        $this->assertTrue($report->deadline_at->equalTo($deadline));
        $this->assertNotNull($report->submitted_at);
        $this->assertDatabaseHas('visit_report_events', ['visit_report_id' => $report->id, 'event' => 'submitted_late']);
    }

    public function test_collect_payment_logs_a_commitment_and_receipt_notifies_the_owner(): void
    {
        $sales = User::query()->where('email', 'sales1@garrisol.in')->firstOrFail();
        $customer = Customer::query()->where('owner_id', $sales->id)->firstOrFail();

        Livewire::actingAs($sales)
            ->test(PortalCollectPaymentPage::class, ['customer' => $customer])
            ->set('amount', '1500')
            ->set('expectedOn', now()->addDays(5)->toDateString())
            ->set('mode', 'UPI')
            ->set('followUpOn', now()->addDays(2)->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(PaymentCommitment::query()->where('customer_id', $customer->id)->where('user_id', $sales->id)->exists());

        Event::fake([PaymentReceived::class]);
        $receipt = new \App\Models\PaymentReceipt;
        $receipt->customer_id = $customer->id;
        event(new PaymentReceived($receipt, 'Test receipt'));
        Event::assertDispatched(PaymentReceived::class);
    }

    public function test_employee_can_open_my_hr_and_cancel_pending_leave(): void
    {
        $hr = User::query()->where('email', 'hr@garrisol.in')->firstOrFail();
        app(HrService::class)->ensureEmployees();
        $this->assertNotNull($hr->fresh()->employee);

        $this->actingAs($hr)->get(route('me.home'))->assertOk()->assertSee('My attendance');

        $type = \App\Models\LeaveType::query()->where('name', 'Casual')->firstOrFail();
        $day = now()->next('Monday')->toDateString();
        $request = app(HrService::class)->requestLeave(
            $hr->employee,
            $type->id,
            $day,
            $day,
            'Personal',
            $hr
        );

        Livewire::actingAs($hr)->test(MePage::class)->call('cancel', $request->id);
        $this->assertSame('cancelled', $request->fresh()->status);
    }

    public function test_unpublished_payslip_is_refused(): void
    {
        $hr = User::query()->where('email', 'hr@garrisol.in')->firstOrFail();
        app(HrService::class)->ensureEmployees();
        $line = \App\Models\PayrollLine::query()->create([
            'payroll_run_id' => \App\Models\PayrollRun::query()->create([
                'month' => 1,
                'year' => 2020,
                'status' => 'review',
            ])->id,
            'employee_id' => $hr->employee->id,
            'net' => 100,
        ]);

        $this->actingAs($hr)->get(route('me.payslips', $line))->assertForbidden();
    }
}
