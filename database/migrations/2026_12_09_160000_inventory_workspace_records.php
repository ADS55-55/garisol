<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('samples', function (Blueprint $table) {
            $table->id();
            $table->string('sample_no')->unique();
            $table->string('direction', 20)->default('received');
            $table->string('source', 40)->default('supplier');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->foreignId('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('salesperson_name')->nullable();
            $table->decimal('qty', 14, 3)->default(0);
            $table->string('unit', 20)->default('kg');
            $table->string('pack_description')->nullable();
            $table->string('custody')->nullable();
            $table->string('status', 32)->default('received');
            $table->string('party')->nullable();
            $table->string('result')->nullable();
            $table->string('version_label', 20)->default('V1');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sample_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_id')->constrained()->cascadeOnDelete();
            $table->string('label', 20);
            $table->string('party')->nullable();
            $table->text('summary')->nullable();
            $table->text('observations')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('outcome')->nullable();
            $table->string('result')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->json('scores')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('return_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_no')->unique();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('product_label');
            $table->string('batch_label')->nullable();
            $table->decimal('qty', 14, 3)->default(0);
            $table->string('condition', 40)->default('good');
            $table->text('reason')->nullable();
            $table->boolean('replacement_needed')->default(false);
            $table->string('accounts_adjustment', 20)->default('none');
            $table->string('stage', 20)->default('requested');
            $table->foreignId('note_id')->nullable()->constrained('credit_debit_notes')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['product_id', 'created_at'], 'stock_movements_product_created_idx');
            $table->index(['batch_id', 'created_at'], 'stock_movements_batch_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_product_created_idx');
            $table->dropIndex('stock_movements_batch_created_idx');
        });

        Schema::dropIfExists('return_cases');
        Schema::dropIfExists('sample_versions');
        Schema::dropIfExists('samples');
    }
};
