<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalSettingController extends Controller
{
    /**
     * Menampilkan halaman konfigurasi fitur portal wali murid.
     * Super Admin bisa memilih unit mana saja (PAUD, SD, SMP).
     * Admin Unit terkunci hanya pada unit miliknya sendiri.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Tentukan unit target yang sedang dikonfigurasi
        $targetUnit = $request->input('unit');

        if ($user->isSuperAdmin()) {
            $selectedUnit = in_array(strtolower((string) $targetUnit), ['paud', 'sd', 'smp'])
                ? strtolower((string) $targetUnit)
                : 'sd';
        } else {
            // Admin Unit hanya boleh mengelola unit miliknya sendiri
            $selectedUnit = strtolower((string) $user->unit);
        }

        $setting = PortalSetting::getForUnit($selectedUnit);

        $availableUnits = $user->isSuperAdmin()
            ? [
                ['value' => 'sd', 'label' => 'SD Anak Saleh', 'badge' => 'Sekolah Dasar'],
                ['value' => 'smp', 'label' => 'SMP Anak Saleh', 'badge' => 'Sekolah Menengah'],
                ['value' => 'paud', 'label' => 'PAUD / TK Anak Saleh', 'badge' => 'Pendidikan Usia Dini'],
            ]
            : [
                [
                    'value' => $user->unit,
                    'label' => strtoupper($user->unit) . ' Anak Saleh',
                    'badge' => 'Unit Anda',
                ],
            ];

        return Inertia::render('Admin/Settings/Index', [
            'isSuperAdmin' => $user->isSuperAdmin(),
            'userRole' => $user->role,
            'userUnit' => $user->unit,
            'selectedUnit' => $selectedUnit,
            'availableUnits' => $availableUnits,
            'setting' => $setting,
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
            'contact_whatsapp' => 'nullable|string|max:30',
            'contact_email' => 'nullable|email|max:100',
            'announcement_banner' => 'nullable|string|max:500',
            'is_maintenance' => 'boolean',
        ]);

        $setting = PortalSetting::firstOrNew(['unit' => $unit]);
        $setting->fill($validated);
        $setting->save();

        return back()->with('success', "Pengaturan portal untuk unit " . strtoupper($unit) . " berhasil disimpan.");
    }
}
