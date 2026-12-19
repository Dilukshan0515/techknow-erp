<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseReceivingTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_receiving_updates_stock_cost_and_purchase_status(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Memory', 'slug' => 'memory']);
        $supplier = Supplier::create(['name' => 'Test Supplier']);
        $product = Product::create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'sku' => 'RAM-TEST',
            'name' => 'Test RAM',
            'cost_price' => 10,
            'sell_price' => 15,
            'stock_qty' => 2,
            'reorder_level' => 1,
        ]);

        $service = app(PurchaseService::class);
        $purchase = $service->save(new Purchase, [
            'supplier_id' => $supplier->id,
            'order_date' => today()->toDateString(),
            'expected_date' => null,
            'notes' => null,
        ], [[
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_cost' => 20,
        ]], $user->id);

        $item = PurchaseItem::where('purchase_id', $purchase->id)->firstOrFail();
        $service->receive($purchase, [$item->id => 6], $user->id);

        $purchase->refresh();
        $product->refresh();
        $this->assertSame('partial', $purchase->status);
        $this->assertSame(8, $product->stock_qty);
        $this->assertEquals(20, $product->cost_price);
        $item->refresh();
        $this->assertSame(6, $item->received_qty);

        $service->receive($purchase, [$item->id => 10], $user->id);

        $purchase->refresh();
        $product->refresh();
        $this->assertSame('received', $purchase->status);
        $this->assertSame(today()->toDateString(), $purchase->received_date->toDateString());
        $this->assertSame(12, $product->stock_qty);
        $this->assertSame(10, InventoryMovement::where('reference_type', $purchase->getMorphClass())
            ->where('reference_id', $purchase->id)
            ->sum('quantity'));
    }

    public function test_dashboard_renders_live_empty_state_data(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Collected Today')
            ->assertSee('Nothing scheduled today')
            ->assertSee('No notes yet. Add the first one above.')
            ->assertSee('Weekly Activity')
            ->assertDontSee('Gaming PC - RTX 4060');
    }

    public function test_user_without_purchase_permission_is_forbidden(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Technician', 'guard_name' => 'web']);
        Permission::findOrCreate('purchases.view', 'web');
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('purchases.index'))
            ->assertForbidden();
    }
}
