<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class VisitReport extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'overdue_at' => 'datetime',
            'dead_at' => 'datetime',
            'override_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(VisitReportEvent::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'submitted_late' => 'Submitted late',
            'overdue' => 'Overdue',
            'dead' => 'Dead',
            'submitted' => 'Submitted',
            default => 'Open',
        };
    }

    public function countdownLabel(): string
    {
        if (in_array($this->status, ['submitted', 'submitted_late'], true)) {
            return 'Submitted';
        }
        if ($this->status === 'dead') {
            return 'Dead';
        }
        if (! $this->deadline_at) {
            return '—';
        }
        if (now()->lt($this->deadline_at)) {
            return $this->deadline_at->diffForHumans(now(), [
                'syntax' => CarbonInterface::DIFF_ABSOLUTE,
                'parts' => 2,
            ]).' left';
        }

        return 'Overdue';
    }
}
