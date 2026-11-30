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
     * Menampilkan rekap presensi dan log kehadiran ananda berbasis input manual guru di sans unit.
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
            } catch (\Throwable $e) {}
        }

        // Ambil daftar bulan yang tersedia dari riil catatan presensi siswa
        $rawMonths = collect();
        if ($unitStudent) {
            try {
                $rawMonths = DB::connection($unit)->table('student_attendances')
                    ->where('student_id', $unitStudent->id)
                    ->selectRaw("DATE_FORMAT(date, '%Y-%m') as ym")
                    ->groupBy('ym')
                    ->orderBy('ym', 'desc')
                    ->pluck('ym');
            } catch (\Throwable $e) {}
        }

        $availableMonths = [];
        if ($rawMonths->isNotEmpty()) {
            foreach ($rawMonths as $ym) {
                $availableMonths[] = [
                    'value' => $ym,
                    'label' => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('F Y'),
                ];
            }
        } else {
            // Fallback daftar bulan berjalan
            for ($i = 0; $i < 5; $i++) {
                $m = now()->subMonths($i);
                $availableMonths[] = [
                    'value' => $m->format('Y-m'),
                    'label' => $m->translatedFormat('F Y'),
                ];
            }
        }

        $selectedMonth = $request->input('month');
        if (! $selectedMonth || ! preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = $rawMonths->first() ?: now()->format('Y-m');
        }

        // Log Kehadiran riil sesuai bulan terpilih
        $logs = [];
        if ($unitStudent) {
            try {
                $rawLogs = DB::connection($unit)->table('student_attendances')
                    ->leftJoin('employees', 'student_attendances.recorded_by', '=', 'employees.id')
                    ->select('student_attendances.*', 'employees.name as teacher_name')
                    ->where('student_attendances.student_id', $unitStudent->id)
                    ->whereRaw("DATE_FORMAT(student_attendances.date, '%Y-%m') = ?", [$selectedMonth])
                    ->orderBy('student_attendances.date', 'desc')
                    ->get();

                foreach ($rawLogs as $row) {
                    $statusKey = match (strtoupper((string) $row->status)) {
                        'H' => 'hadir',
                        'S' => 'sakit',
                        'I' => 'izin',
                        'A' => 'alpha',
                        default => 'hadir',
                    };
                    $statusLabel = match (strtoupper((string) $row->status)) {
                        'H' => 'Hadir',
                        'S' => 'Sakit',
                        'I' => 'Izin',
                        'A' => 'Alpa',
                        default => 'Hadir',
                    };

                    $logs[] = [
                        'date' => $row->date,
                        'date_formatted' => Carbon::parse($row->date)->translatedFormat('d F Y'),
                        'day_name' => Carbon::parse($row->date)->translatedFormat('l'),
                        'status' => $statusKey,
                        'status_label' => $statusLabel,
                        'recorded_by' => $row->teacher_name ? 'Ustadz/ah ' . $row->teacher_name : 'Wali Kelas',
                        'method' => 'Input Manual Guru',
                        'note' => $row->notes ?: 'Tercatat hadir dalam kegiatan belajar',
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Rekapitulasi Riil Keseluruhan Siswa
        $summary = [
            'total_effective_days' => 0,
            'present' => 0,
            'sick' => 0,
            'permitted' => 0,
            'alpha' => 0,
            'percentage' => 0,
        ];

        if ($unitStudent) {
            try {
                $allAtt = DB::connection($unit)->table('student_attendances')
                    ->where('student_id', $unitStudent->id)
                    ->get();

                $total = $allAtt->count();
                $present = $allAtt->where('status', 'H')->count();
                $sick = $allAtt->where('status', 'S')->count();
                $permitted = $allAtt->where('status', 'I')->count();
                $alpha = $allAtt->where('status', 'A')->count();

                $summary = [
                    'total_effective_days' => $total,
                    'present' => $present,
                    'sick' => $sick,
                    'permitted' => $permitted,
                    'alpha' => $alpha,
                    'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                ];
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return Inertia::render('Attendance/Index', [
            'summary' => $summary,
            'logs' => $logs,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
        ]);
    }
}
