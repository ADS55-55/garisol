<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'date_of_joining' => 'date',
            'exited_on' => 'date',
            'pf_applicable' => 'boolean',
            'esi_applicable' => 'boolean',
            'bank_account_no' => 'encrypted',
            'uan' => 'encrypted',
            'esi_no' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reporting_manager_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(AttendanceDay::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function exits(): HasMany
    {
        return $this->hasMany(EmployeeExit::class);
    }

    public function structure(): BelongsTo
    {
        return $this->belongsTo(SalaryStructure::class, 'salary_structure_id');
    }
}
