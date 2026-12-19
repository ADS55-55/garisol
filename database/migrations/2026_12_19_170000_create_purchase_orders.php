<?php

use App\Enums\ApprovalType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('po_date');
            $table->date('expected_on')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status')->default('pending_approval');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('qty', 14, 3);
            $table->decimal('rate', 14, 2);
            $table->decimal('qty_received', 14, 3)->default(0);
            $table->timestamps();
        });

        Schema::table('grns', function (Blueprint $table) {
            $table->foreignId('purchase_order_id')->nullable()->after('supplier_id')->constrained()->nullOnDelete();
        });

        Schema::table('grn_lines', function (Blueprint $table) {
            $table->foreignId('purchase_order_line_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });

        $fy = config('garrisol.fy_label', '26-27');
        DB::table('number_series')->insertOrIgnore([
            'key' => 'PO',
            'label' => 'Purchase order',
            'prefix' => 'GAR/PO/'.$fy.'/',
            'fy_label' => $fy,
            'next_number' => 1,
            'pad_length' => 4,
            'reset_rule' => 'yearly',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (DB::getDriverName() === 'mysql') {
            $values = implode(',', array_map(
                fn (ApprovalType $type) => "'".$type->value."'",
                ApprovalType::cases()
            ));
            DB::statement("ALTER TABLE approval_requests MODIFY COLUMN type ENUM({$values}) NOT NULL");
        }
    }

    public function down(): void
    {
        Schema::table('grn_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_line_id');
        });
        Schema::table('grns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_id');
        });
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        DB::table('number_series')->where('key', 'PO')->delete();
    }
};
