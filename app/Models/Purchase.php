<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use SoftDeletes;
    use LogsActivity;

    public const STATUSES = ['ordered', 'partial', 'received', 'cancelled'];

    protected $fillable = [
        'purchase_number', 'supplier_id', 'user_id', 'status', 'total',
        'order_date', 'expected_date', 'received_date', 'notes',
    ];

    protected $casts = ['order_date' => 'date', 'expected_date' => 'date', 'received_date' => 'date'];

    public function supplier() { return $this->belongsTo(Supplier::class)->withTrashed(); }
    public function user()     { return $this->belongsTo(User::class); }
    public function items()    { return $this->hasMany(PurchaseItem::class); }

    public function isEditable(): bool
    {
        return $this->status === 'ordered';
    }

    public function canReceive(): bool
    {
        return in_array($this->status, ['ordered', 'partial'], true);
    }

    public function statusPill(): string
    {
        return match ($this->status) {
            'ordered' => 'medium',
            'partial' => 'high',
            'received' => 'low',
            default => 'danger',
        };
    }
}
