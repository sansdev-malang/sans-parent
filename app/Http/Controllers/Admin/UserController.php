<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna sistem (Manajemen Pengguna).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Manajemen pengguna hanya dapat diakses oleh Super Admin.');
        }

        $query = User::query()->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->input('role') !== 'all') {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('unit') && $request->input('unit') !== 'all') {
            $query->where('unit', $request->input('unit'));
        }

        $users = $query->paginate(15)->withQueryString();
        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('order')->get();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'schoolUnits' => $schoolUnits,
            'filters' => [
                'search' => $request->input('search', ''),
                'role' => $request->input('role', 'all'),
                'unit' => $request->input('unit', 'all'),
            ],
        ]);
    }

    /**
     * Menambahkan akun pengguna baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(['super_admin', 'admin', 'parent'])],
            'unit' => ['nullable', 'string', 'max:30'],
            'phone' => 'nullable|string|max:30',
        ]);

        if ($validated['role'] === 'super_admin') {
            $validated['unit'] = null;
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['email_verified_at'] = now();

        User::create($validated);

        return back()->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    /**
     * Memperbarui data pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'role' => ['required', Rule::in(['super_admin', 'admin', 'parent'])],
            'unit' => ['nullable', 'string', 'max:30'],
            'phone' => 'nullable|string|max:30',
        ]);

        if ($validated['role'] === 'super_admin') {
            $validated['unit'] = null;
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Menghapus akun pengguna.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if (! $currentUser->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        if ($currentUser->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
