<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectIncome extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'income_title', 'description', 'amount', 'income_date',
        'invoice_no', 'invoice_date', 'invoice_file',
        'payment_status', 'payment_date', 'payment_reference', 'payment_mode',
        'received_from', 'remarks'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'income_date' => 'date',
        'invoice_date' => 'date',
        'payment_date' => 'date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // Boot method to update project totals
    protected static function booted()
    {
        static::saved(function ($income) {
            if ($income->project) {
                $income->project->updateFinancials();
            }
        });

        static::deleted(function ($income) {
            if ($income->project) {
                $income->project->updateFinancials();
            }
        });
    }
}
