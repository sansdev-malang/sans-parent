<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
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
        if ($nis) {
            try {
                $unitStudent = DB::connection($unit)->table('students')->where('nis', $nis)->first();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // 1. Ambil Data Tahun Ajaran dari Database Unit
        $academicYears = [];
        $selectedAcademicYearId = null;
        if ($unitStudent) {
            try {
                $rawYears = DB::connection($unit)->table('academic_years')
                    ->orderBy('start_date', 'desc')
                    ->get();

                foreach ($rawYears as $ay) {
                    $academicYears[] = [
                        'id' => (int) $ay->id,
                        'name' => $ay->name . (isset($ay->semester) ? ' - ' . ucfirst($ay->semester) : ''),
                        'is_active' => (bool) ($ay->is_active ?? false),
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Fallback jika tidak ada data tahun ajaran di database unit
        if (empty($academicYears)) {
            $academicYears[] = [
                'id' => 1,
                'name' => '2026/2027 - Ganjil',
                'is_active' => true,
            ];
        }

        // Tentukan Tahun Ajaran Terpilih
        $requestedAyId = $request->input('academic_year_id');
        if ($requestedAyId) {
            foreach ($academicYears as $ay) {
                if ((string) $ay['id'] === (string) $requestedAyId) {
                    $selectedAcademicYearId = $ay['id'];
                    break;
                }
            }
        }
        if (! $selectedAcademicYearId) {
            // Prioritaskan yang aktif, jika tidak ada ambil yang pertama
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
                    $monthQuery->where('academic_year_id', $selectedAcademicYearId);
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
        } else {
            // Fallback bulan berjalan
            for ($i = 0; $i < 5; $i++) {
                $m = now()->subMonths($i);
                $availableMonths[] = [
                    'value' => $m->format('Y-m'),
                    'label' => $m->translatedFormat('F Y'),
                ];
            }
        }

        // Tentukan Bulan Terpilih
        $selectedMonth = $request->input('month');
        if ($selectedMonth !== 'all' && (! $selectedMonth || ! preg_match('/^\d{4}-\d{2}$/', $selectedMonth))) {
            // Default ke bulan terbaru yang ada data, atau bulan saat ini
            $selectedMonth = $rawMonths->first() ?: now()->format('Y-m');
        }

        // 3. Ambil Data Surat Izin Digital Siswa (untuk mencocokkan keterangan & lampiran)
        $permits = collect();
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
                    ->leftJoin('employees', 'student_attendances.recorded_by', '=', 'employees.id')
                    ->select('student_attendances.*', 'employees.name as teacher_name')
                    ->where('student_attendances.student_id', $unitStudent->id);

                if ($selectedAcademicYearId) {
                    $recordsQuery->where('student_attendances.academic_year_id', $selectedAcademicYearId);
                }

                if ($selectedMonth !== 'all') {
                    $recordsQuery->whereRaw("DATE_FORMAT(student_attendances.date, '%Y-%m') = ?", [$selectedMonth]);
                }

                $rawRows = $recordsQuery
                    ->orderBy('student_attendances.date', 'desc')
                    ->get();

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
                                $attachmentUrl = str_starts_with($matchedPermit->attachment_path, 'http')
                                    ? $matchedPermit->attachment_path
                                    : asset($matchedPermit->attachment_path);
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
                                $attachmentUrl = str_starts_with($matchedPermit->attachment_path, 'http')
                                    ? $matchedPermit->attachment_path
                                    : asset($matchedPermit->attachment_path);
                            }
                        } else {
                            $description = $row->notes ?: 'Izin keperluan keluarga';
                            $teacherNote = $row->notes;
                        }
                    } elseif ($statusCode === 'A') {
                        $description = $row->notes ?: 'Tanpa keterangan / belum ada konfirmasi';
                        $teacherNote = $row->notes;
                    }

                    $records[] = [
                        'date' => $row->date,
                        'date_formatted' => Carbon::parse($row->date)->translatedFormat('d F Y'),
                        'day_name' => Carbon::parse($row->date)->translatedFormat('l'),
                        'status' => $statusKey,
                        'status_label' => $statusLabel,
                        'recorded_by' => $row->teacher_name ? 'Ustadz/ah ' . $row->teacher_name : 'Wali Kelas',
                        'method' => 'Input Manual Guru',
                        'note' => $description, // alias note untuk kompatibilitas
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
                    $recapQuery->where('academic_year_id', $selectedAcademicYearId);
                }

                $rawRecap = $recapQuery
                    ->selectRaw("
                        DATE_FORMAT(date, '%Y-%m') as ym,
                        COUNT(*) as total_days,
                        SUM(CASE WHEN status = 'H' THEN 1 ELSE 0 END) as present,
                        SUM(CASE WHEN status = 'S' THEN 1 ELSE 0 END) as sick,
                        SUM(CASE WHEN status = 'I' THEN 1 ELSE 0 END) as permitted,
                        SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) as alpha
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

        return Inertia::render('Attendance/Index', [
            'summary' => $summary,
            'logs' => $records, // dipertahankan untuk backward compatibility props
            'records' => $records,
            'monthlyRecap' => $monthlyRecap,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'academicYears' => $academicYears,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
            'initialTab' => $request->input('tab', 'daily'),
        ]);
    }
}
