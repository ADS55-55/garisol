<?php

namespace App\Models;

use App\Enums\NoteStatus;
use App\Enums\NoteType;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class CreditDebitNote extends BusinessModel implements HasMedia
{
    use InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'type' => NoteType::class,
            'amount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('evidence');
    }

    public function getStatusEnumAttribute(): NoteStatus
    {
        return NoteStatus::tryFrom((string) $this->status) ?? NoteStatus::PENDING;
    }

    public function totalAmount(): float
    {
        return round((float) $this->amount + (float) $this->gst_amount, 2);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function approvalRequest()
    {
        return $this->belongsTo(ApprovalRequest::class);
    }
}
