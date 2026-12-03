<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'employee_code',
        'uan_number',       // Added
        'esi_number',       // Added
        'bank_name',        // Added
        'account_number',   // Added
        'date_of_birth',
        'gender',
        'department',
        'designation',
        'joining_date',
        'employment_status',
        'emergency_contact',
        'emergency_contact_name',
        'emergency_contact_relationship',
        'permanent_address',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'joining_date' => 'date',
        ];
    }

    // Employee belongs to User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Employee has multiple salary records
    public function salaries(): HasMany
    {
        return $this->hasMany(EmployeeSalary::class);
    }

    // Latest salary revision
    public function latestSalary(): HasOne
    {
        return $this->hasOne(EmployeeSalary::class)
            ->latestOfMany('effective_from');
    }

    // Employee has multiple attendance records
    public function attendances(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }

    // Employee has multiple leave records
    public function leaves(): HasMany
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    // Employee has multiple payslip records
    public function payslips(): HasMany
    {
        return $this->hasMany(EmployeePayslip::class);
    }

    // Latest payslip
    public function latestPayslip(): HasOne
    {
        return $this->hasOne(EmployeePayslip::class)
            ->latestOfMany('id');
    }

    // Employee has multiple documents
    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }
}
