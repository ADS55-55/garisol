<?php

use App\Enums\FollowUpType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->string('follow_up_type', 20)->nullable()->after('follow_up_owner_id');
            $table->index('follow_up_type');
        });

        // Backfill open follow-ups so the admin board can filter immediately.
        DB::table('visits')
            ->whereNotNull('next_action_date')
            ->whereNull('follow_up_type')
            ->whereNotNull('lead_id')
            ->update(['follow_up_type' => FollowUpType::VISIT->value]);

        DB::table('visits')
            ->whereNotNull('next_action_date')
            ->whereNull('follow_up_type')
            ->whereNotNull('customer_id')
            ->update(['follow_up_type' => FollowUpType::BILLING->value]);
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropIndex(['follow_up_type']);
            $table->dropColumn('follow_up_type');
        });
    }
};
