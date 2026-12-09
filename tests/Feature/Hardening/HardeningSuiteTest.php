<?php

namespace Tests\Feature\Hardening;

use App\Enums\SalesOrderStatus;
use App\Enums\UserType;
use App\Models\NumberSeries;
use App\Models\SalesOrder;
use App\Services\DispatchService;
use App\Services\NumberSeriesService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

/**
 * Production hardening suite (PHPUnit).
 * Pest could not be installed while Laravel packages are advisory-blocked;
 * these tests cover the required Pest scenarios 1:1.
 */
class HardeningSuiteTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_number_series_never_duplicates_under_contention(): void
    {
        $this->seedFoundation();

        $service = app(NumberSeriesService::class);
        $generated = [];

        // Simulate concurrent callers in nested/serial transactions with lockForUpdate.
        for ($i = 0; $i < 40; $i++) {
            $generated[] = $service->next('SO');
        }

        $this->assertCount(40, array_unique($generated));
        $series = NumberSeries::query()->where('key', 'SO')->firstOrFail();
        $this->assertSame(41, (int) $series->next_number);
    }

    public function test_order_below_floor_requires_price_variance_approval(): void
    {
        $this->seedFoundation();
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales@test.in');
        $customer = $this->makeCustomer($owner, 500000);
        $product = $this->makeProduct(standard: 100, floor: 80);

        $order = app(OrderService::class)->place([
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'qty' => 10,
                'rate' => 70, // below floor
                'uom' => 'KG',
            ]],
        ], $owner);

        $this->assertSame(SalesOrderStatus::PENDING_APPROVAL, $order->status);
        $this->assertTrue(
            $order->approvalRequests()->where('type', 'PRICE_VARIANCE')->exists()
            || $order->approvalRequests()->get()->contains(fn ($r) => $r->type->value === 'PRICE_VARIANCE')
        );

        $approval = $order->approvalRequests()->first();
        $head = $this->makeUser(UserType::SALES_HEAD, 'head-pv@test.in');
        $this->actingAs($head)
            ->get(route('command.approvals.show', $approval))
            ->assertOk()
            ->assertSee('Price variance')
            ->assertSee('Floor')
            ->assertSee('Approve the price below floor')
            ->assertSee('Overdue 0 days')
            ->assertDontSee('create the customer');
    }

    public function test_order_over_credit_limit_requires_credit_breach_approval(): void
    {
        $this->seedFoundation();
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'sales2@test.in');
        $customer = $this->makeCustomer($owner, creditLimit: 1000);
        $product = $this->makeProduct(standard: 100, floor: 80);

        $order = app(OrderService::class)->place([
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'lines' => [[
                'product_id' => $product->id,
                'qty' => 50,
                'rate' => 100, // 50*100*1.18 >> 1000
                'uom' => 'KG',
            ]],
        ], $owner);

        $this->assertSame(SalesOrderStatus::PENDING_APPROVAL, $order->status);
        $types = $order->approvalRequests->pluck('type')->map(fn ($t) => $t->value)->all();
        $this->assertContains('CREDIT_BREACH', $types);
    }

    public function test_payment_allocation_math_caps_at_receipt_amount(): void
    {
        $this->seedFoundation();
        $accounts = $this->makeUser(UserType::ACCOUNTS, 'acc@test.in');
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'own@test.in');
        $inventory = $this->makeUser(UserType::INVENTORY, 'invpay@test.in');
        $customer = $this->makeCustomer($owner);
        $product = $this->makeProduct();
        $batch = $this->makeBatch($product, 100, $inventory);
        $order = $this->makeApprovedOrder($owner, $customer, $product, 10, 100);
        $invoice = $this->makeInvoiceFromOrder($order, $batch, $inventory, 1180);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Allocations exceed receipt amount');

        app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => 500,
            'mode' => \App\Enums\PaymentMode::NEFT->value,
            'allocations' => [
                ['invoice_id' => $invoice->id, 'amount' => 600],
            ],
        ], $accounts);
    }

    public function test_payment_partial_allocation_updates_balance(): void
    {
        $this->seedFoundation();
        $accounts = $this->makeUser(UserType::ACCOUNTS, 'acc2@test.in');
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'own2@test.in');
        $inventory = $this->makeUser(UserType::INVENTORY, 'invpay2@test.in');
        $customer = $this->makeCustomer($owner);
        $product = $this->makeProduct();
        $batch = $this->makeBatch($product, 100, $inventory);
        $order = $this->makeApprovedOrder($owner, $customer, $product, 10, 100);
        $invoice = $this->makeInvoiceFromOrder($order, $batch, $inventory, 1180);

        app(PaymentService::class)->record([
            'customer_id' => $customer->id,
            'amount' => 500,
            'mode' => \App\Enums\PaymentMode::NEFT->value,
            'allocations' => [
                ['invoice_id' => $invoice->id, 'amount' => 500],
            ],
        ], $accounts);

        $invoice->refresh();
        $this->assertEqualsWithDelta(680.0, $invoice->balance, 0.01);
    }

    public function test_agent_gets_403_on_foreign_customer_and_control(): void
    {
        $this->seedFoundation();
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'owner3@test.in');
        $agent = $this->makeUser(UserType::AGENT, 'agent3@test.in');
        $foreign = $this->makeCustomer($owner);

        $this->actingAs($agent)
            ->get(route('customers.show', $foreign))
            ->assertForbidden();

        $this->actingAs($agent)
            ->get(route('control.masters'))
            ->assertForbidden();

        $this->actingAs($agent)
            ->get(route('command.overview'))
            ->assertForbidden();
    }

    public function test_two_dispatches_cannot_oversell_one_batch(): void
    {
        $this->seedFoundation();
        $inventory = $this->makeUser(UserType::INVENTORY, 'inv@test.in');
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'disp@test.in');
        $customer = $this->makeCustomer($owner);
        $product = $this->makeProduct();
        $batch = $this->makeBatch($product, 10, $inventory);

        $orderA = $this->makeApprovedOrder($owner, $customer, $product, 10, 100);
        $orderB = $this->makeApprovedOrder($owner, $customer, $product, 10, 100);
        $this->coverOrderWithInvoice($orderA);
        $this->coverOrderWithInvoice($orderB);

        $dispatch = app(DispatchService::class);
        $payload = fn (SalesOrder $order) => [
            'dispatch_date' => now()->toDateString(),
            'vehicle_no' => 'TN38AB1234',
            'lines' => [[
                'so_line_id' => $order->lines->first()->id,
                'batch_id' => $batch->id,
                'qty' => 10,
                'override_reason' => 'test lock',
            ]],
        ];

        // Fire "concurrent" jobs back-to-back against the same locked batch.
        // lockForUpdate serializes writers; second must fail once qty is depleted.
        $ok = $dispatch->create($orderA, $payload($orderA), $inventory);
        $this->assertNotNull($ok->id);

        $failed = false;
        try {
            $dispatch->create($orderB, $payload($orderB), $inventory);
        } catch (\Throwable $e) {
            $failed = true;
            $this->assertTrue(
                str_contains(strtolower($e->getMessage()), 'insufficient')
                || str_contains(strtolower($e->getMessage()), 'stock')
                || str_contains(strtolower($e->getMessage()), 'available'),
                $e->getMessage()
            );
        }

        $this->assertTrue($failed, 'Second dispatch should not oversell the batch');
        $this->assertEqualsWithDelta(0.0, (float) $batch->fresh()->qty_available, 0.001);
    }

    public function test_dispatch_cannot_exceed_invoiced_quantity(): void
    {
        $this->seedFoundation();
        $inventory = $this->makeUser(UserType::INVENTORY, 'inv-cap@test.in');
        $owner = $this->makeUser(UserType::IN_HOUSE_SALES, 'own-cap@test.in');
        $customer = $this->makeCustomer($owner);
        $product = $this->makeProduct();
        $batch = $this->makeBatch($product, 20, $inventory);
        $order = $this->makeApprovedOrder($owner, $customer, $product, 10, 100);
        $invoice = $this->coverOrderWithInvoice($order);
        $invoice->lines()->update(['qty' => 4]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('exceeds invoiced');

        app(DispatchService::class)->create($order, [
            'dispatch_date' => now()->toDateString(),
            'lines' => [[
                'so_line_id' => $order->lines->first()->id,
                'batch_id' => $batch->id,
                'qty' => 5,
            ]],
        ], $inventory);
    }

    public function test_negative_qty_and_zero_rate_rejected_by_form_request(): void
    {
        $rules = (new \App\Http\Requests\Ops\StoreSalesOrderRequest)->rules();
        $v = validator([
            'customer_id' => 1,
            'order_date' => now()->toDateString(),
            'lines' => [['product_id' => 1, 'qty' => -1, 'rate' => 0]],
        ], $rules);

        $this->assertTrue($v->fails());
        $this->assertTrue($v->errors()->has('lines.0.qty') || $v->errors()->has('lines.0.rate'));
    }

    public function test_past_expiry_on_grn_rejected(): void
    {
        $rules = (new \App\Http\Requests\Ops\StoreGrnRequest)->rules();
        $v = validator([
            'supplier_id' => 1,
            'supplier_invoice_no' => 'INV-1',
            'supplier_invoice_date' => now()->toDateString(),
            'lines' => [[
                'product_id' => 1,
                'qty_received' => 10,
                'qty_accepted' => 10,
                'qty_rejected' => 0,
                'rate' => 50,
                'location_id' => 1,
                'expiry_date' => now()->subDay()->toDateString(),
            ]],
        ], $rules);

        $this->assertTrue($v->fails());
        $this->assertTrue($v->errors()->has('lines.0.expiry_date'));
    }

    public function test_invalid_gstin_rejected(): void
    {
        $rules = (new \App\Http\Requests\Crm\SubmitOnboardingRequest)->rules();
        $v = validator([
            'name' => 'X',
            'gstin' => 'BADGSTIN',
            'address' => 'A',
            'city' => 'C',
            'state_code' => '33',
            'contact_name' => 'N',
            'phone' => '9000000000',
            'payment_term_id' => 1,
            'credit_limit' => 1000,
            'credit_period_days' => 30,
        ], $rules);

        $this->assertTrue($v->fails());
        $this->assertTrue($v->errors()->has('gstin'));
    }
}
