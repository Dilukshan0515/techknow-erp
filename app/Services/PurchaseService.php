<?php

namespace App\Services;

use App\Models\Purchase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function save(Purchase $purchase, array $data, array $rows, int $userId): Purchase
    {
        return DB::transaction(function () use ($purchase, $data, $rows, $userId) {
            if ($purchase->exists) {
                $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

                if (!$purchase->isEditable()) {
                    throw new RuntimeException('Only purchase orders with nothing received can be edited.');
                }
            }

            $lines = collect($rows)
                ->filter(fn ($row) => !empty($row['product_id']))
                ->map(fn ($row) => [
                    'product_id' => (int) $row['product_id'],
                    'quantity' => max(1, (int) $row['quantity']),
                    'unit_cost' => round((float) $row['unit_cost'], 2),
                ])->values();

            if ($lines->isEmpty()) {
                throw new RuntimeException('Add at least one product to the purchase order.');
            }

            $purchase->fill(Arr::only($data, ['supplier_id', 'order_date', 'expected_date', 'notes']));
            $purchase->total = round($lines->sum(fn ($line) => $line['quantity'] * $line['unit_cost']), 2);

            if (!$purchase->exists) {
                $purchase->user_id = $userId;
                $purchase->status = 'ordered';
                $purchase->purchase_number = 'TMP-' . uniqid();
            }
            $purchase->save();

            if (str_starts_with($purchase->purchase_number, 'TMP-')) {
                $purchase->update(['purchase_number' => 'PO-' . str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT)]);
            }

            $purchase->items()->delete();
            foreach ($lines as $line) {
                $purchase->items()->create($line);
            }

            return $purchase;
        });
    }

    /** @param array<int, int> $quantities Purchase item ID mapped to quantity arriving now. */
    public function receive(Purchase $purchase, array $quantities, int $userId): void
    {
        DB::transaction(function () use ($purchase, $quantities, $userId) {
            $po = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if (!$po->canReceive()) {
                throw new RuntimeException('This purchase order is closed.');
            }

            $po->load('items.product');
            $received = 0;

            foreach ($po->items as $item) {
                $quantity = min((int) ($quantities[$item->id] ?? 0), $item->remaining());
                if ($quantity <= 0) {
                    continue;
                }

                $this->inventory->move(
                    $item->product,
                    $quantity,
                    'purchase',
                    $userId,
                    "Received on {$po->purchase_number}",
                    $po
                );

                $item->update(['received_qty' => $item->received_qty + $quantity]);
                $item->product->update(['cost_price' => $item->unit_cost]);
                $received += $quantity;
            }

            if ($received === 0) {
                throw new RuntimeException('Enter a quantity to receive for at least one item.');
            }

            $po->load('items');
            $complete = $po->items->every(fn ($item) => $item->received_qty >= $item->quantity);

            $po->update([
                'status' => $complete ? 'received' : 'partial',
                'received_date' => $complete ? today() : null,
            ]);
        });
    }

    public function cancel(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            $po = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($po->status !== 'ordered') {
                throw new RuntimeException('Only purchase orders with nothing received can be cancelled.');
            }

            $po->update(['status' => 'cancelled']);
        });
    }
}
