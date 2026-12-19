<?php

use App\Models\LedgerAccount;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journals', function (Blueprint $table) {
            $table->date('reverse_date')->nullable()->after('journal_date');
            $table->boolean('publish_reverse_on_date')->default(false)->after('reverse_date');
            $table->string('reporting_method')->default('accrual_and_cash')->after('notes');
        });

        Schema::table('journal_lines', function (Blueprint $table) {
            $table->string('contact_name')->nullable()->after('description');
        });

        LedgerAccount::ensureSystemAccounts();
    }

    public function down(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->dropColumn('contact_name');
        });

        Schema::table('journals', function (Blueprint $table) {
            $table->dropColumn(['reverse_date', 'publish_reverse_on_date', 'reporting_method']);
        });
    }
};
