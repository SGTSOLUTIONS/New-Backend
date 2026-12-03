<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSalary extends Model
{
    protected $fillable = [
        'employee_id',
        'basic_salary',
        'hra',
        'allowances',
        'gross_salary',
        'pf',
        'esi',
        'professional_tax',
        'lop', // <-- ADDED LOP
        'other_deductions',
        'net_salary',
        'effective_from',
        'effective_to',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'hra' => 'decimal:2',
            'allowances' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'pf' => 'decimal:2',
            'esi' => 'decimal:2',
            'professional_tax' => 'decimal:2',
            'lop' => 'decimal:2', // <-- ADDED LOP CAST
            'other_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
