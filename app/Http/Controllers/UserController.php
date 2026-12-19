<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:users.view', only: ['index']),
            new Middleware('permission:users.create', only: ['create', 'store']),
            new Middleware('permission:users.edit', only: ['edit', 'update']),
            new Middleware('permission:users.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->input('q'), fn ($query, $term) => $query->where(fn ($where) => $where
                ->where('name', 'like', "%$term%")
                ->orWhere('email', 'like', "%$term%")
                ->orWhere('phone', 'like', "%$term%")))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($data['role'] === 'Admin' && !$request->user()->hasRole('Admin')) {
            return back()->withInput()->with('error', 'Only an Admin can assign the Admin role.');
        }

        $user = User::create(Arr::only($data, ['name', 'email', 'phone', 'password']) + [
            'is_active' => $request->boolean('is_active'),
        ]);
        $user->syncRoles($data['role']);
        ActivityLog::record('updated', $user, null, ['changes' => ['role' => ['-', $data['role']]]]);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        $active = $request->boolean('is_active');
        $message = DB::transaction(function () use ($data, $active, $user) {
            $activeAdmins = User::role('Admin')->where('is_active', true)
                ->orderBy('users.id')->lockForUpdate()->get(['users.id']);
            $lockedUser = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($message = $this->guard($lockedUser, $data['role'], $active, $activeAdmins->count())) {
                return $message;
            }

            $oldRole = $lockedUser->getRoleNames()->first();
            $attributes = Arr::only($data, ['name', 'email', 'phone']) + ['is_active' => $active];
            if (!empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $lockedUser->update($attributes);
            $lockedUser->syncRoles($data['role']);

            if ($oldRole !== $data['role']) {
                ActivityLog::record('updated', $lockedUser, null, [
                    'changes' => ['role' => [$oldRole ?? '-', $data['role']]],
                ]);
            }

            return null;
        });

        if ($message) {
            return back()->withInput()->with('error', $message);
        }

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        $message = DB::transaction(function () use ($user) {
            $activeAdmins = User::role('Admin')->where('is_active', true)
                ->orderBy('users.id')->lockForUpdate()->get(['users.id']);
            $lockedUser = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($message = $this->guard($lockedUser, 'none', false, $activeAdmins->count())) {
                return $message;
            }

            $lockedUser->delete();

            return null;
        });
        if ($message) {
            return back()->with('error', $message);
        }

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => $user ? ['nullable', 'string', 'min:8', 'confirmed'] : ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);
    }

    private function guard(User $user, string $newRole, bool $active, ?int $activeAdminCount = null): ?string
    {
        if ($user->id === auth()->id() && !$active) {
            return 'You cannot deactivate your own account.';
        }

        if ($newRole === 'Admin' && !auth()->user()->hasRole('Admin')) {
            return 'Only an Admin can assign the Admin role.';
        }

        if ($user->hasRole('Admin') && $user->is_active && ($newRole !== 'Admin' || !$active)
            && ($activeAdminCount ?? User::role('Admin')->where('is_active', true)->count()) <= 1) {
            return 'At least one active Admin is required.';
        }

        return null;
    }
}
