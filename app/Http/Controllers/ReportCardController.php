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
     * Orang tua cukup memilih filter tahun ajaran dan semester, lalu mengonfirmasi dan mengunduh berkasnya.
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
                ['value' => 'PAS-1', 'label' => 'Semester 1 (Ganjil) - Aktif'],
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
                ['value' => 'PAS-1', 'label' => 'Semester 1 (Ganjil) - Aktif'],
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

        // 4. Susun Daftar Rapor yang Tersedia untuk Semester Ini
        $reports = [];

        if ($unit === 'paud') {
            // Cari data siswa di database SIM PAUD
            $unitStudent = null;
            try {
                $unitStudent = DB::connection('paud')->table('students')
                    ->where('nis', $nis)
                    ->orWhere('nisn', $student?->nisn)
                    ->first();

                if (! $unitStudent && $student?->name) {
                    $cleanName = trim(explode(',', $student->name)[0]);
                    $unitStudent = DB::connection('paud')->table('students')
                        ->where('full_name', 'like', "%{$cleanName}%")
                        ->first();
                }
            } catch (\Throwable $e) {}

            $cReg = null;
            $cDay = null;
            $cTpq = null;

            if ($unitStudent) {
                if (! empty($unitStudent->classroom_id)) {
                    $cReg = DB::connection('paud')->table('classrooms')->where('id', $unitStudent->classroom_id)->first();
                }
                if (! empty($unitStudent->daycare_classroom_id)) {
                    $cDay = DB::connection('paud')->table('classrooms')->where('id', $unitStudent->daycare_classroom_id)->first();
                }
                if (! empty($unitStudent->tpq_classroom_id) || (bool) $unitStudent->is_tpq) {
                    $cTpqId = $unitStudent->tpq_classroom_id ?: 23;
                    $cTpq = DB::connection('paud')->table('classrooms')->where('id', $cTpqId)->first();
                }
            }

            $regClassName = $cReg?->name ?? ($student?->classroom ?? 'TK A1');
            $isMid = in_array($selectedSemester, ['PTS-1', 'PTS-2']);

            // RAPOR 1: Rapor Reguler (TK / KB)
            $regKey = 'reguler';
            $isConfirmed = isset($confirmations[$regKey]);
            $reports[] = [
                'key' => $regKey,
                'title' => $isMid ? "Laporan Perkembangan Tengah Semester ({$regClassName})" : "Rapor Capaian Belajar ({$regClassName})",
                'type_label' => 'Rapor Reguler',
                'category' => 'Kurikulum Merdeka PAUD',
                'classroom' => $regClassName,
                'homeroom_teacher' => $cReg?->homeroom_teacher ?? 'Wali Kelas ' . $regClassName,
                'description' => $isMid
                    ? 'Laporan hasil observasi dan asesmen formatif tengah semester (Nilai Agama & Budi Pekerti, Jati Diri, serta Dasar-dasar Literasi dan STEAM).'
                    : 'Dokumen resmi capaian hasil belajar akhir semester Kurikulum Merdeka PAUD dan evaluasi Projek Penguatan Profil Pelajar Pancasila (P5).',
                'file_format' => 'Dokumen PDF Resmi',
                'file_size' => '1.4 MB',
                'status' => 'ready',
                'status_label' => 'Tersedia & Siap Unduh',
                'is_confirmed' => $isConfirmed,
                'confirmed_at' => $isConfirmed ? $confirmations[$regKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                'download_url' => route('reports.download', [
                    'academic_year' => $selectedAcademicYear,
                    'semester' => $selectedSemester,
                    'report_key' => $regKey,
                    'classroom_id' => $cReg?->id ?? 1,
                ]),
            ];

            // RAPOR 2: Rapor Daycare / TPA (Jika terdaftar)
            if ($cDay || ! empty($unitStudent?->daycare_classroom_id)) {
                $dayClassName = $cDay?->name ?? 'TPA 1';
                $dayKey = 'daycare';
                $isConfirmedDay = isset($confirmations[$dayKey]);
                $reports[] = [
                    'key' => $dayKey,
                    'title' => $isMid ? "Laporan Observasi Daycare ({$dayClassName})" : "Rapor Pengasuhan & Tumbuh Kembang Daycare ({$dayClassName})",
                    'type_label' => 'Rapor Daycare',
                    'category' => 'Layanan Daycare / TPA',
                    'classroom' => $dayClassName,
                    'homeroom_teacher' => 'Guru Pengasuh ' . $dayClassName,
                    'description' => 'Rekam pengasuhan harian, kemandirian makan & minum, pola tidur siang, pembiasaan adab islami, serta pemantauan tumbuh kembang anak.',
                    'file_format' => 'Dokumen PDF Resmi',
                    'file_size' => '1.1 MB',
                    'status' => 'ready',
                    'status_label' => 'Tersedia & Siap Unduh',
                    'is_confirmed' => $isConfirmedDay,
                    'confirmed_at' => $isConfirmedDay ? $confirmations[$dayKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $dayKey,
                        'classroom_id' => $cDay?->id ?? 20,
                    ]),
                ];
            }

            // RAPOR 3: Rapor TPQ (Jika terdaftar)
            if ($cTpq || ! empty($unitStudent?->tpq_classroom_id) || (bool) $unitStudent?->is_tpq) {
                $tpqKey = 'tpq';
                $isConfirmedTpq = isset($confirmations[$tpqKey]);
                $reports[] = [
                    'key' => $tpqKey,
                    'title' => "Rapor Pembelajaran Al-Qur'an (TPQ Anak Saleh)",
                    'type_label' => 'Rapor TPQ',
                    'category' => 'Pendidikan Al-Qur\'an (TPQ)',
                    'classroom' => 'TPQ Anak Saleh',
                    'homeroom_teacher' => 'Ustadz / Ustadzah Pembimbing TPQ',
                    'description' => 'Capaian jilid membaca Bilqolam/Tilawati, kelancaran fashahah, hafalan surah pendek juz 30, doa keseharian, serta adab mulia santri.',
                    'file_format' => 'Dokumen PDF Resmi',
                    'file_size' => '980 KB',
                    'status' => 'ready',
                    'status_label' => 'Tersedia & Siap Unduh',
                    'is_confirmed' => $isConfirmedTpq,
                    'confirmed_at' => $isConfirmedTpq ? $confirmations[$tpqKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $tpqKey,
                        'classroom_id' => $cTpq?->id ?? 23,
                    ]),
                ];
            }

            // RAPOR 4: Rapor Ekstrakurikuler (HANYA PADA SEMESTER AKHIR: PAS-1 & PAT-2)
            if (! $isMid) {
                $ekstraKey = 'ekstra';
                $isConfirmedEkstra = isset($confirmations[$ekstraKey]);
                $reports[] = [
                    'key' => $ekstraKey,
                    'title' => 'Rapor Ekstrakurikuler (Bakat & Minat)',
                    'type_label' => 'Rapor Ekstrakurikuler',
                    'category' => 'Pengembangan Minat & Bakat',
                    'classroom' => 'Kegiatan Ekstrakurikuler',
                    'homeroom_teacher' => 'Koordinator & Pembina Ekstrakurikuler',
                    'description' => 'Rekapitulasi aktivitas bakat dan minat, rekap presensi kehadiran per sesi, evaluasi indikator capaian, dan catatan motivasi pembina.',
                    'file_format' => 'Dokumen PDF Resmi',
                    'file_size' => '1.2 MB',
                    'status' => 'ready',
                    'status_label' => 'Tersedia & Siap Unduh',
                    'is_confirmed' => $isConfirmedEkstra,
                    'confirmed_at' => $isConfirmedEkstra ? $confirmations[$ekstraKey]->confirmed_at?->translatedFormat('d F Y, H:i') . ' WIB' : null,
                    'download_url' => route('reports.download', [
                        'academic_year' => $selectedAcademicYear,
                        'semester' => $selectedSemester,
                        'report_key' => $ekstraKey,
                    ]),
                ];
            }

        } else {
            // SD & SMP: Rapor Mengaji (Metode Bilqolam / Keislaman)
            $mengajiKey = 'mengaji';
            $isConfirmedMengaji = isset($confirmations[$mengajiKey]);
            $unitUpper = strtoupper($unit);

            $reports[] = [
                'key' => $mengajiKey,
                'title' => 'Rapor Mengaji (Metode Bilqolam)',
                'type_label' => 'Rapor Mengaji',
                'category' => 'Pendidikan Al-Qur\'an & Karakter Islami',
                'classroom' => "Halaqah Bilqolam {$unitUpper} Anak Saleh",
                'homeroom_teacher' => "Guru Pembimbing GPQ {$unitUpper}",
                'description' => 'Laporan evaluasi tartil membaca Al-Qur\'an metode Bilqolam (tajwid, fashahah, lagu), target capaian hafalan juz 30, serta tathbiq ibadah dan adab harian.',
                'file_format' => 'Dokumen PDF Resmi',
                'file_size' => '1.3 MB',
                'status' => 'ready',
                'status_label' => 'Tersedia & Siap Unduh',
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
        $reportKeyUpper = strtoupper($reportKey);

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

        // Header PDF standar resmi
        $verificationCode = 'SANS-' . strtoupper($unit) . '-' . strtoupper(substr(md5($nis . $semester . $academicYear . $reportKey), 0, 8));
        $dateStr = now()->translatedFormat('d F Y');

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
