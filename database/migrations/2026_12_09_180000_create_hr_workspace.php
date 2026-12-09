<?php

use App\Enums\ApprovalType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->date('dob')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_relation')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('org_units')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained('org_units')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('org_units')->nullOnDelete();
            $table->unsignedBigInteger('reporting_manager_id')->nullable();
            $table->date('date_of_joining')->nullable();
            $table->string('employment_type', 20)->default('full_time');
            $table->string('status', 20)->default('active');
            $table->string('bank_name')->nullable();
            $table->text('bank_account_no')->nullable();
            $table->string('ifsc')->nullable();
            $table->unsignedBigInteger('salary_structure_id')->nullable();
            $table->boolean('pf_applicable')->default(false);
            $table->text('uan')->nullable();
            $table->string('pf_account_no')->nullable();
            $table->boolean('esi_applicable')->default(false);
            $table->text('esi_no')->nullable();
            $table->date('exited_on')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('days_per_year')->default(0);
            $table->string('accrual', 20)->default('yearly');
            $table->unsignedSmallInteger('carry_forward_max')->default(0);
            $table->unsignedSmallInteger('attachment_after_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date');
            $table->string('name');
            $table->foreignId('branch_id')->nullable()->constrained('org_units')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 8)->nullable();
            $table->string('check_in', 8)->nullable();
            $table->string('check_out', 8)->nullable();
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_minutes')->default(0);
            $table->string('source', 20)->default('manual');
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('correction_reason')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'attendance_date']);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('entitled', 6, 1)->default(0);
            $table->decimal('opening', 6, 1)->default(0);
            $table->decimal('accrued', 6, 1)->default(0);
            $table->decimal('used', 6, 1)->default(0);
            $table->decimal('adjusted', 6, 1)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('days', 6, 1);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('approval_id')->nullable()->constrained('approval_requests')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('salary_structures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('monthly', 14, 2)->default(0);
            $table->json('heads')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['month', 'year']);
        });

        Schema::create('payroll_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('monthly', 14, 2)->default(0);
            $table->decimal('paid_days', 6, 1)->default(0);
            $table->decimal('lop_days', 6, 1)->default(0);
            $table->json('heads')->nullable();
            $table->decimal('gross', 14, 2)->default(0);
            $table->decimal('pf_ee', 14, 2)->default(0);
            $table->decimal('pf_er', 14, 2)->default(0);
            $table->decimal('esi_ee', 14, 2)->default(0);
            $table->decimal('esi_er', 14, 2)->default(0);
            $table->decimal('pt', 14, 2)->default(0);
            $table->decimal('net', 14, 2)->default(0);
            $table->boolean('final_settlement')->default(false);
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
        });

        Schema::create('employee_exits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('resignation_date')->nullable();
            $table->unsignedSmallInteger('notice_days')->default(30);
            $table->date('proposed_last_day')->nullable();
            $table->date('actual_last_day')->nullable();
            $table->string('exit_type', 30)->default('resignation');
            $table->string('attrition_category')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('new_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('notice_period');
            $table->text('handover_note')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 40)->default('Policy');
            $table->string('audience', 40)->default('all');
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_document_acks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->unique(['hr_document_id', 'employee_id']);
        });

        DB::table('leave_types')->insert([
            ['name' => 'Casual', 'days_per_year' => 12, 'accrual' => 'monthly', 'carry_forward_max' => 0, 'attachment_after_days' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Sick', 'days_per_year' => 7, 'accrual' => 'yearly', 'carry_forward_max' => 0, 'attachment_after_days' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Earned', 'days_per_year' => 15, 'accrual' => 'monthly', 'carry_forward_max' => 30, 'attachment_after_days' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('salary_structures')->insert([
            'name' => 'Staff',
            'monthly' => 0,
            'heads' => json_encode([
                ['name' => 'Basic', 'type' => 'earning', 'rule' => 'Fixed'],
                ['name' => 'HRA', 'type' => 'earning', 'rule' => '50% of basic'],
                ['name' => 'PF (EE)', 'type' => 'deduction', 'rule' => '12% of PF wages, cap ₹15,000'],
                ['name' => 'ESI (EE)', 'type' => 'deduction', 'rule' => '0.75% if gross ≤ ₹21,000'],
                ['name' => 'Professional tax', 'type' => 'deduction', 'rule' => 'Slab'],
            ]),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('permissions')) {
            $permId = DB::table('permissions')->where('name', 'hr.salary.view')->value('id');
            if (! $permId) {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => 'hr.salary.view',
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $roleIds = DB::table('roles')->whereIn('name', ['ADMIN', 'HR'])->pluck('id');
            foreach ($roleIds as $roleId) {
                $exists = DB::table('role_has_permissions')
                    ->where('permission_id', $permId)
                    ->where('role_id', $roleId)
                    ->exists();
                if (! $exists) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $permId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }

        if (DB::getDriverName() === 'mysql') {
            $values = implode(',', array_map(
                fn (ApprovalType $type) => "'".$type->value."'",
                ApprovalType::cases()
            ));
            DB::statement("ALTER TABLE approval_requests MODIFY COLUMN type ENUM({$values}) NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_document_acks');
        Schema::dropIfExists('hr_documents');
        Schema::dropIfExists('employee_exits');
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('attendance_days');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('employees');
    }
};
