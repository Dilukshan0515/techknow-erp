<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ---------- Permissions: module.action ----------
        $modules = ['customers', 'products', 'builds', 'inventory', 'suppliers', 'orders',
                    'purchases', 'invoices', 'payments', 'reports', 'users', 'settings'];
        $actions = ['view', 'create', 'edit', 'delete'];

        foreach ($modules as $m) {
            foreach ($actions as $a) {
                Permission::findOrCreate("$m.$a", 'web');
            }
        }

        // ---------- Roles ----------
        $all = Permission::pluck('name');

        Role::findOrCreate('Admin', 'web')->syncPermissions($all);

        Role::findOrCreate('Manager', 'web')->syncPermissions(
            $all->reject(fn ($p) => str_starts_with($p, 'users.') || str_starts_with($p, 'settings.'))
        );

        Role::findOrCreate('Sales Staff', 'web')->syncPermissions([
            'customers.view', 'customers.create', 'customers.edit',
            'products.view', 'builds.view', 'builds.create', 'builds.edit',
            'orders.view', 'orders.create', 'orders.edit',
            'invoices.view', 'invoices.create', 'payments.view', 'payments.create',
        ]);

        Role::findOrCreate('Storekeeper', 'web')->syncPermissions([
            'products.view', 'products.create', 'products.edit',
            'inventory.view', 'inventory.create', 'inventory.edit',
            'suppliers.view', 'purchases.view', 'purchases.create', 'purchases.edit',
        ]);

        Role::findOrCreate('Technician', 'web')->syncPermissions([
            'products.view', 'builds.view', 'builds.edit', 'inventory.view',
        ]);

        // ---------- Admin user (CHANGE THIS PASSWORD LATER) ----------
        $admin = User::updateOrCreate(
            ['email' => 'admin@techknow.test'],
            ['name' => 'Admin', 'password' => 'Admin@12345']
        );
        $admin->assignRole('Admin');

        // ---------- Categories ----------
        $cats = ['Processors (CPU)', 'Graphics Cards (GPU)', 'Motherboards', 'Memory (RAM)',
                 'Storage', 'Power Supplies (PSU)', 'Cases', 'Cooling', 'Monitors', 'Peripherals'];

        foreach ($cats as $c) {
            DB::table('categories')->updateOrInsert(
                ['slug' => str($c)->slug()->toString()],
                ['name' => $c, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        // ---------- Default settings ----------
        $settings = [
            'company_name' => 'TechKnow Computers',
            'currency'     => 'Rs.',
            'tax_percent'  => '0',
            'invoice_prefix' => 'INV',
            'low_stock_default' => '5',
        ];

        foreach ($settings as $k => $v) {
            DB::table('settings')->updateOrInsert(
                ['key' => $k],
                ['value' => $v, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
