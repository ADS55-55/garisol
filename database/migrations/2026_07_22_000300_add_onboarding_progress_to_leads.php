<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedTinyInteger('onboarding_resume_step')->nullable()->after('status');
            $table->json('onboarding_draft')->nullable()->after('onboarding_resume_step');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['onboarding_resume_step', 'onboarding_draft']);
        });
    }
};
