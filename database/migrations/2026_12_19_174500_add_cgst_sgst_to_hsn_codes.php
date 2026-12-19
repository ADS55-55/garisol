<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hsn_codes', function (Blueprint $table) {
            $table->decimal('cgst_pct', 5, 2)->default(0)->after('code');
            $table->decimal('sgst_pct', 5, 2)->default(0)->after('cgst_pct');
        });

        DB::table('hsn_codes')->orderBy('id')->lazy()->each(function (object $row): void {
            $total = round((float) $row->intra_gst_pct, 2);
            $cgst = round($total / 2, 2);
            $sgst = round($total - $cgst, 2);

            DB::table('hsn_codes')->where('id', $row->id)->update([
                'cgst_pct' => $cgst,
                'sgst_pct' => $sgst,
                'inter_gst_pct' => $total,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('hsn_codes', function (Blueprint $table) {
            $table->dropColumn(['cgst_pct', 'sgst_pct']);
        });
    }
};
