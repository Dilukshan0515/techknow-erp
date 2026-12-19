<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    /**
     * Change a product's stock. Positive $qty = stock in, negative = stock out.
     */
    public function move(
        Product $product,
        int $qty,
        string $type,
        ?int $userId,
        ?string $note = null,
        ?Model $reference = null
    ): InventoryMovement {
        return DB::transaction(function () use ($product, $qty, $type, $userId, $note, $reference) {
            // Lock the row so two users cannot change the same stock at once
            $locked = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $newQty = $locked->stock_qty + $qty;
            if ($newQty < 0) {
                throw new RuntimeException(
                    "Not enough stock for {$locked->name}. Available: {$locked->stock_qty}, needed: " . abs($qty) . '.'
                );
            }

            $locked->update(['stock_qty' => $newQty]);

            return InventoryMovement::create([
                'product_id' => $locked->id,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => $qty,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
            ]);
        });
    }
}
