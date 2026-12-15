<?php

namespace Tests\Feature;

use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\UserType;
use App\Livewire\Crm\CustomerGradeAction;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\PaymentReceipt;
use App\Services\GradeService;
use App\Services\OrderService;
use Database\Seeders\ControlWorkspaceSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class CustomerGradingTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_grade_a_price_within_allowance_is_auto_approved_and_audited(): void
    {
        $this->seedFoundation();
        $this->seed(ControlWorkspaceSeeder::class);
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales-grade-a@test.in');
        $customer = $this->makeCustomer($owner);
        $customer->update(['grade_id' => $this->grade('A')->id]);
        $product = $this->makeProduct(standard: 100, floor: 100);
        $product->update(['gst_rate_pct' => 0]);

        $order = app(OrderService::class)->place([
            'customer_id' => $customer->id,
            'lines' => [[
                'product_id' => $product->id,
                'qty' => 1,
                'rate' => 99,
                'uom' => 'KG',
            ]],
        ], $owner);

        $this->assertSame(SalesOrderStatus::APPROVED, $order->status);
        $this->assertSame('Auto-approved (Grade A rule)', $order->auto_approval_note);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.auto_approved',
            'entity_id' => $order->id,
            'entity_label' => $order->so_number,
        ]);
    }

    public function test_grade_c_price_below_floor_goes_to_sales_head_approval(): void
    {
        $this->seedFoundation();
        $this->seed(ControlWorkspaceSeeder::class);
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales-grade-c@test.in');
        $customer = $this->makeCustomer($owner);
        $customer->update(['grade_id' => $this->grade('C')->id]);
        $product = $this->makeProduct(standard: 100, floor: 100);
        $product->update(['gst_rate_pct' => 0]);

        $order = app(OrderService::class)->place([
            'customer_id' => $customer->id,
            'lines' => [[
                'product_id' => $product->id,
                'qty' => 1,
                'rate' => 99,
                'uom' => 'KG',
            ]],
        ], $owner);

        $this->assertSame(SalesOrderStatus::PENDING_APPROVAL, $order->status);
        $approval = $order->approvalRequests()->first();
        $this->assertSame('PRICE_VARIANCE', $approval->type->value);
        $this->assertSame('PENDING_L1', $approval->status->value);
    }

    public function test_grade_a_credit_allowance_auto_approves_five_percent_and_holds_fifteen(): void
    {
        $this->seedFoundation();
        $this->seed(ControlWorkspaceSeeder::class);
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales-credit@test.in');
        $withinCustomer = $this->makeCustomer($owner, 10000);
        $overCustomer = $this->makeCustomer($owner, 10000);
        $withinCustomer->update(['grade_id' => $this->grade('A')->id]);
        $overCustomer->update(['grade_id' => $this->grade('A')->id]);
        $withinProduct = $this->makeProduct(standard: 10500, floor: 10500);
        $overProduct = $this->makeProduct(standard: 11500, floor: 11500);
        $withinProduct->update(['gst_rate_pct' => 0]);
        $overProduct->update(['gst_rate_pct' => 0]);

        $within = app(OrderService::class)->place([
            'customer_id' => $withinCustomer->id,
            'lines' => [[
                'product_id' => $withinProduct->id,
                'qty' => 1,
                'rate' => 10500,
                'uom' => 'KG',
            ]],
        ], $owner);

        $this->assertSame(SalesOrderStatus::APPROVED, $within->status);
        $this->assertSame('Auto-approved (Grade A rule)', $within->auto_approval_note);

        $over = app(OrderService::class)->place([
            'customer_id' => $overCustomer->id,
            'lines' => [[
                'product_id' => $overProduct->id,
                'qty' => 1,
                'rate' => 11500,
                'uom' => 'KG',
            ]],
        ], $owner);

        $this->assertSame(SalesOrderStatus::PENDING_APPROVAL, $over->status);
        $this->assertTrue($over->approvalRequests()->where('type', 'CREDIT_BREACH')->exists());
    }

    public function test_two_bounced_cheques_cannot_be_grade_a(): void
    {
        $this->seedFoundation();
        $this->seed(ControlWorkspaceSeeder::class);
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales-bounce@test.in');
        $accounts = $this->makeUser(UserType::ACCOUNTS, 'acc-bounce@test.in');
        $customer = $this->makeCustomer($owner);
        $clean = $this->makeCustomer($owner);
        $product = $this->makeProduct();

        foreach ([$customer, $clean] as $row) {
            $order = $this->makeApprovedOrder($owner, $row, $product, 1, 2500000);
            $this->coverOrderWithInvoice($order, 2500000);
        }

        foreach ([1, 2] as $n) {
            PaymentReceipt::query()->create([
                'receipt_number' => 'RCPT-BN-'.$n,
                'customer_id' => $customer->id,
                'receipt_date' => now()->subMonths(2)->toDateString(),
                'amount' => 1000,
                'mode' => PaymentMode::CHEQUE,
                'status' => PaymentReceiptStatus::BOUNCED,
                'recorded_by_id' => $accounts->id,
            ]);
        }

        app(GradeService::class)->recalculate();

        $this->assertNotSame('A', $customer->fresh()->grade?->code);
        $this->assertSame('A', $clean->fresh()->grade?->code);
        $this->assertSame(2, app(GradeService::class)->metrics($customer->fresh())['bounces']);
    }

    public function test_locked_grade_is_kept_and_unlocked_grade_moves(): void
    {
        $this->seedFoundation();
        $this->seed(ControlWorkspaceSeeder::class);
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales-lock@test.in');
        $locked = $this->makeCustomer($owner);
        $open = $this->makeCustomer($owner);
        $product = $this->makeProduct();
        $c = $this->grade('C');

        foreach ([$locked, $open] as $row) {
            $order = $this->makeApprovedOrder($owner, $row, $product, 1, 2500000);
            $this->coverOrderWithInvoice($order, 2500000);
            $row->update(['grade_id' => $c->id]);
        }
        $locked->update(['grade_locked' => true]);

        app(GradeService::class)->recalculate();

        $this->assertSame('C', $locked->fresh()->grade?->code);
        $this->assertTrue($locked->fresh()->grade_locked);
        $this->assertSame('A', $open->fresh()->grade?->code);
    }

    public function test_grading_modal_change_is_audited_with_reason(): void
    {
        $this->seedFoundation();
        $this->seed(ControlWorkspaceSeeder::class);
        $head = $this->makeUser(UserType::SALES_HEAD, 'head-grade@test.in');
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales-modal@test.in');
        $customer = $this->makeCustomer($owner);
        $customer->update(['grade_id' => $this->grade('C')->id]);

        Livewire::actingAs($owner)
            ->test(CustomerGradeAction::class, ['customerId' => $customer->id])
            ->call('open')
            ->assertForbidden();

        Livewire::actingAs($head)
            ->test(CustomerGradeAction::class, ['customerId' => $customer->id])
            ->call('open')
            ->set('gradeId', $this->grade('A')->id)
            ->set('reason', 'Reviewed the account')
            ->set('locked', true)
            ->call('save')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertSame('A', $customer->grade?->code);
        $this->assertTrue($customer->grade_locked);
        $this->assertSame($head->id, $customer->grade_set_by_id);

        $log = AuditLog::query()->where('action', 'customer.grade')->where('entity_id', $customer->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('C', $log->before['grade']);
        $this->assertSame('A', $log->after['grade']);
        $this->assertSame('Reviewed the account', $log->after['reason']);
        $this->assertTrue($log->after['grade_locked']);
        $this->assertSame($head->id, $log->user_id);
    }

    public function test_every_demo_customer_has_a_grade_after_seeding(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Customer::query()->count());
        $this->assertSame(0, Customer::query()->whereNull('grade_id')->count());
    }

    private function grade(string $code): CustomerGrade
    {
        return CustomerGrade::query()->where('code', $code)->firstOrFail();
    }
}
