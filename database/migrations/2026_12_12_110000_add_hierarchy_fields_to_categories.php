<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('hsn_code', 20)->nullable();
            $table->decimal('gst_rate_pct', 5, 2)->nullable();
            $table->json('pack_sizes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['hsn_code', 'gst_rate_pct', 'pack_sizes']);
        });
    }
};
