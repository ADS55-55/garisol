<?php

namespace App\Models;

use App\Enums\FollowUpType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\Concerns\ScopedToOwner;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Visit extends BusinessModel implements HasMedia
{
    use InteractsWithMedia;
    use ScopedToOwner;

    protected function casts(): array
    {
        return [
            'visit_type' => VisitType::class,
            'outcome' => VisitOutcome::class,
            'follow_up_type' => FollowUpType::class,
            'visit_date' => 'datetime',
            'products_discussed' => 'array',
            'next_action_date' => 'date',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments');
    }

    protected function ownershipColumn(): string
    {
        return 'by_id';
    }

    protected static function booted(): void
    {
        static::saving(function (self $visit): void {
            if (($visit->customer_id === null) === ($visit->lead_id === null)) {
                throw new \InvalidArgumentException('A visit must belong to exactly one customer or lead.');
            }
        });
    }

    public function by()
    {
        return $this->belongsTo(User::class, 'by_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function parentVisit()
    {
        return $this->belongsTo(self::class, 'parent_visit_id');
    }

    public function followUps()
    {
        return $this->hasMany(self::class, 'parent_visit_id');
    }

    public function report()
    {
        return $this->hasOne(VisitReport::class);
    }

    public function followUpOwner()
    {
        return $this->belongsTo(User::class, 'follow_up_owner_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }

    public function productNames(): array
    {
        $ids = collect($this->products_discussed ?? [])->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->all();
        if ($ids === []) {
            return array_values(array_filter($this->products_discussed ?? [], fn ($v) => is_string($v)));
        }

        return Product::query()->whereIn('id', $ids)->pluck('name')->all();
    }
}
