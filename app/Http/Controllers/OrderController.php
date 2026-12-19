<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Build;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:orders.view', only: ['index', 'show']),
            new Middleware('permission:orders.create', only: ['create', 'store', 'fromBuild']),
            new Middleware('permission:orders.edit', only: ['edit', 'update', 'updateStatus']),
            new Middleware('permission:orders.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $orders = Order::with('customer')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('order_number', 'like', "%$t%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$t%"))))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(10)->withQueryString();

        return view('orders.index', ['orders' => $orders, 'statuses' => Order::STATUSES]);
    }

    public function create(OrderService $service)
    {
        return view('orders.form', $this->formData(new Order(['discount' => 0]), $service));
    }

    public function store(OrderRequest $request, OrderService $service)
    {
        try {
            $order = $service->save(new Order, $request->safe()->except('items') + ['tax_percent' => $request->tax_percent],
                $request->input('items'), $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Order saved.');
    }

    public function show(Order $order)
    {
        $order->load(['items', 'customer', 'user', 'build', 'invoices']);

        return view('orders.show', compact('order'));
    }

    public function edit(Order $order, OrderService $service)
    {
        if (!$order->isEditable()) {
            return redirect()->route('orders.show', $order)->with('error', 'Only pending orders made from the product list can be edited.');
        }

        return view('orders.form', $this->formData($order, $service));
    }

    public function update(OrderRequest $request, Order $order, OrderService $service)
    {
        if (!$order->isEditable()) {
            return redirect()->route('orders.show', $order)->with('error', 'Only pending orders made from the product list can be edited.');
        }

        try {
            $service->save($order, $request->safe()->except('items') + ['tax_percent' => $request->tax_percent],
                $request->input('items'), $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Order updated.');
    }

    public function updateStatus(Request $request, Order $order, OrderService $service)
    {
        $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);

        try {
            $service->changeStatus($order, $request->status, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status changed to ' . ucfirst($request->status) . '.');
    }

    public function fromBuild(Build $build, Request $request, OrderService $service)
    {
        try {
            $order = $service->fromBuild($build, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Order created from build ' . $build->build_number . '.');
    }

    public function destroy(Order $order)
    {
        if (!in_array($order->status, ['pending', 'cancelled'], true)) {
            return back()->with('error', 'Only pending or cancelled orders can be deleted.');
        }

        $order->delete();

        return redirect()->route('orders.index')->with('success', 'Order deleted.');
    }

    private function formData(Order $order, OrderService $service): array
    {
        $products = Product::with('category')->where('is_active', true)->orderBy('name')->get();
        $base = (float) $order->subtotal - (float) $order->discount;

        return [
            'order' => $order,
            'customers' => Customer::orderBy('name')->get(),
            'taxPercent' => $order->exists && $base > 0
                ? round((float) $order->tax / $base * 100, 2)
                : $service->defaultTaxPercent(),
            'productData' => $products->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'category' => $p->category->name,
                'price' => (float) $p->sell_price, 'stock' => $p->stock_qty,
            ])->values(),
            'existing' => $order->exists
                ? $order->items->map(fn ($i) => [
                    'product_id' => $i->product_id, 'quantity' => $i->quantity, 'unit_price' => (float) $i->unit_price,
                ])->values()
                : collect(),
        ];
    }
}
