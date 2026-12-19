<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceService
{
    public function create(Order $order): Invoice
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (!Order::consumesStock($order->status)) {
                throw new RuntimeException('Confirm the order before creating an invoice.');
            }
            if (Invoice::where('order_id', $order->id)->where('status', '!=', 'cancelled')->exists()) {
                throw new RuntimeException('This order already has an invoice.');
            }

            $invoice = Invoice::create([
                'invoice_number' => 'TMP-' . uniqid(),
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'issue_date' => today(),
                'due_date' => today()->addDays(14),
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'tax' => $order->tax,
                'total' => $order->total,
                'paid_amount' => 0,
                'status' => 'unpaid',
            ]);
            $invoice->update([
                'invoice_number' => Setting::get('invoice_prefix', 'INV') . '-' . str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT),
            ]);

            return $invoice;
        });
    }

    public function addPayment(Invoice $invoice, float $amount, string $method, ?string $reference, int $userId): Payment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $reference, $userId) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($inv->status === 'cancelled') {
                throw new RuntimeException('This invoice is cancelled.');
            }

            $amount = round($amount, 2);
            $balance = $inv->balance();
            if ($amount > $balance) {
                throw new RuntimeException('The payment is more than the balance due (' . number_format($balance, 2) . ').');
            }

            $payment = Payment::create([
                'invoice_id' => $inv->id,
                'user_id' => $userId,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'paid_at' => now(),
            ]);

            $paid = round((float) $inv->paid_amount + $amount, 2);
            $inv->update([
                'paid_amount' => $paid,
                'status' => $paid >= (float) $inv->total ? 'paid' : 'partial',
            ]);

            return $payment;
        });
    }
}
