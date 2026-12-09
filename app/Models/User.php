<?php

namespace App\Models;

use App\Enums\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'user_type',
        'phone',
        'employee_code',
        'reporting_manager_id',
        'agency_name',
        'commission_pct',
        'territory',
        'joining_date',
        'agreement_valid_till',
        'department_id',
        'designation_id',
        'branch_id',
        'hr_profile_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'joining_date' => 'date',
            'agreement_valid_till' => 'date',
            'password' => 'hashed',
            'user_type' => UserType::class,
            'commission_pct' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reporting_manager_id');
    }

    public function reportees(): HasMany
    {
        return $this->hasMany(self::class, 'reporting_manager_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'department_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'designation_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'branch_id');
    }

    public function ownedCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'owner_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'owner_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'by_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(Target::class);
    }
}
