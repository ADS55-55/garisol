<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use App\Models\Concerns\ScopedToOwner;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Customer extends BusinessModel implements HasMedia
{
    use InteractsWithMedia;
    use ScopedToOwner;

    protected function casts(): array
    {
        return [
            'bank_details' => 'array',
            'status' => CustomerStatus::class,
            'credit_limit' => 'decimal:2',
            'approved_at' => 'datetime',
            'grade_locked' => 'boolean',
            'grade_set_at' => 'datetime',
            'buyer_login_enabled' => 'boolean',
            'buyer_password' => 'hashed',
            'buyer_login_enabled_at' => 'datetime',
            'buyer_last_login_at' => 'datetime',
        ];
    }

    protected $hidden = [
        'buyer_password',
    ];

    public function hasBuyerLogin(): bool
    {
        return (bool) $this->buyer_login_enabled;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gst_cert')->singleFile();
        $this->addMediaCollection('pan')->singleFile();
        $this->addMediaCollection('cheque_leaf')->singleFile();
    }

    public function paymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    public function grade()
    {
        return $this->belongsTo(CustomerGrade::class, 'grade_id');
    }

    public function gradeSetBy()
    {
        return $this->belongsTo(User::class, 'grade_set_by_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function onboardedFromLead()
    {
        return $this->belongsTo(Lead::class, 'onboarded_from_lead_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function prices()
    {
        return $this->hasMany(CustomerPrice::class);
    }

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function paymentReceipts()
    {
        return $this->hasMany(PaymentReceipt::class);
    }

    public function creditDebitNotes()
    {
        return $this->hasMany(CreditDebitNote::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function approvalRequests()
    {
        return $this->morphMany(ApprovalRequest::class, 'entity');
    }
}
