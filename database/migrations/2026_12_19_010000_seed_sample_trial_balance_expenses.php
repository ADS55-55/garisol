<?php

use App\Models\ExpenseHead;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (SupplierPayment::query()->where('kind', 'sundry')->exists()) {
            return;
        }

        $user = User::query()->orderBy('id')->first();
        if (! $user) {
            return;
        }

        $amounts = [
            'Electricity' => 8400,
            'Salary' => 45000,
            'Rent' => 18000,
        ];

        foreach ($amounts as $name => $amount) {
            $head = ExpenseHead::query()->where('name', $name)->first();
            if (! $head) {
                continue;
            }
            SupplierPayment::query()->create([
                'supplier_id' => null,
                'kind' => 'sundry',
                'payment_date' => now()->subDays(4)->toDateString(),
                'amount' => $amount,
                'mode' => 'NEFT',
                'expense_head_id' => $head->id,
                'reference' => 'TB-SAMPLE-'.strtoupper(substr($name, 0, 3)),
                'recorded_by_id' => $user->id,
            ]);
        }
    }

    public function down(): void
    {
        SupplierPayment::query()->where('reference', 'like', 'TB-SAMPLE-%')->delete();
    }
};
