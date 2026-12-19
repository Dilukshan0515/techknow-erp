<?php

namespace App\Services;

use App\Models\Build;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function defaultTaxPercent(): float
    {
        return (float) DB::table('settings')->where('key', 'tax_percent')->value('value');
    }

    /** Create or update a product-based order. Prices are frozen on the order lines. */
    public function save(Order $order, array $data, array $rows, int $userId): Order
    {
        return DB::transaction(function () use ($order, $data, $rows, $userId) {
            $ids = collect($rows)->pluck('product_id')->filter()->unique();
            $products = Product::whereIn('id', $ids)->get()->keyBy('id');

            $lines = collect($rows)->map(function ($r) use ($products) {
                $p = $products[(int) ($r['product_id'] ?? 0)] ?? null;
                if (!$p) {
                    return null;
                }
                $qty = max(1, (int) $r['quantity']);
                $price = round((float) $r['unit_price'], 2);

                return [
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => round($qty * $price, 2),
                ];
            })->filter()->values();

            if ($lines->isEmpty()) {
                throw new RuntimeException('Add at least one product to the order.');
            }

            $subtotal = round($lines->sum('line_total'), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            if ($discount > $subtotal) {
                throw new RuntimeException('The discount cannot be more than the subtotal.');
            }
            $tax = round(($subtotal - $discount) * ((float) ($data['tax_percent'] ?? 0)) / 100, 2);

            $order->fill(Arr::only($data, ['customer_id', 'order_date', 'delivery_date', 'notes']));
            $order->subtotal = $subtotal;
            $order->discount = $discount;
            $order->tax = $tax;
            $order->total = $subtotal - $discount + $tax;

            if (!$order->exists) {
                $order->user_id = $userId;
                $order->status = 'pending';
                $order->order_number = 'TMP-' . uniqid();
            }
            $order->save();

            if (str_starts_with($order->order_number, 'TMP-')) {
                $order->update(['order_number' => 'ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)]);
            }

            $order->items()->delete();
            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            return $order;
        });
    }

    /** One order line for a whole finished PC build. */
    public function fromBuild(Build $build, int $userId): Order
    {
        if (!$build->customer_id) {
            throw new RuntimeException('Assign a customer to this build first.');
        }
        if ($build->status === 'cancelled') {
            throw new RuntimeException('A cancelled build cannot be sold.');
        }
        if (Order::where('build_id', $build->id)->where('status', '!=', 'cancelled')->exists()) {
            throw new RuntimeException('This build already has an order.');
        }

        return DB::transaction(function () use ($build, $userId) {
            $total = (float) $build->total_price;
            $tax = round($total * $this->defaultTaxPercent() / 100, 2);

            $order = Order::create([
                'order_number' => 'TMP-' . uniqid(),
                'customer_id' => $build->customer_id,
                'user_id' => $userId,
                'build_id' => $build->id,
                'status' => 'pending',
                'subtotal' => $total,
                'discount' => 0,
                'tax' => $tax,
                'total' => $total + $tax,
                'order_date' => today(),
                'delivery_date' => $build->due_date,
                'notes' => "Created from build {$build->build_number}",
            ]);
            $order->update(['order_number' => 'ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)]);

            $order->items()->create([
                'product_id' => null,
                'description' => "PC Build {$build->build_number}: {$build->name}",
                'quantity' => 1,
                'unit_price' => $total,
                'line_total' => $total,
            ]);

            return $order;
        });
    }

    /** Move an order forward. Stock leaves at Confirmed and returns on Cancelled. */
    public function changeStatus(Order $order, string $new, int $userId): void
    {
        $old = $order->status;
        if ($old === $new) {
            return;
        }
        if (in_array($old, ['delivered', 'cancelled'], true)) {
            throw new RuntimeException('This order is closed and its status cannot be changed.');
        }
        if (!in_array($new, $order->nextStatuses(), true)) {
            throw new RuntimeException('An order status cannot move backwards.');
        }

        DB::transaction(function () use ($order, $old, $new, $userId) {
            $order->load('items.product', 'invoices');

            if (!Order::consumesStock($old) && Order::consumesStock($new)) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $this->inventory->move($item->product, -$item->quantity, 'sale', $userId,
                            "Sold on {$order->order_number}", $order);
                    }
                }
            }

            if ($new === 'cancelled') {
                $invoice = $order->invoices->first(fn ($i) => $i->status !== 'cancelled');
                if ($invoice && (float) $invoice->paid_amount > 0) {
                    throw new RuntimeException('This order has payments on its invoice, so it cannot be cancelled.');
                }
                $invoice?->update(['status' => 'cancelled']);

                if (Order::consumesStock($old)) {
                    foreach ($order->items as $item) {
                        if ($item->product_id) {
                            $this->inventory->move($item->product, $item->quantity, 'return', $userId,
                                "Returned from cancelled {$order->order_number}", $order);
                        }
                    }
                }
            }

            $order->update(['status' => $new]);
        });
    }
}
