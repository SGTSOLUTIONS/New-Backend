<?php
// app/Models/ProjectInvoice.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'invoice_no',
        'invoice_date',
        'invoice_amount',
        'received_amount',
        'pending_amount',
        'invoice_file',
        'payment_status',
        'payment_date',
        'payment_mode',
        'payment_reference',
        'bank_name',
        'cheque_no',
        'description',
        'remarks',
        'is_active'
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'payment_date' => 'date',
        'invoice_amount' => 'decimal:2',
        'received_amount' => 'decimal:2',
        'pending_amount' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    // Relationships
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function payments()
    {
        return $this->hasMany(ProjectPayment::class);
    }

    // Accessor to get full URL of invoice file
    public function getInvoiceFileUrlAttribute()
    {
        if ($this->invoice_file) {
            return asset('storage/' . $this->invoice_file);
        }
        return null;
    }

    // Boot method to auto-calculate pending amount
    protected static function booted()
    {
        static::saving(function ($invoice) {
            $invoice->pending_amount = $invoice->invoice_amount - $invoice->received_amount;

            // Auto-update payment status
            if ($invoice->pending_amount <= 0) {
                $invoice->payment_status = 'paid';
            } elseif ($invoice->received_amount > 0 && $invoice->pending_amount > 0) {
                $invoice->payment_status = 'partial';
            } else {
                $invoice->payment_status = 'unpaid';
            }
        });

        static::saved(function ($invoice) {
            if ($invoice->project) {
                $invoice->project->updateProjectTotals();
            }
        });

        static::deleted(function ($invoice) {
            if ($invoice->project) {
                $invoice->project->updateProjectTotals();
            }
        });
    }

    // Scopes
    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePartial($query)
    {
        return $query->where('payment_status', 'partial');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Helper method to add payment
    public function addPayment($amount, $paymentData = [])
    {
        $this->received_amount += $amount;
        $this->save();

        return $this->payments()->create([
            'project_id' => $this->project_id,
            'amount' => $amount,
            'payment_date' => $paymentData['payment_date'] ?? now(),
            'payment_mode' => $paymentData['payment_mode'] ?? 'cash',
            'reference_no' => $paymentData['reference_no'] ?? null,
            'bank_name' => $paymentData['bank_name'] ?? null,
            'cheque_no' => $paymentData['cheque_no'] ?? null,
            'description' => $paymentData['description'] ?? null,
            'remarks' => $paymentData['remarks'] ?? null,
        ]);
    }
}
