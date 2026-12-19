<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->foreignId('pack_size_id')->nullable()->after('product_id')->constrained('product_pack_sizes')->nullOnDelete();
            $table->string('pack_label')->nullable()->after('pack_size_id');
            $table->decimal('pack_each', 14, 3)->nullable()->after('pack_label');
            $table->decimal('pack_count', 14, 3)->nullable()->after('pack_each');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pack_size_id');
            $table->dropColumn(['pack_label', 'pack_each', 'pack_count']);
        });
    }
};
