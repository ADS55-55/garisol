<?php

namespace Tests\Support;

use App\Enums\CustomerStatus;
use App\Enums\HazardClass;
use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Enums\UserType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\StockBatch;
use App\Models\StorageLocation;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\NumberSeriesService;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\NumberSeriesSeeder;
use Database\Seeders\PaymentTermSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\WarehouseSeeder;
use Illuminate\Support\Facades\Hash;

trait CreatesGarrisolWorld
{
    protected function seedFoundation(): void
    {
        $this->seed([
            RoleSeeder::class,
            NumberSeriesSeeder::class,
            PaymentTermSeeder::class,
            WarehouseSeeder::class,
            SettingSeeder::class,
        ]);
    }

    protected function makeUser(UserType $type, string $email): User
    {
        $user = User::withoutEvents(fn () => User::factory()->create([
            'email' => $email,
            'user_type' => $type,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]));
        $user->syncRoles([$type->value]);

        return $user;
    }

    protected function makeProduct(float $standard = 100, float $floor = 80): Product
    {
        $category = Category::query()->firstOrCreate(
            ['name' => 'Test Chem'],
            ['code_prefix' => 'TST', 'is_active' => true]
        );

        return Product::withoutEvents(fn () => Product::create([
            'item_code' => 'T-'.fake()->unique()->numerify('####'),
            'name' => 'Test Chemical',
            'category_id' => $category->id,
            'hsn_code' => '2801',
            'gst_rate_pct' => 18,
            'uom' => 'KG',
            'standard_price' => $standard,
            'floor_price' => $floor,
            'purchase_cost' => 50,
            'reorder_level' => 10,
            'shelf_life_days' => 180,
            'batch_tracked' => true,
            'hazard_class' => HazardClass::NONE,
            'is_active' => true,
        ]));
    }

    protected function makeCustomer(User $owner, float $creditLimit = 100000): Customer
    {
        $term = PaymentTerm::query()->where('advance_pct', '<', 100)->orderBy('credit_days')->first()
            ?? PaymentTerm::query()->firstOrFail();

        return Customer::withoutEvents(fn () => Customer::create([
            'customer_code' => app(NumberSeriesService::class)->next('CUSTOMER'),
            'name' => 'Test Mills '.$owner->id,
            'address' => 'Coimbatore',
            'city' => 'Coimbatore',
            'state_code' => '33',
            'contact_name' => 'Buyer',
            'phone' => '9'.fake()->numerify('#########'),
            'payment_term_id' => $term->id,
            'credit_limit' => $creditLimit,
            'credit_period_days' => 30,
            'owner_id' => $owner->id,
            'status' => CustomerStatus::ACTIVE,
        ]));
    }

    protected function makeBatch(Product $product, float $qty, User $by): StockBatch
    {
        $location = StorageLocation::query()->where('bin_code', 'GEN-A-01')->firstOrFail();
        $stock = app(StockService::class);

        $batch = $stock->findOrCreateBatch([
            'product_id' => $product->id,
            'batch_no' => 'BATCH-'.fake()->unique()->numerify('####'),
            'mfg_date' => now()->subMonths(1)->toDateString(),
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'location_id' => $location->id,
            'unit_cost' => 50,
            'status' => StockBatchStatus::AVAILABLE,
        ]);

        $stock->postMovement($batch, StockMovementType::INWARD, $qty, $by, null, 'test inward');

        return $batch->fresh();
    }

    protected function makeApprovedOrder(User $owner, Customer $customer, Product $product, float $qty, float $rate): SalesOrder
    {
        $order = SalesOrder::withoutEvents(fn () => SalesOrder::create([
            'so_number' => app(NumberSeriesService::class)->next('SO'),
            'customer_id' => $customer->id,
            'owner_id' => $owner->id,
            'status' => SalesOrderStatus::APPROVED,
            'order_date' => now()->toDateString(),
            'total_taxable' => $qty * $rate,
            'total_gst' => round($qty * $rate * 0.18, 2),
            'grand_total' => round($qty * $rate * 1.18, 2),
        ]));

        SalesOrderLine::withoutEvents(fn () => SalesOrderLine::create([
            'so_id' => $order->id,
            'product_id' => $product->id,
            'qty' => $qty,
            'uom' => $product->uom,
            'rate' => $rate,
            'effective_base_rate' => $rate,
            'gst_rate_pct' => 18,
            'line_taxable' => $qty * $rate,
            'line_gst' => round($qty * $rate * 0.18, 2),
            'line_total' => round($qty * $rate * 1.18, 2),
        ]));

        return $order->fresh(['lines']);
    }

    protected function makeInvoiceFromOrder(SalesOrder $order, StockBatch $batch, User $by, float $grandTotal): \App\Models\Invoice
    {
        $invoice = $this->coverOrderWithInvoice($order, $grandTotal);

        $dispatch = app(\App\Services\DispatchService::class)->create($order, [
            'dispatch_date' => now()->toDateString(),
            'lines' => [[
                'so_line_id' => $order->lines->first()->id,
                'batch_id' => $batch->id,
                'qty' => (float) $order->lines->first()->qty,
            ]],
        ], $by);

        $invoice->update(['dispatch_id' => $dispatch->id]);

        return $invoice->fresh();
    }

    protected function coverOrderWithInvoice(SalesOrder $order, ?float $grandTotal = null): \App\Models\Invoice
    {
        $line = $order->lines->first();
        $grandTotal ??= (float) $order->grand_total;
        $taxable = round($grandTotal / 1.18, 2);
        $gst = round($grandTotal - $taxable, 2);

        $invoice = \App\Models\Invoice::withoutEvents(fn () => \App\Models\Invoice::create([
            'invoice_number' => app(NumberSeriesService::class)->next('INVOICE'),
            'type' => \App\Enums\InvoiceType::TAX_B2B,
            'so_id' => $order->id,
            'customer_id' => $order->customer_id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'place_of_supply_state_code' => '33',
            'total_taxable' => $taxable,
            'cgst' => round($gst / 2, 2),
            'sgst' => round($gst / 2, 2),
            'igst' => 0,
            'grand_total' => $grandTotal,
            'amount_in_words' => 'Test',
            'status' => \App\Enums\InvoiceStatus::UNPAID,
        ]));

        \App\Models\InvoiceLine::create([
            'invoice_id' => $invoice->id,
            'so_line_id' => $line->id,
            'product_id' => $line->product_id,
            'hsn_code' => '9988',
            'qty' => (float) $line->qty,
            'uom' => $line->uom,
            'rate' => (float) $line->rate,
            'taxable' => $taxable,
            'gst_rate_pct' => 18,
            'cgst' => round($gst / 2, 2),
            'sgst' => round($gst / 2, 2),
            'igst' => 0,
            'line_total' => $grandTotal,
        ]);

        return $invoice;
    }
}
