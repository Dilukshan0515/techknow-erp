<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use LogsActivity;

    protected $fillable = [
        'invoice_number', 'order_id', 'customer_id', 'issue_date', 'due_date',
        'subtotal', 'discount', 'tax', 'total', 'paid_amount', 'status',
    ];

    protected $casts = ['issue_date' => 'date', 'due_date' => 'date'];

    public function order()    { return $this->belongsTo(Order::class)->withTrashed(); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function payments() { return $this->hasMany(Payment::class)->latest('paid_at'); }

    public function balance(): float
    {
        return round((float) $this->total - (float) $this->paid_amount, 2);
    }

    /** Overdue is worked out from the due date, so it never goes stale. */
    public function displayStatus(): string
    {
        if (in_array($this->status, ['unpaid', 'partial'], true) && $this->due_date && $this->due_date->lt(today())) {
            return 'overdue';
        }

        return $this->status;
    }

    public function statusPill(): string
    {
        return match ($this->displayStatus()) {
            'paid' => 'low',
            'partial' => 'medium',
            'unpaid' => 'high',
            default => 'danger',
        };
    }

    public function scopeOutstanding($query)
    {
        return $query->whereIn('status', ['unpaid', 'partial']);
    }
}
