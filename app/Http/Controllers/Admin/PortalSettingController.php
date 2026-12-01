<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalSetting;
use App\Models\SchoolUnit;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalSettingController extends Controller
{
    /**
     * Menampilkan halaman konfigurasi fitur portal wali murid dengan daftar unit dinamis.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $activeUnits = SchoolUnit::where('is_active', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        if ($user->isSuperAdmin()) {
            $availableUnits = $activeUnits->map(fn (SchoolUnit $u) => [
                'value' => strtolower($u->slug),
                'label' => $u->name,
                'short_name' => $u->short_name ?: $u->name,
                'badge' => $u->level ?: 'Unit Sekolah',
            ])->values()->all();

            $validSlugs = collect($availableUnits)->pluck('value')->all();
            $requestedUnit = strtolower((string) $request->input('unit', ''));

            $selectedUnit = in_array($requestedUnit, $validSlugs, true)
                ? $requestedUnit
                : ($validSlugs[0] ?? 'sd');
        } else {
            $selectedUnit = strtolower((string) $user->unit);
            $matchedUnit = $activeUnits->first(fn (SchoolUnit $u) => strtolower($u->slug) === $selectedUnit);

            $availableUnits = [
                [
                    'value' => $selectedUnit,
                    'label' => $matchedUnit?->name ?: strtoupper($selectedUnit) . ' Anak Saleh',
                    'short_name' => $matchedUnit?->short_name ?: strtoupper($selectedUnit),
                    'badge' => $matchedUnit?->level ?: 'Unit Anda',
                ],
            ];
        }

        $setting = PortalSetting::getForUnit($selectedUnit);
        $systemSetting = SystemSetting::getSettings();

        $selectedUnitMeta = collect($availableUnits)->firstWhere('value', $selectedUnit);

        return Inertia::render('Admin/Settings/Index', [
            'isSuperAdmin' => $user->isSuperAdmin(),
            'userRole' => $user->role,
            'userUnit' => $user->unit,
            'selectedUnit' => $selectedUnit,
            'selectedUnitName' => $selectedUnitMeta['label'] ?? strtoupper($selectedUnit),
            'availableUnits' => $availableUnits,
            'setting' => $setting,
            'showDemoAccounts' => (bool) ($systemSetting->show_demo_accounts ?? true),
        ]);
    }

    /**
     * Menyimpan konfigurasi fitur portal wali murid per unit.
     */
    public function update(Request $request, string $unit): RedirectResponse
    {
        $user = $request->user();
        $unit = strtolower($unit);

        if (! $user->canAccessUnit($unit)) {
            abort(403, "Akses ditolak: Anda tidak memiliki wewenang untuk mengatur unit {$unit}.");
        }

        $validated = $request->validate([
            'features' => 'required|array',
            'is_maintenance' => 'boolean',
            'show_demo_accounts' => 'nullable|boolean',
        ]);

        $defaults = PortalSetting::defaultFeatures($unit);
        $normalizedFeatures = [];
        foreach ($defaults as $key => $defaultVal) {
            $normalizedFeatures[$key] = array_key_exists($key, $validated['features'])
                ? (bool) $validated['features'][$key]
                : $defaultVal;
        }

        $setting = PortalSetting::firstOrNew(['unit' => $unit]);
        $setting->features = $normalizedFeatures;
        $setting->is_maintenance = (bool) ($validated['is_maintenance'] ?? false);
        $setting->save();

        if ($user->isSuperAdmin() && array_key_exists('show_demo_accounts', $validated) && $validated['show_demo_accounts'] !== null) {
            $system = SystemSetting::getSettings();
            $system->update([
                'show_demo_accounts' => (bool) $validated['show_demo_accounts'],
            ]);
        }

        return back()->with('success', 'Pengaturan portal untuk unit ' . strtoupper($unit) . ' berhasil disimpan.');
    }
}
