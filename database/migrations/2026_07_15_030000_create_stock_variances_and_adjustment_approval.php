<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_variances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('stock_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('system_qty', 12, 3);
            $table->decimal('counted_qty', 12, 3);
            $table->decimal('variance_qty', 12, 3);
            $table->decimal('variance_value', 14, 2)->default(0);
            $table->decimal('variance_pct', 8, 2)->default(0);
            $table->text('note');
            $table->foreignId('counted_by_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->foreignId('approval_request_id')->nullable()->constrained('approval_requests')->nullOnDelete();
            $table->string('status', 30)->default('POSTED'); // POSTED | PENDING_APPROVAL | REJECTED
            $table->timestamps();
            $table->softDeletes();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE approval_requests MODIFY COLUMN type ENUM(
                'NEW_CUSTOMER','PRICE_VARIANCE','CREDIT_BREACH','CREDIT_PERIOD','SPECIAL_RATE',
                'CREDIT_NOTE','DEBIT_NOTE','STOCK_WRITEOFF','STOCK_ADJUSTMENT'
            ) NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_variances');

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE approval_requests MODIFY COLUMN type ENUM(
                'NEW_CUSTOMER','PRICE_VARIANCE','CREDIT_BREACH','CREDIT_PERIOD','SPECIAL_RATE',
                'CREDIT_NOTE','DEBIT_NOTE','STOCK_WRITEOFF'
            ) NOT NULL");
        }
    }
};
