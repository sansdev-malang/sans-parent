<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ParentSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParentSyncController extends Controller
{
    /**
     * Memulai proses sinkronisasi massal wali murid dari database unit (SD, SMP, PAUD).
     */
    public function sync(Request $request, ParentSyncService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Hanya Super Admin yang dapat menjalankan sinkronisasi massal.');
        }

        $stats = $service->syncAll();

        $message = sprintf(
            'Sinkronisasi selesai! %d siswa dipindai, %d siswa disinkronkan. Berhasil membuat %d akun baru, memperbarui %d akun, menautkan %d relasi anak, dan %d keluarga multi-anak terhubung.',
            $stats['total_students_scanned'],
            $stats['total_students_synced'],
            $stats['parents_created'],
            $stats['parents_updated'],
            $stats['relationships_linked'],
            $stats['multi_child_families']
        );

        return back()->with('success', $message);
    }
}
