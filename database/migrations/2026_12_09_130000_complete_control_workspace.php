<?php

use App\Enums\UserType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chemical_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_grades', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('label');
            $table->unsignedSmallInteger('rank')->default(1);
            $table->decimal('sales_min', 14, 2)->nullable();
            $table->decimal('sales_max', 14, 2)->nullable();
            $table->unsignedSmallInteger('max_avg_payment_delay_days')->nullable();
            $table->unsignedSmallInteger('max_cheque_bounces')->nullable();
            $table->decimal('max_overdue_percent', 5, 2)->nullable();
            $table->decimal('auto_approve_price_variance_pct', 5, 2)->nullable();
            $table->decimal('auto_approve_credit_breach_pct', 5, 2)->nullable();
            $table->unsignedSmallInteger('auto_approve_credit_period_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('org_units', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('trial_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('scoring_type', 20);
            $table->decimal('weight_percent', 5, 2)->nullable();
            $table->string('pass_mark', 40)->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->string('label');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('status', 32)->default('not_connected');
            $table->text('credentials')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('parent_id');
            $table->foreignId('default_uom_id')->nullable()->after('sort_order')->constrained('units_of_measure')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('internal_reference')->nullable()->after('description');
            $table->foreignId('sub_category_id')->nullable()->after('category_id')->constrained('categories')->nullOnDelete();
            $table->foreignId('chemical_group_id')->nullable()->after('sub_category_id')->constrained('chemical_groups')->nullOnDelete();
            $table->string('product_family')->nullable()->after('chemical_group_id');
            $table->string('style_code')->nullable()->after('product_family');
            $table->foreignId('uom_id')->nullable()->after('uom')->constrained('units_of_measure')->nullOnDelete();
            $table->decimal('landed_cost', 14, 2)->nullable()->after('purchase_cost');
            $table->string('image_path')->nullable()->after('msds_path');
            $table->string('status', 20)->default('active')->after('is_active');
        });

        Schema::create('product_pack_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->decimal('quantity', 12, 3)->nullable();
            $table->string('unit', 20)->nullable();
            $table->timestamps();
        });

        Schema::table('product_price_histories', function (Blueprint $table) {
            $table->decimal('landed_cost', 14, 2)->nullable()->after('floor_price');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->unique()->after('id');
            $table->string('type', 20)->default('trader')->after('name');
            $table->text('delivery_address')->nullable()->after('address');
            $table->string('email')->nullable()->after('phone');
            $table->foreignId('payment_term_id')->nullable()->after('payment_terms')->constrained('payment_terms')->nullOnDelete();
            $table->string('goods_category')->nullable()->after('payment_term_id');
            $table->text('performance_notes')->nullable()->after('bank_details');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('code', 20)->nullable()->unique()->after('name');
            $table->boolean('is_active')->default(true)->after('address');
        });

        Schema::table('storage_locations', function (Blueprint $table) {
            $table->string('purpose')->nullable()->after('zone');
            $table->text('capacity_notes')->nullable()->after('purpose');
            $table->boolean('is_active')->default(true)->after('hazard_class');
        });

        Schema::table('units_of_measure', function (Blueprint $table) {
            $table->foreignId('base_unit_id')->nullable()->after('name')->constrained('units_of_measure')->nullOnDelete();
        });

        Schema::table('payment_terms', function (Blueprint $table) {
            $table->string('balance_rule', 20)->default('none')->after('advance_pct');
            $table->boolean('is_default')->default(false)->after('balance_rule');
        });

        Schema::table('number_series', function (Blueprint $table) {
            $table->string('label')->nullable()->after('key');
            $table->string('reset_rule', 20)->default('yearly')->after('pad_length');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('grade_id')->nullable()->after('payment_term_id')->constrained('customer_grades')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->date('joining_date')->nullable()->after('territory');
            $table->date('agreement_valid_till')->nullable()->after('joining_date');
            $table->foreignId('department_id')->nullable()->after('agreement_valid_till')->constrained('org_units')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->after('department_id')->constrained('org_units')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->after('designation_id')->constrained('org_units')->nullOnDelete();
            $table->unsignedBigInteger('hr_profile_id')->nullable()->after('branch_id');
            $table->timestamp('last_activity_at')->nullable()->after('last_login_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('module', 80)->nullable()->after('action');
            $table->string('entity_label')->nullable()->after('entity_id');
            $table->text('user_agent')->nullable()->after('ip');
            $table->index('module');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $values = implode(',', array_map(
                static fn (UserType $type): string => "'".$type->value."'",
                UserType::cases(),
            ));
            DB::statement("ALTER TABLE users MODIFY user_type ENUM({$values}) NOT NULL DEFAULT 'IN_HOUSE_SALES'");
        }
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['module']);
            $table->dropColumn(['module', 'entity_label', 'user_agent']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('designation_id');
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['joining_date', 'agreement_valid_till', 'hr_profile_id', 'last_activity_at']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grade_id');
        });

        Schema::table('number_series', function (Blueprint $table) {
            $table->dropColumn(['label', 'reset_rule']);
        });

        Schema::table('payment_terms', function (Blueprint $table) {
            $table->dropColumn(['balance_rule', 'is_default']);
        });

        Schema::table('units_of_measure', function (Blueprint $table) {
            $table->dropConstrainedForeignId('base_unit_id');
        });

        Schema::table('storage_locations', function (Blueprint $table) {
            $table->dropColumn(['purpose', 'capacity_notes', 'is_active']);
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn(['code', 'is_active']);
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_term_id');
            $table->dropColumn(['code', 'type', 'delivery_address', 'email', 'goods_category', 'performance_notes']);
        });

        Schema::table('product_price_histories', function (Blueprint $table) {
            $table->dropColumn('landed_cost');
        });

        Schema::dropIfExists('product_pack_sizes');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sub_category_id');
            $table->dropConstrainedForeignId('chemical_group_id');
            $table->dropConstrainedForeignId('uom_id');
            $table->dropColumn(['description', 'internal_reference', 'product_family', 'style_code', 'landed_cost', 'image_path', 'status']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('default_uom_id');
            $table->dropColumn('sort_order');
        });

        Schema::dropIfExists('integrations');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('trial_parameters');
        Schema::dropIfExists('org_units');
        Schema::dropIfExists('customer_grades');
        Schema::dropIfExists('chemical_groups');
    }
};
