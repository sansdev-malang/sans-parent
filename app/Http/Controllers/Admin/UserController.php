<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolUnit;
use App\Models\Student;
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

        $query = User::query()
            ->with(['students:id,name,unit,classroom,nis'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('students', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('role') && $request->input('role') !== 'all') {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('unit') && $request->input('unit') !== 'all') {
            $unit = strtolower((string) $request->input('unit'));
            $query->where(function ($q) use ($unit) {
                $q->where('unit', $unit)
                    ->orWhere(function ($q2) use ($unit) {
                        $q2->where('role', 'parent')
                            ->whereHas('students', function ($sq) use ($unit) {
                                $sq->where('unit', $unit);
                            });
                    });
            });
        }

        // Filter Rombel spesifik
        if ($request->filled('classroom') && $request->input('classroom') !== 'all') {
            $classroom = $request->input('classroom');
            $query->whereHas('students', function ($sq) use ($classroom) {
                $sq->where('classroom', $classroom);
            });
        } elseif ($request->filled('level') && $request->input('level') !== 'all') {
            // Filter Tingkat Kelas (misal "1", "2", "TK A", "KB", dll.)
            $level = $request->input('level');
            $query->whereHas('students', function ($sq) use ($level) {
                $sq->where('classroom', 'like', "{$level}%");
            });
        }

        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50, 100])) {
            $perPage = 15;
        }

        $users = $query->paginate($perPage)->withQueryString();
        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('order')->get();
        $availableStudents = Student::select('id', 'name', 'unit', 'classroom', 'nis')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'schoolUnits' => $schoolUnits,
            'availableStudents' => $availableStudents,
            'filters' => [
                'search' => $request->input('search', ''),
                'role' => $request->input('role', 'all'),
                'unit' => $request->input('unit', 'all'),
                'level' => $request->input('level', 'all'),
                'classroom' => $request->input('classroom', 'all'),
                'per_page' => $perPage,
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
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        if ($validated['role'] === 'super_admin') {
            $validated['unit'] = null;
        }

        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        $validated['password'] = Hash::make($validated['password']);
        $validated['email_verified_at'] = now();

        $newUser = User::create($validated);

        if ($newUser->isParent() && ! empty($studentIds)) {
            $syncData = [];
            foreach ($studentIds as $idx => $sId) {
                $syncData[$sId] = [
                    'relationship' => 'wali',
                    'is_primary' => ($idx === 0),
                ];
            }
            $newUser->students()->sync($syncData);
            $newUser->update(['active_student_id' => $studentIds[0]]);
        }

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
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        if ($validated['role'] === 'super_admin') {
            $validated['unit'] = null;
        }

        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        if ($user->isParent()) {
            $syncData = [];
            foreach ($studentIds as $idx => $sId) {
                $syncData[$sId] = [
                    'relationship' => 'wali',
                    'is_primary' => ($idx === 0),
                ];
            }
            $user->students()->sync($syncData);

            if (! empty($studentIds) && (! $user->active_student_id || ! in_array($user->active_student_id, $studentIds))) {
                $user->update(['active_student_id' => $studentIds[0]]);
            }
        }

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
