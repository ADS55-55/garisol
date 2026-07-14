<?php

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\CustomerPriceStatus;
use App\Enums\CustomerStatus;
use App\Enums\HazardClass;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\LeadStatus;
use App\Enums\NoteType;
use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Enums\UserType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('user_type', $this->values(UserType::cases()))->default(UserType::IN_HOUSE_SALES->value)->after('password');
            $table->string('phone', 20)->nullable();
            $table->string('employee_code')->nullable()->unique();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('agency_name')->nullable();
            $table->decimal('commission_pct', 5, 2)->nullable();
            $table->string('territory')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('number_series', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('prefix');
            $table->string('fy_label', 10);
            $table->unsignedBigInteger('next_number')->default(1);
            $table->unsignedTinyInteger('pad_length')->default(4);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code_prefix', 20);
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('item_code')->unique();
            $table->string('name');
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('hsn_code', 20);
            $table->decimal('gst_rate_pct', 5, 2);
            $table->string('uom', 20);
            $table->string('pack_size')->nullable();
            $table->decimal('standard_price', 14, 2);
            $table->decimal('floor_price', 14, 2);
            $table->decimal('purchase_cost', 14, 2)->nullable();
            $table->decimal('reorder_level', 12, 3)->default(0);
            $table->unsignedInteger('shelf_life_days')->nullable();
            $table->boolean('batch_tracked')->default(true);
            $table->enum('hazard_class', $this->values(HazardClass::cases()))->default(HazardClass::NONE->value);
            $table->string('msds_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('standard_price', 14, 2);
            $table->decimal('floor_price', 14, 2);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('effective_from');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('gstin', 15)->nullable()->index();
            $table->string('pan', 10)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('payment_terms')->nullable();
            $table->json('bank_details')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('storage_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('zone');
            $table->string('bin_code');
            $table->enum('hazard_class', $this->values(HazardClass::cases()))->default(HazardClass::NONE->value);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['warehouse_id', 'bin_code']);
        });

        Schema::create('payment_terms', function (Blueprint $table) {
            $table->id();
            $table->string('label')->unique();
            $table->unsignedSmallInteger('credit_days')->default(0);
            $table->decimal('advance_pct', 5, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('contact_name');
            $table->string('phone', 20);
            $table->string('city');
            $table->string('source')->nullable();
            $table->string('interest_level')->nullable();
            $table->foreignId('met_by_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', $this->values(LeadStatus::cases()))->default(LeadStatus::OPEN->value);
            $table->unsignedBigInteger('converted_customer_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code')->unique();
            $table->string('name');
            $table->string('gstin', 15)->nullable()->index();
            $table->string('pan', 10)->nullable();
            $table->string('msme_no')->nullable();
            $table->text('address');
            $table->string('city');
            $table->string('state_code', 2);
            $table->string('contact_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->json('bank_details')->nullable();
            $table->foreignId('payment_term_id')->constrained()->restrictOnDelete();
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->unsignedSmallInteger('credit_period_days')->default(0);
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', $this->values(CustomerStatus::cases()))->default(CustomerStatus::ACTIVE->value);
            $table->foreignId('onboarded_from_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedSmallInteger('bounced_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('converted_customer_id')->references('id')->on('customers')->nullOnDelete();
        });

        Schema::create('customer_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('special_rate', 14, 2);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', $this->values(CustomerPriceStatus::cases()))->default(CustomerPriceStatus::PENDING->value);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['customer_id', 'product_id', 'valid_from']);
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->enum('type', $this->values(ApprovalType::cases()));
            $table->enum('status', $this->values(ApprovalStatus::cases()))->default(ApprovalStatus::PENDING_L1->value);
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->json('payload');
            $table->json('context_snapshot')->nullable();
            $table->foreignId('l1_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('l1_at')->nullable();
            $table->text('l1_note')->nullable();
            $table->foreignId('l2_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('l2_at')->nullable();
            $table->text('l2_note')->nullable();
            $table->json('resolved_value')->nullable();
            $table->nullableMorphs('entity');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', $this->values(SalesOrderStatus::cases()))->default(SalesOrderStatus::DRAFT->value);
            $table->date('order_date');
            $table->text('remarks')->nullable();
            $table->decimal('total_taxable', 14, 2)->default(0);
            $table->decimal('total_gst', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('so_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('qty', 12, 3);
            $table->string('uom', 20);
            $table->decimal('rate', 14, 2);
            $table->decimal('effective_base_rate', 14, 2);
            $table->decimal('gst_rate_pct', 5, 2);
            $table->decimal('line_taxable', 14, 2);
            $table->decimal('line_gst', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('grns', function (Blueprint $table) {
            $table->id();
            $table->string('grn_number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('po_ref')->nullable();
            $table->string('supplier_invoice_no')->nullable();
            $table->date('supplier_invoice_date')->nullable();
            $table->foreignId('entered_by_id')->constrained('users')->restrictOnDelete();
            $table->string('inspected_by')->nullable();
            $table->boolean('msds_verified')->default(false);
            $table->text('condition_note')->nullable();
            $table->string('status')->default('DRAFT');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_no');
            $table->date('mfg_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->foreignId('location_id')->constrained('storage_locations')->restrictOnDelete();
            $table->decimal('qty_available', 12, 3)->default(0);
            $table->decimal('qty_quarantine', 12, 3)->default(0);
            $table->decimal('unit_cost', 14, 2);
            $table->foreignId('grn_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', $this->values(StockBatchStatus::cases()))->default(StockBatchStatus::AVAILABLE->value);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['product_id', 'batch_no', 'location_id']);
        });

        Schema::create('grn_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grn_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_no');
            $table->date('mfg_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->decimal('qty_received', 12, 3);
            $table->decimal('qty_accepted', 12, 3);
            $table->decimal('qty_rejected', 12, 3)->default(0);
            $table->decimal('rate', 14, 2);
            $table->foreignId('location_id')->constrained('storage_locations')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();
            $table->string('dispatch_number')->unique();
            $table->foreignId('so_id')->constrained('sales_orders')->restrictOnDelete();
            $table->date('dispatch_date');
            $table->string('vehicle_no')->nullable();
            $table->string('eway_bill_no')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('status')->default('DRAFT');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('dispatch_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('so_line_id')->constrained('sales_order_lines')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('stock_batches')->restrictOnDelete();
            $table->decimal('qty', 12, 3);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('stock_batches')->restrictOnDelete();
            $table->enum('type', $this->values(StockMovementType::cases()));
            $table->decimal('qty', 12, 3);
            $table->nullableMorphs('ref_entity');
            $table->foreignId('by_id')->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->enum('type', $this->values(InvoiceType::cases()));
            $table->foreignId('so_id')->constrained('sales_orders')->restrictOnDelete();
            $table->foreignId('dispatch_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->string('place_of_supply_state_code', 2);
            $table->decimal('total_taxable', 14, 2);
            $table->decimal('cgst', 14, 2)->default(0);
            $table->decimal('sgst', 14, 2)->default(0);
            $table->decimal('igst', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2);
            $table->text('amount_in_words');
            $table->enum('status', $this->values(InvoiceStatus::cases()))->default(InvoiceStatus::UNPAID->value);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('hsn_code', 20);
            $table->decimal('qty', 12, 3);
            $table->string('uom', 20);
            $table->decimal('rate', 14, 2);
            $table->decimal('taxable', 14, 2);
            $table->decimal('gst_rate_pct', 5, 2);
            $table->decimal('cgst', 14, 2)->default(0);
            $table->decimal('sgst', 14, 2)->default(0);
            $table->decimal('igst', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('receipt_date');
            $table->decimal('amount', 14, 2);
            $table->enum('mode', $this->values(PaymentMode::cases()));
            $table->string('reference_no')->nullable();
            $table->string('bank_name')->nullable();
            $table->date('cheque_date')->nullable();
            $table->enum('status', $this->values(PaymentReceiptStatus::cases()))->default(PaymentReceiptStatus::CLEARED->value);
            $table->foreignId('recorded_by_id')->constrained('users')->restrictOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('payment_receipts')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('credit_debit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('note_number')->unique();
            $table->enum('type', $this->values(NoteType::cases()));
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('gst_amount', 14, 2)->default(0);
            $table->text('reason');
            $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('PENDING');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('by_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('parent_visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->enum('visit_type', $this->values(VisitType::cases()));
            $table->dateTime('visit_date');
            $table->text('customer_response');
            $table->enum('outcome', $this->values(VisitOutcome::cases()));
            $table->json('products_discussed')->nullable();
            $table->text('next_action')->nullable();
            $table->date('next_action_date')->nullable();
            $table->foreignId('follow_up_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE visits ADD CONSTRAINT visits_customer_xor_lead_check CHECK ((customer_id IS NULL) <> (lead_id IS NULL))');
        }

        Schema::create('targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->decimal('booked_target', 14, 2);
            $table->decimal('collected_target', 14, 2);
            $table->foreignId('set_by_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'month', 'year']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign(['converted_customer_id']);
        });

        foreach ([
            'settings', 'targets', 'visits', 'credit_debit_notes', 'payment_allocations',
            'payment_receipts', 'invoice_lines', 'invoices', 'stock_movements',
            'dispatch_lines', 'dispatches', 'grn_lines', 'stock_batches', 'grns',
            'sales_order_lines', 'sales_orders', 'approval_requests', 'customer_prices',
            'customers', 'leads', 'payment_terms', 'storage_locations', 'warehouses',
            'suppliers', 'product_price_histories', 'products', 'categories',
            'number_series', 'audit_logs',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['reporting_manager_id']);
            $table->dropUnique(['employee_code']);
            $table->dropColumn([
                'user_type', 'phone', 'employee_code', 'reporting_manager_id',
                'agency_name', 'commission_pct', 'territory', 'is_active', 'deleted_at',
            ]);
        });
    }

    /**
     * @param  array<BackedEnum>  $cases
     * @return array<string>
     */
    private function values(array $cases): array
    {
        return array_map(static fn (BackedEnum $case): string => $case->value, $cases);
    }
};
