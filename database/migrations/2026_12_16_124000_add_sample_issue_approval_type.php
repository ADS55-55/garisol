<?php

use App\Enums\ApprovalType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $values = implode(',', array_map(
            fn (ApprovalType $type) => "'".$type->value."'",
            ApprovalType::cases()
        ));
        DB::statement("ALTER TABLE approval_requests MODIFY COLUMN type ENUM({$values}) NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $values = implode(',', array_map(
            fn (ApprovalType $type) => "'".$type->value."'",
            array_filter(ApprovalType::cases(), fn (ApprovalType $type) => $type !== ApprovalType::SAMPLE_ISSUE)
        ));
        DB::statement("ALTER TABLE approval_requests MODIFY COLUMN type ENUM({$values}) NOT NULL");
    }
};
