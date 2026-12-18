<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('samples', function (Blueprint $table) {
            $table->foreignId('lead_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->decimal('unit_cost', 14, 2)->nullable()->after('unit');
            $table->boolean('sample_given')->default(false)->after('converted_to_order');
            $table->timestamp('sample_given_at')->nullable()->after('sample_given');
            $table->text('feedback_needed')->nullable()->after('remarks');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('sample_given_at')->nullable()->after('promoted_at');
        });
    }

    public function down(): void
    {
        Schema::table('samples', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lead_id');
            $table->dropColumn(['unit_cost', 'sample_given', 'sample_given_at', 'feedback_needed']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('sample_given_at');
        });
    }
};
