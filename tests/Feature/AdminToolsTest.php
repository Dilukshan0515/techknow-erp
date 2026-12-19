<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\StaffNote;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_users_cannot_log_in_and_active_logins_are_recorded(): void
    {
        $inactive = User::factory()->create(['password' => 'Password123!', 'is_active' => false]);

        $this->post(route('login'), ['email' => $inactive->email, 'password' => 'Password123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $active = User::factory()->create(['password' => 'Password123!', 'is_active' => true]);
        $this->post(route('login'), ['email' => $active->email, 'password' => 'Password123!'])
            ->assertRedirect('/home');

        $this->assertDatabaseHas('activity_logs', ['user_id' => $active->id, 'action' => 'login']);

        $this->post(route('logout'));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $active->id, 'action' => 'logout']);
    }

    public function test_admin_settings_are_applied_and_logged(): void
    {
        $admin = $this->makeAdmin();
        Setting::put('company_name', 'TechKnow Computers');
        $this->actingAs($admin);

        $response = $this->from(route('settings.edit'))->put(route('settings.update'), [
            'company_name' => 'TechKnow Updated',
            'company_phone' => '',
            'company_email' => '',
            'company_address' => '',
            'currency' => 'LKR',
            'tax_percent' => '5',
            'invoice_prefix' => 'TK',
            'low_stock_default' => '12',
            'monthly_target' => '500000',
        ]);
        $response->assertRedirect(route('settings.edit'));

        $this->assertSame('500000', Setting::get('monthly_target'));
        $this->assertSame('LKR', Setting::get('currency'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'updated',
            'description' => 'Updated Setting company_name',
        ]);
        $settingLog = ActivityLog::where('description', 'Updated Setting company_name')->latest('id')->firstOrFail();
        $this->assertSame(
            ['TechKnow Computers', 'TechKnow Updated'],
            $settingLog->properties['changes']['value']
        );

        $this->get(route('users.index'))->assertOk()->assertSee('Users & Roles');
        $this->get(route('roles.index'))->assertOk()->assertSee('Roles & Permissions');
        $this->get(route('activity.index'))->assertOk()->assertSee('Activity Log');
        $this->get(route('products.create'))->assertOk()->assertSee('value="12"', false);
        $this->get(route('orders.create'))->assertOk()->assertSee('value="5"', false);
    }

    public function test_invoice_prefix_is_used_when_creating_an_invoice(): void
    {
        Setting::put('invoice_prefix', 'TK');
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Invoice Customer']);
        $order = Order::create([
            'order_number' => 'ORD-TEST',
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'status' => 'confirmed',
            'subtotal' => 100,
            'discount' => 0,
            'tax' => 0,
            'total' => 100,
            'order_date' => today(),
        ]);

        $invoice = app(InvoiceService::class)->create($order);

        $this->assertStringStartsWith('TK-', $invoice->invoice_number);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'created',
            'description' => "Created Invoice {$invoice->invoice_number}",
        ]);
    }

    public function test_last_admin_cannot_deactivate_or_demote_themselves_and_admin_role_is_locked(): void
    {
        $admin = $this->makeAdmin();
        Role::create(['name' => 'Manager', 'guard_name' => 'web']);
        $this->actingAs($admin);
        $payload = [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => '',
            'password' => '',
            'password_confirmation' => '',
            'role' => 'Manager',
            'is_active' => '1',
        ];

        $this->put(route('users.update', $admin), $payload)
            ->assertRedirect()
            ->assertSessionHas('error', 'At least one active Admin is required.');

        $payload['role'] = 'Admin';
        $payload['is_active'] = '0';
        $this->put(route('users.update', $admin), $payload)
            ->assertRedirect()
            ->assertSessionHas('error', 'You cannot deactivate your own account.');

        $adminRole = Role::where('name', 'Admin')->firstOrFail();
        $this->get(route('roles.edit', $adminRole))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('error');
    }

    public function test_staff_notes_can_only_be_deleted_by_the_author_or_admin(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($author)->post(route('notes.store'), ['body' => 'Check the stock count'])
            ->assertRedirect();
        $note = StaffNote::firstOrFail();

        $this->actingAs($other)->delete(route('notes.destroy', $note))->assertForbidden();
        $this->actingAs($author)->delete(route('notes.destroy', $note))->assertRedirect();
        $this->assertDatabaseMissing('staff_notes', ['id' => $note->id]);
    }

    private function makeAdmin(): User
    {
        $permissions = collect([
            'users.view', 'users.create', 'users.edit', 'users.delete',
            'settings.view', 'settings.edit', 'products.create', 'orders.create',
        ])->map(fn ($name) => Permission::findOrCreate($name, 'web'));

        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole($role);

        return $admin;
    }
}
