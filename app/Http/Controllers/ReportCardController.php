<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportCardController extends Controller
{
    /**
     * Menampilkan dokumen rapor digital resmi ananda berdasarkan unit sekolah masing-masing.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $raporUrl = env('SANS_RAPOR_URL', 'http://sans-rapor.test');
        $unit = strtolower($student?->unit ?? 'sd');
        $nis = $student?->nis;

        $selectedSemester = $request->input('semester', 'PAS-1');
        $dbSemester = in_array(strtolower($selectedSemester), ['pat-2', 'genap', '2']) ? 'genap' : 'ganjil';

        // 1. Cari data siswa di database unit masing-masing
        $unitStudent = null;
        $classroom = null;
        $academicYear = null;

        try {
            $unitStudent = DB::connection($unit)->table('students')
                ->where('nis', $nis)
                ->orWhere('nisn', $student?->nisn)
                ->first();

            if (! $unitStudent && $student?->name) {
                $cleanName = trim(explode(',', $student->name)[0]);
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('full_name', 'like', "%{$cleanName}%")
                    ->first();
            }

            if ($unitStudent) {
                if (! empty($unitStudent->classroom_id)) {
                    $classroom = DB::connection($unit)->table('classrooms')->where('id', $unitStudent->classroom_id)->first();
                }
                $academicYear = DB::connection($unit)->table('academic_years')->where('is_active', true)->first()
                    ?: DB::connection($unit)->table('academic_years')->orderBy('id', 'desc')->first();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $academicYearId = $academicYear?->id ?? 1;
        $unitStudentId = $unitStudent?->id ?? $student?->id;
        $classroomId = $classroom?->id ?? 1;

        // 2. Ambil data rapor kontekstual per unit
        $paudReport = null;
        $mengajiReport = null;
        $subjects = [];
        $extracurriculars = [];
        $printUrl = null;

        if ($unit === 'paud') {
            // Data Rapor PAUD (3 Elemen Narasi Kurikulum Merdeka)
            try {
                $narrative = DB::connection('sans_rapor')->table('paud_narratives')
                    ->where('student_id', $unitStudentId)
                    ->where(function ($q) use ($selectedSemester, $dbSemester) {
                        $q->where('semester', $selectedSemester)
                            ->orWhere('semester', $dbSemester);
                    })
                    ->first();

                if (! $narrative) {
                    $narrative = DB::connection('sans_rapor')->table('paud_narratives')
                        ->where('student_id', $unitStudentId)
                        ->first();
                }

                $attendance = DB::connection('sans_rapor')->table('student_attendances')
                    ->where('unit', 'paud')
                    ->where('student_id', $unitStudentId)
                    ->first();

                if ($narrative) {
                    $elemNarratives = ! empty($narrative->element_narratives)
                        ? (is_string($narrative->element_narratives) ? json_decode($narrative->element_narratives, true) : (array) $narrative->element_narratives)
                        : [];

                    $paudReport = [
                        'has_data' => true,
                        'status' => $narrative->status ?? 'approved',
                        'status_label' => match ($narrative->status ?? 'approved') {
                            'approved' => 'Disahkan & Siap Cetak',
                            'submitted' => 'Menunggu Verifikasi',
                            'revisi' => 'Perbaikan Pendidik',
                            default => 'Draft Penilaian',
                        },
                        'element_religion' => $narrative->element_religion ?: ($elemNarratives['religion'] ?? ($elemNarratives['agama'] ?? null)),
                        'element_identity' => $narrative->element_identity ?: ($elemNarratives['identity'] ?? ($elemNarratives['jati_diri'] ?? null)),
                        'element_literacy_steam' => $narrative->element_literacy_steam ?: ($elemNarratives['literacy_steam'] ?? ($elemNarratives['steam'] ?? null)),
                        'growth_height' => $narrative->growth_height,
                        'growth_weight' => $narrative->growth_weight,
                        'growth_head_circ' => $narrative->growth_head_circ,
                        'health_notes' => $narrative->health_notes,
                        'teacher_reflection' => $narrative->teacher_reflection,
                        'attendance' => [
                            'sick' => $attendance?->sick ?? 0,
                            'permission' => $attendance?->permission ?? 0,
                            'unexcused' => $attendance?->unexcused ?? 0,
                        ],
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }

            // Ekstrakurikuler PAUD
            try {
                $extraAssessments = DB::connection('sans_rapor')->table('paud_extracurricular_assessments as ea')
                    ->join('paud_extracurricular_activities as act', 'ea.activity_id', '=', 'act.id')
                    ->where('ea.student_id', $unitStudentId)
                    ->select('act.name', 'ea.predicate', 'ea.description')
                    ->get();

                foreach ($extraAssessments as $ea) {
                    $extracurriculars[] = [
                        'name' => $ea->name,
                        'predicate' => $ea->predicate ?: 'Berkembang Sangat Baik',
                        'note' => $ea->description ?: 'Ananda mengikuti kegiatan dengan aktif, ceria, dan percaya diri.',
                    ];
                }
            } catch (\Throwable $e) {}

            $printUrl = "{$raporUrl}/reports/print/{$unitStudentId}?classroom_id={$classroomId}&semester={$selectedSemester}&academic_year_id={$academicYearId}";

        } else {
            // Data Rapor SD & SMP: Rapor Mengaji (Metode Bilqolam / Keislaman)
            try {
                $group = DB::connection('sans_rapor')->table('religious_student_groups')
                    ->where('unit', $unit)
                    ->where('student_id', $unitStudentId)
                    ->where(function ($q) use ($selectedSemester, $dbSemester) {
                        $q->where('semester', $selectedSemester)
                            ->orWhere('semester', $dbSemester);
                    })
                    ->first();

                if (! $group) {
                    $group = DB::connection('sans_rapor')->table('religious_student_groups')
                        ->where('unit', $unit)
                        ->where('student_id', $unitStudentId)
                        ->first();
                }

                $assessment = DB::connection('sans_rapor')->table('religious_assessments')
                    ->where('unit', $unit)
                    ->where('student_id', $unitStudentId)
                    ->where(function ($q) use ($selectedSemester, $dbSemester) {
                        $q->where('semester', $selectedSemester)
                            ->orWhere('semester', $dbSemester);
                    })
                    ->first();

                if (! $assessment) {
                    $assessment = DB::connection('sans_rapor')->table('religious_assessments')
                        ->where('unit', $unit)
                        ->where('student_id', $unitStudentId)
                        ->first();
                }

                if ($group || $assessment) {
                    $tahfizhScores = ! empty($assessment?->tahfizh_scores)
                        ? (is_string($assessment->tahfizh_scores) ? json_decode($assessment->tahfizh_scores, true) : (array) $assessment->tahfizh_scores)
                        : [];

                    $tathbiqScores = ! empty($assessment?->tathbiq_scores)
                        ? (is_string($assessment->tathbiq_scores) ? json_decode($assessment->tathbiq_scores, true) : (array) $assessment->tathbiq_scores)
                        : [];

                    $hasGpqNotes = ! empty($assessment?->notes_gpq);
                    $hasPaiNotes = ! empty($assessment?->notes_pai);

                    $mengajiReport = [
                        'has_data' => true,
                        'status' => ($hasGpqNotes && $hasPaiNotes) ? 'siap_cetak' : (($hasGpqNotes || $hasPaiNotes || ! empty($assessment?->jilid)) ? 'belum_lengkap' : 'belum_diisi'),
                        'status_label' => ($hasGpqNotes && $hasPaiNotes) ? 'Siap Cetak' : 'Bimbingan Berjalan',
                        'group_name' => $group?->group_name ?: 'Halaqah Mengaji',
                        'shift' => $group?->shift ?: 'Shift Reguler',
                        'location' => $group?->location ?: 'Ruang Mengaji',
                        'active_jilid' => $group?->active_jilid ?: ($assessment?->jilid ?: 'Jilid Bilqolam'),
                        'gpq_teacher_name' => $group?->gpq_teacher_name ?: 'Guru Pembimbing GPQ',
                        'notes_gpq' => $assessment?->notes_gpq,
                        'notes_pai' => $assessment?->notes_pai,
                        'score_tajwid' => $assessment?->score_tajwid,
                        'score_fashahah' => $assessment?->score_fashahah,
                        'score_lagu' => $assessment?->score_lagu,
                        'tahfizh_scores' => $tahfizhScores,
                        'tathbiq_scores' => $tathbiqScores,
                    ];
                }
            } catch (\Throwable $e) {
                report($e);
            }

            $printUrl = "{$raporUrl}/mengaji/reports/print/{$unitStudentId}?unit={$unit}&academic_year_id={$academicYearId}&semester={$dbSemester}";
        }

        // Summary Dokumen Rapor
        $reportSummary = [
            'academic_year' => $academicYear?->name ?? '2026/2027',
            'semester' => $dbSemester === 'genap' ? 'Semester 2 (Genap)' : 'Semester 1 (Ganjil)',
            'curriculum' => $unit === 'paud' ? 'Kurikulum Merdeka PAUD' : 'Kurikulum Berbasis Karakter & Keislaman',
            'headmaster_name' => match ($unit) {
                'paud' => 'Dra. Hj. Mike Supraptiwi, S.Psi, M.Pd.',
                'smp' => 'Kepala SMP Anak Saleh',
                default => 'Andreas Setiyono, S.Pd.Gr., M.Kom.',
            },
            'homeroom_teacher' => $classroom?->name ?? 'Wali Kelas',
            'homeroom_note' => $paudReport['teacher_reflection'] ?? ($mengajiReport['notes_pai'] ?? 'Alhamdulillah, ananda menunjukkan perkembangan karakter, adab islami, dan capaian belajar yang sangat membanggakan.'),
            'verification_code' => 'SANS-' . strtoupper($unit) . '-' . strtoupper(substr(md5($nis . $selectedSemester), 0, 8)),
            'validated_at' => now()->translatedFormat('d F Y'),
            'print_url' => $printUrl,
        ];

        $availableSemesters = [
            ['value' => 'PAS-1', 'label' => 'Semester 1 (Ganjil) - Aktif'],
            ['value' => 'PAT-2', 'label' => 'Semester 2 (Genap)'],
        ];

        return Inertia::render('Reports/Index', [
            'unit' => $unit,
            'paudReport' => $paudReport,
            'mengajiReport' => $mengajiReport,
            'subjects' => $subjects,
            'extracurriculars' => $extracurriculars,
            'reportSummary' => $reportSummary,
            'selectedSemester' => $selectedSemester,
            'availableSemesters' => $availableSemesters,
        ]);
    }

    /**
     * Mengunduh / membuka dokumen resmi PDF rapor ananda.
     */
    public function download(Request $request)
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $raporUrl = env('SANS_RAPOR_URL', 'http://sans-rapor.test');
        $unit = strtolower($student?->unit ?? 'sd');
        $nis = $student?->nis;

        $selectedSemester = $request->input('semester', 'PAS-1');
        $dbSemester = in_array(strtolower($selectedSemester), ['pat-2', 'genap', '2']) ? 'genap' : 'ganjil';

        $unitStudent = null;
        try {
            $unitStudent = DB::connection($unit)->table('students')->where('nis', $nis)->first();
        } catch (\Throwable $e) {}

        $unitStudentId = $unitStudent?->id ?? $student?->id;
        $classroomId = $unitStudent?->classroom_id ?? 1;

        if ($unit === 'paud') {
            $downloadUrl = "{$raporUrl}/reports/print/{$unitStudentId}?classroom_id={$classroomId}&semester={$selectedSemester}&download=1";
        } else {
            $downloadUrl = "{$raporUrl}/mengaji/reports/print/{$unitStudentId}?unit={$unit}&semester={$dbSemester}&download=1";
        }

        return redirect($downloadUrl);
    }
}
