<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use RuntimeException;

class PurchaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:purchases.view', only: ['index', 'show']),
            new Middleware('permission:purchases.create', only: ['create', 'store']),
            new Middleware('permission:purchases.edit', only: ['edit', 'update', 'receive', 'cancel']),
            new Middleware('permission:purchases.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $purchases = Purchase::with('supplier')
            ->when($request->q, fn ($query, $term) => $query->where(fn ($where) => $where
                ->where('purchase_number', 'like', "%$term%")
                ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%$term%"))))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()->paginate(10)->withQueryString();

        return view('purchases.index', ['purchases' => $purchases, 'statuses' => Purchase::STATUSES]);
    }

    public function create()
    {
        return view('purchases.form', $this->formData(new Purchase));
    }

    public function store(PurchaseRequest $request, PurchaseService $service)
    {
        try {
            $purchase = $service->save(
                new Purchase,
                $request->safe()->except('items'),
                $request->input('items'),
                $request->user()->id
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase order saved.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['items.product', 'supplier', 'user']);

        return view('purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase)
    {
        if (!$purchase->isEditable()) {
            return redirect()->route('purchases.show', $purchase)->with('error', 'Only purchase orders with nothing received can be edited.');
        }

        return view('purchases.form', $this->formData($purchase));
    }

    public function update(PurchaseRequest $request, Purchase $purchase, PurchaseService $service)
    {
        if (!$purchase->isEditable()) {
            return redirect()->route('purchases.show', $purchase)->with('error', 'Only purchase orders with nothing received can be edited.');
        }

        try {
            $service->save(
                $purchase,
                $request->safe()->except('items'),
                $request->input('items'),
                $request->user()->id
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase order updated.');
    }

    public function receive(Request $request, Purchase $purchase, PurchaseService $service)
    {
        $data = $request->validate([
            'receive' => ['required', 'array'],
            'receive.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        try {
            $service->receive($purchase, $data['receive'], $request->user()->id);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Stock received and added to inventory.');
    }

    public function cancel(Purchase $purchase, PurchaseService $service)
    {
        try {
            $service->cancel($purchase);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Purchase order cancelled.');
    }

    public function destroy(Purchase $purchase)
    {
        if ($purchase->status !== 'cancelled') {
            return back()->with('error', 'Only cancelled purchase orders can be deleted.');
        }

        $purchase->delete();

        return redirect()->route('purchases.index')->with('success', 'Purchase order deleted.');
    }

    private function formData(Purchase $purchase): array
    {
        $products = Product::with('category')->where('is_active', true)->orderBy('name')->get();

        return [
            'purchase' => $purchase,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'productData' => $products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'category' => $product->category->name,
                'cost' => (float) $product->cost_price,
                'stock' => $product->stock_qty,
            ])->values(),
            'existing' => $purchase->exists
                ? $purchase->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_cost' => (float) $item->unit_cost,
                ])->values()
                : collect(),
        ];
    }
}
