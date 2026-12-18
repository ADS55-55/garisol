<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_heads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->change();
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->string('kind')->default('grn')->after('supplier_id');
            $table->string('mode')->nullable()->after('amount');
            $table->foreignId('expense_head_id')->nullable()->after('mode')->constrained('expense_heads')->nullOnDelete();
        });

        Schema::create('supplier_payment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grn_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_lines');
        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('expense_head_id');
            $table->dropColumn(['kind', 'mode']);
        });
        Schema::dropIfExists('expense_heads');
    }
};
