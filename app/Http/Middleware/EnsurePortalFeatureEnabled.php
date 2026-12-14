<?php

namespace App\Http\Middleware;

use App\Models\PortalSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalFeatureEnabled
{
    /**
     * Memastikan modul portal wali murid aktif pada unit siswa aktif.
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (PortalSetting::isFeatureHidden($feature)) {
            return redirect()
                ->route('dashboard')
                ->with('info', 'Layanan Kantin Sehat & Saku sementara disembunyikan.');
        }

        $user = $request->user();
        $student = $user?->currentStudent();

        if (! $student || empty($student->unit)) {
            return $next($request);
        }

        // Fitur operasional harian dinonaktifkan saat melihat profil Alumni / Lulus / Mutasi
        if ($student->isAlumni() && in_array($feature, ['pickup', 'permits', 'canteen'], true)) {
            return redirect()
                ->route('dashboard')
                ->with('info', "Siswa berstatus {$student->status_label}. Fitur operasional harian dinonaktifkan, namun arsip e-Rapor dan riwayat belajar tetap dapat diakses.");
        }

        $unitSetting = PortalSetting::getForUnit($student->unit);
        $features = $unitSetting->resolvedFeatures();

        if (array_key_exists($feature, $features) && $features[$feature] === false) {
            return redirect()
                ->route('dashboard')
                ->with('info', 'Layanan ini sedang dinonaktifkan sementara oleh admin sekolah.');
        }

        return $next($request);
    }
}
