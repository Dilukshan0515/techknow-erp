<?php

namespace App\Http\Controllers;

use App\Models\Build;
use App\Models\InventoryMovement;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard.index', [
            'schedule' => $this->schedule(),
            'kpi' => $this->kpi(),
            'orders' => $this->orders(),
            'target' => $this->target(),
            'invoices' => $this->invoices(),
            'notes' => $this->notes(),
            'lowStock' => $this->lowStock(),
            'week' => $this->week(),
        ]);
    }

    private function setting(string $key, $default = null)
    {
        $value = DB::table('settings')->where('key', $key)->value('value');

        return $value === null || $value === '' ? $default : $value;
    }

    private function money(float $amount): string
    {
        return $this->setting('currency', 'Rs.') . ' ' . number_format($amount);
    }

    private function short(float $amount): string
    {
        return $amount >= 1000000 ? round($amount / 1000000, 2) . 'M' : number_format($amount);
    }

    /** Builds due, orders to deliver and supplier arrivals for today. */
    private function schedule(): array
    {
        $items = collect();

        Build::with('customer')->whereDate('due_date', today())
            ->whereNotIn('status', ['delivered', 'cancelled'])->get()
            ->each(fn ($build) => $items->push([
                'start' => 'BUILD', 'end' => 'due', 'title' => $build->name,
                'sub' => $build->build_number . ' · ' . ($build->customer?->name ?? 'Walk-in'), 'color' => '',
            ]));

        Order::with('customer')->whereDate('delivery_date', today())
            ->whereNotIn('status', ['delivered', 'cancelled'])->get()
            ->each(fn ($order) => $items->push([
                'start' => 'ORDER', 'end' => 'deliver', 'title' => 'Deliver to ' . ($order->customer?->name ?? 'customer'),
                'sub' => $order->order_number, 'color' => 'green',
            ]));

        Purchase::with('supplier')->whereDate('expected_date', today())
            ->whereIn('status', ['ordered', 'partial'])->get()
            ->each(fn ($purchase) => $items->push([
                'start' => 'SUPPLY', 'end' => 'arrives', 'title' => ($purchase->supplier?->name ?? 'Supplier') . ' delivery',
                'sub' => $purchase->purchase_number, 'color' => 'blue',
            ]));

        return $items->take(6)->values()->all()
            ?: [['start' => '--', 'end' => '--', 'title' => 'Nothing scheduled today', 'sub' => 'No builds, deliveries or arrivals due', 'color' => '']];
    }

    private function kpi(): array
    {
        $today = (float) Payment::whereDate('paid_at', today())->sum('amount');
        $yesterday = (float) Payment::whereDate('paid_at', today()->subDay())->sum('amount');

        if ($yesterday > 0) {
            $percentage = (int) round(($today - $yesterday) / $yesterday * 100);
            $trend = $percentage >= 0 ? 'up' : 'down';
            $growth = abs($percentage) . '% vs yesterday';
        } else {
            $trend = 'flat';
            $growth = $today > 0 ? 'No payments yesterday' : 'No payments yet today';
        }

        $profit = (float) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereDate('orders.order_date', today())
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.status', ['confirmed', 'processing', 'ready', 'delivered'])
            ->sum(DB::raw('(order_items.unit_price - products.cost_price) * order_items.quantity'));

        return [
            'revenue' => $this->money($today),
            'growth' => $growth,
            'trend' => $trend,
            'orders' => Order::whereDate('order_date', today())->where('status', '!=', 'cancelled')->count(),
            'profit' => $this->money($profit),
            'builds' => Build::whereIn('status', ['assembling', 'testing'])->count(),
        ];
    }

    /** Latest orders and open builds, grouped for the All / Today / Upcoming / Completed tabs. */
    private function orders(): array
    {
        $rows = collect();

        $label = function ($date, bool $done): array {
            $group = $done ? 'completed' : (!$date ? 'upcoming' : ($date->lte(today()) ? 'today' : 'upcoming'));
            $when = $done ? 'Done' : (!$date ? 'No date' : ($date->isToday() ? 'Today'
                : ($date->isTomorrow() ? 'Tomorrow' : ($date->isPast() ? 'Overdue' : $date->format('M d')))));

            return [$group, $when];
        };

        Order::with('customer')->where('status', '!=', 'cancelled')
            ->orderByRaw("CASE WHEN status = 'delivered' THEN 1 ELSE 0 END")
            ->latest()->take(6)->get()
            ->each(function ($order) use ($rows, $label) {
                $done = $order->status === 'delivered';
                [$group, $when] = $label($order->delivery_date, $done);
                $rows->push([
                    'title' => $order->order_number,
                    'sub' => ($order->customer?->name ?? 'Customer') . ' · ' . $this->money((float) $order->total),
                    'group' => $group, 'when' => $when, 'done' => $done,
                ]);
            });

        Build::with('customer')->whereNotIn('status', ['delivered', 'cancelled'])
            ->latest()->take(4)->get()
            ->each(function ($build) use ($rows, $label) {
                $done = $build->status === 'completed';
                [$group, $when] = $label($build->due_date, $done);
                $rows->push([
                    'title' => $build->name,
                    'sub' => $build->build_number . ' · ' . ucfirst($build->status),
                    'group' => $group, 'when' => $when, 'done' => $done,
                ]);
            });

        return $rows->take(10)->values()->all();
    }

    private function target(): array
    {
        $goal = (float) $this->setting('monthly_target', 1500000);

        $sold = (float) Order::whereBetween('order_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->whereIn('status', ['confirmed', 'processing', 'ready', 'delivered'])->sum('total');

        return [
            'percent' => $goal > 0 ? min(100, (int) round($sold / $goal * 100)) : 0,
            'label' => $this->setting('currency', 'Rs.') . ' ' . $this->short($sold) . ' of ' . $this->setting('currency', 'Rs.') . ' ' . $this->short($goal),
        ];
    }

    /** Unpaid invoices, most urgent first. */
    private function invoices(): array
    {
        return Invoice::with('customer')->outstanding()->orderBy('due_date')->take(3)->get()
            ->map(function ($invoice) {
                if (!$invoice->due_date) {
                    [$level, $text, $tile] = ['medium', 'Medium', 'bg-blue2'];
                    $sub = 'No due date';
                } else {
                    $days = (int) today()->diffInDays($invoice->due_date, false);

                    if ($days < 0) {
                        [$level, $text, $tile] = ['danger', 'Overdue', 'bg-red2'];
                        $sub = 'Overdue by ' . abs($days) . ' ' . Str::plural('day', abs($days));
                    } elseif ($days <= 3) {
                        [$level, $text, $tile] = ['high', 'High', 'bg-violet'];
                        $sub = $days === 0 ? 'Due today' : "Due in $days " . Str::plural('day', $days);
                    } else {
                        [$level, $text, $tile] = ['medium', 'Medium', 'bg-blue2'];
                        $sub = "Due in $days days";
                    }
                }

                return [
                    'title' => $invoice->invoice_number . ' · ' . ($invoice->customer?->name ?? ''),
                    'sub' => $sub . ($invoice->due_date ? ' · ' . $invoice->due_date->format('M d') : ''),
                    'level' => $level, 'text' => $text, 'icon' => 'bi-receipt', 'tile' => $tile,
                ];
            })->all();
    }

    private function notes(): array
    {
        return \App\Models\StaffNote::with('user')->latest()->take(5)->get()
            ->map(fn ($note) => [
                'id' => $note->id,
                'body' => $note->body,
                'by' => $note->user?->name,
                'can' => $note->user_id === auth()->id() || auth()->user()->hasRole('Admin'),
            ])->all();
    }

    private function lowStock(): array
    {
        return Product::lowStock()->where('is_active', true)
            ->orderBy('stock_qty')->take(5)->get()
            ->map(fn ($product) => [
                'name' => $product->name,
                'qty' => $product->stock_qty,
                'min' => $product->reorder_level,
                'percent' => $product->reorder_level > 0 ? min(100, round($product->stock_qty / $product->reorder_level * 100)) : 0,
                'crit' => $product->stock_qty <= $product->reorder_level / 3,
            ])->all();
    }

    /** Which days this week (Mon to Sun) had activity. */
    private function week(): array
    {
        $start = now()->startOfWeek();
        $end = now()->endOfWeek();

        $days = function ($query, string $column = 'created_at') use ($start, $end) {
            $set = $query->whereBetween($column, [$start, $end])->pluck($column)
                ->map(fn ($date) => Carbon::parse($date)->toDateString())->flip()->all();

            return collect(range(0, 6))
                ->map(fn ($index) => isset($set[$start->copy()->addDays($index)->toDateString()]) ? 1 : 0)->all();
        };

        return [
            'Builds created' => $days(Build::query()),
            'Orders placed' => $days(Order::query()),
            'Payments received' => $days(Payment::query(), 'paid_at'),
            'Stock received' => $days(InventoryMovement::where('type', 'purchase')),
        ];
    }
}
