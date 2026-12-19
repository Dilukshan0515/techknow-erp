<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuildRequest;
use App\Models\Build;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\BuildService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use RuntimeException;

class BuildController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:builds.view', only: ['index', 'show', 'check']),
            new Middleware('permission:builds.create', only: ['create', 'store']),
            new Middleware('permission:builds.edit', only: ['edit', 'update', 'updateStatus']),
            new Middleware('permission:builds.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $builds = Build::with('customer')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$t%")->orWhere('build_number', 'like', "%$t%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(10)->withQueryString();

        return view('builds.index', ['builds' => $builds, 'statuses' => Build::STATUSES]);
    }

    public function create()
    {
        return view('builds.form', $this->formData(new Build(['labor_cost' => 0])));
    }

    public function store(BuildRequest $request, BuildService $service)
    {
        $build = $service->save(new Build, $request->safe()->except('items'), $request->input('items'), $request->user()->id);

        return redirect()->route('builds.show', $build)->with('success', 'Build saved.');
    }

    public function show(Build $build, BuildService $service)
    {
        $build->load(['items.product.category', 'customer', 'technician', 'creator']);

        $rows = $build->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => $i->quantity])->all();

        return view('builds.show', [
            'build' => $build,
            'check' => $service->check($service->lines($rows)),
        ]);
    }

    public function edit(Build $build)
    {
        if (!$build->isEditable()) {
            return redirect()->route('builds.show', $build)
                ->with('error', 'Only draft, quoted or approved builds can be edited.');
        }

        return view('builds.form', $this->formData($build));
    }

    public function update(BuildRequest $request, Build $build, BuildService $service)
    {
        if (!$build->isEditable()) {
            return redirect()->route('builds.show', $build)
                ->with('error', 'Only draft, quoted or approved builds can be edited.');
        }

        $service->save($build, $request->safe()->except('items'), $request->input('items'), $request->user()->id);

        return redirect()->route('builds.show', $build)->with('success', 'Build updated.');
    }

    public function updateStatus(Request $request, Build $build, BuildService $service)
    {
        $request->validate(['status' => ['required', Rule::in(Build::STATUSES)]]);

        try {
            $service->changeStatus($build, $request->status, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status changed to ' . ucfirst($request->status) . '.');
    }

    public function destroy(Build $build)
    {
        if (!in_array($build->status, ['draft', 'quoted', 'cancelled'], true)) {
            return back()->with('error', 'Only draft, quoted or cancelled builds can be deleted.');
        }

        $build->delete();

        return redirect()->route('builds.index')->with('success', 'Build deleted.');
    }

    /** JSON endpoint used by the build form for live compatibility checks. */
    public function check(Request $request, BuildService $service)
    {
        $rows = $request->input('items', []);

        return response()->json($service->check($service->lines(is_array($rows) ? $rows : [])));
    }

    private function formData(Build $build): array
    {
        $products = Product::with('category')->where('is_active', true)->orderBy('name')->get();

        return [
            'build' => $build,
            'customers' => Customer::orderBy('name')->get(),
            'technicians' => User::role('Technician')->orderBy('name')->get(),
            'productData' => $products->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku,
                'category' => $p->category->name, 'price' => (float) $p->sell_price, 'stock' => $p->stock_qty,
            ])->values(),
            'existing' => $build->exists
                ? $build->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => $i->quantity])->values()
                : collect(),
        ];
    }
}
