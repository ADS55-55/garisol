<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Buyer portal identity — same row as {@see Customer}, separate auth guard.
 */
class Buyer extends Authenticatable
{
    use SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'buyer_password',
        'buyer_login_enabled',
        'buyer_login_enabled_at',
        'buyer_last_login_at',
    ];

    protected $hidden = [
        'buyer_password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'status' => CustomerStatus::class,
            'credit_limit' => 'decimal:2',
            'buyer_login_enabled' => 'boolean',
            'buyer_password' => 'hashed',
            'buyer_login_enabled_at' => 'datetime',
            'buyer_last_login_at' => 'datetime',
            'bank_details' => 'array',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'buyer_password';
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->buyer_password ?? '');
    }

    public function customer(): Customer
    {
        return Customer::query()->findOrFail($this->id);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function paymentTerm(): BelongsTo
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'customer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'customer_id');
    }

    public function paymentReceipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class, 'customer_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CustomerPrice::class, 'customer_id');
    }

    public function canAccessPortal(): bool
    {
        return (bool) $this->buyer_login_enabled
            && filled($this->getAuthPassword())
            && $this->status === CustomerStatus::ACTIVE;
    }
}
