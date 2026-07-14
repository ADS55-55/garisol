<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class ApprovalRequest extends BusinessModel implements HasMedia
{
    use InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'type' => ApprovalType::class,
            'status' => ApprovalStatus::class,
            'payload' => 'array',
            'context_snapshot' => 'array',
            'resolved_value' => 'array',
            'l1_at' => 'datetime',
            'l2_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gst_cert')->singleFile();
        $this->addMediaCollection('pan')->singleFile();
        $this->addMediaCollection('cheque_leaf')->singleFile();
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function l1By()
    {
        return $this->belongsTo(User::class, 'l1_by_id');
    }

    public function l2By()
    {
        return $this->belongsTo(User::class, 'l2_by_id');
    }

    public function entity()
    {
        return $this->morphTo();
    }
}
