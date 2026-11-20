<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Employee;
use App\Models\User;

class EmployeePayslip extends Model
{
    protected $fillable = [
        'employee_id',
        'month',
        'year',
        'file_path',
        'gross_salary',
        'deductions',
        'net_salary',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'gross_salary' => 'decimal:2',
            'deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    // Employee relationship
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    // Admin who uploaded the payslip
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
