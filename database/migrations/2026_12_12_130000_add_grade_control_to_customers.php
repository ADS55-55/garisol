<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('grade_locked')->default(false)->after('grade_id');
            $table->foreignId('grade_set_by_id')->nullable()->after('grade_locked')->constrained('users')->nullOnDelete();
            $table->timestamp('grade_set_at')->nullable()->after('grade_set_by_id');
            $table->text('grade_reason')->nullable()->after('grade_set_at');
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('auto_approval_note')->nullable()->after('remarks');
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $permission = Permission::findOrCreate('customers.grade');
        foreach (['ADMIN', 'SALES_HEAD', 'MANAGEMENT'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($permission);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn('auto_approval_note');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grade_set_by_id');
            $table->dropColumn(['grade_locked', 'grade_set_at', 'grade_reason']);
        });
    }
};
