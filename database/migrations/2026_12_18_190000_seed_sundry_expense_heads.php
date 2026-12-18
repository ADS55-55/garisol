<?php

use App\Models\ExpenseHead;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['Electricity', 'Salary', 'Rent'] as $name) {
            ExpenseHead::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true],
            );
        }
    }

    public function down(): void
    {
        ExpenseHead::query()->whereIn('name', ['Electricity', 'Salary', 'Rent'])->delete();
    }
};
