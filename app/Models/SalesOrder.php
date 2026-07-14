<?php

namespace App\Models;

use App\Enums\SalesOrderStatus;
use App\Models\Concerns\ScopedToOwner;

class SalesOrder extends BusinessModel
{
    use ScopedToOwner;

    protected function casts(): array
    {
        return [
            'status' => SalesOrderStatus::class,
            'order_date' => 'date',
            'total_taxable' => 'decimal:2',
            'total_gst' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function lines()
    {
        return $this->hasMany(SalesOrderLine::class, 'so_id');
    }

    public function dispatches()
    {
        return $this->hasMany(Dispatch::class, 'so_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'so_id');
    }

    public function approvalRequests()
    {
        return $this->morphMany(ApprovalRequest::class, 'entity');
    }

    public function isBlocked(): bool
    {
        return $this->status === SalesOrderStatus::PENDING_APPROVAL;
    }
}
