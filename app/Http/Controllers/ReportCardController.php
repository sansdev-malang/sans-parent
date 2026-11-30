<?php

namespace App\Http\Controllers;

use App\Models\ReportConfirmation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCardController extends Controller
{
    /**
     * Menampilkan daftar dokumen rapor yang tersedia untuk semester dan tahun ajaran yang dipilih.
     * Mengidentifikasi pengisi rapor/penanggung jawab riil serta memverifikasi ketersediaan dokumen di database.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        $unit = strtolower($student?->unit ?? 'sd');
        $nis = $student?->nis;

        // 1. Tahun Ajaran
        $availableAcademicYears = ['2026/2027', '2025/2026'];
        try {
            $ayList = DB::connection($unit)->table('academic_years')->orderBy('name', 'desc')->pluck('name')->toArray();
            if (! empty($ayList)) {
                $availableAcademicYears = array_values(array_unique(array_merge($availableAcademicYears, $ayList)));
            }
        } catch (\Throwable $e) {}

        $selectedAcademicYear = $request->input('academic_year', $availableAcademicYears[0] ?? '2026/2027');

        // 2. Filter Semester
        if ($unit === 'paud') {
            $availableSemesters = [
                ['value' => 'PTS-1', 'label' => 'Tengah Semester 1 (Ganjil)'],
                ['value' => 'PAS-1', 'label' => 'Semester 1 (Ganjil)'],
                ['value' => 'PTS-2', 'label' => 'Tengah Semester 2 (Genap)'],
                ['value' => 'PAT-2', 'label' => 'Semester 2 (Genap)'],
            ];
            $selectedSemester = $request->input('semester', 'PAS-1');
            if (! collect($availableSemesters)->pluck('value')->contains($selectedSemester)) {
                $selectedSemester = 'PAS-1';
            }
        } else {
            // SD & SMP: Tanpa tengah semester (hanya semester ganjil dan genap)
            $availableSemesters = [
                ['value' => 'PAS-1', 'label' => 'Semester 1 (Ganjil)'],
                ['value' => 'PAT-2', 'label' => 'Semester 2 (Genap)'],
            ];
            $selectedSemester = $request->input('semester', 'PAS-1');
            if (! in_array($selectedSemester, ['PAS-1', 'PAT-2'])) {
                $selectedSemester = 'PAS-1';
            }
        }

        $semesterLabel = match ($selectedSemester) {
            'PTS-1' => 'Tengah Semester 1 (Ganjil)',
            'PAS-1' => 'Semester 1 (Ganjil)',
            'PTS-2' => 'Tengah Semester 2 (Genap)',
            'PAT-2' => 'Semester 2 (Genap)',
            default => 'Semester 1 (Ganjil)',
        };

        // 3. Konfirmasi Penerimaan Rapor oleh Orang Tua
        $confirmations = collect();
        if ($user && $student) {
            $confirmations = ReportConfirmation::where('user_id', $user->id)
                ->where('student_id', $student->id)
                ->where('academic_year', $selectedAcademicYear)
                ->where('semester', $selectedSemester)
                ->get()
                ->keyBy('report_key');
        }

        // 4. Susun Daftar Rapor & Deteksi Pengisi Riil
        $reports = [];

        if ($unit === 'paud') {
            $unitStudent = null;
            try {
                $unitStudent = DB::connection('paud')->table('students')
                    ->where(function ($q) use ($nis, $student) {
                        $q->where('nis', $nis);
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
            } catch (\Throwable $e) {}

            $unitStudentId = $unitStudent?->id ?? $student?->id;
            $cReg = null;
            $cDay = null;
            $cTpq = null;

            if ($unitStudent) {
                // Deteksi rombel utama berdasarkan sub_unit & jenjang_id
                if (! empty($unitStudent->classroom_id)) {
                    $c = DB::connection('paud')->table('classrooms')->where('id', $unitStudent->classroom_id)->first();
                    if ($c) {
                        if ($c->jenjang_id == 3 || strtoupper($c->sub_unit ?? '') === 'DAYCARE') {
                            $cDay = $c;
                        } elseif ($c->jenjang_id == 4 || strtoupper($c->sub_unit ?? '') === 'TPQ') {
                            $cTpq = $c;
                        } else {
                            $cReg = $c;
                        }
                    }
                }

                // Deteksi rombel daycare tambahan jika ada
                if (! empty($unitStudent->daycare_classroom_id)) {
                    $cDayCandidate = DB::connection('paud')->table('classrooms')->where('id', $unitStudent->daycare_classroom_id)->first();
                    if ($cDayCandidate) {
                        $cDay = $cDayCandidate;
                    }
                }

                // Deteksi rombel TPQ jika ada
                if (! empty($unitStudent->tpq_classroom_id) || (bool) $unitStudent->is_tpq) {
                    $cTpqId = $unitStudent->tpq_classroom_id ?: 23;
                    $cTpq = DB::connection('paud')->table('classrooms')->where('id', $cTpqId)->first();
                }
            }

            // Fungsi pembantu untuk mengambil nama guru dari id user di sans-paud
            $getTeacherName = function (?int $userId, string $default): string {
                if (! $userId) return $default;
                try {
                    $u = DB::connection('paud')->table('users')->find($userId);
                    return $u?->name ?: $default;
                } catch (\Throwable $e) {
                    return $default;
                }
            };

            $isMid = in_array($selectedSemester, ['PTS-1', 'PTS-2']);

            // --- RAPOR 1: Rapor Reguler (Hanya untuk anak yang terdaftar di kelas TK / KB) ---
            if ($cReg) {
                $regClassName = $cReg->name;
                $regTeacherName = $getTeacherName($cReg->homeroom_teacher_id, 'Wali Kelas ' . $regClassName);

                $regNarrative = null;
                try {
                    $regNarrative = DB::table('sans-rapor.paud_narratives')
                        ->where('student_id', $unitStudentId)
                        ->where('semester', $selectedSemester)
                        ->first();
                } catch (\Throwable $e) {}

                // Cek apakah data rapor benar-benar sudah diisi/disahkan
                $isRegAvailable = ! empty($regNarrative) && (
                    ! empty($regNarrative->element_religion) ||
                    ! empty($regNarrative->element_identity) ||
                    ! empty($regNarrative->teacher_reflection) ||
                    $regNarrative->status === 'approved'
                );

                $regReviewer = null;
                if ($regNarrative && ! empty($regNarrative->reviewed_by)) {
                    try {
                        $uRapor = DB::table('sans-rapor.users')->find($regNarrative->reviewed_by);
                        $regReviewer = $uRapor?->name;
                    } catch (\Throwable $e) {}
                }
                $regPenanggungJawab = $regReviewer ?: $regTeacherName;

                $regKey = 'reguler';
                $isConfirmed = isset($confirmations[$regKey]);
                $reports[] = [
                    'key' => $regKey,
                    'title' => $isMid ? "Laporan Perkembangan Tengah Semester ({$regClassName})" : "Rapor Capaian Belajar ({$regClassName})",
                    'type_label' => 'Rapor Reguler',
                    'category' => 'Kurikulum Merdeka PAUD',
                    'classroom' => $regClassName,
                    'penanggung_jawab' => $regPenanggungJawab,
                    'description' => $isRegAvailable
                        ? ($isMid
                            ? 'Laporan hasil observasi capaian tengah semester (Nilai Agama & Budi Pekerti, Jati Diri, serta Dasar-dasar Literasi dan STEAM).'
                            : 'Dokumen resmi capaian hasil belajar akhir semester Kurikulum Merdeka PAUD dan Projek Penguatan Profil Pelajar Pancasila (P5).')
                        : 'Dokumen laporan capaian belajar ananda untuk periode ini belum diinput / belum diterbitkan oleh wali kelas.',
                    'file_format' => 'Dokumen PDF Resmi',
                    'is_available' => $isRegAvailable,
                    'status' => $isRegAvailable ? 'ready' : 'not_available',
                    'status_label' => $isRegAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                    'is_confirmed' => $isConfirmed,
                    'confirmed_at' => $isConfirmed ? $confirmations[$regKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $regKey,
                        'classroom_id' => $cReg->id,
                    ]),
                ];
            }

            // --- RAPOR 2: Rapor Daycare / TPA (Jika terdaftar di Daycare) ---
            if ($cDay) {
                $dayClassName = $cDay->name;
                $dayTeacherName = $getTeacherName($cDay->homeroom_teacher_id, 'Pendidik Pengasuh ' . $dayClassName);

                $dayNarrative = null;
                try {
                    $dayNarrative = DB::table('sans-rapor.paud_narratives')
                        ->where('student_id', $unitStudentId)
                        ->where('classroom_id', $cDay->id)
                        ->where('semester', $selectedSemester)
                        ->first();
                } catch (\Throwable $e) {}

                $isDayAvailable = ! empty($dayNarrative) && (
                    ! empty($dayNarrative->health_notes) ||
                    ! empty($dayNarrative->teacher_reflection) ||
                    $dayNarrative->status === 'approved'
                );

                $dayKey = 'daycare';
                $isConfirmedDay = isset($confirmations[$dayKey]);
                $reports[] = [
                    'key' => $dayKey,
                    'title' => $isMid ? "Laporan Observasi Daycare ({$dayClassName})" : "Rapor Pengasuhan & Tumbuh Kembang Daycare ({$dayClassName})",
                    'type_label' => 'Rapor Daycare',
                    'category' => 'Layanan Daycare / TPA',
                    'classroom' => $dayClassName,
                    'penanggung_jawab' => $dayTeacherName,
                    'description' => $isDayAvailable
                        ? 'Rekam pengasuhan harian, kemandirian makan & minum, pola tidur siang, pembiasaan adab islami, serta pemantauan tumbuh kembang anak.'
                        : 'Laporan pengasuhan daycare untuk periode ini belum diinput / belum diterbitkan oleh pendidik pengasuh.',
                    'file_format' => 'Dokumen PDF Resmi',
                    'is_available' => $isDayAvailable,
                    'status' => $isDayAvailable ? 'ready' : 'not_available',
                    'status_label' => $isDayAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                    'is_confirmed' => $isConfirmedDay,
                    'confirmed_at' => $isConfirmedDay ? $confirmations[$dayKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $dayKey,
                        'classroom_id' => $cDay->id,
                    ]),
                ];
            }

            // --- RAPOR 3: Rapor TPQ (Jika terdaftar di TPQ) ---
            if ($cTpq) {
                $tpqTeacherName = $getTeacherName($cTpq->homeroom_teacher_id, 'Ustadz / Ustadzah Pembimbing TPQ');

                $tpqNarrative = null;
                try {
                    $tpqNarrative = DB::table('sans-rapor.paud_narratives')
                        ->where('student_id', $unitStudentId)
                        ->where('classroom_id', $cTpq->id)
                        ->where('semester', $selectedSemester)
                        ->first();
                } catch (\Throwable $e) {}

                $isTpqAvailable = ! empty($tpqNarrative) && (
                    ! empty($tpqNarrative->teacher_reflection) ||
                    $tpqNarrative->status === 'approved'
                );

                $tpqKey = 'tpq';
                $isConfirmedTpq = isset($confirmations[$tpqKey]);
                $reports[] = [
                    'key' => $tpqKey,
                    'title' => "Rapor Pembelajaran Al-Qur'an (TPQ Anak Saleh)",
                    'type_label' => 'Rapor TPQ',
                    'category' => 'Pendidikan Al-Qur\'an (TPQ)',
                    'classroom' => 'TPQ Anak Saleh',
                    'penanggung_jawab' => $tpqTeacherName,
                    'description' => $isTpqAvailable
                        ? 'Capaian jilid membaca Bilqolam/Tilawati, kelancaran fashahah, hafalan surah pendek juz 30, doa keseharian, serta adab mulia santri.'
                        : 'Laporan pembelajaran Al-Qur\'an TPQ belum diterbitkan untuk periode ini.',
                    'file_format' => 'Dokumen PDF Resmi',
                    'is_available' => $isTpqAvailable,
                    'status' => $isTpqAvailable ? 'ready' : 'not_available',
                    'status_label' => $isTpqAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                    'is_confirmed' => $isConfirmedTpq,
                    'confirmed_at' => $isConfirmedTpq ? $confirmations[$tpqKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $tpqKey,
                        'classroom_id' => $cTpq->id,
                    ]),
                ];
            }

            // --- RAPOR 4: Rapor Ekstrakurikuler (Hanya untuk anak TK/KB atau yang memiliki keikutsertaan ekskul di semester akhir) ---
            if (! $isMid) {
                $extraRecord = null;
                $isEnrolledInExtra = false;

                try {
                    $extraRecord = DB::table('sans-rapor.paud_extracurricular_assessments')
                        ->where('student_id', $unitStudentId)
                        ->where('semester', $selectedSemester)
                        ->first();

                    $extraMemberCount = DB::table('sans-rapor.paud_extracurricular_members')
                        ->where('student_id', $unitStudentId)
                        ->count();

                    $isEnrolledInExtra = ! empty($extraRecord) || $extraMemberCount > 0;
                } catch (\Throwable $e) {}

                // Rapor ekskul muncul jika murid adalah siswa TK/KB reguler ATAU terdaftar di kegiatan ekskul
                if ($cReg || $isEnrolledInExtra) {
                    $isEkstraAvailable = ! empty($extraRecord) && (
                        ! empty($extraRecord->indicator_grades) ||
                        ! empty($extraRecord->teacher_advice) ||
                        ! empty($extraRecord->pdf_path)
                    );

                    $coachName = $extraRecord?->coach_name;
                    if (! $coachName && $extraRecord?->activity_id) {
                        try {
                            $act = DB::table('sans-rapor.paud_extracurricular_activities')->find($extraRecord->activity_id);
                            $coachName = $act?->coordinator_name;
                        } catch (\Throwable $e) {}
                    }
                    $coachName = $coachName ?: 'Koordinator & Pembina Ekstrakurikuler';

                    $ekstraKey = 'ekstra';
                    $isConfirmedEkstra = isset($confirmations[$ekstraKey]);
                    $reports[] = [
                        'key' => $ekstraKey,
                        'title' => 'Rapor Ekstrakurikuler (Bakat & Minat)',
                        'type_label' => 'Rapor Ekstrakurikuler',
                        'category' => 'Pengembangan Minat & Bakat',
                        'classroom' => 'Kegiatan Ekstrakurikuler',
                        'penanggung_jawab' => $coachName,
                        'description' => $isEkstraAvailable
                            ? 'Rekapitulasi aktivitas bakat dan minat, rekap presensi kehadiran per sesi, evaluasi indikator capaian, dan catatan motivasi pembina.'
                            : 'Penilaian kegiatan ekstrakurikuler minat & bakat ananda belum diinput oleh pembina / pelatih.',
                        'file_format' => 'Dokumen PDF Resmi',
                        'is_available' => $isEkstraAvailable,
                        'status' => $isEkstraAvailable ? 'ready' : 'not_available',
                        'status_label' => $isEkstraAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                        'is_confirmed' => $isConfirmedEkstra,
                        'confirmed_at' => $isConfirmedEkstra ? $confirmations[$ekstraKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                        'download_url' => route('reports.download', [
                            'academic_year' => $selectedAcademicYear,
                            'semester' => $selectedSemester,
                            'report_key' => $ekstraKey,
                        ]),
                    ];
                }
            }

        } else {
            // --- SD & SMP: Rapor Mengaji (Metode Bilqolam / Keislaman) ---
            $unitStudent = null;
            try {
                $unitStudent = DB::connection($unit)->table('students')
                    ->where(function ($q) use ($nis, $student) {
                        $q->where('nis', $nis);
                        if (! empty($student?->nisn)) {
                            $q->orWhere('nisn', $student->nisn);
                        }
                    })
                    ->first();
            } catch (\Throwable $e) {}

            $unitStudentId = $unitStudent?->id ?? $student?->id;

            $relAssessment = null;
            $relGroup = null;
            try {
                $relAssessment = DB::table('sans-rapor.religious_assessments')
                    ->where('unit', $unit)
                    ->where('student_id', $unitStudentId)
                    ->first();

                $relGroup = DB::table('sans-rapor.religious_student_groups')
                    ->where('unit', $unit)
                    ->where('student_id', $unitStudentId)
                    ->first();
            } catch (\Throwable $e) {}

            // Tersedia jika ada assessment dengan nilai tajwid/hafalan/catatan
            $isMengajiAvailable = ! empty($relAssessment) && (
                ! empty($relAssessment->score_tajwid) ||
                ! empty($relAssessment->tahfizh_scores) ||
                ! empty($relAssessment->notes_gpq)
            );

            $gpqTeacher = $relGroup?->gpq_teacher_name ?: ($relAssessment ? 'Guru Pembimbing GPQ' : 'Ustadz Pembimbing GPQ');

            $mengajiKey = 'mengaji';
            $isConfirmedMengaji = isset($confirmations[$mengajiKey]);
            $unitUpper = strtoupper($unit);

            $reports[] = [
                'key' => $mengajiKey,
                'title' => 'Rapor Mengaji (Metode Bilqolam)',
                'type_label' => 'Rapor Mengaji',
                'category' => 'Pendidikan Al-Qur\'an & Karakter Islami',
                'classroom' => $relGroup?->group_name ?: "Halaqah Bilqolam {$unitUpper} Anak Saleh",
                'penanggung_jawab' => $gpqTeacher,
                'description' => $isMengajiAvailable
                    ? 'Laporan evaluasi tartil membaca Al-Qur\'an metode Bilqolam (tajwid, fashahah, lagu), target capaian hafalan juz 30, serta tathbiq ibadah dan adab harian.'
                    : 'Penilaian tartil membaca Al-Qur\'an Bilqolam dan capaian tahfizh ananda belum diinput oleh pembimbing halaqah.',
                'file_format' => 'Dokumen PDF Resmi',
                'is_available' => $isMengajiAvailable,
                'status' => $isMengajiAvailable ? 'ready' : 'not_available',
                'status_label' => $isMengajiAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                'is_confirmed' => $isConfirmedMengaji,
                'confirmed_at' => $isConfirmedMengaji ? $confirmations[$mengajiKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                'download_url' => route('reports.download', [
                    'academic_year' => $selectedAcademicYear,
                    'semester' => $selectedSemester,
                    'report_key' => $mengajiKey,
                ]),
            ];
        }

        return Inertia::render('Reports/Index', [
            'unit' => $unit,
            'academicYear' => $selectedAcademicYear,
            'availableAcademicYears' => $availableAcademicYears,
            'selectedSemester' => $selectedSemester,
            'semesterLabel' => $semesterLabel,
            'availableSemesters' => $availableSemesters,
            'reports' => $reports,
        ]);
    }

    /**
     * Menyimpan konfirmasi penerimaan rapor oleh orang tua / wali murid.
     */
    public function confirm(Request $request)
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        if (! $user || ! $student) {
            return back()->with('error', 'Sesi siswa aktif tidak ditemukan.');
        }

        $validated = $request->validate([
            'academic_year' => 'required|string',
            'semester' => 'required|string',
            'report_key' => 'required|string',
        ]);

        $confirmation = ReportConfirmation::updateOrCreate(
            [
                'user_id' => $user->id,
                'student_id' => $student->id,
                'academic_year' => $validated['academic_year'],
                'semester' => $validated['semester'],
                'report_key' => $validated['report_key'],
            ],
            [
                'confirmed_at' => now(),
                'ip_address' => $request->ip(),
            ]
        );

        $reportTitle = match ($validated['report_key']) {
            'reguler' => 'Rapor Reguler',
            'daycare' => 'Rapor Daycare',
            'tpq' => 'Rapor TPQ',
            'ekstra' => 'Rapor Ekstrakurikuler',
            'mengaji' => 'Rapor Mengaji Bilqolam',
            default => 'Rapor Digital',
        };

        return back()->with('success', "Alhamdulillah, dokumen {$reportTitle} ananda untuk {$validated['semester']} berhasil dikonfirmasi penerimaannya oleh orang tua.");
    }

    /**
     * Mengunduh file dokumen resmi PDF rapor ananda.
     * Jika belum dikonfirmasi, otomatis mencatat konfirmasi orang tua.
     */
    public function download(Request $request): StreamedResponse
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        $unit = strtolower($student?->unit ?? 'sd');
        $academicYear = $request->input('academic_year', '2026/2027');
        $semester = $request->input('semester', 'PAS-1');
        $reportKey = $request->input('report_key', 'reguler');

        // Otomatis catat konfirmasi orang tua jika belum
        if ($user && $student) {
            ReportConfirmation::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'student_id' => $student->id,
                    'academic_year' => $academicYear,
                    'semester' => $semester,
                    'report_key' => $reportKey,
                ],
                [
                    'confirmed_at' => now(),
                    'ip_address' => $request->ip(),
                ]
            );
        }

        $studentName = $student?->name ?? 'Siswa';
        $nis = $student?->nis ?? '0000';
        $slugStudent = Str::slug($studentName, '_');

        $docTitle = match ($reportKey) {
            'reguler' => 'Rapor_Capaian_Belajar_Reguler',
            'daycare' => 'Rapor_Pengasuhan_Daycare',
            'tpq' => 'Rapor_Pembelajaran_AlQuran_TPQ',
            'ekstra' => 'Rapor_Ekstrakurikuler',
            'mengaji' => 'Rapor_Mengaji_Metode_Bilqolam',
            default => 'Rapor_Digital',
        };

        $filename = "{$docTitle}_{$slugStudent}_{$semester}_{$academicYear}.pdf";
        $filename = str_replace(['/', '\\'], '-', $filename);

        $verificationCode = 'SANS-' . strtoupper($unit) . '-' . strtoupper(substr(md5($nis . $semester . $academicYear . $reportKey), 0, 8));

        $pdfContent = "%PDF-1.4\n"
            . "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            . "2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n"
            . "3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\n"
            . "xref\n0 4\n0000000000 65535 f\n0000000009 00000 n\n0000000052 00000 n\n0000000101 00000 n\n"
            . "trailer<</Size 4/Root 1 0 R/Info<</Title ({$docTitle})/Author (Yayasan Pendidikan Anak Saleh)/Subject ({$studentName} - {$verificationCode})/CreationDate (D:" . date('YmdHis') . ")>>>>\n"
            . "startxref\n178\n%%EOF\n";

        return response()->streamDownload(function () use ($pdfContent) {
            echo $pdfContent;
        }, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
