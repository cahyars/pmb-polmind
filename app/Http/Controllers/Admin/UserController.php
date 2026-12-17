<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Kelola akun panel PMB & hak akses multi-peran (hanya Admin PMB).
 * Akun tidak dihapus agar jejak verifikasi tetap terbaca; akun yang tidak dipakai cukup dinonaktifkan.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')
            ->orderByRaw("role = 'admin' desc")
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $activeCounts = User::where('is_active', true)
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.users.index', compact('users', 'activeCounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(), [], $this->attributes());

        $roleCodes = $this->extractRoleCodes($validated);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'role' => in_array('admin', $roleCodes, true) ? 'admin' : ($roleCodes[0] ?? 'operator'),
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        $this->syncRoles($user, $roleCodes);

        return back()->with('success', 'Akun ' . $validated['name'] . ' berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate($this->rules($user), [], $this->attributes());

        $roleCodes = $this->extractRoleCodes($validated);
        $willBeAdmin = in_array('admin', $roleCodes, true);

        if ($user->isAdmin() && ! $willBeAdmin) {
            if ($user->is($request->user('web'))) {
                return back()->withErrors('Anda tidak dapat menurunkan peran akun sendiri.');
            }

            if ($this->isLastActiveAdmin($user)) {
                return back()->withErrors('Minimal harus ada satu Admin PMB yang aktif.');
            }
        }

        $user->update(array_filter([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'role' => $willBeAdmin ? 'admin' : ($roleCodes[0] ?? 'operator'),
            'password' => $validated['password'] ?? null,
        ], fn ($value) => $value !== null));

        $this->syncRoles($user, $roleCodes);

        return back()->with('success', 'Akun ' . $user->name . ' berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->is($request->user('web'))) {
            return back()->withErrors('Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->is_active && $user->isAdmin() && $this->isLastActiveAdmin($user)) {
            return back()->withErrors('Minimal harus ada satu Admin PMB yang aktif.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Akun ' . $user->name . ($user->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function extractRoleCodes(array $validated): array
    {
        $roles = $validated['roles'] ?? (isset($validated['role']) ? [$validated['role']] : []);

        return array_values(array_filter((array) $roles, fn ($r) => array_key_exists($r, User::ROLES)));
    }

    private function syncRoles(User $user, array $roleCodes): void
    {
        if (empty($roleCodes)) {
            $roleCodes = ['operator'];
        }

        $roleIds = Role::whereIn('code', $roleCodes)->pluck('id')->all();
        $user->roles()->sync($roleIds);
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in(array_keys(User::ROLES))],
            'role' => ['nullable', Rule::in(array_keys(User::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }

    private function attributes(): array
    {
        return [
            'name' => 'nama',
            'roles' => 'peran',
            'role' => 'peran',
        ];
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->exists();
    }
}
