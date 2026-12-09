<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispatches', function (Blueprint $table) {
            $table->foreignId('assigned_employee_id')->nullable()->after('driver_name')->constrained('employees')->nullOnDelete();
            $table->string('delivery_status', 30)->nullable()->after('assigned_employee_id');
            $table->string('slot', 40)->nullable()->after('delivery_status');
            $table->date('scheduled_on')->nullable()->after('slot');
            $table->string('receiver_name')->nullable();
            $table->string('receiver_designation')->nullable();
            $table->string('handover', 20)->nullable();
            $table->timestamp('pod_at')->nullable();
            $table->string('fail_reason')->nullable();
            $table->text('fail_details')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('pod_remarks')->nullable();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->text('reschedule_note')->nullable();
            $table->text('delivery_instructions')->nullable();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->text('delivery_instructions')->nullable();
        });

        Schema::create('customer_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_uploads');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('delivery_instructions');
        });
        Schema::table('dispatches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_employee_id');
            $table->dropColumn([
                'delivery_status', 'slot', 'scheduled_on', 'receiver_name', 'receiver_designation',
                'handover', 'pod_at', 'fail_reason', 'fail_details', 'failed_at', 'pod_remarks',
                'latitude', 'longitude', 'reschedule_note', 'delivery_instructions',
            ]);
        });
    }
};
