<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const SOLD = ['confirmed', 'processing', 'ready', 'delivered'];

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(?string $from, ?string $to): array
    {
        $to = $to ? Carbon::parse($to)->startOfDay() : today();
        $from = $from ? Carbon::parse($from)->startOfDay() : today()->startOfMonth();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return [$from, $to];
    }

    private function orderLines(Carbon $from, Carbon $to)
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.order_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('orders.status', self::SOLD);
    }

    public function summary(Carbon $from, Carbon $to): array
    {
        $f = $from->toDateString();
        $t = $to->toDateString();

        $agg = Order::whereNull('deleted_at')
            ->whereBetween('order_date', [$f, $t])
            ->whereIn('status', self::SOLD)
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(subtotal - discount), 0) as net')
            ->first();

        $net = (float) $agg->net;

        $productCost = (float) $this->orderLines($from, $to)
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->sum(DB::raw('order_items.quantity * products.cost_price'));

        $buildCost = (float) DB::table('orders')
            ->join('build_items', 'build_items.build_id', '=', 'orders.build_id')
            ->join('products', 'products.id', '=', 'build_items.product_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.order_date', [$f, $t])
            ->whereIn('orders.status', self::SOLD)
            ->sum(DB::raw('build_items.quantity * products.cost_price'));

        $profit = $net - $productCost - $buildCost;

        return [
            'orders' => (int) $agg->c,
            'net' => $net,
            'profit' => $profit,
            'margin' => $net > 0 ? round($profit / $net * 100, 1) : 0,
            'collected' => (float) Payment::whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('amount'),
            'outstanding' => (float) Invoice::outstanding()->sum(DB::raw('total - paid_amount')),
            'overdue' => (float) Invoice::outstanding()->whereDate('due_date', '<', today())->sum(DB::raw('total - paid_amount')),
            'purchases' => (float) Purchase::whereBetween('order_date', [$f, $t])->where('status', '!=', 'cancelled')->sum('total'),
        ];
    }

    public function daily(Carbon $from, Carbon $to): array
    {
        $sales = Order::whereNull('deleted_at')
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('status', self::SOLD)
            ->selectRaw('order_date as d, SUM(subtotal - discount) as s')
            ->groupBy('order_date')->pluck('s', 'd');

        $paid = Payment::whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('DATE(paid_at) as d, SUM(amount) as s')
            ->groupByRaw('DATE(paid_at)')->pluck('s', 'd');

        $labels = $salesSeries = $paidSeries = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $k = $day->toDateString();
            $labels[] = $day->format('d M');
            $salesSeries[] = round((float) ($sales[$k] ?? 0), 2);
            $paidSeries[] = round((float) ($paid[$k] ?? 0), 2);
        }

        return ['labels' => $labels, 'sales' => $salesSeries, 'collected' => $paidSeries];
    }

    public function byCategory(Carbon $from, Carbon $to)
    {
        return $this->orderLines($from, $to)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->groupByRaw("COALESCE(categories.name, 'PC Builds')")
            ->selectRaw("COALESCE(categories.name, 'PC Builds') as name, SUM(order_items.line_total) as total")
            ->orderByDesc('total')->get();
    }

    public function topProducts(Carbon $from, Carbon $to)
    {
        return $this->orderLines($from, $to)
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->selectRaw('products.name, products.sku, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as revenue, SUM((order_items.unit_price - products.cost_price) * order_items.quantity) as profit')
            ->orderByDesc('revenue')->limit(8)->get();
    }

    public function topCustomers(Carbon $from, Carbon $to)
    {
        return DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.order_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('orders.status', self::SOLD)
            ->groupBy('customers.id', 'customers.name')
            ->selectRaw('customers.name as name, COUNT(*) as orders, SUM(orders.subtotal - orders.discount) as total')
            ->orderByDesc('total')->limit(5)->get();
    }

    public function paymentMethods(Carbon $from, Carbon $to)
    {
        return Payment::whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('method, SUM(amount) as total')->groupBy('method')->orderByDesc('total')->get()
            ->map(fn ($r) => (object) ['name' => ucfirst(str_replace('_', ' ', $r->method)), 'total' => (float) $r->total]);
    }

    public function inventory(): array
    {
        $totals = DB::table('products')->whereNull('deleted_at')
            ->selectRaw('COUNT(*) as products, COALESCE(SUM(stock_qty), 0) as units, COALESCE(SUM(stock_qty * cost_price), 0) as cost, COALESCE(SUM(stock_qty * sell_price), 0) as retail')
            ->first();

        $byCategory = DB::table('products')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereNull('products.deleted_at')
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('categories.name as name, COUNT(*) as products, SUM(products.stock_qty) as units, SUM(products.stock_qty * products.cost_price) as cost, SUM(products.stock_qty * products.sell_price) as retail')
            ->orderByDesc('cost')->get();

        return [
            'totals' => $totals,
            'byCategory' => $byCategory,
            'low' => Product::with('category')->lowStock()->where('is_active', true)->orderBy('stock_qty')->get(),
        ];
    }

    /** @return array{0: array, 1: iterable} */
    public function exportRows(string $type, Carbon $from, Carbon $to): array
    {
        $f = $from->toDateString();
        $t = $to->toDateString();

        return match ($type) {
            'sales' => [
                ['Order', 'Date', 'Customer', 'Status', 'Subtotal', 'Discount', 'Tax', 'Total'],
                Order::with('customer')->whereNull('deleted_at')->whereBetween('order_date', [$f, $t])->whereIn('status', self::SOLD)
                    ->orderBy('order_date')->get()
                    ->map(fn ($o) => [$o->order_number, $o->order_date->format('Y-m-d'), $o->customer?->name, $o->status,
                        $o->subtotal, $o->discount, $o->tax, $o->total]),
            ],
            'payments' => [
                ['Date', 'Invoice', 'Customer', 'Method', 'Reference', 'Amount', 'Received by'],
                Payment::with(['invoice.customer', 'user'])
                    ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                    ->orderBy('paid_at')->get()
                    ->map(fn ($p) => [$p->paid_at->format('Y-m-d H:i'), $p->invoice?->invoice_number, $p->invoice?->customer?->name,
                        $p->method, $p->reference, $p->amount, $p->user?->name]),
            ],
            'receivables' => [
                ['Invoice', 'Customer', 'Issued', 'Due', 'Total', 'Paid', 'Balance', 'Status'],
                Invoice::with('customer')->outstanding()->orderBy('due_date')->get()
                    ->map(fn ($i) => [$i->invoice_number, $i->customer?->name, $i->issue_date->format('Y-m-d'),
                        $i->due_date?->format('Y-m-d'), $i->total, $i->paid_amount, $i->balance(), $i->displayStatus()]),
            ],
            'inventory' => [
                ['SKU', 'Product', 'Category', 'Brand', 'In stock', 'Alert level', 'Cost price', 'Sell price', 'Stock value (cost)'],
                Product::with('category')->orderBy('name')->get()
                    ->map(fn ($p) => [$p->sku, $p->name, $p->category?->name, $p->brand, $p->stock_qty, $p->reorder_level,
                        $p->cost_price, $p->sell_price, round($p->stock_qty * (float) $p->cost_price, 2)]),
            ],
        };
    }
}
