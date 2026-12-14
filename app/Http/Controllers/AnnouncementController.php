<?php

namespace App\Http\Controllers;

use App\Models\SchoolUnit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Menampilkan daftar pengumuman resmi wali murid dari tabel parent_announcements unit ananda.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();
        $unit = strtolower((string) ($student?->unit ?? 'sd'));
        $selectedCategory = $request->input('category', 'all');

        // Resolusi ID kelas aktif ananda di database unit (termasuk multi-rombel PAUD)
        $unitStudent = null;
        $studentClassroomIds = [];
        try {
            if (! empty($student?->nis)) {
                $unitStudent = DB::connection($unit)->table('students')->where('nis', $student->nis)->first();
            }
            if (! $unitStudent && ! empty($student?->name)) {
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('full_name', 'like', '%' . trim($student->name) . '%')
                    ->first();
            }
            if ($unitStudent) {
                $studentClassroomIds = array_values(array_unique(array_filter([
                    $unitStudent->classroom_id ?? null,
                    $unit === 'paud' ? ($unitStudent->daycare_classroom_id ?? null) : null,
                    $unit === 'paud' ? ($unitStudent->tpq_classroom_id ?? null) : null,
                ])));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // Ambil pengumuman wali murid riil dari database unit
        $announcements = [];
        try {
            $classroomNames = [];
            if (! empty($studentClassroomIds)) {
                $classroomNames = DB::connection($unit)->table('classrooms')
                    ->whereIn('id', $studentClassroomIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }

            $query = DB::connection($unit)->table('parent_announcements')
                ->where('is_active', 1)
                ->where(function ($q) {
                    $q->whereNull('publish_date')
                        ->orWhere('publish_date', '<=', now());
                })
                ->where(function ($q) {
                    $q->whereNull('expiry_date')
                        ->orWhere('expiry_date', '>=', now()->toDateString());
                });

            if ($selectedCategory !== 'all') {
                $query->where('category', $selectedCategory);
            }

            $rawItems = $query
                ->orderByDesc('is_pinned')
                ->orderByDesc('publish_date')
                ->orderByDesc('id')
                ->get();

            // Filter berdasarkan target audiens (seluruh wali murid unit atau rombel spesifik anak)
            $filteredItems = $rawItems->filter(function ($item) use ($studentClassroomIds) {
                if (($item->target_type ?? 'all') === 'all') {
                    return true;
                }
                $targetIds = json_decode((string) ($item->target_classroom_ids ?? '[]'), true) ?: [];
                $targetIds = array_map('intval', $targetIds);
                return ! empty(array_intersect($studentClassroomIds, $targetIds));
            });

            $announcements = $filteredItems->values()->map(function ($item) use ($unit, $studentClassroomIds, $classroomNames) {
                $dt = $item->publish_date ? Carbon::parse($item->publish_date) : Carbon::parse($item->created_at);

                $targetLabel = 'Seluruh Wali Murid Unit';
                if (($item->target_type ?? 'all') === 'classrooms') {
                    $targetIds = array_map('intval', json_decode((string) ($item->target_classroom_ids ?? '[]'), true) ?: []);
                    $matchedIds = array_intersect($studentClassroomIds, $targetIds);
                    $names = array_filter(array_map(fn ($id) => $classroomNames[$id] ?? null, $matchedIds));
                    $targetLabel = ! empty($names) ? 'Khusus Kelas ' . implode(', ', $names) : 'Khusus Rombel';
                }

                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'category' => ucfirst($item->category ?? 'Umum'),
                    'category_slug' => strtolower($item->category ?? 'umum'),
                    'is_pinned' => (bool) ($item->is_pinned ?? false),
                    'target_label' => $targetLabel,
                    'date_formatted' => $dt->translatedFormat('l, d F Y'),
                    'day' => $dt->format('d'),
                    'month' => $dt->translatedFormat('M'),
                    'year' => $dt->format('Y'),
                    'time' => $dt->format('H.i') . ' WIB',
                    'location' => 'Unit ' . strtoupper($unit) . ' Anak Saleh',
                    'description' => trim(strip_tags((string) $item->content)),
                    'has_attachment' => ! empty($item->attachment),
                    'attachment_name' => ! empty($item->attachment) ? basename($item->attachment) : null,
                    'attachment_url' => ! empty($item->attachment) ? route('announcements.attachment', ['id' => $item->id]) : null,
                ];
            })->toArray();
        } catch (\Throwable $e) {
            report($e);
        }

        $schoolUnit = SchoolUnit::where('slug', $unit)->first();
        $waUrl = null;
        if (! empty($schoolUnit?->phone)) {
            $digits = preg_replace('/[^0-9]/', '', $schoolUnit->phone);
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }
            if (strlen($digits) >= 8) {
                $waUrl = 'https://wa.me/' . $digits . '?text=' . urlencode('Halo Tata Usaha ' . ($schoolUnit->name ?? 'Sekolah Anak Saleh') . ', saya ingin menanyakan informasi pengumuman wali murid.');
            }
        }

        $periodName = $student?->academic_year ?: null;
        if (! $periodName) {
            try {
                $periodName = DB::connection($unit)->table('academic_years')->where('is_active', 1)->value('name')
                    ?? DB::connection($unit)->table('academic_years')->orderByDesc('start_date')->value('name');
            } catch (\Throwable) {}
        }

        $summary = [
            'upcoming_events' => count($announcements),
            'active_circulars' => count(array_filter($announcements, fn ($a) => $a['has_attachment'])),
            'academic_period' => $periodName ? 'Tahun Ajaran ' . $periodName : 'Tahun Ajaran Aktif',
        ];

        return mobile_inertia('Announcements/Index', [
            'announcements' => $announcements,
            'summary' => $summary,
            'selectedCategory' => $selectedCategory,
            'schoolWaUrl' => $waUrl,
        ]);
    }

    /**
     * Mengunduh lampiran pengumuman wali murid langsung dari storage unit aktif.
     */
    public function downloadAttachment(Request $request, int $id)
    {
        $student = $request->user()?->currentStudent();
        $unit = strtolower((string) ($student?->unit ?? 'sd'));

        $item = DB::connection($unit)->table('parent_announcements')->where('id', $id)->first();
        if (! $item || empty($item->attachment)) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        $unitPath = base_path("../sans-{$unit}/storage/app/public/" . ltrim($item->attachment, '/'));
        if (file_exists($unitPath)) {
            return response()->download($unitPath, basename($item->attachment));
        }

        $localPath = storage_path('app/public/' . ltrim($item->attachment, '/'));
        if (file_exists($localPath)) {
            return response()->download($localPath, basename($item->attachment));
        }

        abort(404, 'Berkas lampiran tidak ditemukan di penyimpanan unit.');
    }
}
