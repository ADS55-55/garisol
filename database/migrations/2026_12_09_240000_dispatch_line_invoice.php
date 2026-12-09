<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dispatch_lines', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('so_line_id')->constrained('invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dispatch_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
        });
    }
};
