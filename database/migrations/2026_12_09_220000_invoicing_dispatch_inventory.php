<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->foreignId('so_line_id')->nullable()->after('invoice_id')->constrained('sales_order_lines')->nullOnDelete();
        });

        Schema::table('dispatches', function (Blueprint $table) {
            $table->string('transporter')->nullable();
            $table->string('driver_phone', 30)->nullable();
            $table->dateTime('dispatched_at')->nullable();
            $table->string('delivery_priority', 20)->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
        });

        Schema::table('grns', function (Blueprint $table) {
            $table->string('inward_type', 40)->default('third_party');
            $table->foreignId('return_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
        });

        Schema::create('batch_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('pack_size_id')->nullable();
            $table->string('pack_label');
            $table->decimal('pack_qty', 14, 3);
            $table->decimal('count', 14, 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_packs');

        Schema::table('grns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('return_invoice_id');
            $table->dropColumn('inward_type');
        });

        Schema::table('dispatches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropColumn(['transporter', 'driver_phone', 'dispatched_at', 'delivery_priority']);
        });

        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('so_line_id');
        });
    }
};
