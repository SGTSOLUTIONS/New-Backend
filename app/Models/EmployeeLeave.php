<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLeave extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type',
        'leave_category',
        'from_date',
        'to_date',
        'from_day_duration',
        'to_day_duration',
        'total_days',
        'status',
        'remarks',
        'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'total_days' => 'decimal:1',
        ];
    }

    // FORCE the duration fields into the JSON response
    public function toArray()
    {
        $array = parent::toArray();

        $array['from_day_duration'] = $this->from_day_duration;
        $array['to_day_duration'] = $this->to_day_duration;

        return $array;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
