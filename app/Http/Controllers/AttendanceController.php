<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class AttendanceController extends Controller
{
    /**
     * Menampilkan rekap presensi dan daftar kehadiran ananda berbasis input riil guru di sans unit.
     */
    public function __invoke(Request $request): Response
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

        // 1. Ambil Data Tahun Ajaran dari Database Unit
        $academicYears = [];
        $selectedAcademicYearId = null;
        try {
            $rawYears = DB::connection($unit)->table('academic_years')
                ->orderBy('start_date', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            foreach ($rawYears as $ay) {
                $academicYears[] = [
                    'id' => (int) $ay->id,
                    'name' => $ay->name . (isset($ay->semester) ? ' - ' . ucfirst((string) $ay->semester) : ''),
                    'is_active' => (bool) ($ay->is_active ?? false),
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if (empty($academicYears) && ! empty($student?->academic_year)) {
            $academicYears[] = [
                'id' => 0,
                'name' => $student->academic_year,
                'is_active' => true,
            ];
        }

        // Tentukan Tahun Ajaran Terpilih
        $requestedAyId = $request->input('academic_year_id');
        if ($requestedAyId !== null && $requestedAyId !== '') {
            foreach ($academicYears as $ay) {
                if ((string) $ay['id'] === (string) $requestedAyId) {
                    $selectedAcademicYearId = $ay['id'];
                    break;
                }
            }
        }
        if ($selectedAcademicYearId === null && ! empty($academicYears)) {
            $activeAy = collect($academicYears)->firstWhere('is_active', true);
            $selectedAcademicYearId = $activeAy ? $activeAy['id'] : $academicYears[0]['id'];
        }

        // 2. Ambil Daftar Bulan Berdasarkan Presensi Riil Siswa
        $rawMonths = collect();
        if ($unitStudent) {
            try {
                $monthQuery = DB::connection($unit)->table('student_attendances')
                    ->where('student_id', $unitStudent->id);

                if ($selectedAcademicYearId) {
                    $monthQuery->where(function ($q) use ($selectedAcademicYearId) {
                        $q->where('academic_year_id', $selectedAcademicYearId)
                          ->orWhereNull('academic_year_id');
                    });
                }

                $rawMonths = $monthQuery
                    ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym")
                    ->groupBy('ym')
                    ->orderBy('ym', 'desc')
                    ->pluck('ym');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $availableMonths = [
            [
                'value' => 'all',
                'label' => 'Semua Bulan (Tahun Ajaran Ini)',
            ],
        ];

        if ($rawMonths->isNotEmpty()) {
            foreach ($rawMonths as $ym) {
                $availableMonths[] = [
                    'value' => $ym,
                    'label' => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('F Y'),
                ];
            }
        }

        // Tentukan Bulan Terpilih (hanya bulan riil yang ada, atau 'all')
        $selectedMonth = $request->input('month');
        if ($selectedMonth !== 'all') {
            if (! $selectedMonth || ! preg_match('/^\d{4}-\d{2}$/', (string) $selectedMonth) || ($rawMonths->isNotEmpty() && ! $rawMonths->contains($selectedMonth))) {
                $selectedMonth = $rawMonths->first() ?: 'all';
            }
        }

        // 3. Ambil Data Surat Izin Digital Siswa & Pemetaan Wali Kelas Riil per Rombel
        $permits = collect();
        $homeroomMap = [];
        $primaryHomeroomName = null;

        if ($unitStudent) {
            try {
                $permits = DB::connection($unit)->table('student_permits')
                    ->where('student_id', $unitStudent->id)
                    ->get();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // 4. Ambil Daftar Presensi Harian Siswa
        $records = [];
        if ($unitStudent) {
            try {
                $recordsQuery = DB::connection($unit)->table('student_attendances')
                    ->leftJoin('users as rec_user', 'student_attendances.recorded_by', '=', 'rec_user.id')
                    ->leftJoin('employees as rec_emp', 'rec_user.employee_id', '=', 'rec_emp.id')
                    ->select(
                        'student_attendances.*',
                        'rec_emp.front_title as rec_front_title',
                        'rec_emp.name as rec_emp_name',
                        'rec_emp.back_title as rec_back_title'
                    )
                    ->where('student_attendances.student_id', $unitStudent->id);

                if ($selectedAcademicYearId) {
                    $recordsQuery->where(function ($q) use ($selectedAcademicYearId) {
                        $q->where('student_attendances.academic_year_id', $selectedAcademicYearId)
                          ->orWhereNull('student_attendances.academic_year_id');
                    });
                }

                if ($selectedMonth !== 'all') {
                    $recordsQuery->whereRaw("DATE_FORMAT(student_attendances.date, '%Y-%m') = ?", [$selectedMonth]);
                }

                $rawRows = $recordsQuery
                    ->orderBy('student_attendances.date', 'desc')
                    ->get();

                $classroomIds = array_values(array_unique(array_filter(array_merge(
                    [
                        $unitStudent->classroom_id ?? null,
                        $unit === 'paud' ? ($unitStudent->daycare_classroom_id ?? null) : null,
                        $unit === 'paud' ? ($unitStudent->tpq_classroom_id ?? null) : null,
                    ],
                    $rawRows->pluck('classroom_id')->all()
                ))));

                $homeroomMap = $this->resolveHomeroomTeachers($unit, $classroomIds);
                if (! empty($unitStudent->classroom_id) && ! empty($homeroomMap[$unitStudent->classroom_id])) {
                    $primaryHomeroomName = $homeroomMap[$unitStudent->classroom_id];
                } elseif (! empty($homeroomMap)) {
                    $primaryHomeroomName = reset($homeroomMap) ?: null;
                }

                foreach ($rawRows as $row) {
                    $statusCode = strtoupper((string) $row->status);
                    $statusKey = match ($statusCode) {
                        'H' => 'hadir',
                        'S' => 'sakit',
                        'I' => 'izin',
                        'A' => 'alpha',
                        default => 'hadir',
                    };
                    $statusLabel = match ($statusCode) {
                        'H' => 'Hadir',
                        'S' => 'Sakit',
                        'I' => 'Izin',
                        'A' => 'Alpa',
                        default => 'Hadir',
                    };

                    // Cari pengajuan izin digital yang mencakup tanggal ini
                    $matchedPermit = $permits->first(function ($p) use ($row) {
                        return $p->start_date <= $row->date && $p->end_date >= $row->date;
                    });

                    $description = '';
                    $parentReason = null;
                    $teacherNote = null;
                    $attachmentUrl = null;

                    if ($statusCode === 'H') {
                        $description = $row->notes ?: 'Hadir mengikuti kegiatan belajar mengajar';
                    } elseif ($statusCode === 'S') {
                        if ($matchedPermit) {
                            $parentReason = $matchedPermit->reason;
                            $teacherNote = $matchedPermit->teacher_note;
                            $description = $matchedPermit->reason ?: 'Izin sakit';
                            if ($matchedPermit->attachment_path) {
                                $attachmentUrl = Student::resolveMediaUrl($matchedPermit->attachment_path, $unit);
                            }
                        } else {
                            $description = $row->notes ?: 'Sakit (Keterangan dari wali kelas)';
                            $teacherNote = $row->notes;
                        }
                    } elseif ($statusCode === 'I') {
                        if ($matchedPermit) {
                            $parentReason = $matchedPermit->reason;
                            $teacherNote = $matchedPermit->teacher_note;
                            $description = $matchedPermit->reason ?: 'Izin berhalangan hadir';
                            if ($matchedPermit->attachment_path) {
                                $attachmentUrl = Student::resolveMediaUrl($matchedPermit->attachment_path, $unit);
                            }
                        } else {
                            $description = $row->notes ?: 'Izin keperluan keluarga';
                            $teacherNote = $row->notes;
                        }
                    } elseif ($statusCode === 'A') {
                        $description = $row->notes ?: 'Tanpa keterangan / belum ada konfirmasi';
                        $teacherNote = $row->notes;
                    }

                    $recordedEmpName = $this->formatPlainEmployeeName(
                        $row->rec_front_title ?? null,
                        $row->rec_emp_name ?? null,
                        $row->rec_back_title ?? null
                    );

                    // Prioritaskan wali kelas riil dari rombel anak tersebut, baru fallback ke pencatat pegawai jika tidak ada wali kelas
                    $verifierName = ($row->classroom_id ? ($homeroomMap[$row->classroom_id] ?? null) : null)
                        ?: $primaryHomeroomName
                        ?: $recordedEmpName
                        ?: 'Wali Kelas';

                    $records[] = [
                        'date' => $row->date,
                        'date_formatted' => Carbon::parse($row->date)->translatedFormat('d F Y'),
                        'day_name' => Carbon::parse($row->date)->translatedFormat('l'),
                        'status' => $statusKey,
                        'status_label' => $statusLabel,
                        'recorded_by' => $verifierName,
                        'method' => 'Input Wali Kelas',
                        'note' => $description,
                        'description' => $description,
                        'parent_reason' => $parentReason,
                        'teacher_note' => $teacherNote,
                        'attachment_url' => $attachmentUrl,
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // 5. Hitung Rekapitulasi Bulanan (Untuk Tab Rekap Bulan)
        $monthlyRecap = [];
        if ($unitStudent) {
            try {
                $recapQuery = DB::connection($unit)->table('student_attendances')
                    ->where('student_id', $unitStudent->id);

                if ($selectedAcademicYearId) {
                    $recapQuery->where(function ($q) use ($selectedAcademicYearId) {
                        $q->where('academic_year_id', $selectedAcademicYearId)
                          ->orWhereNull('academic_year_id');
                    });
                }

                $rawRecap = $recapQuery
                    ->selectRaw("
                        DATE_FORMAT(date, '%Y-%m') as ym,
                        COUNT(*) as total_days,
                        SUM(CASE WHEN UPPER(status) = 'H' THEN 1 ELSE 0 END) as present,
                        SUM(CASE WHEN UPPER(status) = 'S' THEN 1 ELSE 0 END) as sick,
                        SUM(CASE WHEN UPPER(status) = 'I' THEN 1 ELSE 0 END) as permitted,
                        SUM(CASE WHEN UPPER(status) = 'A' THEN 1 ELSE 0 END) as alpha
                    ")
                    ->groupBy('ym')
                    ->orderBy('ym', 'desc')
                    ->get();

                foreach ($rawRecap as $item) {
                    $total = (int) $item->total_days;
                    $pres = (int) $item->present;
                    $monthlyRecap[] = [
                        'ym' => $item->ym,
                        'month_name' => Carbon::createFromFormat('Y-m', $item->ym)->translatedFormat('F Y'),
                        'total_days' => $total,
                        'present' => $pres,
                        'sick' => (int) $item->sick,
                        'permitted' => (int) $item->permitted,
                        'alpha' => (int) $item->alpha,
                        'percentage' => $total > 0 ? round(($pres / $total) * 100, 1) : 0,
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // 6. Ringkasan Kartu Metrik Periode Terpilih
        $summary = [
            'total_effective_days' => 0,
            'present' => 0,
            'sick' => 0,
            'permitted' => 0,
            'alpha' => 0,
            'percentage' => 0,
        ];

        if (! empty($records)) {
            $total = count($records);
            $present = count(array_filter($records, fn ($r) => $r['status'] === 'hadir'));
            $sick = count(array_filter($records, fn ($r) => $r['status'] === 'sakit'));
            $permitted = count(array_filter($records, fn ($r) => $r['status'] === 'izin'));
            $alpha = count(array_filter($records, fn ($r) => $r['status'] === 'alpha'));

            $summary = [
                'total_effective_days' => $total,
                'present' => $present,
                'sick' => $sick,
                'permitted' => $permitted,
                'alpha' => $alpha,
                'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
            ];
        }

        return mobile_inertia('Attendance/Index', [
            'summary' => $summary,
            'logs' => $records,
            'records' => $records,
            'monthlyRecap' => $monthlyRecap,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'academicYears' => $academicYears,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
            'initialTab' => $request->input('tab', 'daily'),
        ]);
    }

    /**
     * Mengambil pemetaan nama wali kelas riil per classroom_id tanpa sapaan Ustadz/ah.
     */
    protected function resolveHomeroomTeachers(string $unit, array $classroomIds): array
    {
        if (empty($classroomIds)) {
            return [];
        }

        $map = [];
        try {
            $assignments = DB::connection($unit)->table('homeroom_assignments')
                ->join('employees', 'homeroom_assignments.employee_id', '=', 'employees.id')
                ->whereIn('homeroom_assignments.classroom_id', $classroomIds)
                ->select(
                    'homeroom_assignments.classroom_id',
                    'homeroom_assignments.role',
                    'homeroom_assignments.is_active',
                    'employees.front_title',
                    'employees.name',
                    'employees.back_title'
                )
                ->orderByRaw("CASE WHEN homeroom_assignments.role = 'wali_kelas' THEN 0 ELSE 1 END")
                ->orderByDesc('homeroom_assignments.is_active')
                ->get();

            foreach ($assignments as $a) {
                if (! isset($map[$a->classroom_id])) {
                    $formatted = $this->formatPlainEmployeeName($a->front_title, $a->name, $a->back_title);
                    if ($formatted) {
                        $map[$a->classroom_id] = $formatted;
                    }
                }
            }

            $missingIds = array_values(array_diff($classroomIds, array_keys($map)));
            if (! empty($missingIds)) {
                $classrooms = DB::connection($unit)->table('classrooms')
                    ->leftJoin('employees', 'classrooms.homeroom_teacher_id', '=', 'employees.id')
                    ->whereIn('classrooms.id', $missingIds)
                    ->select(
                        'classrooms.id as classroom_id',
                        'employees.front_title',
                        'employees.name',
                        'employees.back_title'
                    )
                    ->get();

                foreach ($classrooms as $c) {
                    $formatted = $this->formatPlainEmployeeName($c->front_title, $c->name, $c->back_title);
                    if ($formatted) {
                        $map[$c->classroom_id] = $formatted;
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $map;
    }

    protected function formatPlainEmployeeName(?string $frontTitle, ?string $name, ?string $backTitle): ?string
    {
        if (empty($name)) {
            return null;
        }

        $prefix = ! empty($frontTitle) ? trim($frontTitle) . ' ' : '';
        $suffix = ! empty($backTitle) ? ', ' . trim($backTitle) : '';

        return trim($prefix . trim($name) . $suffix) ?: null;
    }
}
