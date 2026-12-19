<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleController extends Controller implements HasMiddleware
{
    private const BUILTIN = ['Admin', 'Manager', 'Sales Staff', 'Storekeeper', 'Technician'];
    private const MODULES = [
        'customers', 'products', 'builds', 'inventory', 'suppliers', 'orders',
        'purchases', 'invoices', 'payments', 'reports', 'users', 'settings',
    ];
    private const ACTIONS = ['view', 'create', 'edit', 'delete'];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:users.view', only: ['index']),
            new Middleware('permission:users.create', only: ['create', 'store']),
            new Middleware('permission:users.edit', only: ['edit', 'update']),
            new Middleware('permission:users.delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        return view('roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('name')->get(),
            'builtin' => self::BUILTIN,
        ]);
    }

    public function create()
    {
        return view('roles.form', $this->formData(new Role));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')->where('guard_name', 'web')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions'] ?? []);
        ActivityLog::record('created', $role, "Created role {$role->name}");

        return redirect()->route('roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role)
    {
        if ($role->name === 'Admin') {
            return redirect()->route('roles.index')->with('error', 'The Admin role always has every permission and cannot be edited.');
        }

        return view('roles.form', $this->formData($role));
    }

    public function update(Request $request, Role $role)
    {
        if ($role->name === 'Admin') {
            return redirect()->route('roles.index')->with('error', 'The Admin role cannot be edited.');
        }

        $rules = [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ];
        if (!in_array($role->name, self::BUILTIN, true)) {
            $rules['name'] = [
                'required', 'string', 'max:50',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id),
            ];
        }
        $data = $request->validate($rules);

        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }
        $role->syncPermissions($data['permissions'] ?? []);
        ActivityLog::record('updated', $role, "Updated permissions of role {$role->name}");

        return redirect()->route('roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Role $role)
    {
        if (in_array($role->name, self::BUILTIN, true)) {
            return back()->with('error', 'Built-in roles cannot be deleted.');
        }
        if ($role->users()->exists()) {
            return back()->with('error', 'This role is assigned to users. Reassign them first.');
        }

        $name = $role->name;
        $role->delete();
        ActivityLog::record('deleted', null, "Deleted role {$name}");

        return redirect()->route('roles.index')->with('success', 'Role deleted.');
    }

    private function formData(Role $role): array
    {
        return [
            'role' => $role,
            'modules' => self::MODULES,
            'actions' => self::ACTIONS,
            'granted' => $role->exists ? $role->permissions->pluck('name')->all() : [],
            'locked' => $role->exists && in_array($role->name, self::BUILTIN, true),
        ];
    }
}
