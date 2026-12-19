<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('samples', function (Blueprint $table) {
            $table->string('delivery_note_no')->nullable()->after('sample_given_at');
            $table->timestamp('dispatched_at')->nullable()->after('delivery_note_no');
        });
    }

    public function down(): void
    {
        Schema::table('samples', function (Blueprint $table) {
            $table->dropColumn(['delivery_note_no', 'dispatched_at']);
        });
    }
};
