<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    /**
     * Menampilkan riwayat jurnal belajar kelas harian ananda.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();
        $unit = strtolower((string) ($student?->unit ?? ''));
        $isPaud = ($unit === 'paud');

        // Jika murid BUKAN dari unit PAUD (misal SD / SMP)
        if (! $isPaud) {
            return Inertia::render('Academics/Journal', [
                'isPaud' => false,
                'unitName' => $student?->unit_label ?: strtoupper($unit),
                'classroomName' => $student?->classroom,
                'journals' => [],
                'summary' => [
                    'total_entries_month' => 0,
                    'prayer_habituation' => '-',
                    'tahfidz_progress' => '-',
                ],
                'academicYears' => [],
                'selectedAcademicYearId' => '',
                'availableMonths' => [],
                'selectedMonth' => 'all',
            ]);
        }

        // =========================================================
        // INTEGRASI DATA RIIL DARI UNIT PAUD (sans-paud)
        // =========================================================
        $paudStudent = null;
        $classroomId = null;
        $classroomName = null;

        try {
            $nis = $student?->nis;
            if ($nis) {
                $paudStudent = DB::connection('paud')->table('students')->where('nis', $nis)->first();
            }

            if (! $paudStudent && $student?->name) {
                $paudStudent = DB::connection('paud')->table('students')
                    ->where('full_name', 'like', '%' . $student->name . '%')
                    ->first();
            }

            if ($paudStudent) {
                $classroomId = $paudStudent->classroom_id
                    ?: $paudStudent->daycare_classroom_id
                    ?: $paudStudent->tpq_classroom_id;
            }

            if ($classroomId) {
                $classroom = DB::connection('paud')->table('classrooms')->where('id', $classroomId)->first();
                $classroomName = $classroom?->name;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // Tahun Ajaran dari koneksi PAUD
        $academicYears = [];
        $selectedAcademicYearId = $request->input('academic_year_id');
        try {
            $rawYears = DB::connection('paud')->table('academic_years')
                ->orderBy('start_date', 'desc')
                ->get();

            $activeYear = $rawYears->firstWhere('is_active', 1) ?? $rawYears->first();
            if (! $selectedAcademicYearId && $activeYear) {
                $selectedAcademicYearId = $activeYear->id;
            }

            $academicYears = $rawYears->map(fn($y) => [
                'id' => $y->id,
                'name' => $y->name,
                'is_active' => (bool) $y->is_active,
            ])->all();
        } catch (\Throwable $e) {
            report($e);
        }

        // Daftar Bulan yang tersedia dari jurnal kelas tersebut
        $availableMonths = [];
        $selectedMonth = (string) $request->input('month', 'all');
        try {
            $monthQuery = DB::connection('paud')->table('classroom_journals');
            if ($classroomId) {
                $monthQuery->where('classroom_id', $classroomId);
            }
            if ($selectedAcademicYearId) {
                $monthQuery->where('academic_year_id', $selectedAcademicYearId);
            }

            $rawMonths = $monthQuery->selectRaw("DISTINCT DATE_FORMAT(date, '%Y-%m') as ym")
                ->orderBy('ym', 'desc')
                ->pluck('ym');

            $availableMonths = collect([['value' => 'all', 'label' => 'Semua Periode']])
                ->concat($rawMonths->map(function ($ym) {
                    return [
                        'value' => $ym,
                        'label' => Carbon::parse($ym . '-01')->translatedFormat('F Y'),
                    ];
                }))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            report($e);
        }

        // Query Jurnal Riil
        $journals = [];
        $paudBaseUrl = rtrim(config('services.paud.url', env('PAUD_URL', 'http://sans-paud.test')), '/');

        try {
            if ($classroomId) {
                $journalsQuery = DB::connection('paud')->table('classroom_journals')
                    ->leftJoin('employees', 'classroom_journals.teacher_id', '=', 'employees.id')
                    ->leftJoin('classrooms', 'classroom_journals.classroom_id', '=', 'classrooms.id')
                    ->select(
                        'classroom_journals.*',
                        'employees.name as teacher_name',
                        'employees.front_title',
                        'employees.back_title',
                        'employees.position as teacher_position',
                        'classrooms.name as classroom_name'
                    )
                    ->where('classroom_journals.classroom_id', $classroomId);

                if ($selectedAcademicYearId) {
                    $journalsQuery->where('classroom_journals.academic_year_id', $selectedAcademicYearId);
                }

                if ($selectedMonth && $selectedMonth !== 'all') {
                    $journalsQuery->whereRaw("DATE_FORMAT(classroom_journals.date, '%Y-%m') = ?", [$selectedMonth]);
                }

                $rawRows = $journalsQuery
                    ->orderBy('classroom_journals.date', 'desc')
                    ->orderBy('classroom_journals.id', 'desc')
                    ->get();

                foreach ($rawRows as $row) {
                    // Waktu KBM
                    $timeFormatted = null;
                    if ($row->start_time && $row->end_time) {
                        $st = substr((string) $row->start_time, 0, 5);
                        $et = substr((string) $row->end_time, 0, 5);
                        $timeFormatted = "{$st} - {$et} WIB";
                    } elseif ($row->start_time) {
                        $st = substr((string) $row->start_time, 0, 5);
                        $timeFormatted = "Mulai {$st} WIB";
                    }

                    // Tema & Uraian
                    $theme = trim((string) ($row->topic ?: 'Aktivitas Sentra & Pembelajaran Harian'));
                    $rawCondition = trim((string) $row->class_condition);

                    // Pisahkan kegiatan dan catatan jika ada
                    $activities = [];
                    $note = null;
                    $lines = preg_split('/[\r\n]+/', $rawCondition);
                    $inNoteSection = false;
                    $noteLines = [];

                    foreach ($lines as $line) {
                        $tLine = trim($line);
                        if (empty($tLine)) continue;

                        if (stripos($tLine, 'Note:') === 0 || stripos($tLine, 'Catatan:') === 0) {
                            $inNoteSection = true;
                            $trimmedNote = trim(substr($tLine, strpos($tLine, ':') + 1));
                            if (! empty($trimmedNote)) {
                                $noteLines[] = $trimmedNote;
                            }
                            continue;
                        }

                        if ($inNoteSection) {
                            $noteLines[] = ltrim($tLine, '-*• \t');
                        } else {
                            if (stripos($tLine, 'Topik hari ini:') === 0 && empty($row->topic)) {
                                $theme = trim(substr($tLine, strlen('Topik hari ini:')));
                                continue;
                            }
                            if (strcasecmp($tLine, 'Kegiatan:') === 0) {
                                continue;
                            }
                            $activities[] = ltrim($tLine, '-*• \t');
                        }
                    }

                    if (! empty($noteLines)) {
                        $note = implode('; ', $noteLines);
                    }

                    // Foto Dokumentasi KBM
                    $photoUrl = null;
                    if ($row->attachment_photo) {
                        $photoUrl = str_starts_with($row->attachment_photo, 'http')
                            ? $row->attachment_photo
                            : $paudBaseUrl . '/storage/' . $row->attachment_photo;
                    }

                    // Nama & Peran Guru
                    $teacherFullName = $row->teacher_name
                        ? trim(($row->front_title ? $row->front_title . ' ' : 'Ustadzah ') . $row->teacher_name . ($row->back_title ? ', ' . $row->back_title : ''))
                        : 'Wali Kelas / Guru Sentra';

                    $teacherRole = $row->classroom_name
                        ? 'Wali Kelas ' . $row->classroom_name
                        : ($row->teacher_position ?: 'Guru Sentra PAUD');

                    // Pembiasaan Ibadah Harian
                    $habituation = [
                        'Senam & Jurnal Pagi',
                        'Murojaah Surat Pendek',
                        'Sholat Dhuha Terbimbing',
                        'Makan Sehat & Mandiri',
                    ];

                    $dateCarbon = Carbon::parse($row->date);

                    $journals[] = [
                        'id' => $row->id,
                        'date' => $dateCarbon->translatedFormat('l, d F Y'),
                        'date_short' => $dateCarbon->translatedFormat('d M'),
                        'time' => $timeFormatted,
                        'theme' => $theme,
                        'teacher' => $teacherFullName,
                        'teacher_role' => $teacherRole,
                        'activities' => ! empty($activities) ? $activities : [$rawCondition],
                        'raw_condition' => $rawCondition,
                        'habituation' => $habituation,
                        'note' => $note,
                        'photo_url' => $photoUrl,
                    ];
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $summary = [
            'total_entries_month' => count($journals),
            'prayer_habituation' => '100% Terlaksana',
            'tahfidz_progress' => 'Juz 30 (Murojaah Rutin Pagi)',
        ];

        return Inertia::render('Academics/Journal', [
            'isPaud' => true,
            'unitName' => 'PAUD / TK',
            'classroomName' => $classroomName,
            'journals' => $journals,
            'summary' => $summary,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'academicYears' => $academicYears,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
        ]);
    }
}
