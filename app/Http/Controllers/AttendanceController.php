<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    /**
     * Menampilkan rekap presensi dan log kehadiran ananda.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $selectedMonth = $request->input('month', now()->format('Y-m'));
        $monthDate = Carbon::createFromFormat('Y-m', $selectedMonth);

        // Rekapitulasi semester aktif
        $summary = [
            'total_effective_days' => 64,
            'present' => 62,
            'sick' => 1,
            'permitted' => 1,
            'alpha' => 0,
            'percentage' => 96.8,
            'avg_arrival' => match ($student?->unit) {
                'paud' => '07:18 WIB',
                'smp' => '06:34 WIB',
                default => '06:46 WIB',
            },
            'gate_limit' => match ($student?->unit) {
                'paud' => '07:30 WIB',
                'smp' => '06:50 WIB',
                default => '07:00 WIB',
            },
        ];

        // Dummy data log kehadiran bulan berjalan (Oktober 2026)
        $logs = [];
        $daysInMonth = $monthDate->daysInMonth;
        $currentDay = $monthDate->isCurrentMonth() ? min(now()->day, $daysInMonth) : $daysInMonth;

        for ($day = $currentDay; $day >= 1; $day--) {
            $date = $monthDate->copy()->day($day);

            // Lewati hari Sabtu dan Minggu (libur)
            if ($date->isWeekend()) {
                continue;
            }

            // Simulasi status
            $status = 'hadir';
            $timeIn = '06:45 WIB';
            $timeOut = '14:30 WIB';
            $note = 'Tepat waktu via Pemindai Gerbang Utama';

            if ($day === 14) {
                $status = 'izin';
                $timeIn = '-';
                $timeOut = '-';
                $note = 'Izin keluarga (Surat izin terlampir via WA)';
            } elseif ($day === 8) {
                $status = 'sakit';
                $timeIn = '-';
                $timeOut = '-';
                $note = 'Demam dan istirahat dokter (2 hari)';
            }

            $logs[] = [
                'date' => $date->format('Y-m-d'),
                'date_formatted' => $date->translatedFormat('d F Y'),
                'day_name' => $date->translatedFormat('l'),
                'status' => $status,
                'time_in' => $timeIn,
                'time_out' => $timeOut,
                'method' => 'Fingerprint / RFID',
                'note' => $note,
            ];
        }

        $availableMonths = [
            ['value' => '2026-10', 'label' => 'Oktober 2026'],
            ['value' => '2026-09', 'label' => 'September 2026'],
            ['value' => '2026-08', 'label' => 'Agustus 2026'],
            ['value' => '2026-07', 'label' => 'Juli 2026'],
        ];

        return Inertia::render('Attendance/Index', [
            'summary' => $summary,
            'logs' => $logs,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
        ]);
    }
}

