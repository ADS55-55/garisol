<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Models\Concerns\ScopedToOwner;

class Lead extends BusinessModel
{
    use ScopedToOwner;

    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'promoted_at' => 'datetime',
            'sample_given_at' => 'datetime',
            'products_discussed' => 'array',
            'onboarding_draft' => 'array',
            'onboarding_resume_step' => 'integer',
        ];
    }

    protected function ownershipColumn(): string
    {
        return 'met_by_id';
    }

    public function metBy()
    {
        return $this->belongsTo(User::class, 'met_by_id');
    }

    public function crmCustomer()
    {
        return $this->belongsTo(Customer::class, 'crm_customer_id');
    }

    public function convertedCustomer()
    {
        return $this->belongsTo(Customer::class, 'converted_customer_id');
    }

    public function onboardedCustomer()
    {
        return $this->hasOne(Customer::class, 'onboarded_from_lead_id');
    }

    public function leadSource()
    {
        return $this->belongsTo(LeadSource::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function samples()
    {
        return $this->hasMany(Sample::class);
    }

    public function hasReceivedSample(): bool
    {
        if ($this->sample_given_at) {
            return true;
        }

        return $this->samples()->where('sample_given', true)->exists();
    }

    public function approvalRequests()
    {
        return $this->morphMany(ApprovalRequest::class, 'entity');
    }
}
