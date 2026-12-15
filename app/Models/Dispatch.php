<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\DispatchStatus;

class Dispatch extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'dispatch_date' => 'date',
            'dispatched_at' => 'datetime',
            'scheduled_on' => 'date',
            'status' => DispatchStatus::class,
            'delivery_status' => DeliveryStatus::class,
            'pod_at' => 'datetime',
            'failed_at' => 'datetime',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
        ];
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function lines()
    {
        return $this->hasMany(DispatchLine::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function assignee()
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
