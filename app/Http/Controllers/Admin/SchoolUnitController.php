<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolUnitController extends Controller
{
    /**
     * Menampilkan master data unit sekolah.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Master unit sekolah hanya dapat dikelola oleh Super Admin.');
        }

        $units = SchoolUnit::orderBy('order')->get();

        return Inertia::render('Admin/SchoolUnits/Index', [
            'units' => $units,
        ]);
    }

    /**
     * Menyimpan unit sekolah baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'slug' => 'required|string|max:30|unique:school_units,slug',
            'name' => 'required|string|max:150',
            'short_name' => 'required|string|max:50',
            'level' => 'nullable|string|max:50',
            'npsn' => 'nullable|string|max:30',
            'nss' => 'nullable|string|max:30',
            'headmaster' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:300',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'is_active' => 'boolean',
            'order' => 'integer',
        ]);

        SchoolUnit::create($validated);

        return back()->with('success', 'Unit sekolah baru berhasil ditambahkan.');
    }

    /**
     * Memperbarui unit sekolah.
     */
    public function update(Request $request, SchoolUnit $schoolUnit): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'short_name' => 'required|string|max:50',
            'level' => 'nullable|string|max:50',
            'npsn' => 'nullable|string|max:30',
            'nss' => 'nullable|string|max:30',
            'headmaster' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:300',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'is_active' => 'boolean',
            'order' => 'integer',
        ]);

        $schoolUnit->update($validated);

        return back()->with('success', "Unit sekolah {$schoolUnit->short_name} berhasil diperbarui.");
    }

    /**
     * Menghapus unit sekolah.
     */
    public function destroy(Request $request, SchoolUnit $schoolUnit): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $schoolUnit->delete();

        return back()->with('success', 'Unit sekolah berhasil dihapus.');
    }
}
