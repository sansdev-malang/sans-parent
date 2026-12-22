<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DatabaseConnectionController as AdminDatabaseConnectionController;
use App\Http\Controllers\Admin\HelpdeskContactController as AdminHelpdeskContactController;
use App\Http\Controllers\Admin\OnlineUserController as AdminOnlineUserController;
use App\Http\Controllers\Admin\ParentSyncController;
use App\Http\Controllers\Admin\PortalSettingController as AdminPortalSettingController;
use App\Http\Controllers\Admin\SchoolUnitController as AdminSchoolUnitController;
use App\Http\Controllers\Admin\StudentMonitoringController as AdminStudentMonitoringController;
use App\Http\Controllers\Admin\SystemSettingController as AdminSystemSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CanteenController;
use App\Http\Controllers\CbtResultController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DdtkController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ParentLinkChildController;
use App\Http\Controllers\PermitController;
use App\Http\Controllers\PickupController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\StudentDossierController;
use App\Http\Controllers\StudentSwitchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/pwa-manifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/manifest.json', [PwaController::class, 'manifest']);
Route::get('/pwa-icon/{size}', [PwaController::class, 'icon'])
    ->where('size', '180|192|512')
    ->name('pwa.icon');
Route::get('/pwa-icon/{size}.png', [PwaController::class, 'icon'])
    ->where('size', '180|192|512');

Route::get('/', function () {
    if (auth()->check()) {
        if (auth()->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    return mobile_inertia('Welcome');
})->name('home');

Route::get('/ui-mode/{mode}', function (Request $request, string $mode) {
    if (! in_array($mode, ['mobile', 'desktop'], true)) {
        abort(404);
    }

    set_ui_mode_cookie($mode, $request);

    $previous = url()->previous();
    $prevPath = $previous ? (string) parse_url($previous, PHP_URL_PATH) : '';
    if ($mode === 'desktop' && str_starts_with($prevPath, '/mobile-')) {
        return redirect('/');
    }

    if ($previous && str_contains($previous, 'ui=')) {
        $parsed = parse_url($previous);
        parse_str($parsed['query'] ?? '', $qs);
        unset($qs['ui']);
        $cleanTarget = ($parsed['path'] ?? '/').($qs !== [] ? '?'.http_build_query($qs) : '');

        return redirect($cleanTarget);
    }

    return redirect()->back(fallback: '/');
})->name('ui-mode.switch');

// Penyajian media (foto siswa & logo unit) lintas penyimpanan antar aplikasi
Route::get('/unit-media/{unit}/{path}', function (string $unit, string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
    if ($cleanPath === '' || str_contains($cleanPath, '..')) {
        abort(404);
    }

    $localPath = storage_path('app/public/'.$cleanPath);
    $unitPath = base_path("../sans-{$unit}/storage/app/public/{$cleanPath}");

    $resolved = is_file($localPath) ? $localPath : (is_file($unitPath) ? $unitPath : null);
    if (! $resolved) {
        abort(404);
    }

    return response()->file($resolved, [
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('unit', 'paud|sd|smp')->where('path', '.*')->name('unit-media');

// ==========================================
// Rute Khusus Panel Admin (Super Admin & Admin Unit)
// ==========================================
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // 0. Dashboard Eksekutif Admin
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // 1. Identitas Aplikasi & Data Yayasan (Super Admin Only)
    Route::get('system-settings', [AdminSystemSettingController::class, 'index'])->name('system-settings');
    Route::post('system-settings', [AdminSystemSettingController::class, 'update'])->name('system-settings.update');

    // 2. Master Unit Sekolah (Super Admin Only)
    Route::get('school-units', [AdminSchoolUnitController::class, 'index'])->name('school-units');
    Route::post('school-units', [AdminSchoolUnitController::class, 'store'])->name('school-units.store');
    Route::put('school-units/{schoolUnit}', [AdminSchoolUnitController::class, 'update'])->name('school-units.update');
    Route::delete('school-units/{schoolUnit}', [AdminSchoolUnitController::class, 'destroy'])->name('school-units.destroy');

    // 3. Manajemen Pengguna & Hak Akses (Super Admin Only)
    Route::get('users', [AdminUserController::class, 'index'])->name('users');
    Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
    Route::post('users/sync-parents', [ParentSyncController::class, 'sync'])->name('users.sync-parents');
    Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // 3.5. Integrasi & Koneksi Database Multi-Unit (Super Admin Only)
    Route::get('database-connections', [AdminDatabaseConnectionController::class, 'index'])->name('database-connections');
    Route::post('database-connections', [AdminDatabaseConnectionController::class, 'store'])->name('database-connections.store');
    Route::put('database-connections/{connection}', [AdminDatabaseConnectionController::class, 'update'])->name('database-connections.update');
    Route::delete('database-connections/{connection}', [AdminDatabaseConnectionController::class, 'destroy'])->name('database-connections.destroy');
    Route::post('database-connections/test-all', [AdminDatabaseConnectionController::class, 'testAll'])->name('database-connections.test-all');
    Route::post('database-connections/{connection}/test', [AdminDatabaseConnectionController::class, 'test'])->name('database-connections.test');

    // 3.6. Monitor Pengguna Online (Super Admin Only - Khusus sans-parent)
    Route::get('online-users', [AdminOnlineUserController::class, 'index'])->name('online-users');
    Route::post('online-users/force-logout', [AdminOnlineUserController::class, 'forceLogout'])->name('online-users.force-logout');

    // 4. Pengaturan Modul Portal Per Unit (Super Admin & Admin Unit)
    Route::get('settings', [AdminPortalSettingController::class, 'index'])->name('settings');
    Route::put('settings/{unit}', [AdminPortalSettingController::class, 'update'])->name('settings.update');

    // 5. Broadcast Pengumuman (Super Admin & Admin Unit)
    Route::get('announcements', [AdminAnnouncementController::class, 'index'])->name('announcements');
    Route::post('announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');

    // 5.5. Kontak & Nomor Helpdesk Layanan (Super Admin & Admin Unit)
    Route::get('helpdesk-contacts', [AdminHelpdeskContactController::class, 'index'])->name('helpdesk-contacts');
    Route::put('helpdesk-contacts/primary', [AdminHelpdeskContactController::class, 'updatePrimary'])->name('helpdesk-contacts.primary');
    Route::post('helpdesk-contacts', [AdminHelpdeskContactController::class, 'store'])->name('helpdesk-contacts.store');
    Route::put('helpdesk-contacts/{helpdeskContact}', [AdminHelpdeskContactController::class, 'update'])->name('helpdesk-contacts.update');
    Route::delete('helpdesk-contacts/{helpdeskContact}', [AdminHelpdeskContactController::class, 'destroy'])->name('helpdesk-contacts.destroy');

    // 6. Monitoring Siswa, Manajemen Akun Wali & Live Preview (Super Admin & Admin Unit)
    Route::get('students', [AdminStudentMonitoringController::class, 'index'])->name('students');
    Route::post('students/{student}/create-account', [AdminStudentMonitoringController::class, 'createParentAccount'])->name('students.create-account');
    Route::post('students/{student}/reset-password', [AdminStudentMonitoringController::class, 'resetParentPassword'])->name('students.reset-password');
    Route::post('students/bulk-create-accounts', [AdminStudentMonitoringController::class, 'createBulkParentAccounts'])->name('students.bulk-create-accounts');
    Route::post('students/{unit}/{nis}/preview', [AdminStudentMonitoringController::class, 'previewAsStudent'])->name('students.preview');
    Route::post('impersonate/stop', [AdminStudentMonitoringController::class, 'stopImpersonate'])->name('impersonate.stop');
});

Route::middleware('auth')->group(function () {
    Route::get('mobile-menu', function () {
        if (! is_mobile_ui()) {
            return redirect('/');
        }

        return mobile_inertia('Menu');
    })->name('mobile.menu');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('attendance', AttendanceController::class)->middleware('portal.feature:attendance')->name('attendance');
    Route::get('permits', [PermitController::class, 'index'])->middleware('portal.feature:permits')->name('permits');
    Route::post('permits', [PermitController::class, 'store'])->middleware('portal.feature:permits')->name('permits.store');
    Route::get('academics/journal', JournalController::class)->middleware('portal.feature:journal')->name('journal');
    Route::post('academics/journal/feedback', [JournalController::class, 'storeFeedback'])->middleware('portal.feature:journal')->name('journal.feedback.store');
    Route::get('academics/cbt', CbtResultController::class)->middleware('portal.feature:cbt')->name('cbt');
    Route::get('growth/ddtk', DdtkController::class)->middleware('portal.feature:ddtk')->name('growth.ddtk');
    Route::get('reports', [ReportCardController::class, 'index'])->middleware('portal.feature:reports')->name('reports');
    Route::post('reports/confirm', [ReportCardController::class, 'confirm'])->middleware('portal.feature:reports')->name('reports.confirm');
    Route::get('reports/download', [ReportCardController::class, 'download'])->middleware('portal.feature:reports')->name('reports.download');
    Route::get('finance', [FinanceController::class, 'index'])->name('finance');
    Route::get('finance/receipt/{billId}', [FinanceController::class, 'downloadReceipt'])->name('finance.receipt');
    Route::get('pickup', [PickupController::class, 'index'])->middleware('portal.feature:pickup')->name('pickup');
    Route::post('pickup', [PickupController::class, 'store'])->middleware('portal.feature:pickup')->name('pickup.store');
    Route::post('pickup/{id}/cancel', [PickupController::class, 'cancel'])->middleware('portal.feature:pickup')->name('pickup.cancel');
    Route::get('canteen', [CanteenController::class, 'index'])->middleware('portal.feature:canteen')->name('canteen');
    Route::post('canteen/limit', [CanteenController::class, 'updateLimit'])->middleware('portal.feature:canteen')->name('canteen.limit');
    Route::post('canteen/topup', [CanteenController::class, 'topUp'])->middleware('portal.feature:canteen')->name('canteen.topup');
    Route::get('announcements', AnnouncementController::class)->middleware('portal.feature:announcements')->name('announcements');
    Route::get('announcements/{id}/attachment', [AnnouncementController::class, 'downloadAttachment'])->middleware('portal.feature:announcements')->name('announcements.attachment');
    Route::get('student/dossier', [StudentDossierController::class, 'index'])->middleware('portal.feature:dossier')->name('student.dossier');
    Route::post('student/dossier', [StudentDossierController::class, 'update'])->middleware('portal.feature:dossier')->name('student.dossier.update');
    Route::post('student/dossier/photo', [StudentDossierController::class, 'updatePhoto'])->middleware('portal.feature:dossier')->name('student.dossier.photo');
    Route::post('switch-student/{student}', StudentSwitchController::class)->name('student.switch');
    Route::post('link-child', ParentLinkChildController::class)->name('student.link');
});

require __DIR__.'/settings.php';
