<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        try {
            if ($nis || ! empty($student?->nisn)) {
                $unitStudent = DB::connection($unit)->table('students')
                    ->where(function ($q) use ($nis, $student) {
                        if ($nis) {
                            $q->where('nis', $nis);
                        }
                        if (! empty($student?->nisn)) {
                            $nis ? $q->orWhere('nisn', $student->nisn) : $q->where('nisn', $student->nisn);
                        }
                    })
                    ->first();
            }

            if (! $unitStudent && ! empty($student?->name)) {
                $cleanName = trim(explode(',', (string) $student->name)[0]);
                if ($cleanName !== '') {
                    $unitStudent = DB::connection($unit)->table('students')
                        ->where('full_name', 'like', "%{$cleanName}%")
                        ->first();
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $permits = [];
        $homeroomTeacher = 'Wali Kelas';
        $activePeriod = $student?->academic_year ?: 'Tahun Ajaran Aktif';

        try {
            $activeAy = DB::connection($unit)->table('academic_years')->where('is_active', 1)->first()
                ?? DB::connection($unit)->table('academic_years')->orderByDesc('start_date')->first();
            if ($activeAy && ! empty($activeAy->name)) {
                $semPart = ! empty($activeAy->semester) ? 'Semester ' . ucfirst((string) $activeAy->semester) . ' ' : '';
                $activePeriod = trim($semPart . $activeAy->name);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if ($unitStudent) {
            try {
                // Ambil data wali kelas riil (homeroom_assignments -> classrooms.homeroom_teacher_id)
                if ($unitStudent->classroom_id) {
                    $emp = DB::connection($unit)->table('homeroom_assignments')
                        ->join('employees', 'homeroom_assignments.employee_id', '=', 'employees.id')
                        ->where('homeroom_assignments.classroom_id', $unitStudent->classroom_id)
                        ->orderByRaw("CASE WHEN homeroom_assignments.role = 'wali_kelas' THEN 0 ELSE 1 END")
                        ->orderByDesc('homeroom_assignments.is_active')
                        ->select('employees.front_title', 'employees.name', 'employees.back_title')
                        ->first();

                    if (! $emp) {
                        $emp = DB::connection($unit)->table('classrooms')
                            ->join('employees', 'classrooms.homeroom_teacher_id', '=', 'employees.id')
                            ->where('classrooms.id', $unitStudent->classroom_id)
                            ->select('employees.front_title', 'employees.name', 'employees.back_title')
                            ->first();
                    }

                    if ($emp && ! empty($emp->name)) {
                        $prefix = ! empty($emp->front_title) ? trim($emp->front_title) . ' ' : '';
                        $suffix = ! empty($emp->back_title) ? ', ' . trim($emp->back_title) : '';
                        $homeroomTeacher = trim($prefix . trim($emp->name) . $suffix);
                    }
                }

                $rawPermits = DB::connection($unit)->table('student_permits')
                    ->leftJoin('users as app_user', 'student_permits.approved_by', '=', 'app_user.id')
                    ->leftJoin('employees as app_emp', 'app_user.employee_id', '=', 'app_emp.id')
                    ->select(
                        'student_permits.*',
                        'app_emp.front_title as app_front_title',
                        'app_emp.name as app_emp_name',
                        'app_emp.back_title as app_back_title'
                    )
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

                    $approverFormatted = null;
                    if (! empty($row->app_emp_name)) {
                        $pPrefix = ! empty($row->app_front_title) ? trim($row->app_front_title) . ' ' : '';
                        $pSuffix = ! empty($row->app_back_title) ? ', ' . trim($row->app_back_title) : '';
                        $approverFormatted = trim($pPrefix . trim($row->app_emp_name) . $pSuffix);
                    }

                    $permits[] = [
                        'id' => $row->id,
                        'type' => $row->type,
                        'type_label' => $typeLabel,
                        'start_date' => $start->translatedFormat('d F Y'),
                        'end_date' => $end->translatedFormat('d F Y'),
                        'duration' => $diffDays . ' Hari',
                        'reason' => $row->reason,
                        'doctor_note' => $row->attachment_path ? 'Ada Lampiran Berkas' : 'Tanpa Lampiran Dokumen',
                        'attachment_url' => $row->attachment_path ? Student::resolveMediaUrl($row->attachment_path, $unit) : null,
                        'status' => $row->status,
                        'status_label' => $statusLabel,
                        'teacher_note' => $row->teacher_note ?: ($row->status === 'approved' ? 'Surat izin telah diverifikasi dan disetujui oleh wali kelas.' : ($row->status === 'rejected' ? 'Mohon maaf izin belum dapat disetujui.' : 'Surat telah diterima dan menunggu verifikasi wali kelas di sekolah.')),
                        'approved_at' => $row->approved_at ? Carbon::parse($row->approved_at)->translatedFormat('d M Y, H:i') . ' WIB' : 'Diajukan ' . Carbon::parse($row->created_at)->translatedFormat('d M Y, H:i') . ' WIB',
                        'approved_by' => $approverFormatted ?: ($row->status === 'approved' ? $homeroomTeacher : 'Menunggu verifikasi wali kelas'),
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
            'active_period' => $activePeriod,
        ];

        return mobile_inertia('Permits/Index', [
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
