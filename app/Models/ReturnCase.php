<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnCase extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'replacement_needed' => 'boolean',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(CreditDebitNote::class, 'note_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stageIndex(): int
    {
        $stages = ['requested', 'received', 'inspected', 'verified', 'replaced', 'closed'];
        $index = array_search($this->stage, $stages, true);

        return $index === false ? 0 : (int) $index;
    }
}
