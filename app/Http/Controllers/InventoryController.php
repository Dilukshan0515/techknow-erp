<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use RuntimeException;

class InventoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:inventory.view', only: ['index', 'movements']),
            new Middleware('permission:inventory.create', only: ['adjust', 'storeAdjustment']),
        ];
    }

    public function index(Request $request)
    {
        $products = Product::with('category')
            ->search($request->q)
            ->when($request->stock === 'low', fn ($q) => $q->lowStock())
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('inventory.index', [
            'products' => $products,
            'lowCount' => Product::lowStock()->count(),
        ]);
    }

    public function movements(Request $request)
    {
        $movements = InventoryMovement::with(['product' => fn ($q) => $q->withTrashed(), 'user'])
            ->when($request->product, fn ($q, $p) => $q->where('product_id', $p))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->latest()->paginate(15)->withQueryString();

        return view('inventory.movements', [
            'movements' => $movements,
            'product' => $request->product ? Product::withTrashed()->find($request->product) : null,
        ]);
    }

    public function adjust(Request $request)
    {
        return view('inventory.adjust', [
            'products' => Product::orderBy('name')->get(),
            'selected' => $request->product,
        ]);
    }

    public function storeAdjustment(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', Rule::in(['adjustment', 'return'])],
            'direction' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $qty = $data['direction'] === 'out' ? -$data['quantity'] : $data['quantity'];

        try {
            $inventory->move(Product::findOrFail($data['product_id']), $qty, $data['type'], $request->user()->id, $data['note']);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.index')->with('success', 'Stock updated.');
    }
}
