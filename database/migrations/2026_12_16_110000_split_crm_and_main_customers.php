<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('in_main_book')->default(true)->after('status');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('promoted_at')->nullable()->after('status');
            $table->foreignId('crm_customer_id')->nullable()->after('converted_customer_id')->constrained('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('crm_customer_id');
            $table->dropColumn('promoted_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('in_main_book');
        });
    }
};
