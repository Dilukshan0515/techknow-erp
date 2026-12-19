<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Build extends Model
{
    use SoftDeletes;
    use LogsActivity;

    public const STATUSES = ['draft', 'quoted', 'approved', 'assembling', 'testing', 'completed', 'delivered', 'cancelled'];

    protected $fillable = [
        'build_number', 'name', 'customer_id', 'created_by', 'technician_id',
        'status', 'parts_total', 'labor_cost', 'total_price', 'due_date', 'notes',
    ];

    protected $casts = ['due_date' => 'date'];

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function items()
    {
        return $this->hasMany(BuildItem::class);
    }

    /** Statuses where the parts have left the shelf. */
    public static function consumesStock(string $status): bool
    {
        return in_array($status, ['assembling', 'testing', 'completed', 'delivered'], true);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'quoted', 'approved'], true);
    }

    public function nextStatuses(): array
    {
        if (in_array($this->status, ['delivered', 'cancelled'], true)) {
            return [];
        }

        // 'cancelled' is last in STATUSES, so it is always offered
        return array_slice(self::STATUSES, array_search($this->status, self::STATUSES) + 1);
    }

    public function statusPill(): string
    {
        return match ($this->status) {
            'draft', 'quoted' => 'medium',
            'approved', 'assembling', 'testing' => 'high',
            'completed', 'delivered' => 'low',
            default => 'danger',
        };
    }
}
