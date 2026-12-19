<?php

namespace App\Models;

class Journal extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'journal_date' => 'date',
            'reverse_date' => 'date',
            'publish_reverse_on_date' => 'boolean',
        ];
    }

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public static function nextNumber(): string
    {
        $last = (int) static::withTrashed()->max('id');

        return 'JNL-'.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
