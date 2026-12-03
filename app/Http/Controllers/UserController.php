<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna.
     */
    public function index(Request $request)
    {
        $search = $request->search;

        $users = User::query()
            ->with('roles')
            ->where('id', '!=', auth()->id())
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(!auth()->user()->hasRole('superadmin'), function ($query) {
                $query->whereDoesntHave('roles', function ($q) {
                    $q->where('name', 'superadmin');
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = Role::whereIn('name', ['superadmin', 'admin', 'user'])
            ->when(!auth()->user()->hasRole('superadmin'), function ($query) {
                $query->whereIn('name', ['admin', 'user']);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Pengaturan/Users/Index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => [
                'search' => $search,
            ],
            'summary' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
                'superadmin' => User::role('superadmin')->count(),
                'admin' => User::role('admin')->count(),
                'user' => User::role('user')->count(),
            ],
        ]);
    }

    /**
     * Menyimpan pengguna baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => [
                'required',
                Rule::in(
                    auth()->user()->hasRole('superadmin')
                    ? ['superadmin', 'admin', 'user']
                    : ['admin', 'user']
                )
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $validated['is_active'],
        ]);

        $user->assignRole($validated['role']);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Memperbarui pengguna.
     */
    public function update(Request $request, User $user)
    {
        $actor = auth()->user();

        if (!$actor->hasRole('superadmin') && $user->hasRole('superadmin')) {
            abort(403, 'Anda tidak memiliki akses mengubah Superadmin.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => [
                'required',
                Rule::in(
                    $actor->hasRole('superadmin')
                    ? ['superadmin', 'admin', 'user']
                    : ['admin', 'user']
                )
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($actor->is($user) && !$validated['is_active']) {
            return back()->withErrors([
                'is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->is_active = $validated['is_active'];

        if (!empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        $user->syncRoles([$validated['role']]);

        return back()->with('success', 'Pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus pengguna.
     */
    public function destroy(User $user)
    {
        $actor = auth()->user();

        if ($actor->is($user)) {
            return back()->withErrors([
                'user' => 'Anda tidak dapat menghapus akun sendiri.',
            ]);
        }

        if (!$actor->hasRole('superadmin')) {
            abort(403, 'Hanya Superadmin yang dapat menghapus pengguna.');
        }

        if ($user->hasRole('superadmin')) {
            return back()->withErrors([
                'user' => 'Akun Superadmin tidak dapat dihapus melalui halaman ini.',
            ]);
        }

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
