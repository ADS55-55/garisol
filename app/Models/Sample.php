<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sample extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'closed_at' => 'datetime',
            'converted_to_order' => 'boolean',
            'sample_given' => 'boolean',
            'sample_given_at' => 'datetime',
            'dispatched_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function packSize(): BelongsTo
    {
        return $this->belongsTo(ProductPackSize::class, 'pack_size_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SampleVersion::class)->orderBy('id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function approvalRequests(): MorphMany
    {
        return $this->morphMany(ApprovalRequest::class, 'entity');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function groupLines(): EloquentCollection
    {
        $query = static::query()
            ->with(['product', 'packSize'])
            ->orderBy('id');

        if ($this->sample_group) {
            return $query->where('sample_group', $this->sample_group)->get();
        }

        $window = static::query()
            ->with(['product', 'packSize'])
            ->where('created_by', $this->created_by)
            ->whereBetween('created_at', [
                $this->created_at?->copy()->subSeconds(90),
                $this->created_at?->copy()->addSeconds(90),
            ])
            ->when(
                $this->lead_id,
                fn ($q) => $q->where('lead_id', $this->lead_id),
                fn ($q) => $q->where('customer_id', $this->customer_id),
            )
            ->orderBy('id')
            ->get();

        return $window->isNotEmpty() ? $window : static::query()->with(['product', 'packSize'])->whereKey($this->id)->get();
    }
}
