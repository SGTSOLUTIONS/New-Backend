<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'invoice_no', 'invoice_date', 'invoice_amount',
        'received_amount', 'pending_amount', 'invoice_file',
        'payment_status', 'payment_date', 'payment_mode',
        'payment_reference', 'bank_name', 'cheque_no',
        'description', 'remarks', 'is_active'
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'payment_date' => 'date',
        'invoice_amount' => 'decimal:2',
        'received_amount' => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function payments()
    {
        return $this->hasMany(ProjectPayment::class);
    }

    public function documents()
    {
        return $this->morphMany(ProjectDocument::class, 'documentable');
    }

    protected static function booted()
    {
        static::saving(function ($invoice) {
            $invoice->pending_amount = max(0, $invoice->invoice_amount - $invoice->received_amount);
            if ($invoice->pending_amount <= 0) {
                $invoice->payment_status = 'paid';
            } elseif ($invoice->received_amount > 0) {
                $invoice->payment_status = 'partial';
            } else {
                $invoice->payment_status = 'unpaid';
            }
        });

        static::updating(function ($invoice) {
            if ($invoice->isDirty('invoice_file')) {
                $oldFile = $invoice->getOriginal('invoice_file');
                if ($oldFile && file_exists(public_path($oldFile))) {
                    unlink(public_path($oldFile));
                }
            }
        });

        static::deleted(function ($invoice) {
            if ($invoice->invoice_file && file_exists(public_path($invoice->invoice_file))) {
                unlink(public_path($invoice->invoice_file));
            }

            // Cascade-delete attached multi-file documents and their
            // physical files (see ProjectDocument::booted()).
            $invoice->documents()->get()->each->delete();

            if ($invoice->project) {
                $invoice->project->updateProjectTotals();
            }
        });

        static::saved(function ($invoice) {
            if ($invoice->project) {
                $invoice->project->updateProjectTotals();
            }
        });
    }

    public function getInvoiceFileUrlAttribute()
    {
        return $this->invoice_file ? asset($this->invoice_file) : null;
    }
}
