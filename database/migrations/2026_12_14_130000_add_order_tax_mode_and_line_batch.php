<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('tax_mode', 20)->nullable()->after('remarks');
        });

        Schema::table('sales_order_lines', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('product_id')->constrained('stock_batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales_order_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('batch_id');
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn('tax_mode');
        });
    }
};
