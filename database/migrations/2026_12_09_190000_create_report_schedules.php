<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('report_key', 12);
            $table->json('filters')->nullable();
            $table->string('frequency', 16)->default('daily');
            $table->string('run_time', 5)->default('19:00');
            $table->unsignedTinyInteger('weekday')->nullable();
            $table->unsignedTinyInteger('month_day')->nullable();
            $table->string('format', 12)->default('pdf');
            $table->json('recipient_ids')->nullable();
            $table->text('extra_emails')->nullable();
            $table->text('whatsapp_numbers')->nullable();
            $table->json('channels')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('report_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('report_key', 12);
            $table->timestamp('ran_at');
            $table->string('email_status', 20)->nullable();
            $table->string('whatsapp_status', 20)->nullable();
            $table->text('error')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_runs');
        Schema::dropIfExists('report_schedules');
    }
};
