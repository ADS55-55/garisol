<?php

namespace Database\Seeders;

use App\Enums\CustomerStatus;
use App\Enums\DispatchStatus;
use App\Enums\HazardClass;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Enums\UserType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\DispatchLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\StockBatch;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\Target;
use App\Models\User;
use App\Models\Visit;
use App\Models\Warehouse;
use App\Services\NumberSeriesService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $numbers = app(NumberSeriesService::class);
        $stock = app(StockService::class);

        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();
        $users = $this->seedUsers($admin);
        $term = PaymentTerm::query()->where('label', '30 Days')->firstOrFail();
        $warehouse = Warehouse::query()->where('name', 'Garrisol Main Warehouse')->firstOrFail();
        $locations = StorageLocation::query()->where('warehouse_id', $warehouse->id)->get()->keyBy('bin_code');

        $category = $this->seedCategory();
        $this->seedSupplier();
        $products = $this->seedProducts($category);
        $this->seedStockBatches($stock, $products, $locations, $users['inventory']);

        $customers = $this->seedCustomers($users, $term, $admin);
        $orders = $this->seedSalesOrders($numbers, $customers, $products);
        $invoices = $this->seedDispatchesAndInvoices($numbers, $orders, $locations, $stock, $users);
        $this->seedPaymentReceipts($numbers, $invoices, $users['accounts']);
        $this->seedVisits($customers, $users, $products);
        $this->seedTargets($users, $admin);
    }

    /**
     * @return array{head: User, sales1: User, sales2: User, agent: User, inventory: User, accounts: User}
     */
    private function seedUsers(User $admin): array
    {
        $defs = [
            'head' => [
                'email' => 'head@garrisol.in',
                'name' => 'Sales Head',
                'user_type' => UserType::SALES_HEAD,
                'employee_code' => 'GAR-EMP-0002',
                'phone' => '9000000002',
                'territory' => 'Tamil Nadu',
                'reporting_manager_id' => $admin->id,
            ],
            'sales1' => [
                'email' => 'sales1@garrisol.in',
                'name' => 'In-House Sales 1',
                'user_type' => UserType::IN_HOUSE_SALES,
                'employee_code' => 'GAR-EMP-0003',
                'phone' => '9000000003',
                'territory' => 'Coimbatore',
            ],
            'sales2' => [
                'email' => 'sales2@garrisol.in',
                'name' => 'In-House Sales 2',
                'user_type' => UserType::IN_HOUSE_SALES,
                'employee_code' => 'GAR-EMP-0004',
                'phone' => '9000000004',
                'territory' => 'Tirupur',
            ],
            'agent' => [
                'email' => 'agent@garrisol.in',
                'name' => 'Field Agent',
                'user_type' => UserType::AGENT,
                'employee_code' => 'GAR-EMP-0005',
                'phone' => '9000000005',
                'territory' => 'Erode',
                'agency_name' => 'Erode Chem Agencies',
                'commission_pct' => 3.50,
            ],
            'inventory' => [
                'email' => 'inventory@garrisol.in',
                'name' => 'Inventory Clerk',
                'user_type' => UserType::INVENTORY,
                'employee_code' => 'GAR-EMP-0006',
                'phone' => '9000000006',
                'territory' => 'Coimbatore',
            ],
            'accounts' => [
                'email' => 'accounts@garrisol.in',
                'name' => 'Accounts Officer',
                'user_type' => UserType::ACCOUNTS,
                'employee_code' => 'GAR-EMP-0007',
                'phone' => '9000000007',
                'territory' => 'Tamil Nadu',
            ],
            'hr' => [
                'email' => 'hr@garrisol.in',
                'name' => 'HR Officer',
                'user_type' => UserType::HR,
                'employee_code' => 'GAR-EMP-0008',
                'phone' => '9000000008',
                'territory' => 'Tamil Nadu',
            ],
            'management' => [
                'email' => 'management@garrisol.in',
                'name' => 'Management',
                'user_type' => UserType::MANAGEMENT,
                'employee_code' => 'GAR-EMP-0009',
                'phone' => '9000000009',
                'territory' => 'Tamil Nadu',
            ],
            'invoicing' => [
                'email' => 'invoicing@garrisol.in',
                'name' => 'Invoicing Officer',
                'user_type' => UserType::INVOICING,
                'employee_code' => 'GAR-EMP-0010',
                'phone' => '9000000010',
                'territory' => 'Coimbatore',
            ],
            'dispatch' => [
                'email' => 'dispatch@garrisol.in',
                'name' => 'Dispatch Officer',
                'user_type' => UserType::DISPATCH,
                'employee_code' => 'GAR-EMP-0011',
                'phone' => '9000000011',
                'territory' => 'Coimbatore',
            ],
            'delivery' => [
                'email' => 'delivery@garrisol.in',
                'name' => 'Murugan S.',
                'user_type' => UserType::DELIVERY_PERSON,
                'employee_code' => 'GAR-EMP-0012',
                'phone' => '9000000012',
                'territory' => 'Tirupur',
                'role' => 'DELIVERY',
            ],
            'employee' => [
                'email' => 'employee@garrisol.in',
                'name' => 'Staff Employee',
                'user_type' => UserType::EMPLOYEE,
                'employee_code' => 'GAR-EMP-0013',
                'phone' => '9000000013',
                'territory' => 'Coimbatore',
            ],
        ];

        $users = [];

        foreach ($defs as $key => $def) {
            $type = $def['user_type'];
            $user = User::withoutEvents(function () use ($def) {
                return User::updateOrCreate(
                    ['email' => $def['email']],
                    [
                        'name' => $def['name'],
                        'password' => Hash::make('password'),
                        'user_type' => $def['user_type'],
                        'employee_code' => $def['employee_code'],
                        'phone' => $def['phone'],
                        'territory' => $def['territory'],
                        'reporting_manager_id' => $def['reporting_manager_id'] ?? null,
                        'agency_name' => $def['agency_name'] ?? null,
                        'commission_pct' => $def['commission_pct'] ?? null,
                        'is_active' => true,
                        'email_verified_at' => now(),
                    ],
                );
            });

            $user->syncRoles([$def['role'] ?? $type->value]);
            $users[$key] = $user;
        }

        // Point in-house sales + agent at sales head once head exists.
        User::withoutEvents(function () use ($users) {
            foreach (['sales1', 'sales2', 'agent'] as $key) {
                $users[$key]->update(['reporting_manager_id' => $users['head']->id]);
            }
        });

        return $users;
    }

    private function seedCategory(): Category
    {
        return Category::withoutEvents(fn () => Category::updateOrCreate(
            ['code_prefix' => 'CHEM'],
            [
                'name' => 'Specialty Chemicals',
                'parent_id' => null,
                'is_active' => true,
            ],
        ));
    }

    private function seedSupplier(): Supplier
    {
        return Supplier::withoutEvents(fn () => Supplier::updateOrCreate(
            ['name' => 'Southern Specialty Chem Pvt Ltd'],
            [
                'gstin' => '33AABCS1234D1Z5',
                'pan' => 'AABCS1234D',
                'address' => 'SIPCOT, Perundurai, Erode, Tamil Nadu',
                'contact_name' => 'Ravi Kumar',
                'phone' => '9876500011',
                'payment_terms' => '45 Days',
                'bank_details' => [
                    'bank' => 'HDFC Bank',
                    'account' => '50200012345678',
                    'ifsc' => 'HDFC0001234',
                ],
                'is_active' => true,
            ],
        ));
    }

    /**
     * @return \Illuminate\Support\Collection<int, Product>
     */
    private function seedProducts(Category $category)
    {
        $defs = [
            ['code' => 'CHEM-01', 'name' => 'Sodium Hydrosulphite', 'hsn' => '28311010', 'uom' => 'KG', 'pack' => '50 kg bag', 'std' => 185.00, 'floor' => 160.00, 'cost' => 140.00, 'reorder' => 200, 'hazard' => HazardClass::NONE],
            ['code' => 'CHEM-02', 'name' => 'Hydrogen Peroxide 50%', 'hsn' => '28470000', 'uom' => 'LTR', 'pack' => '30 L jerry', 'std' => 92.00, 'floor' => 78.00, 'cost' => 65.00, 'reorder' => 500, 'hazard' => HazardClass::OXIDIZER],
            ['code' => 'CHEM-03', 'name' => 'Acetic Acid Glacial', 'hsn' => '29152100', 'uom' => 'KG', 'pack' => '35 kg carboy', 'std' => 78.00, 'floor' => 65.00, 'cost' => 55.00, 'reorder' => 0, 'hazard' => HazardClass::CORROSIVE],
            ['code' => 'CHEM-04', 'name' => 'Caustic Soda Flakes', 'hsn' => '28151110', 'uom' => 'KG', 'pack' => '50 kg bag', 'std' => 62.00, 'floor' => 52.00, 'cost' => 45.00, 'reorder' => 300, 'hazard' => HazardClass::CORROSIVE],
            ['code' => 'CHEM-05', 'name' => 'Formic Acid 85%', 'hsn' => '29151100', 'uom' => 'KG', 'pack' => '35 kg carboy', 'std' => 95.00, 'floor' => 80.00, 'cost' => 70.00, 'reorder' => 0, 'hazard' => HazardClass::CORROSIVE],
            ['code' => 'CHEM-06', 'name' => 'Sodium Sulphate Anhydrous', 'hsn' => '28331100', 'uom' => 'KG', 'pack' => '50 kg bag', 'std' => 28.00, 'floor' => 22.00, 'cost' => 18.00, 'reorder' => 0, 'hazard' => HazardClass::NONE],
            ['code' => 'CHEM-07', 'name' => 'Softener Conc.', 'hsn' => '34029099', 'uom' => 'KG', 'pack' => '50 kg drum', 'std' => 145.00, 'floor' => 120.00, 'cost' => 100.00, 'reorder' => 100, 'hazard' => HazardClass::NONE],
            ['code' => 'CHEM-08', 'name' => 'Levelling Agent', 'hsn' => '34029099', 'uom' => 'KG', 'pack' => '50 kg drum', 'std' => 210.00, 'floor' => 180.00, 'cost' => 155.00, 'reorder' => 0, 'hazard' => HazardClass::NONE],
            ['code' => 'CHEM-09', 'name' => 'Optical Brightener', 'hsn' => '32042000', 'uom' => 'KG', 'pack' => '25 kg bag', 'std' => 480.00, 'floor' => 420.00, 'cost' => 360.00, 'reorder' => 50, 'hazard' => HazardClass::NONE],
            ['code' => 'CHEM-10', 'name' => 'Wetting Agent', 'hsn' => '34029099', 'uom' => 'KG', 'pack' => '50 kg drum', 'std' => 165.00, 'floor' => 140.00, 'cost' => 120.00, 'reorder' => 0, 'hazard' => HazardClass::FLAMMABLE],
        ];

        $products = collect();

        foreach ($defs as $def) {
            $products->push(Product::withoutEvents(fn () => Product::updateOrCreate(
                ['item_code' => $def['code']],
                [
                    'name' => $def['name'],
                    'category_id' => $category->id,
                    'hsn_code' => $def['hsn'],
                    'gst_rate_pct' => 18.00,
                    'uom' => $def['uom'],
                    'pack_size' => $def['pack'],
                    'standard_price' => $def['std'],
                    'floor_price' => $def['floor'],
                    'purchase_cost' => $def['cost'],
                    'reorder_level' => $def['reorder'],
                    'shelf_life_days' => 180,
                    'batch_tracked' => true,
                    'hazard_class' => $def['hazard'],
                    'is_active' => true,
                ],
            )));
        }

        return $products->values();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     * @param  \Illuminate\Support\Collection<string, StorageLocation>  $locations
     */
    private function seedStockBatches(
        StockService $stock,
        $products,
        $locations,
        User $inventoryUser,
    ): void {
        $binForHazard = [
            HazardClass::NONE->value => 'GEN-A-01',
            HazardClass::FLAMMABLE->value => 'FLM-01',
            HazardClass::CORROSIVE->value => 'COR-01',
            HazardClass::OXIDIZER->value => 'OXI-01',
            HazardClass::TOXIC->value => 'TOX-01',
        ];

        // 15 batches: one per product + 5 extras; indices 0..2 near expiry.
        $specs = [];
        foreach ($products as $i => $product) {
            $specs[] = [
                'product' => $product,
                'batch_no' => sprintf('B26-%02d-A', $i + 1),
                'near_expiry' => $i < 3,
                'qty' => 800 + ($i * 50),
            ];
        }
        // Extra batches on first 5 products
        for ($i = 0; $i < 5; $i++) {
            $specs[] = [
                'product' => $products[$i],
                'batch_no' => sprintf('B26-%02d-B', $i + 1),
                'near_expiry' => false,
                'qty' => 400 + ($i * 25),
            ];
        }

        foreach ($specs as $idx => $spec) {
            /** @var Product $product */
            $product = $spec['product'];
            $hazard = $product->hazard_class?->value ?? HazardClass::NONE->value;
            $bin = $binForHazard[$hazard] ?? 'GEN-A-01';
            $location = $locations[$bin] ?? $locations->first();

            $mfg = now()->subMonths(2)->subDays($idx)->toDateString();
            $expiry = $spec['near_expiry']
                ? now()->addDays(30 + ($idx * 20))->toDateString() // within 90 days
                : now()->addDays(150)->toDateString();

            $batch = $stock->findOrCreateBatch([
                'product_id' => $product->id,
                'batch_no' => $spec['batch_no'],
                'mfg_date' => $mfg,
                'expiry_date' => $expiry,
                'location_id' => $location->id,
                'unit_cost' => (float) $product->purchase_cost,
                'status' => StockBatchStatus::AVAILABLE,
            ]);

            if ((float) $batch->qty_available < 1) {
                $stock->postMovement(
                    $batch,
                    StockMovementType::INWARD,
                    $spec['qty'],
                    $inventoryUser,
                    null,
                    'Demo seed inward',
                );
            }
        }
    }

    /**
     * @param  array{head: User, sales1: User, sales2: User, agent: User}  $users
     * @return \Illuminate\Support\Collection<int, Customer>
     */
    private function seedCustomers(array $users, PaymentTerm $term, User $admin)
    {
        $owners = [
            $users['sales1'], $users['sales1'], $users['sales1'], $users['sales1'],
            $users['sales2'], $users['sales2'], $users['sales2'],
            $users['agent'], $users['agent'], $users['agent'],
        ];

        $names = [
            'Tirupur Dye Works',
            'Coimbatore Textile Mills',
            'Erode Colour House',
            'Karur Knit Processors',
            'Salem Yarn Finishers',
            'Madurai Print & Dye',
            'Pollachi Processing Unit',
            'Namakkal Fabric Care',
            'Hosur Chem Buyers',
            'Limit Breach Traders', // index 9 — very low credit
        ];

        $customers = collect();

        foreach ($names as $i => $name) {
            $code = sprintf('GAR/CUST/26-27/%04d', $i + 1);
            $creditLimit = $i === 9 ? 5000.00 : (150000 + ($i * 25000));
            // First two customers will get overdue invoices later
            $creditDays = in_array($i, [0, 1], true) ? 15 : 30;

            $customers->push(Customer::withoutEvents(fn () => Customer::updateOrCreate(
                ['customer_code' => $code],
                [
                    'name' => $name,
                    'gstin' => sprintf('33AAAAA%04dA1Z%d', $i + 1, ($i % 9) + 1),
                    'pan' => sprintf('AAAAA%04dA', $i + 1),
                    'msme_no' => null,
                    'address' => ($i + 1).' Industrial Estate, Tamil Nadu',
                    'city' => ['Tirupur', 'Coimbatore', 'Erode', 'Karur', 'Salem', 'Madurai', 'Pollachi', 'Namakkal', 'Hosur', 'Chennai'][$i],
                    'state_code' => '33',
                    'contact_name' => 'Contact '.($i + 1),
                    'phone' => '98'.str_pad((string) (76500000 + $i), 8, '0', STR_PAD_LEFT),
                    'email' => 'cust'.($i + 1).'@example.in',
                    'bank_details' => [
                        'bank' => 'ICICI Bank',
                        'account' => '1234567890'.($i + 1),
                        'ifsc' => 'ICIC0001'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    ],
                    'payment_term_id' => $term->id,
                    'credit_limit' => $creditLimit,
                    'credit_period_days' => $creditDays,
                    'owner_id' => $owners[$i]->id,
                    'status' => CustomerStatus::ACTIVE,
                    'approved_by_id' => $admin->id,
                    'approved_at' => now()->subDays(60 - $i),
                ],
            )));
        }

        $customers->first()?->forceFill([
            'buyer_login_enabled' => true,
            'buyer_password' => 'password',
            'buyer_login_enabled_at' => now(),
        ])->saveQuietly();

        return $customers->values();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Customer>  $customers
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     * @return \Illuminate\Support\Collection<int, SalesOrder>
     */
    private function seedSalesOrders(
        NumberSeriesService $numbers,
        $customers,
        $products,
    ) {
        $statusCycle = [
            SalesOrderStatus::DRAFT,
            SalesOrderStatus::PENDING_APPROVAL,
            SalesOrderStatus::APPROVED,
            SalesOrderStatus::PARTIALLY_DISPATCHED,
            SalesOrderStatus::DISPATCHED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::CLOSED,
            SalesOrderStatus::CANCELLED,
            // extras to reach 25 with good invoice coverage
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::CLOSED,
            SalesOrderStatus::CLOSED,
            SalesOrderStatus::DISPATCHED,
            SalesOrderStatus::PARTIALLY_DISPATCHED,
            SalesOrderStatus::APPROVED,
            SalesOrderStatus::DRAFT,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::PENDING_APPROVAL,
            SalesOrderStatus::CANCELLED,
            SalesOrderStatus::INVOICED,
        ];

        $orders = collect();

        foreach ($statusCycle as $i => $status) {
            $customer = $customers[$i % $customers->count()];
            $owner = $customer->owner;
            $product = $products[$i % $products->count()];
            $product2 = $products[($i + 3) % $products->count()];

            if ($status === SalesOrderStatus::PENDING_APPROVAL) {
                $order = app(OrderService::class)->place([
                    'customer_id' => $customer->id,
                    'order_date' => now()->subDays(2)->toDateString(),
                    'remarks' => 'Demo SO #'.($i + 1).' — pending approval',
                    'lines' => [[
                        'product_id' => $product->id,
                        'qty' => 10,
                        'rate' => round(max(0.01, (float) $product->floor_price - 1), 2),
                    ]],
                ], $owner);
                $orders->push($order);

                continue;
            }

            $qty1 = 50 + ($i * 5);
            $qty2 = 20 + $i;
            $rate1 = (float) $product->standard_price;
            $rate2 = (float) $product2->standard_price;
            $gst = 18.0;

            $taxable1 = round($qty1 * $rate1, 2);
            $gst1 = round($taxable1 * $gst / 100, 2);
            $taxable2 = round($qty2 * $rate2, 2);
            $gst2 = round($taxable2 * $gst / 100, 2);
            $totalTaxable = round($taxable1 + $taxable2, 2);
            $totalGst = round($gst1 + $gst2, 2);
            $grand = round($totalTaxable + $totalGst, 2);

            $order = SalesOrder::withoutEvents(function () use ($numbers, $customer, $owner, $status, $i, $totalTaxable, $totalGst, $grand) {
                return SalesOrder::create([
                    'so_number' => $numbers->next('SO'),
                    'customer_id' => $customer->id,
                    'owner_id' => $owner->id,
                    'status' => $status,
                    'order_date' => now()->subDays(40 - $i)->toDateString(),
                    'remarks' => 'Demo SO #'.($i + 1).' — '.$status->value,
                    'total_taxable' => $totalTaxable,
                    'total_gst' => $totalGst,
                    'grand_total' => $grand,
                ]);
            });

            SalesOrderLine::withoutEvents(function () use ($order, $product, $qty1, $rate1, $gst, $taxable1, $gst1) {
                SalesOrderLine::create([
                    'so_id' => $order->id,
                    'product_id' => $product->id,
                    'qty' => $qty1,
                    'uom' => $product->uom,
                    'rate' => $rate1,
                    'effective_base_rate' => $rate1,
                    'gst_rate_pct' => $gst,
                    'line_taxable' => $taxable1,
                    'line_gst' => $gst1,
                    'line_total' => round($taxable1 + $gst1, 2),
                ]);
            });

            SalesOrderLine::withoutEvents(function () use ($order, $product2, $qty2, $rate2, $gst, $taxable2, $gst2) {
                SalesOrderLine::create([
                    'so_id' => $order->id,
                    'product_id' => $product2->id,
                    'qty' => $qty2,
                    'uom' => $product2->uom,
                    'rate' => $rate2,
                    'effective_base_rate' => $rate2,
                    'gst_rate_pct' => $gst,
                    'line_taxable' => $taxable2,
                    'line_gst' => $gst2,
                    'line_total' => round($taxable2 + $gst2, 2),
                ]);
            });

            $orders->push($order->load('lines'));
        }

        return $orders->values();
    }

    /**
     * Create dispatches + ~30 invoices for dispatched/invoiced/closed/partial orders.
     *
     * @param  \Illuminate\Support\Collection<int, SalesOrder>  $orders
     * @return \Illuminate\Support\Collection<int, Invoice>
     */
    private function seedDispatchesAndInvoices(
        NumberSeriesService $numbers,
        $orders,
        $locations,
        StockService $stock,
        array $users,
    ) {
        $invoiceEligible = [
            SalesOrderStatus::PARTIALLY_DISPATCHED,
            SalesOrderStatus::DISPATCHED,
            SalesOrderStatus::INVOICED,
            SalesOrderStatus::CLOSED,
        ];

        $invoices = collect();
        $invoiceIndex = 0;

        foreach ($orders as $order) {
            if (! in_array($order->status, $invoiceEligible, true)) {
                continue;
            }

            $lines = $order->lines;
            $invoiceCount = $order->status === SalesOrderStatus::PARTIALLY_DISPATCHED ? 1 : 1;

            // Extra invoices on first few INVOICED/CLOSED to approach ~30
            if (in_array($order->status, [SalesOrderStatus::INVOICED, SalesOrderStatus::CLOSED], true)
                && $invoiceIndex < 8) {
                $invoiceCount = 2;
            }

            for ($n = 0; $n < $invoiceCount; $n++) {
                $dispatch = Dispatch::withoutEvents(fn () => Dispatch::create([
                    'dispatch_number' => $numbers->next('DISPATCH'),
                    'so_id' => $order->id,
                    'dispatch_date' => now()->subDays(35 - $invoiceIndex)->toDateString(),
                    'vehicle_no' => 'TN38'.str_pad((string) (1000 + $invoiceIndex), 4, '0', STR_PAD_LEFT),
                    'eway_bill_no' => 'EWB'.str_pad((string) (900000000000 + $invoiceIndex), 12, '0', STR_PAD_LEFT),
                    'driver_name' => 'Driver '.($invoiceIndex + 1),
                    'status' => DispatchStatus::POSTED,
                ]));

                foreach ($lines as $lineIdx => $soLine) {
                    $fraction = $order->status === SalesOrderStatus::PARTIALLY_DISPATCHED
                        ? 0.5
                        : ($invoiceCount === 2 ? 0.5 : 1.0);
                    $qty = round((float) $soLine->qty * $fraction, 3);
                    if ($qty <= 0) {
                        continue;
                    }

                    $batch = $stock->fefoBatches($soLine->product_id)->first()
                        ?? $stock->findOrCreateBatch([
                            'product_id' => $soLine->product_id,
                            'batch_no' => 'DEMO-FALLBACK-'.$soLine->product_id,
                            'mfg_date' => now()->subMonth()->toDateString(),
                            'expiry_date' => now()->addMonths(4)->toDateString(),
                            'location_id' => $locations->first()->id,
                            'unit_cost' => 50,
                            'status' => StockBatchStatus::AVAILABLE,
                        ]);

                    if ((float) $batch->qty_available < $qty) {
                        StockBatch::withoutEvents(function () use ($batch, $qty) {
                            $batch->qty_available = (float) $batch->qty_available + $qty + 100;
                            $batch->save();
                        });
                    }

                    DispatchLine::withoutEvents(fn () => DispatchLine::create([
                        'dispatch_id' => $dispatch->id,
                        'so_line_id' => $soLine->id,
                        'batch_id' => $batch->id,
                        'qty' => $qty,
                    ]));

                    // Deduct stock lightly for realism (ignore if insufficient after bump)
                    try {
                        $stock->postMovement(
                            $batch->fresh(),
                            StockMovementType::DISPATCH,
                            $qty,
                            $users['inventory'],
                            $dispatch,
                            'Demo dispatch',
                        );
                    } catch (\Throwable) {
                        // Keep seeder resilient
                    }
                }

                $invoice = $this->createInvoiceFromOrder(
                    $numbers,
                    $order,
                    $dispatch,
                    $lines,
                    $invoiceCount === 2 ? 0.5 : ($order->status === SalesOrderStatus::PARTIALLY_DISPATCHED ? 0.5 : 1.0),
                    $invoiceIndex,
                );
                $invoices->push($invoice);
                $invoiceIndex++;
            }
        }

        // Ensure we reach ~30 invoices with direct creates if short
        while ($invoices->count() < 30) {
            $order = $orders->first(fn (SalesOrder $o) => in_array($o->status, $invoiceEligible, true))
                ?? $orders->first();
            $order->loadMissing('lines');

            $dispatch = Dispatch::withoutEvents(fn () => Dispatch::create([
                'dispatch_number' => $numbers->next('DISPATCH'),
                'so_id' => $order->id,
                'dispatch_date' => now()->subDays(10)->toDateString(),
                'vehicle_no' => 'TN39EXTRA'.($invoices->count()),
                'status' => DispatchStatus::POSTED,
            ]));

            $firstLine = $order->lines->first();
            if ($firstLine) {
                $batch = $stock->fefoBatches($firstLine->product_id)->first()
                    ?? $stock->findOrCreateBatch([
                        'product_id' => $firstLine->product_id,
                        'batch_no' => 'DEMO-EXTRA-'.$invoices->count(),
                        'location_id' => $locations->first()->id,
                        'unit_cost' => 50,
                        'status' => StockBatchStatus::AVAILABLE,
                    ]);

                DispatchLine::withoutEvents(fn () => DispatchLine::create([
                    'dispatch_id' => $dispatch->id,
                    'so_line_id' => $firstLine->id,
                    'batch_id' => $batch->id,
                    'qty' => 5,
                ]));
            }

            $invoices->push($this->createInvoiceFromOrder(
                $numbers,
                $order,
                $dispatch,
                $order->lines,
                0.2,
                $invoices->count(),
            ));
        }

        app(\App\Services\HrService::class)->ensureEmployees();
        $driver = \App\Models\Employee::query()->where('user_id', $users['delivery']->id)->first();
        if ($driver) {
            Dispatch::query()->where('status', DispatchStatus::POSTED)->orderBy('id')->limit(2)->update([
                'assigned_employee_id' => $driver->id,
                'delivery_status' => \App\Enums\DeliveryStatus::ASSIGNED->value,
                'scheduled_on' => now()->toDateString(),
                'slot' => 'Morning',
                'driver_name' => $driver->name,
            ]);
        }

        return $invoices->values();
    }

    /**
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection  $lines
     */
    private function createInvoiceFromOrder(
        NumberSeriesService $numbers,
        SalesOrder $order,
        Dispatch $dispatch,
        $lines,
        float $fraction,
        int $index,
    ): Invoice {
        $customer = Customer::query()->findOrFail($order->customer_id);
        $isOverdueStory = in_array($customer->customer_code, [
            'GAR/CUST/26-27/0001',
            'GAR/CUST/26-27/0002',
        ], true);

        $invoiceDate = $isOverdueStory
            ? now()->subDays(60 + $index)->toDateString()
            : now()->subDays(25 - min($index, 20))->toDateString();
        $dueDate = $isOverdueStory
            ? now()->subDays(30 + $index)->toDateString()
            : now()->addDays((int) $customer->credit_period_days)->toDateString();

        $totalTaxable = 0.0;
        $totalGst = 0.0;
        $linePayloads = [];

        foreach ($lines as $soLine) {
            $product = Product::query()->findOrFail($soLine->product_id);
            $qty = round((float) $soLine->qty * $fraction, 3);
            if ($qty <= 0) {
                continue;
            }
            $rate = (float) $soLine->rate;
            $taxable = round($qty * $rate, 2);
            $gstAmt = round($taxable * ((float) $soLine->gst_rate_pct) / 100, 2);
            $half = round($gstAmt / 2, 2);

            $linePayloads[] = [
                'product_id' => $product->id,
                'hsn_code' => $product->hsn_code,
                'qty' => $qty,
                'uom' => $soLine->uom,
                'rate' => $rate,
                'taxable' => $taxable,
                'gst_rate_pct' => $soLine->gst_rate_pct,
                'cgst' => $half,
                'sgst' => $half,
                'igst' => 0,
                'line_total' => round($taxable + $gstAmt, 2),
            ];
            $totalTaxable += $taxable;
            $totalGst += $gstAmt;
        }

        $totalTaxable = round($totalTaxable, 2);
        $cgst = round($totalGst / 2, 2);
        $sgst = round($totalGst - $cgst, 2);
        $grand = round($totalTaxable + $cgst + $sgst, 2);

        $status = InvoiceStatus::UNPAID;
        if ($isOverdueStory) {
            $status = InvoiceStatus::OVERDUE;
        } elseif ($index % 5 === 0) {
            $status = InvoiceStatus::PAID;
        } elseif ($index % 3 === 0) {
            $status = InvoiceStatus::PARTIAL;
        }

        $invoice = Invoice::withoutEvents(fn () => Invoice::create([
            'invoice_number' => $numbers->next('INVOICE'),
            'type' => InvoiceType::TAX_B2B,
            'so_id' => $order->id,
            'dispatch_id' => $dispatch->id,
            'customer_id' => $customer->id,
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'place_of_supply_state_code' => '33',
            'total_taxable' => $totalTaxable,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => 0,
            'grand_total' => $grand,
            'amount_in_words' => function_exists('amount_in_words')
                ? amount_in_words($grand)
                : 'Rupees '.$grand.' only',
            'status' => $status,
        ]));

        foreach ($linePayloads as $payload) {
            InvoiceLine::withoutEvents(fn () => InvoiceLine::create([
                'invoice_id' => $invoice->id,
                ...$payload,
            ]));
        }

        return $invoice;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Invoice>  $invoices
     */
    private function seedPaymentReceipts(
        NumberSeriesService $numbers,
        $invoices,
        User $accounts,
    ): void {
        $modes = [PaymentMode::NEFT, PaymentMode::UPI, PaymentMode::CHEQUE, PaymentMode::CASH, PaymentMode::PDC];
        $payable = $invoices->filter(fn (Invoice $inv) => $inv->status !== InvoiceStatus::CANCELLED)->values();

        for ($i = 0; $i < 20; $i++) {
            $invoice = $payable[$i % $payable->count()];
            $amount = $invoice->status === InvoiceStatus::PAID
                ? (float) $invoice->grand_total
                : round((float) $invoice->grand_total * ($invoice->status === InvoiceStatus::PARTIAL ? 0.4 : 0.6), 2);

            if ($amount <= 0) {
                $amount = 1000;
            }

            $mode = $modes[$i % count($modes)];
            $status = $mode === PaymentMode::PDC && $i % 4 === 0
                ? PaymentReceiptStatus::PENDING_PDC
                : ($i === 7 ? PaymentReceiptStatus::BOUNCED : PaymentReceiptStatus::CLEARED);

            $receipt = PaymentReceipt::withoutEvents(fn () => PaymentReceipt::create([
                'receipt_number' => $numbers->next('RECEIPT'),
                'customer_id' => $invoice->customer_id,
                'receipt_date' => now()->subDays(20 - $i)->toDateString(),
                'amount' => $amount,
                'mode' => $mode,
                'reference_no' => 'REF-DEMO-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'bank_name' => $mode === PaymentMode::CASH ? null : 'HDFC Bank',
                'cheque_date' => in_array($mode, [PaymentMode::CHEQUE, PaymentMode::PDC], true)
                    ? now()->subDays(5)->toDateString()
                    : null,
                'status' => $status,
                'recorded_by_id' => $accounts->id,
                'remarks' => 'Demo receipt #'.($i + 1),
            ]));

            PaymentAllocation::withoutEvents(fn () => PaymentAllocation::create([
                'receipt_id' => $receipt->id,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
            ]));
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Customer>  $customers
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     */
    private function seedVisits($customers, array $users, $products): void
    {
        $types = [VisitType::NEW, VisitType::RECURRING, VisitType::FOLLOW_UP, VisitType::CALL];
        $outcomes = [
            VisitOutcome::INTERESTED,
            VisitOutcome::NEEDS_QUOTE,
            VisitOutcome::NEGOTIATING,
            VisitOutcome::ORDER_PLACED,
            VisitOutcome::DEFERRED,
            VisitOutcome::NOT_INTERESTED,
        ];

        $salesPeople = [$users['sales1'], $users['sales2'], $users['agent'], $users['head']];

        for ($i = 0; $i < 40; $i++) {
            $customer = $customers[$i % $customers->count()];
            $by = $salesPeople[$i % count($salesPeople)];
            // Prefer customer owner for realism when possible
            if ($i % 2 === 0) {
                $by = User::query()->find($customer->owner_id) ?? $by;
            }

            $overdueFollowUp = $i < 8; // first 8 have overdue next_action_date

            Visit::withoutEvents(fn () => Visit::create([
                'by_id' => $by->id,
                'customer_id' => $customer->id,
                'lead_id' => null,
                'parent_visit_id' => null,
                'visit_type' => $types[$i % count($types)],
                'visit_date' => now()->subDays(45 - $i)->setTime(10 + ($i % 6), 0),
                'customer_response' => 'Discussed pricing and delivery for demo visit #'.($i + 1).'.',
                'outcome' => $outcomes[$i % count($outcomes)],
                'products_discussed' => [
                    $products[$i % $products->count()]->id,
                    $products[($i + 2) % $products->count()]->id,
                ],
                'next_action' => $overdueFollowUp ? 'Follow up on pending quote' : 'Schedule next sample visit',
                'next_action_date' => $overdueFollowUp
                    ? now()->subDays(5 + $i)->toDateString()
                    : now()->addDays(7 + ($i % 14))->toDateString(),
                'follow_up_owner_id' => $customer->owner_id,
                'assigned_by_id' => $users['head']->id,
            ]));
        }
    }

    /**
     * @param  array{sales1: User, sales2: User}  $users
     */
    private function seedTargets(array $users, User $admin): void
    {
        $month = (int) now()->month;
        $year = (int) now()->year;

        $defs = [
            ['user' => $users['sales1'], 'booked' => 2500000.00, 'collected' => 1800000.00],
            ['user' => $users['sales2'], 'booked' => 2000000.00, 'collected' => 1500000.00],
        ];

        foreach ($defs as $def) {
            Target::withoutEvents(fn () => Target::updateOrCreate(
                [
                    'user_id' => $def['user']->id,
                    'month' => $month,
                    'year' => $year,
                ],
                [
                    'booked_target' => $def['booked'],
                    'collected_target' => $def['collected'],
                    'set_by_id' => $admin->id,
                ],
            ));
        }
    }
}
