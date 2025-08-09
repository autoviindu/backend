<?php

namespace App\Models\DOTM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DotmPayment extends Model
{
    use HasFactory;

    protected $table = 'dotm_payments';

    protected $fillable = [
        'request_id',
        'payment_type',
        'amount',
        'currency',
        'payment_method',
        'payment_reference',
        'payment_gateway_response',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_gateway_response' => 'array',
        'paid_at' => 'datetime',
    ];

    /**
     * Get the service request that owns the payment.
     */
    public function request()
    {
        return $this->belongsTo(DotmServiceRequest::class, 'request_id');
    }

    /**
     * Scope to filter by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by payment method.
     */
    public function scopeByMethod($query, $method)
    {
        return $query->where('payment_method', $method);
    }

    /**
     * Scope to filter by payment type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('payment_type', $type);
    }

    /**
     * Scope to get successful payments.
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to get pending payments.
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', ['pending', 'processing']);
    }

    /**
     * Get the payment type display name.
     */
    public function getPaymentTypeDisplayAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->payment_type));
    }

    /**
     * Get the payment method display name.
     */
    public function getPaymentMethodDisplayAttribute()
    {
        return match($this->payment_method) {
            'esewa' => 'eSewa',
            'khalti' => 'Khalti',
            'ime_pay' => 'IME Pay',
            'bank_transfer' => 'Bank Transfer',
            'card' => 'Credit/Debit Card',
            'cash' => 'Cash',
            default => ucfirst($this->payment_method)
        };
    }

    /**
     * Get the status display name.
     */
    public function getStatusDisplayAttribute()
    {
        return ucfirst($this->status);
    }

    /**
     * Get the formatted amount.
     */
    public function getFormattedAmountAttribute()
    {
        return $this->currency . ' ' . number_format($this->amount, 2);
    }

    /**
     * Check if payment is successful.
     */
    public function isSuccessful()
    {
        return $this->status === 'completed';
    }

    /**
     * Check if payment is pending.
     */
    public function isPending()
    {
        return in_array($this->status, ['pending', 'processing']);
    }

    /**
     * Check if payment failed.
     */
    public function hasFailed()
    {
        return $this->status === 'failed';
    }

    /**
     * Check if payment is refunded.
     */
    public function isRefunded()
    {
        return $this->status === 'refunded';
    }
}