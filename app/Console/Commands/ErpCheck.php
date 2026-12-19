<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ErpCheck extends Command
{
    protected $signature = 'erp:check';
    protected $description = 'Check that every TechKnow ERP module is wired up and the data is consistent';

    private int $fails = 0;
    private int $warns = 0;

    public function handle(): int
    {
        $this->line('');
        $this->info('Database tables');
        foreach (['users', 'customers', 'suppliers', 'categories', 'products', 'inventory_movements', 'builds',
                  'build_items', 'orders', 'order_items', 'purchases', 'purchase_items', 'invoices', 'payments',
                  'activity_logs', 'settings', 'staff_notes', 'roles', 'permissions'] as $t) {
            $this->check("table $t", Schema::hasTable($t), 'run: php artisan migrate');
        }

        $this->info('Routes');
        foreach (['dashboard', 'customers.index', 'suppliers.index', 'products.index', 'inventory.index',
                  'builds.index', 'builds.check', 'orders.index', 'orders.from-build', 'invoices.index',
                  'invoices.pdf', 'purchases.index', 'purchases.receive', 'users.index', 'roles.index',
                  'settings.edit', 'activity.index', 'reports.index', 'reports.export'] as $r) {
            $this->check("route $r", Route::has($r), 'add it to routes/web.php');
        }

        $this->info('Views');
        foreach (['layouts.erp', 'partials.alerts', 'components.field', 'components.select', 'dashboard.index',
                  'customers.index', 'customers.form', 'suppliers.index', 'suppliers.form', 'products.index',
                  'products.form', 'inventory.index', 'inventory.movements', 'inventory.adjust', 'builds.index',
                  'builds.form', 'builds.show', 'orders.index', 'orders.form', 'orders.show', 'invoices.index',
                  'invoices.show', 'invoices.pdf', 'purchases.index', 'purchases.form', 'purchases.show',
                  'users.index', 'users.form', 'roles.index', 'roles.form', 'settings.edit', 'activity.index',
                  'reports.index', 'reports.inventory'] as $v) {
            $this->check("view $v", view()->exists($v), 'create resources/views/' . str_replace('.', '/', $v) . '.blade.php');
        }

        if (!Schema::hasTable('roles') || !Schema::hasTable('settings')) {
            return $this->finish();
        }

        $this->info('Roles, settings and seed data');
        foreach (['Admin', 'Manager', 'Sales Staff', 'Storekeeper', 'Technician'] as $role) {
            $this->check("role $role", Role::where('name', $role)->exists(), 'run: php artisan db:seed');
        }
        $this->check('48 permissions', Permission::count() >= 48, 'run: php artisan db:seed');
        $this->check('an active Admin user', User::role('Admin')->where('is_active', true)->exists());
        $this->check('categories exist', DB::table('categories')->count() >= 10, 'run: php artisan db:seed');
        foreach (['company_name', 'currency', 'tax_percent', 'invoice_prefix'] as $k) {
            $this->check("setting $k", DB::table('settings')->where('key', $k)->exists(), 'run: php artisan db:seed');
        }
        $this->warnIf('monthly_target not saved yet (default 1,500,000 is used)',
            !DB::table('settings')->where('key', 'monthly_target')->exists());
        $this->warnIf('users with is_active = NULL (they cannot log in)',
            DB::table('users')->whereNull('is_active')->exists(), 'set is_active = 1 in phpMyAdmin');

        $this->info('Data integrity');
        $badStock = DB::table('products as p')
            ->leftJoin(DB::raw('(SELECT product_id, SUM(quantity) q FROM inventory_movements GROUP BY product_id) m'), 'm.product_id', '=', 'p.id')
            ->whereRaw('p.stock_qty <> COALESCE(m.q, 0)')->count();
        $this->check('product stock matches stock history', $badStock === 0, "$badStock product(s) differ: stock was edited outside the app");

        $badPaid = DB::table('invoices as i')
            ->leftJoin(DB::raw('(SELECT invoice_id, SUM(amount) a FROM payments GROUP BY invoice_id) p'), 'p.invoice_id', '=', 'i.id')
            ->whereRaw('ROUND(i.paid_amount, 2) <> ROUND(COALESCE(p.a, 0), 2)')->count();
        $this->check('invoice paid amounts match payments', $badPaid === 0, "$badPaid invoice(s) differ");

        $negative = DB::table('products')->where('stock_qty', '<', 0)->count();
        $this->check('no negative stock', $negative === 0);

        $noSpecs = DB::table('products')->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('categories.slug', ['processors-cpu', 'motherboards', 'memory-ram', 'power-supplies-psu', 'cases'])
            ->whereNull('products.specs')->whereNull('products.deleted_at')->count();
        $this->warnIf("$noSpecs CPU/board/RAM/PSU/case product(s) have no compatibility specs", $noSpecs > 0,
            'edit them and fill the spec fields');

        return $this->finish();
    }

    private function check(string $label, bool $ok, string $hint = ''): void
    {
        if ($ok) {
            $this->line("  <fg=green>PASS</>  $label");
        } else {
            $this->fails++;
            $this->line("  <fg=red>FAIL</>  $label" . ($hint ? "  ($hint)" : ''));
        }
    }

    private function warnIf(string $label, bool $bad, string $hint = ''): void
    {
        if ($bad) {
            $this->warns++;
            $this->line("  <fg=yellow>WARN</>  $label" . ($hint ? "  ($hint)" : ''));
        }
    }

    private function finish(): int
    {
        $this->line('');
        $this->line($this->fails === 0
            ? "<fg=green>All checks passed</> ({$this->warns} warning(s))."
            : "<fg=red>{$this->fails} check(s) failed</> ({$this->warns} warning(s)).");

        return $this->fails === 0 ? self::SUCCESS : self::FAILURE;
    }
}
