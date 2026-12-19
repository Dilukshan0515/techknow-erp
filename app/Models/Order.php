<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;
    use LogsActivity;

    public const STATUSES = ['pending', 'confirmed', 'processing', 'ready', 'delivered', 'cancelled'];

    protected $fillable = [
        'order_number', 'customer_id', 'user_id', 'build_id', 'status',
        'subtotal', 'discount', 'tax', 'total', 'order_date', 'delivery_date', 'notes',
    ];

    protected $casts = ['order_date' => 'date', 'delivery_date' => 'date'];

    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function user()     { return $this->belongsTo(User::class); }
    public function build()    { return $this->belongsTo(Build::class)->withTrashed(); }
    public function items()    { return $this->hasMany(OrderItem::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }

    /** Statuses where the products have left the shelf. */
    public static function consumesStock(string $status): bool
    {
        return in_array($status, ['confirmed', 'processing', 'ready', 'delivered'], true);
    }

    /** Only pending orders made from the product list can be edited. */
    public function isEditable(): bool
    {
        return $this->status === 'pending' && !$this->build_id;
    }

    public function nextStatuses(): array
    {
        if (in_array($this->status, ['delivered', 'cancelled'], true)) {
            return [];
        }

        return array_slice(self::STATUSES, array_search($this->status, self::STATUSES) + 1);
    }

    public function statusPill(): string
    {
        return match ($this->status) {
            'pending' => 'medium',
            'confirmed', 'processing', 'ready' => 'high',
            'delivered' => 'low',
            default => 'danger',
        };
    }
}
