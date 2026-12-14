<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigitalPickup;
use App\Models\PortalAnnouncement;
use App\Models\PortalSetting;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama khusus Super Admin dan Admin Unit.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSuperAdmin = $user->isSuperAdmin();
        $userUnit = strtolower((string) ($user->unit ?: 'sd'));

        // 1. Data Unit Sekolah Aktif
        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('order')->get();

        // 2. Agregasi Data Riil Siswa, Akun Wali, Koneksi DB & Pengaturan Modul per Unit
        $unitsStats = [];
        $totalStudentsAllUnits = 0;
        $totalActiveFeaturesAll = 0;
        $totalFeaturesAll = 0;
        $connectedUnitsCount = 0;

        foreach ($schoolUnits as $unit) {
            $slug = strtolower($unit->slug);
            $studentCount = 0;
            $dbConnected = false;

            try {
                $studentCount = DB::connection($slug)->table('students')->count();
                $dbConnected = true;
            } catch (\Throwable $e) {
                $studentCount = Student::where('unit', $slug)->count();
            }

            if ($dbConnected) {
                $connectedUnitsCount++;
            }

            $totalStudentsAllUnits += $studentCount;

            $setting = PortalSetting::where('unit', $slug)->first();
            $defaultFeatures = PortalSetting::defaultFeatures($slug);
            $resolvedFeatures = $setting ? $setting->resolvedFeatures() : $defaultFeatures;
            $activeFeatures = count(array_filter($resolvedFeatures));
            $totalFeatures = count($defaultFeatures);

            $totalActiveFeaturesAll += $activeFeatures;
            $totalFeaturesAll += $totalFeatures;

            $parentsLinked = User::where('role', 'parent')
                ->whereHas('students', fn ($q) => $q->where('unit', $slug))
                ->count();

            $unitsStats[$slug] = [
                'name' => $unit->name,
                'short_name' => $unit->short_name,
                'level' => $unit->level,
                'headmaster' => $unit->headmaster ?: 'Kepala Sekolah',
                'students_count' => $studentCount,
                'parents_count' => $parentsLinked,
                'active_features' => $activeFeatures,
                'total_features' => $totalFeatures,
                'db_connected' => $dbConnected,
                'is_maintenance' => (bool) ($setting?->is_maintenance ?? false),
                'phone' => $unit->phone,
            ];
        }

        // 3. Statistik Pengguna & Wali Murid Riil
        $parentsQuery = User::where('role', 'parent');
        if (! $isSuperAdmin) {
            $parentsQuery->whereHas('students', fn ($q) => $q->where('unit', $userUnit));
        }
        $totalParents = $parentsQuery->count();

        $totalAdmins = $isSuperAdmin
            ? User::whereIn('role', ['admin', 'super_admin'])->count()
            : User::whereIn('role', ['admin', 'super_admin'])->where('unit', $userUnit)->count();

        $recentUsers = User::latest()->limit(5)->get(['id', 'name', 'email', 'phone', 'role', 'unit', 'created_at']);

        // 4. Data Pengumuman Terkini Riil
        $announcementsQuery = PortalAnnouncement::with('creator');
        if (! $isSuperAdmin) {
            $announcementsQuery->forUnit($userUnit);
        }
        $recentAnnouncements = $announcementsQuery->latest('published_at')->limit(4)->get();
        $totalAnnouncements = $announcementsQuery->count();

        // 5. Pengaturan Fitur Khusus Unit (Jika Admin Unit) & Metrik Konfigurasi Portal Riil
        $myUnitSetting = null;
        if (! $isSuperAdmin) {
            $myUnitSetting = PortalSetting::getForUnit($userUnit);
        }

        $scopedActiveFeatures = $isSuperAdmin
            ? $totalActiveFeaturesAll
            : ($unitsStats[$userUnit]['active_features'] ?? count(array_filter($myUnitSetting?->resolvedFeatures() ?? [])));
        $scopedTotalFeatures = $isSuperAdmin
            ? $totalFeaturesAll
            : ($unitsStats[$userUnit]['total_features'] ?? count(PortalSetting::defaultFeatures($userUnit)));

        $portalReadinessRate = $scopedTotalFeatures > 0
            ? (int) round(($scopedActiveFeatures / $scopedTotalFeatures) * 100)
            : 100;

        $todayPickupsCount = DigitalPickup::whereDate('pickup_date', now()->toDateString())
            ->when(! $isSuperAdmin, fn ($q) => $q->where('unit', $userUnit))
            ->count();

        return mobile_inertia('Admin/Dashboard/Index', [
            'isSuperAdmin' => $isSuperAdmin,
            'userUnit' => $userUnit,
            'stats' => [
                'total_students' => $isSuperAdmin ? $totalStudentsAllUnits : ($unitsStats[$userUnit]['students_count'] ?? 0),
                'total_parents' => $totalParents,
                'total_admins' => $totalAdmins,
                'total_announcements' => $totalAnnouncements,
                'active_features' => $scopedActiveFeatures,
                'total_features' => $scopedTotalFeatures,
                'portal_readiness_rate' => $portalReadinessRate,
                'connected_units' => $isSuperAdmin ? $connectedUnitsCount : (($unitsStats[$userUnit]['db_connected'] ?? false) ? 1 : 0),
                'total_units' => $isSuperAdmin ? $schoolUnits->count() : 1,
                'today_pickups' => $todayPickupsCount,
            ],
            'unitsStats' => $unitsStats,
            'recentAnnouncements' => $recentAnnouncements,
            'recentUsers' => $recentUsers,
            'myUnitSetting' => $myUnitSetting,
        ]);
    }
}
