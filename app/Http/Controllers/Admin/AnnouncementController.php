<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Menampilkan manajemen broadcast pengumuman wali murid.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = PortalAnnouncement::with('creator')->latest();

        if ($user->isSuperAdmin()) {
            if ($request->filled('unit') && $request->input('unit') !== 'all') {
                $query->where('unit', $request->input('unit'));
            }
        } else {
            // Admin Unit hanya bisa melihat pengumuman unitnya dan yang global
            $query->whereIn('unit', [$user->unit, 'all']);
        }

        $announcements = $query->paginate(15);

        return Inertia::render('Admin/Announcements/Index', [
            'isSuperAdmin' => $user->isSuperAdmin(),
            'userUnit' => $user->unit,
            'announcements' => $announcements,
            'filters' => [
                'unit' => $request->input('unit', 'all'),
            ],
        ]);
    }

    /**
     * Membuat pengumuman broadcast baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string',
            'category' => 'required|string|max:50',
            'unit' => 'required|string',
            'is_pinned' => 'boolean',
        ]);

        $targetUnit = strtolower($validated['unit']);

        // Validasi otoritas unit
        if (! $user->isSuperAdmin()) {
            if ($targetUnit !== strtolower($user->unit)) {
                abort(403, "Admin Unit hanya dapat mempublikasikan pengumuman untuk unit " . strtoupper($user->unit) . ".");
            }
        }

        PortalAnnouncement::create([
            'unit' => $targetUnit,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'is_pinned' => $validated['is_pinned'] ?? false,
            'published_at' => now(),
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Pengumuman broadcast berhasil dipublikasikan ke portal wali murid.');
    }

    /**
     * Menghapus pengumuman broadcast.
     */
    public function destroy(Request $request, PortalAnnouncement $announcement): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canAccessUnit($announcement->unit) && $announcement->unit !== 'all') {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk menghapus pengumuman ini.');
        }

        if ($announcement->unit === 'all' && ! $user->isSuperAdmin()) {
            abort(403, 'Pengumuman tingkat Yayasan (semua unit) hanya dapat dihapus oleh Super Admin.');
        }

        $announcement->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
