<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY user_type ENUM('ADMIN', 'SALES_HEAD', 'IN_HOUSE_SALES', 'AGENT', 'INVENTORY', 'ACCOUNTS', 'HR') NOT NULL DEFAULT 'IN_HOUSE_SALES'");
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY user_type ENUM('ADMIN', 'SALES_HEAD', 'IN_HOUSE_SALES', 'AGENT', 'INVENTORY', 'ACCOUNTS') NOT NULL DEFAULT 'IN_HOUSE_SALES'");
    }
};
