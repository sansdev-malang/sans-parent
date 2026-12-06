<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolUnit;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

        $units = SchoolUnit::orderBy('order')->get()->map(function ($unit) {
            $slug = strtolower((string) $unit->slug);
            $rawLogo = $unit->logo_url;
            if (empty($rawLogo) && in_array($slug, ['paud', 'sd', 'smp'], true)) {
                try {
                    if (Schema::connection($slug)->hasTable('settings')) {
                        $rawLogo = DB::connection($slug)->table('settings')
                            ->where('key', 'app_logo')
                            ->value('value');
                    }
                } catch (\Throwable) {
                }
            }
            $unit->logo_url = Student::resolveMediaUrl($rawLogo ? (string) $rawLogo : null, $slug);
            return $unit;
        });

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
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|extensions:jpeg,png,jpg,gif,webp|max:2048',
            'is_active' => 'boolean',
            'order' => 'integer',
        ]);

        $logoRelPath = null;
        if ($request->hasFile('logo')) {
            $logoRelPath = $request->file('logo')->store('settings', 'public');
            $validated['logo_url'] = '/storage/' . $logoRelPath;
            Student::mirrorFileToUnitStorage($validated['slug'], $logoRelPath, Storage::disk('public')->path($logoRelPath));
        }
        unset($validated['logo']);

        $unit = SchoolUnit::create($validated);
        $this->syncUnitSettingsToDatabase($unit, $logoRelPath);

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
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|extensions:jpeg,png,jpg,gif,webp|max:2048',
            'is_active' => 'boolean',
            'order' => 'integer',
        ]);

        $logoRelPath = null;
        if ($request->hasFile('logo')) {
            $logoRelPath = $request->file('logo')->store('settings', 'public');
            $validated['logo_url'] = '/storage/' . $logoRelPath;
            Student::mirrorFileToUnitStorage((string) $schoolUnit->slug, $logoRelPath, Storage::disk('public')->path($logoRelPath));
        }
        unset($validated['logo']);

        $schoolUnit->update($validated);
        $this->syncUnitSettingsToDatabase($schoolUnit, $logoRelPath);

        return back()->with('success', "Unit sekolah {$schoolUnit->short_name} berhasil diperbarui.");
    }

    /**
     * Sinkronisasi balik data unit & logo dari Portal ke tabel settings SIM Unit terkait.
     */
    protected function syncUnitSettingsToDatabase(SchoolUnit $unit, ?string $logoRelPath = null): void
    {
        $slug = strtolower((string) $unit->slug);
        if (! in_array($slug, ['paud', 'sd', 'smp'], true)) {
            return;
        }

        try {
            if (! Schema::connection($slug)->hasTable('settings')) {
                return;
            }

            $map = array_filter([
                'unit_name' => $unit->name,
                'app_address' => $unit->address,
                'app_phone' => $unit->phone,
                'app_email' => $unit->email,
                'app_logo' => $logoRelPath,
            ], fn ($v) => $v !== null && $v !== '');

            foreach ($map as $key => $val) {
                DB::connection($slug)->table('settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $val, 'updated_at' => now()]
                );
            }
        } catch (\Throwable) {
        }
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
