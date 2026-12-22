<?php

namespace App\Http\Controllers;

use App\Models\ReportConfirmation;
use App\Models\UnitDatabaseConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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

        // 1. Tahun Ajaran dari DB Unit
        $availableAcademicYears = [];
        try {
            $ayList = DB::connection($unit)->table('academic_years')->orderByDesc('is_active')->orderByDesc('name')->pluck('name')->toArray();
            if (! empty($ayList)) {
                $availableAcademicYears = array_values(array_unique($ayList));
            }
        } catch (\Throwable $e) {
        }

        if (empty($availableAcademicYears) && ! empty($student?->academic_year)) {
            $availableAcademicYears = [$student->academic_year];
        }

        $selectedAcademicYear = $request->input('academic_year', $availableAcademicYears[0] ?? '');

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

        // 3. Konfirmasi Penerimaan Rapor oleh Orang Tua (berdasarkan siswa & periode agar konsisten antar wali / preview admin)
        $confirmations = collect();
        if ($student) {
            $confirmations = ReportConfirmation::where('student_id', $student->id)
                ->where('academic_year', $selectedAcademicYear)
                ->where('semester', $selectedSemester)
                ->orderByDesc('confirmed_at')
                ->get()
                ->keyBy('report_key');
        }

        // Resolusi ID tahun ajaran di DB unit dan alias semester
        $selectedAcademicYearId = null;
        try {
            $selectedAcademicYearId = DB::connection($unit)->table('academic_years')
                ->where('name', $selectedAcademicYear)
                ->value('id');
        } catch (\Throwable $e) {
            report($e);
        }

        $semesterAliases = match ($selectedSemester) {
            'PTS-1' => ['PTS-1', 'tengah_ganjil'],
            'PAS-1' => ['PAS-1', 'ganjil'],
            'PTS-2' => ['PTS-2', 'tengah_genap'],
            'PAT-2' => ['PAT-2', 'genap'],
            default => [$selectedSemester],
        };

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
            } catch (\Throwable $e) {
                report($e);
            }

            $unitStudentId = $unitStudent?->id ?? $student?->id;

            $fetchPaudNarrative = function (?int $classroomId, bool $allowNullClassroomFallback = false) use ($unitStudentId, $selectedAcademicYearId, $semesterAliases): ?object {
                if (! $unitStudentId) {
                    return null;
                }

                try {
                    $baseQuery = DB::connection('rapor')->table('paud_narratives')
                        ->where('student_id', $unitStudentId)
                        ->whereIn('semester', $semesterAliases);

                    if ($selectedAcademicYearId) {
                        $baseQuery->where('academic_year_id', $selectedAcademicYearId);
                    }

                    if ($classroomId) {
                        $exact = (clone $baseQuery)->where('classroom_id', $classroomId)->first();
                        if ($exact || ! $allowNullClassroomFallback) {
                            return $exact;
                        }

                        return (clone $baseQuery)->whereNull('classroom_id')->first();
                    }

                    return $baseQuery->first();
                } catch (\Throwable $e) {
                    report($e);

                    return null;
                }
            };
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
                if (! $userId) {
                    return $default;
                }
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
                $regTeacherName = $getTeacherName($cReg->homeroom_teacher_id, 'Wali Kelas '.$regClassName);

                $regNarrative = $fetchPaudNarrative((int) $cReg->id, ! $cDay && ! $cTpq);
                $regStatus = strtolower((string) ($regNarrative->status ?? ''));

                // Tombol Konfirmasi & Unduh HANYA muncul jika status rapor di unit sudah Disetujui ('approved')
                $isRegAvailable = ! empty($regNarrative) && $regStatus === 'approved';

                $regReviewer = null;
                if ($regNarrative && ! empty($regNarrative->reviewed_by)) {
                    try {
                        $uRapor = DB::connection('rapor')->table('users')->find($regNarrative->reviewed_by);
                        $regReviewer = $uRapor?->name;
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }
                $regPenanggungJawab = $regReviewer ?: $regTeacherName;

                $regUnavailableDesc = match ($regStatus) {
                    'submitted' => 'Dokumen laporan capaian belajar sedang menunggu verifikasi / pengesahan Kepala Sekolah.',
                    'draft', 'revisi' => 'Dokumen laporan capaian belajar masih dalam penyusunan wali kelas dan belum disetujui.',
                    default => 'Dokumen laporan capaian belajar untuk periode ini belum diinput / belum disetujui.',
                };

                $regKey = 'reguler';
                $isConfirmed = $isRegAvailable && isset($confirmations[$regKey]);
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
                            : 'Dokumen resmi capaian hasil belajar akhir semester Kurikulum Merdeka PAUD, Projek Penguatan Profil Pelajar Pancasila (P5), dan kegiatan ekstrakurikuler.')
                        : $regUnavailableDesc,
                    'file_format' => 'Dokumen PDF Resmi',
                    'is_available' => $isRegAvailable,
                    'status' => $isRegAvailable ? 'ready' : 'not_available',
                    'status_label' => $isRegAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                    'is_confirmed' => $isConfirmed,
                    'confirmed_at' => $isConfirmed ? $confirmations[$regKey]->confirmed_at?->translatedFormat('d F Y, H:i').' WIB' : null,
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
                $dayTeacherName = $getTeacherName($cDay->homeroom_teacher_id, 'Pendidik Pengasuh '.$dayClassName);

                $dayNarrative = $fetchPaudNarrative((int) $cDay->id, false);
                $dayStatus = strtolower((string) ($dayNarrative->status ?? ''));

                $isDayAvailable = ! empty($dayNarrative) && $dayStatus === 'approved';

                $dayUnavailableDesc = match ($dayStatus) {
                    'submitted' => 'Laporan pengasuhan daycare sedang menunggu verifikasi / pengesahan Kepala Sekolah.',
                    'draft', 'revisi' => 'Laporan pengasuhan daycare masih dalam penyusunan pendidik dan belum disetujui.',
                    default => 'Laporan pengasuhan daycare untuk periode ini belum diinput / belum disetujui.',
                };

                $dayKey = 'daycare';
                $isConfirmedDay = $isDayAvailable && isset($confirmations[$dayKey]);
                $reports[] = [
                    'key' => $dayKey,
                    'title' => $isMid ? "Laporan Observasi Daycare ({$dayClassName})" : "Rapor Pengasuhan & Tumbuh Kembang Daycare ({$dayClassName})",
                    'type_label' => 'Rapor Daycare',
                    'category' => 'Layanan Daycare / TPA',
                    'classroom' => $dayClassName,
                    'penanggung_jawab' => $dayTeacherName,
                    'description' => $isDayAvailable
                        ? 'Rekam pengasuhan harian, kemandirian makan & minum, pola tidur siang, pembiasaan adab islami, serta pemantauan tumbuh kembang anak.'
                        : $dayUnavailableDesc,
                    'file_format' => 'Dokumen PDF Resmi',
                    'is_available' => $isDayAvailable,
                    'status' => $isDayAvailable ? 'ready' : 'not_available',
                    'status_label' => $isDayAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                    'is_confirmed' => $isConfirmedDay,
                    'confirmed_at' => $isConfirmedDay ? $confirmations[$dayKey]->confirmed_at?->translatedFormat('d F Y, H:i').' WIB' : null,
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
                $tpqTeacherName = $getTeacherName($cTpq->homeroom_teacher_id, 'Pembimbing TPQ');

                $tpqNarrative = $fetchPaudNarrative((int) $cTpq->id, false);
                $tpqStatus = strtolower((string) ($tpqNarrative->status ?? ''));

                $isTpqAvailable = ! empty($tpqNarrative) && $tpqStatus === 'approved';

                $tpqUnavailableDesc = match ($tpqStatus) {
                    'submitted' => 'Laporan pembelajaran Al-Qur\'an TPQ sedang menunggu verifikasi / pengesahan Kepala Sekolah.',
                    'draft', 'revisi' => 'Laporan pembelajaran Al-Qur\'an TPQ masih dalam penyusunan pembimbing dan belum disetujui.',
                    default => 'Laporan pembelajaran Al-Qur\'an TPQ belum disetujui / belum tersedia untuk periode ini.',
                };

                $tpqKey = 'tpq';
                $isConfirmedTpq = $isTpqAvailable && isset($confirmations[$tpqKey]);
                $reports[] = [
                    'key' => $tpqKey,
                    'title' => "Rapor Pembelajaran Al-Qur'an (TPQ Anak Saleh)",
                    'type_label' => 'Rapor TPQ',
                    'category' => 'Pendidikan Al-Qur\'an (TPQ)',
                    'classroom' => 'TPQ Anak Saleh',
                    'penanggung_jawab' => $tpqTeacherName,
                    'description' => $isTpqAvailable
                        ? 'Capaian jilid membaca Bilqolam/Tilawati, kelancaran fashahah, hafalan surah pendek juz 30, doa keseharian, serta adab mulia santri.'
                        : $tpqUnavailableDesc,
                    'file_format' => 'Dokumen PDF Resmi',
                    'is_available' => $isTpqAvailable,
                    'status' => $isTpqAvailable ? 'ready' : 'not_available',
                    'status_label' => $isTpqAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                    'is_confirmed' => $isConfirmedTpq,
                    'confirmed_at' => $isConfirmedTpq ? $confirmations[$tpqKey]->confirmed_at?->translatedFormat('d F Y, H:i').' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $tpqKey,
                        'classroom_id' => $cTpq->id,
                    ]),
                ];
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
            } catch (\Throwable $e) {
                report($e);
            }

            $unitStudentId = $unitStudent?->id ?? $student?->id;

            $relAssessment = null;
            $relGroup = null;
            try {
                $relAssQuery = DB::connection('rapor')->table('religious_assessments')
                    ->where('unit', $unit)
                    ->where('student_id', $unitStudentId)
                    ->whereIn('semester', $semesterAliases);

                $relGrpQuery = DB::connection('rapor')->table('religious_student_groups')
                    ->where('unit', $unit)
                    ->where('student_id', $unitStudentId)
                    ->whereIn('semester', $semesterAliases);

                if ($selectedAcademicYearId) {
                    $relAssQuery->where('academic_year_id', $selectedAcademicYearId);
                    $relGrpQuery->where('academic_year_id', $selectedAcademicYearId);
                }

                $relAssessment = $relAssQuery->first();
                $relGroup = $relGrpQuery->first();
            } catch (\Throwable $e) {
                report($e);
            }

            // Tersedia hanya jika status 'approved' atau telah Siap Cetak (catatan GPQ & PAI lengkap sesuai rekap unit)
            $relStatus = strtolower((string) ($relAssessment->status ?? ''));
            $isSiapCetak = ! empty($relAssessment)
                && ! empty(trim((string) ($relAssessment->notes_gpq ?? '')))
                && ! empty(trim((string) ($relAssessment->notes_pai ?? '')));
            $isMengajiAvailable = ! empty($relAssessment) && ($relStatus === 'approved' || ($relStatus === '' && $isSiapCetak));

            $gpqTeacher = $relGroup?->gpq_teacher_name ?: 'Guru Pembimbing GPQ';

            $mengajiKey = 'mengaji';
            $isConfirmedMengaji = $isMengajiAvailable && isset($confirmations[$mengajiKey]);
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
                    : 'Penilaian tartil membaca Al-Qur\'an Bilqolam dan capaian tahfizh belum diinput oleh pembimbing halaqah.',
                'file_format' => 'Dokumen PDF Resmi',
                'is_available' => $isMengajiAvailable,
                'status' => $isMengajiAvailable ? 'ready' : 'not_available',
                'status_label' => $isMengajiAvailable ? 'Tersedia & Siap Unduh' : 'Belum Tersedia',
                'is_confirmed' => $isConfirmedMengaji,
                'confirmed_at' => $isConfirmedMengaji ? $confirmations[$mengajiKey]->confirmed_at?->translatedFormat('d F Y, H:i').' WIB' : null,
                'download_url' => route('reports.download', [
                    'academic_year' => $selectedAcademicYear,
                    'semester' => $selectedSemester,
                    'report_key' => $mengajiKey,
                ]),
            ];
        }

        return mobile_inertia('Reports/Index', [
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

        return back()->with('success', "Alhamdulillah, dokumen {$reportTitle} untuk {$validated['semester']} berhasil dikonfirmasi penerimaannya oleh orang tua.");
    }

    /**
     * Mengunduh file dokumen resmi PDF rapor ananda dari service E-Rapor.
     * Jika belum dikonfirmasi, otomatis mencatat konfirmasi orang tua.
     */
    public function download(Request $request): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        if (! $user || ! $student) {
            return redirect()->route('reports')->with('error', 'Sesi siswa aktif tidak ditemukan.');
        }

        $unit = strtolower($student->unit ?? 'sd');
        $defaultAy = $student->academic_year ?: '';
        try {
            $dbAy = DB::connection($unit)->table('academic_years')->where('is_active', 1)->value('name');
            if ($dbAy) {
                $defaultAy = $dbAy;
            }
        } catch (\Throwable) {
        }
        $academicYear = $request->input('academic_year', $defaultAy);
        $semester = $request->input('semester', 'PAS-1');
        $reportKey = $request->input('report_key', 'reguler');
        $classroomId = $request->input('classroom_id');

        // Otomatis catat konfirmasi orang tua jika belum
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

        // Resolusi ID siswa dan tahun ajaran di DB unit
        $unitStudentId = $student->unit_student_id ?: null;
        $resolvedClassroomId = $classroomId ? (int) $classroomId : null;
        try {
            $nis = $student->nis;
            $unitStudent = DB::connection($unit)->table('students')
                ->where(function ($q) use ($nis, $student, $unitStudentId) {
                    if ($unitStudentId) {
                        $q->where('id', $unitStudentId);
                    }
                    if (! empty($nis)) {
                        $q->orWhere('nis', $nis);
                    }
                    if (! empty($student->nisn)) {
                        $q->orWhere('nisn', $student->nisn);
                    }
                })
                ->first();

            if (! $unitStudent && ! empty($student->name)) {
                $cleanName = trim(explode(',', $student->name)[0]);
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('full_name', 'like', "%{$cleanName}%")
                    ->first();
            }

            if ($unitStudent) {
                $unitStudentId = (int) $unitStudent->id;
                if (! $resolvedClassroomId) {
                    $resolvedClassroomId = match ($reportKey) {
                        'daycare' => $unitStudent->daycare_classroom_id ?? $unitStudent->classroom_id ?? null,
                        'tpq' => $unitStudent->tpq_classroom_id ?? $unitStudent->classroom_id ?? null,
                        default => $unitStudent->classroom_id ?? null,
                    };
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $unitStudentId = (int) ($unitStudentId ?: $student->id);

        $academicYearId = null;
        try {
            $academicYearId = DB::connection($unit)->table('academic_years')
                ->where('name', $academicYear)
                ->value('id');
        } catch (\Throwable $e) {
            report($e);
        }

        $studentName = $student->name ?? 'Siswa';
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

        $raporBaseUrl = $this->resolveRaporBaseUrl($request);
        [$endpointPath, $queryParams] = match (true) {
            $unit === 'paud' && $reportKey === 'ekstra' => [
                "/reports/print-extra/{$unitStudentId}",
                array_filter([
                    'unit' => 'paud',
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                    'classroom_id' => $resolvedClassroomId,
                ], fn ($v) => $v !== null && $v !== ''),
            ],
            $reportKey === 'mengaji' => [
                "/mengaji/reports/print/{$unitStudentId}",
                array_filter([
                    'unit' => $unit,
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                    'download' => 1,
                ], fn ($v) => $v !== null && $v !== ''),
            ],
            default => [
                "/reports/print/{$unitStudentId}",
                array_filter([
                    'unit' => $unit,
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                    'classroom_id' => $resolvedClassroomId,
                ], fn ($v) => $v !== null && $v !== ''),
            ],
        };

        try {
            $response = Http::timeout(45)
                ->withoutVerifying()
                ->withHeaders(['Accept' => 'application/pdf'])
                ->get($raporBaseUrl.$endpointPath, $queryParams);

            $body = $response->body();
            if ($response->successful() && str_starts_with($body, '%PDF-')) {
                return response()->streamDownload(function () use ($body) {
                    echo $body;
                }, $filename, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ]);
            }

            Log::warning('Failed to fetch valid report PDF from sans-rapor', [
                'url' => $raporBaseUrl.$endpointPath,
                'query' => $queryParams,
                'status' => $response->status(),
                'content_type' => $response->header('Content-Type'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Exception while fetching report PDF from sans-rapor', [
                'url' => $raporBaseUrl.$endpointPath,
                'query' => $queryParams,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()->route('reports', [
            'academic_year' => $academicYear,
            'semester' => $semester,
        ])->with('error', 'Dokumen PDF rapor gagal dimuat dari server E-Rapor. Silakan coba kembali atau hubungi admin sekolah.');
    }

    /**
     * Tentukan base URL aplikasi E-Rapor sesuai konfigurasi environment / domain aktif.
     */
    protected function resolveRaporBaseUrl(Request $request): string
    {
        return UnitDatabaseConnection::resolveRaporAppUrl($request->getHost());
    }
}
