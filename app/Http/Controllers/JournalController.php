<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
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
            return mobile_inertia('Academics/Journal', [
                'isPaud' => false,
                'unitName' => $student?->unit_label ?: strtoupper($unit),
                'classroomName' => $student?->classroom,
                'journals' => [],
                'summary' => [
                    'total_entries_month' => 0,
                    'weekly_feedbacks_count' => 0,
                    'active_classroom' => $student?->classroom ?: '-',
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
        $enrolledClassrooms = [];
        $selectedClassroomId = $request->input('classroom_id');
        $homeroomTeacherName = null;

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
                $classMap = array_filter([
                    'formal' => $paudStudent->classroom_id,
                    'daycare' => $paudStudent->daycare_classroom_id,
                    'tpq' => $paudStudent->tpq_classroom_id,
                ]);

                if (!empty($classMap)) {
                    $rawClasses = DB::connection('paud')->table('classrooms')
                        ->whereIn('id', array_values($classMap))
                        ->get()
                        ->keyBy('id');

                    foreach ($classMap as $type => $cid) {
                        $c = $rawClasses->get($cid);
                        if ($c) {
                            $typeLabel = match ($type) {
                                'formal' => 'Reguler',
                                'daycare' => 'Daycare',
                                'tpq' => 'Tahfidz / TPQ',
                                default => 'Kelas',
                            };

                            $teacherFormatted = null;
                            $empId = $c->homeroom_teacher_id;
                            if (! $empId) {
                                $assign = DB::connection('paud')->table('homeroom_assignments')
                                    ->where('classroom_id', $c->id)
                                    ->orderByRaw("CASE WHEN role = 'wali_kelas' THEN 0 ELSE 1 END")
                                    ->first();
                                $empId = $assign?->employee_id;
                            }
                            if ($empId) {
                                $t = DB::connection('paud')->table('employees')->where('id', $empId)->first();
                                if ($t) {
                                    $prefix = $t->front_title ? trim($t->front_title) . ' ' : '';
                                    $suffix = $t->back_title ? ', ' . trim($t->back_title) : '';
                                    $teacherFormatted = trim($prefix . trim($t->name) . $suffix);
                                }
                            }

                            $enrolledClassrooms[] = [
                                'id' => (int) $c->id,
                                'name' => $c->name,
                                'full_name' => $c->name . ' (' . $typeLabel . ')',
                                'type' => $type,
                                'type_label' => $typeLabel,
                                'teacher_name' => $teacherFormatted,
                            ];
                        }
                    }
                }

                // Tentukan classroomId aktif
                if (!$selectedClassroomId || !collect($enrolledClassrooms)->contains('id', (int) $selectedClassroomId)) {
                    $selectedClassroomId = !empty($enrolledClassrooms) ? $enrolledClassrooms[0]['id'] : null;
                }

                $classroomId = $selectedClassroomId;
                $activeClassObj = collect($enrolledClassrooms)->firstWhere('id', (int) $classroomId);
                if ($activeClassObj) {
                    $classroomName = $activeClassObj['full_name'];
                    $homeroomTeacherName = $activeClassObj['teacher_name'];
                }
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
                        ? trim(($row->front_title ? trim($row->front_title) . ' ' : '') . trim($row->teacher_name) . ($row->back_title ? ', ' . trim($row->back_title) : ''))
                        : ($homeroomTeacherName ?: 'Wali Kelas / Guru Sentra');

                    $teacherRole = $row->classroom_name
                        ? 'Wali Kelas ' . $row->classroom_name
                        : ($row->teacher_position ?: 'Guru Sentra PAUD');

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
                        'habituation' => [],
                        'note' => $note,
                        'photo_url' => $photoUrl,
                    ];
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // 4. Narasi & Umpan Balik Mingguan Khusus PAUD (2-Arah Guru <-> Wali Murid)
        $weeklyFeedbacks = [];
        if ($paudStudent) {
            try {
                $wfQuery = DB::connection('paud')->table('student_weekly_feedbacks')
                    ->leftJoin('employees', 'student_weekly_feedbacks.teacher_id', '=', 'employees.id')
                    ->leftJoin('classrooms', 'student_weekly_feedbacks.classroom_id', '=', 'classrooms.id')
                    ->select(
                        'student_weekly_feedbacks.*',
                        'employees.name as teacher_name',
                        'employees.front_title',
                        'employees.back_title',
                        'classrooms.name as classroom_name'
                    )
                    ->where('student_weekly_feedbacks.student_id', $paudStudent->id);

                if ($classroomId) {
                    $wfQuery->where('student_weekly_feedbacks.classroom_id', $classroomId);
                }
                if ($selectedAcademicYearId) {
                    $wfQuery->where('student_weekly_feedbacks.academic_year_id', $selectedAcademicYearId);
                }

                $rawFeedbacks = $wfQuery
                    ->orderByDesc('student_weekly_feedbacks.week_start_date')
                    ->orderByDesc('student_weekly_feedbacks.id')
                    ->get();

                $weeklyFeedbacks = $rawFeedbacks->map(function ($row) {
                    $teacherFullName = $row->teacher_name
                        ? trim(($row->front_title ? trim($row->front_title) . ' ' : '') . trim($row->teacher_name) . ($row->back_title ? ', ' . trim($row->back_title) : ''))
                        : 'Wali Kelas PAUD';

                    $ws = Carbon::parse($row->week_start_date);
                    $we = Carbon::parse($row->week_end_date);

                    return [
                        'id' => $row->id,
                        'classroom_name' => $row->classroom_name ?: 'Kelas PAUD',
                        'week_label' => $row->week_label ?: ('Pekan ' . $ws->translatedFormat('d M') . ' - ' . $we->translatedFormat('d M Y')),
                        'week_range' => $ws->translatedFormat('d M') . ' - ' . $we->translatedFormat('d M Y'),
                        'teacher' => $teacherFullName,
                        'highlights' => $row->highlights,
                        'teacher_narrative' => $row->teacher_narrative,
                        'home_suggestion' => $row->home_suggestion,
                        'parent_feedback' => $row->parent_feedback,
                        'parent_mood' => $row->parent_mood,
                        'parent_name' => $row->parent_name,
                        'parent_responded_at' => $row->parent_responded_at ? Carbon::parse($row->parent_responded_at)->translatedFormat('d M Y, H:i') . ' WIB' : null,
                        'teacher_reply' => $row->teacher_reply,
                        'teacher_replied_at' => $row->teacher_replied_at ? Carbon::parse($row->teacher_replied_at)->translatedFormat('d M Y, H:i') . ' WIB' : null,
                    ];
                })->values()->all();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $pendingFeedbackCount = collect($weeklyFeedbacks)->filter(fn ($wf) => empty($wf['parent_feedback']))->count();

        $summary = [
            'total_entries_month' => count($journals),
            'weekly_feedbacks_count' => count($weeklyFeedbacks),
            'active_classroom' => $classroomName ?: ($student?->classroom ?: '-'),
            'prayer_habituation' => count($weeklyFeedbacks) > 0 ? count($weeklyFeedbacks) . ' Pekan' : 'Belum Ada Catatan',
            'tahfidz_progress' => $homeroomTeacherName ?: 'Wali Kelas PAUD',
        ];

        return mobile_inertia('Academics/Journal', [
            'isPaud' => true,
            'unitName' => 'PAUD / TK',
            'classroomName' => $classroomName,
            'enrolledClassrooms' => $enrolledClassrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'homeroomTeacherName' => $homeroomTeacherName,
            'journals' => $journals,
            'weeklyFeedbacks' => $weeklyFeedbacks,
            'pendingFeedbackCount' => $pendingFeedbackCount,
            'summary' => $summary,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'academicYears' => $academicYears,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
        ]);
    }

    /**
     * Menyimpan tanggapan / umpan balik mingguan dari wali murid ke database PAUD.
     */
    public function storeFeedback(Request $request): RedirectResponse
    {
        $user = $request->user();
        $student = $user?->currentStudent();
        $unit = strtolower((string) ($student?->unit ?? ''));

        if ($unit !== 'paud' || ! $student) {
            return back()->with('error', 'Fitur feedback mingguan hanya tersedia untuk unit PAUD.');
        }

        if ($student->isAlumni()) {
            return back()->with('error', 'Siswa sudah berstatus Alumni/Lulus, catatan jurnal ditampilkan dalam mode arsip.');
        }

        $validated = $request->validate([
            'feedback_id' => 'required|integer',
            'parent_feedback' => 'required|string|max:1500',
            'parent_mood' => 'nullable|string|in:senang,bangga,terbantu,perlu_diskusi',
        ], [
            'parent_feedback.required' => 'Tuliskan tanggapan atau catatan Anda terlebih dahulu.',
        ]);

        try {
            $paudStudent = null;
            if (! empty($student->nis)) {
                $paudStudent = DB::connection('paud')->table('students')->where('nis', $student->nis)->first();
            }
            if (! $paudStudent && ! empty($student->name)) {
                $paudStudent = DB::connection('paud')->table('students')
                    ->where('full_name', 'like', '%' . $student->name . '%')
                    ->first();
            }

            if (! $paudStudent) {
                return back()->with('error', 'Data siswa PAUD tidak ditemukan.');
            }

            $existing = DB::connection('paud')->table('student_weekly_feedbacks')
                ->where('id', $validated['feedback_id'])
                ->where('student_id', $paudStudent->id)
                ->first();

            if (! $existing) {
                return back()->with('error', 'Catatan mingguan tidak ditemukan atau bukan milik ananda.');
            }

            DB::connection('paud')->table('student_weekly_feedbacks')
                ->where('id', $existing->id)
                ->update([
                    'parent_feedback' => trim($validated['parent_feedback']),
                    'parent_mood' => $validated['parent_mood'] ?? 'senang',
                    'parent_name' => $user->name,
                    'parent_responded_at' => now(),
                    'updated_at' => now(),
                ]);

            return back()->with('success', 'Terima kasih, feedback Anda berhasil dikirim ke Wali Kelas PAUD.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Gagal menyimpan feedback: ' . $e->getMessage());
        }
    }
}
