<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $fillable = ['purchase_id', 'product_id', 'quantity', 'received_qty', 'unit_cost'];

    public function purchase() { return $this->belongsTo(Purchase::class); }
    public function product()  { return $this->belongsTo(Product::class)->withTrashed(); }

    public function remaining(): int
    {
        return max(0, $this->quantity - $this->received_qty);
    }
}
