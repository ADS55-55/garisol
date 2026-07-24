<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('buyer_login_enabled')->default(false)->after('bounced_count');
            $table->string('buyer_password')->nullable()->after('buyer_login_enabled');
            $table->timestamp('buyer_login_enabled_at')->nullable()->after('buyer_password');
            $table->timestamp('buyer_last_login_at')->nullable()->after('buyer_login_enabled_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'buyer_login_enabled',
                'buyer_password',
                'buyer_login_enabled_at',
                'buyer_last_login_at',
            ]);
        });
    }
};
