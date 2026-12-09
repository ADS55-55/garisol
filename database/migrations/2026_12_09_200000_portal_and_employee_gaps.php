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
        Schema::create('visit_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('deadline_at');
            $table->string('status', 20)->default('open');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('summary')->nullable();
            $table->text('late_reason')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('overdue_at')->nullable();
            $table->timestamp('dead_at')->nullable();
            $table->text('override_reason')->nullable();
            $table->foreignId('override_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('override_at')->nullable();
            $table->timestamps();
        });

        Schema::create('visit_report_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_report_id')->constrained()->cascadeOnDelete();
            $table->string('event', 30);
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('deadline_at');
            $table->timestamp('happened_at');
            $table->timestamps();
        });

        Schema::create('payment_commitments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('expected_on');
            $table->string('mode', 20);
            $table->date('follow_up_on');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::table('employee_exits', function (Blueprint $table) {
            $table->timestamp('ack_requested_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('approval_id')->nullable()->constrained('approval_requests')->nullOnDelete();
        });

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
        Schema::table('employee_exits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approval_id');
            $table->dropColumn(['ack_requested_at', 'acknowledged_at']);
        });
        Schema::dropIfExists('payment_commitments');
        Schema::dropIfExists('visit_report_events');
        Schema::dropIfExists('visit_reports');
    }
};
