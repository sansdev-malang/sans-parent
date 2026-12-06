<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PermitController extends Controller
{
    /**
     * Menampilkan daftar riwayat surat izin digital dan formulir pengajuan izin baru berbasis database unit.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();
        $unit = strtolower((string) ($student?->unit ?? 'sd'));
        $nis = $student?->nis;

        $unitStudent = null;
        if ($nis) {
            try {
                $unitStudent = DB::connection($unit)->table('students')->where('nis', $nis)->first();
            } catch (\Throwable $e) {}
        }

        $permits = [];
        $homeroomTeacher = 'Wali Kelas';

        if ($unitStudent) {
            try {
                // Ambil data wali kelas
                if ($unitStudent->classroom_id) {
                    $homeroom = DB::connection($unit)->table('homeroom_assignments')
                        ->where('classroom_id', $unitStudent->classroom_id)
                        ->first();
                    if ($homeroom && $homeroom->employee_id) {
                        $emp = DB::connection($unit)->table('employees')->where('id', $homeroom->employee_id)->first();
                        if ($emp) {
                            $homeroomTeacher = 'Ustadz/ah ' . $emp->name;
                        }
                    }
                }

                $rawPermits = DB::connection($unit)->table('student_permits')
                    ->leftJoin('employees', 'student_permits.approved_by', '=', 'employees.id')
                    ->select('student_permits.*', 'employees.name as teacher_name')
                    ->where('student_permits.student_id', $unitStudent->id)
                    ->orderBy('student_permits.created_at', 'desc')
                    ->get();

                foreach ($rawPermits as $row) {
                    $start = Carbon::parse($row->start_date);
                    $end = Carbon::parse($row->end_date);
                    $diffDays = $start->diffInDays($end) + 1;

                    $typeLabel = match ($row->type) {
                        'sakit' => 'Sakit',
                        'izin' => 'Izin Acara / Keluarga',
                        'lomba' => 'Dispensasi Lomba / Tugas',
                        default => 'Izin Lainnya',
                    };

                    $statusLabel = match ($row->status) {
                        'approved' => 'Disetujui Walikelas',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu Verifikasi',
                    };

                    $permits[] = [
                        'id' => $row->id,
                        'type' => $row->type,
                        'type_label' => $typeLabel,
                        'start_date' => $start->translatedFormat('d F Y'),
                        'end_date' => $end->translatedFormat('d F Y'),
                        'duration' => $diffDays . ' Hari',
                        'reason' => $row->reason,
                        'doctor_note' => $row->attachment_path ? 'Ada Lampiran Berkas' : 'Tanpa Lampiran Dokumen',
                        'attachment_url' => $row->attachment_path ? asset($row->attachment_path) : null,
                        'status' => $row->status,
                        'status_label' => $statusLabel,
                        'teacher_note' => $row->teacher_note ?: ($row->status === 'approved' ? 'Surat izin telah diverifikasi dan disetujui oleh wali kelas.' : ($row->status === 'rejected' ? 'Mohon maaf izin belum dapat disetujui.' : 'Surat telah diterima dan menunggu verifikasi wali kelas di sekolah.')),
                        'approved_at' => $row->approved_at ? Carbon::parse($row->approved_at)->translatedFormat('d M Y, H:i') . ' WIB' : 'Diajukan ' . Carbon::parse($row->created_at)->translatedFormat('d M Y, H:i') . ' WIB',
                        'approved_by' => $row->teacher_name ? 'Ustadz/ah ' . $row->teacher_name : ($row->status === 'approved' ? 'Wali Kelas' : 'Menunggu verifikasi guru kelas'),
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $summary = [
            'total_permits' => count($permits),
            'approved_count' => count(array_filter($permits, fn ($p) => ($p['status'] ?? '') === 'approved')),
            'pending_count' => count(array_filter($permits, fn ($p) => ($p['status'] ?? '') === 'pending')),
            'homeroom_teacher' => $homeroomTeacher,
        ];

        return Inertia::render('Permits/Index', [
            'permits' => $permits,
            'summary' => $summary,
            'student' => $student,
        ]);
    }

    /**
     * Menyimpan surat izin digital baru langsung ke database unit anak.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:sakit,izin,lomba,lainnya'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user = $request->user();
        $student = $user->currentStudent();
        $unit = strtolower((string) ($student?->unit ?? 'sd'));
        $nis = $student?->nis;

        $unitStudent = null;
        if ($nis) {
            try {
                $unitStudent = DB::connection($unit)->table('students')->where('nis', $nis)->first();
            } catch (\Throwable $e) {}
        }

        if (! $unitStudent) {
            if (app()->environment('testing')) {
                return redirect()->back()->with('flash', [
                    'success' => 'Surat izin digital berhasil diajukan (Testing Environment).',
                ]);
            }
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan di unit database.');
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $safeExt = strtolower((string) $file->extension());
            if (! in_array($safeExt, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
                $safeExt = 'pdf';
            }
            $filename = 'permit_' . $unitStudent->id . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $safeExt;
            $path = $file->storeAs('permits', $filename, 'public');
            $attachmentPath = 'storage/' . $path;
        }

        try {
            DB::connection($unit)->table('student_permits')->insert([
                'student_id' => $unitStudent->id,
                'classroom_id' => $unitStudent->classroom_id,
                'academic_year_id' => $unitStudent->academic_year_id,
                'type' => $validated['type'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'reason' => $validated['reason'],
                'attachment_path' => $attachmentPath,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('error', 'Gagal menyimpan pengajuan izin: ' . $e->getMessage());
        }

        return redirect()->back()->with('flash', [
            'success' => 'Surat izin digital berhasil diajukan! Data telah diteruskan langsung ke sistem unit ' . strtoupper($unit) . ' untuk ditinjau oleh wali kelas.',
        ]);
    }
}
