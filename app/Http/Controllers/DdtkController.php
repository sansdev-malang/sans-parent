<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DdtkController extends Controller
{
    /**
     * Menampilkan rekam tumbuh kembang (DDTK / SDIDTK) ananda dari database SIM PAUD.
     * Menu ini khusus diperuntukkan bagi jenjang PAUD.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();
        $unit = strtolower($student?->unit ?? 'sd');
        $isPaud = ($unit === 'paud');

        // Jika jenjang SD atau SMP, tampilkan informasi bahwa DDTK khusus PAUD
        if (! $isPaud) {
            return mobile_inertia('Growth/Ddtk', [
                'isPaud' => false,
                'latest' => [
                    'check_date' => '-',
                    'height' => 0,
                    'weight' => 0,
                    'head_circumference' => null,
                    'arm_circumference' => null,
                    'head_status' => '-',
                    'arm_status' => '-',
                    'bmi' => 0,
                    'nutritional_status' => '-',
                    'stunting_status' => '-',
                    'who_percentile' => '-',
                    'vision' => '-',
                    'dental' => '-',
                    'ears' => '-',
                    'kpsp' => '-',
                    'doctor_note' => '-',
                    'recorder_name' => '-',
                    'recorder_role' => '-',
                    'medical_source' => '-',
                ],
                'history' => [],
            ]);
        }

        // 1. Cari data siswa dan kelas di database SIM PAUD
        $unitStudent = null;
        $classroom = null;
        $homeroomTeacher = null;

        try {
            $unitStudent = DB::connection('paud')->table('students')
                ->where(function ($q) use ($student) {
                    $q->where('nis', $student?->nis);
                    if (! empty($student?->nisn)) {
                        $q->orWhere('nisn', $student->nisn);
                    }
                })
                ->first();

            if (! $unitStudent && $student?->name) {
                $cleanName = trim(explode(',', $student->name)[0]);
                $unitStudent = DB::connection('paud')->table('students')
                    ->where('full_name', 'like', "%{$cleanName}%")
                    ->first();
            }

            if ($unitStudent && ! empty($unitStudent->classroom_id)) {
                $classroom = DB::connection('paud')->table('classrooms')
                    ->where('id', $unitStudent->classroom_id)
                    ->first();

                $assignEmp = DB::connection('paud')->table('homeroom_assignments')
                    ->join('employees', 'homeroom_assignments.employee_id', '=', 'employees.id')
                    ->where('homeroom_assignments.classroom_id', $unitStudent->classroom_id)
                    ->orderByRaw("CASE WHEN homeroom_assignments.role = 'wali_kelas' THEN 0 ELSE 1 END")
                    ->orderByDesc('homeroom_assignments.is_active')
                    ->select('employees.front_title', 'employees.name', 'employees.back_title')
                    ->first();

                if ($assignEmp) {
                    $homeroomTeacher = $assignEmp;
                } elseif ($classroom && ! empty($classroom->homeroom_teacher_id)) {
                    $homeroomTeacher = DB::connection('paud')->table('employees')
                        ->where('id', $classroom->homeroom_teacher_id)
                        ->select('front_title', 'name', 'back_title')
                        ->first();
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $unitStudentId = $unitStudent?->id ?? $student?->id;

        // 2. Query data DDTK dari tabel student_ddtk_records di sans-paud
        $rawRecords = collect();
        $recorderUser = null;

        try {
            $rawRecords = DB::connection('paud')->table('student_ddtk_records')
                ->where('student_id', $unitStudentId)
                ->orderBy('date', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            if ($rawRecords->isNotEmpty() && ! empty($rawRecords->first()->recorded_by)) {
                $recorderUser = DB::connection('paud')->table('users')
                    ->leftJoin('employees', 'users.employee_id', '=', 'employees.id')
                    ->where('users.id', $rawRecords->first()->recorded_by)
                    ->select('users.name as user_name', 'employees.front_title', 'employees.name as emp_name', 'employees.back_title')
                    ->first();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // Tentukan nama pendidik/wali kelas pencatat
        $className = $classroom?->name ?? 'PAUD';
        $formattedHomeroom = $homeroomTeacher?->name
            ? trim((! empty($homeroomTeacher->front_title) ? trim($homeroomTeacher->front_title) . ' ' : '') . trim($homeroomTeacher->name) . (! empty($homeroomTeacher->back_title) ? ', ' . trim($homeroomTeacher->back_title) : ''))
            : null;
        $formattedRecorder = ! empty($recorderUser?->emp_name)
            ? trim((! empty($recorderUser->front_title) ? trim($recorderUser->front_title) . ' ' : '') . trim($recorderUser->emp_name) . (! empty($recorderUser->back_title) ? ', ' . trim($recorderUser->back_title) : ''))
            : ($recorderUser?->user_name ?? null);
        $recorderName = $formattedHomeroom ?: ($formattedRecorder ?: 'Wali Kelas ' . $className);
        $recorderRole = 'Wali Kelas ' . $className . ' & Tim Pendamping SDIDTK';

        // 3. Format data terkini dan riwayat penimbangan (100% data riil siswa bersangkutan)
        if ($rawRecords->isNotEmpty()) {
            $latestRow = $rawRecords->first();

            $height = (float) ($latestRow->height ?? 0);
            $weight = (float) ($latestRow->weight ?? 0);
            $head = $latestRow->head_circumference ? (float) $latestRow->head_circumference : null;
            $arm = $latestRow->arm_circumference ? (float) $latestRow->arm_circumference : null;

            $bmi = ($height > 0 && $weight > 0)
                ? round($weight / pow($height / 100, 2), 1)
                : 0;

            $nutritionalStatus = $bmi > 0 ? match (true) {
                $bmi < 13.5 => 'Gizi Kurang',
                $bmi <= 17.5 => 'Gizi Baik / Normal',
                $bmi <= 19.0 => 'Berisiko Gizi Lebih',
                default => 'Gizi Lebih',
            } : '-';

            $whoPercentile = $bmi > 0 ? match (true) {
                $bmi >= 15.0 && $bmi <= 16.8 => 'Rentang Ideal (P50)',
                $bmi < 15.0 => 'Rentang Normal (P25 - P50)',
                default => 'Rentang Normal (P50 - P75)',
            } : '-';

            $headStatus = $head !== null
                ? (($head >= 47.0 && $head <= 53.0) ? 'Normal (Baku WHO)' : ($head > 53.0 ? 'Di Atas Rata-rata' : 'Perlu Pantauan'))
                : 'Belum diukur';

            $armStatus = $arm !== null
                ? ($arm >= 12.5 ? 'Gizi Baik (Bebas KEP)' : 'Perlu Asupan Tambahan')
                : 'Belum diukur';

            $kpspResult = ! empty($latestRow->kpsp_result)
                ? $latestRow->kpsp_result
                : 'Sesuai catatan pemeriksaan SDIDTK';

            $latest = [
                'check_date' => $latestRow->date ? Carbon::parse($latestRow->date)->translatedFormat('d F Y') : '-',
                'height' => $height,
                'weight' => $weight,
                'head_circumference' => $head,
                'arm_circumference' => $arm,
                'head_status' => $headStatus,
                'arm_status' => $armStatus,
                'bmi' => $bmi,
                'nutritional_status' => $nutritionalStatus,
                'stunting_status' => $height > 0 ? 'Tercatat pada pemeriksaan SDIDTK' : '-',
                'who_percentile' => $whoPercentile,
                'vision' => ($latestRow->visus_right || $latestRow->visus_left)
                    ? trim(($latestRow->visus_right ? 'Kanan: ' . $latestRow->visus_right : '') . ($latestRow->visus_right && $latestRow->visus_left ? ', ' : '') . ($latestRow->visus_left ? 'Kiri: ' . $latestRow->visus_left : ''))
                    : 'Belum ada data visus',
                'dental' => $latestRow->dental_health ?: 'Belum ada catatan gigi',
                'ears' => 'Tercatat saat skrining',
                'kpsp' => $kpspResult,
                'doctor_note' => $latestRow->notes ?: '',
                'recorder_name' => $recorderName,
                'recorder_role' => $recorderRole,
                'medical_source' => 'Unit PAUD / Tim Pendamping SDIDTK',
            ];

            $history = $rawRecords->map(function ($row) {
                $h = (float) ($row->height ?? 0);
                $w = (float) ($row->weight ?? 0);
                $head = $row->head_circumference ? (float) $row->head_circumference : null;
                $arm = $row->arm_circumference ? (float) $row->arm_circumference : null;
                $b = ($h > 0 && $w > 0) ? round($w / pow($h / 100, 2), 1) : 0;

                $statusText = $b > 0 ? match (true) {
                    $b < 13.5 => 'Gizi Kurang',
                    $b <= 17.5 => 'Gizi Baik',
                    $b <= 19.0 => 'Risiko Lebih',
                    default => 'Gizi Lebih',
                } : '-';

                $periodName = $row->date
                    ? Carbon::parse($row->date)->translatedFormat('d F Y')
                    : ($row->period ?: '-');

                return [
                    'period' => $periodName,
                    'height' => $h,
                    'weight' => $w,
                    'head_circumference' => $head,
                    'arm_circumference' => $arm,
                    'bmi' => $b,
                    'status' => $statusText,
                ];
            })->toArray();

            $hasData = true;
        } else {
            $hasData = false;
            $latest = null;
            $history = [];
        }

        return mobile_inertia('Growth/Ddtk', [
            'isPaud' => true,
            'hasData' => $hasData,
            'latest' => $latest,
            'history' => $history,
        ]);
    }
}
