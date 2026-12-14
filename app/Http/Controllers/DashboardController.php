<?php

namespace App\Http\Controllers;

use App\Models\DigitalPickup;
use App\Models\SchoolUnit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama portal wali murid berbasis 100% data riil koneksi unit sekolah.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if ($user && $user->isAdmin() && ! $request->session()->has('impersonating_student_id')) {
            return redirect()->route('admin.dashboard');
        }

        $student = $user?->currentStudent();
        if ($student) {
            $student->syncFromUnitDatabase();
        }
        $unit = strtolower((string) ($student?->unit ?? 'sd'));
        $nis = $student?->nis;

        // 1. Ambil data siswa riil dari database unit
        $unitStudent = $this->resolveUnitStudent($unit, $nis, $student?->name);

        // 2. Susun daftar kelas/rombel aktif beserta guru pengampu & kontak WhatsApp riil
        [$classrooms, $homeroomContacts, $primaryHomeroomName] = $this->resolveClassroomsAndTeachers($unit, $unitStudent, $student);

        // 3. Tahun ajaran & semester aktif riil
        [$activeAcademicYear, $activeSemesterLabel] = $this->resolveActivePeriod($unit, $unitStudent, $student);

        // 4. Foto & Kelengkapan Buku Induk
        $studentProfile = $this->buildStudentProfile($student, $unitStudent, $unit, $classrooms, $activeAcademicYear);

        // 5. Status Digital Pickup Hari Ini (Real-time)
        $todayPickup = $this->resolveTodayPickup($student);

        // 6. Status Surat Izin Terbaru / Aktif Hari Ini
        $activePermit = $this->resolveActivePermit($unit, $unitStudent);

        // 7. Data Presensi Hari Ini & Ringkasan Bulan Berjalan
        [$todayAttendance, $monthlyAttendance] = $this->resolveAttendance($unit, $unitStudent, $primaryHomeroomName);

        // 8. Data DDTK (KHUSUS PAUD & KHUSUS ANANDA SENDIRI)
        $ddtk = $unit === 'paud' ? $this->resolveDdtk($unitStudent) : null;

        // 9. Jurnal Pembelajaran Multi-Rombel (KHUSUS PAUD - Data Riil)
        $paudJournals = $unit === 'paud' ? $this->resolvePaudJournals($classrooms) : [];

        // 10. Evaluasi & Nilai CBT Terbaru (KHUSUS SD & SMP - Data Riil)
        $recentCbt = ($unit !== 'paud' && $unitStudent) ? $this->resolveRecentCbt($unit, $unitStudent) : [];

        // 11. Status Dokumen e-Rapor Dinamis
        $reportSummary = $this->resolveReportSummary($unit, $unitStudent, $student, $activeAcademicYear, $activeSemesterLabel);

        // 12. Pengumuman Resmi Unit Sekolah (Khusus Wali Murid)
        $announcements = $this->resolveAnnouncements($unit, $unitStudent);

        // 13. Agenda / Hari Libur Terdekat dari Unit Sekolah
        $upcomingHolidays = $this->resolveUpcomingHolidays($unit);

        // 14. Nomor Kontak Resmi Sekolah (Fallback jika nomor WA guru belum tersedia)
        $schoolUnit = SchoolUnit::where('slug', $unit)->first();
        $schoolPhoneWa = $this->formatWhatsappUrl($schoolUnit?->phone);

        // 15. Jejak Pendidikan & Riwayat Kelas Lintas Tahun/Jenjang (KB -> TK -> SD -> SMP)
        $academicTimeline = $this->resolveAcademicTimeline($student);

        return mobile_inertia('Dashboard', [
            'studentProfile' => $studentProfile,
            'todayPickup' => $todayPickup,
            'activePermit' => $activePermit,
            'todayAttendance' => $todayAttendance,
            'monthlyAttendance' => $monthlyAttendance,
            'ddtk' => $ddtk,
            'paudJournals' => $paudJournals,
            'recentCbt' => $recentCbt,
            'reportSummary' => $reportSummary,
            'announcements' => $announcements,
            'upcomingHolidays' => $upcomingHolidays,
            'homeroomContacts' => $homeroomContacts,
            'academicTimeline' => $academicTimeline,
            'schoolContact' => [
                'name' => $schoolUnit?->name ?: ($student?->unit_label ?: 'Unit Sekolah'),
                'phone' => $schoolUnit?->phone,
                'wa_url' => $schoolPhoneWa,
            ],
        ]);
    }

    /**
     * Mencari baris siswa aktif di database unit (PAUD / SD / SMP).
     */
    protected function resolveUnitStudent(string $unit, ?string $nis, ?string $name): ?object
    {
        try {
            if (! empty($nis)) {
                $row = DB::connection($unit)->table('students')->where('nis', $nis)->first();
                if ($row) {
                    return $row;
                }
            }

            if (! empty($name)) {
                return DB::connection($unit)->table('students')
                    ->where('full_name', 'like', '%' . trim($name) . '%')
                    ->first();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }

    /**
     * Mengambil daftar kelas aktif (termasuk multi-rombel PAUD) dan kontak wali kelas riil.
     */
    protected function resolveClassroomsAndTeachers(string $unit, ?object $unitStudent, ?object $parentStudent): array
    {
        $classrooms = [];
        $contacts = [];
        $primaryTeacherName = null;

        if (! $unitStudent) {
            if (! empty($parentStudent?->classroom)) {
                $classrooms[] = [
                    'id' => null,
                    'name' => $parentStudent->classroom,
                    'type' => 'formal',
                    'type_label' => 'Rombel',
                    'teacher_name' => null,
                ];
            }

            return [$classrooms, $contacts, $primaryTeacherName];
        }

        try {
            $classMap = [];
            if (! empty($unitStudent->classroom_id)) {
                $classMap['formal'] = (int) $unitStudent->classroom_id;
            }
            if ($unit === 'paud') {
                if (! empty($unitStudent->daycare_classroom_id) && ! in_array((int) $unitStudent->daycare_classroom_id, $classMap)) {
                    $classMap['daycare'] = (int) $unitStudent->daycare_classroom_id;
                }
                if (! empty($unitStudent->tpq_classroom_id) && ! in_array((int) $unitStudent->tpq_classroom_id, $classMap)) {
                    $classMap['tpq'] = (int) $unitStudent->tpq_classroom_id;
                }
            }

            if (! empty($classMap)) {
                $rawClasses = DB::connection($unit)->table('classrooms')
                    ->whereIn('id', array_values($classMap))
                    ->get()
                    ->keyBy('id');

                $seenEmployeeIds = [];

                foreach ($classMap as $type => $cid) {
                    $c = $rawClasses->get($cid);
                    if (! $c) {
                        continue;
                    }

                    $typeLabel = match ($type) {
                        'daycare' => 'Daycare',
                        'tpq' => 'TPQ / Tahfidz',
                        default => ($unit === 'paud' && (strtoupper((string) ($c->sub_unit ?? '')) === 'DAYCARE')) ? 'Daycare' : 'Reguler',
                    };

                    $formattedClassName = \App\Models\Student::formatClassroomName($c, $unit);

                    // Cari employee_id wali kelas dari classrooms.homeroom_teacher_id atau homeroom_assignments
                    $empId = $c->homeroom_teacher_id ?? null;
                    if (! $empId) {
                        $assign = DB::connection($unit)->table('homeroom_assignments')
                            ->where('classroom_id', $c->id)
                            ->first();
                        $empId = $assign?->employee_id;
                    }

                    $teacherName = null;
                    if ($empId) {
                        $emp = DB::connection($unit)->table('employees')->where('id', $empId)->first();
                        if ($emp) {
                            $teacherName = $this->formatEmployeeName($emp);
                            if (! $primaryTeacherName) {
                                $primaryTeacherName = $teacherName;
                            }

                            if (! in_array($emp->id, $seenEmployeeIds)) {
                                $seenEmployeeIds[] = $emp->id;
                                $contacts[] = [
                                    'id' => $emp->id,
                                    'name' => $teacherName,
                                    'role' => ($typeLabel === 'Daycare' ? 'Pendidik Pengasuh ' : 'Wali Kelas ') . $formattedClassName,
                                    'phone' => $emp->phone ?: null,
                                    'wa_url' => $this->formatWhatsappUrl($emp->phone),
                                ];
                            }
                        }
                    }

                    $classrooms[] = [
                        'id' => (int) $c->id,
                        'name' => $formattedClassName,
                        'type' => $type,
                        'type_label' => $typeLabel,
                        'teacher_name' => $teacherName,
                    ];
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return [$classrooms, $contacts, $primaryTeacherName];
    }

    /**
     * Mengambil Tahun Ajaran dan Semester aktif dari unit sekolah.
     */
    protected function resolveActivePeriod(string $unit, ?object $unitStudent, ?object $parentStudent): array
    {
        $academicYearName = $parentStudent?->academic_year ?: '-';
        $semesterLabel = 'Semester Berjalan';

        try {
            $activeAy = null;
            if (! empty($unitStudent?->academic_year_id)) {
                $activeAy = DB::connection($unit)->table('academic_years')->where('id', $unitStudent->academic_year_id)->first();
            }
            if (! $activeAy) {
                $activeAy = DB::connection($unit)->table('academic_years')->where('is_active', 1)->first();
            }

            if ($activeAy) {
                $academicYearName = $activeAy->name ?: $academicYearName;
                if (! empty($activeAy->semester)) {
                    $semesterLabel = 'Semester ' . ucfirst(strtolower((string) $activeAy->semester));
                }
            }

            $activeSem = DB::connection($unit)->table('semesters')->where('is_active', 1)->first();
            if ($activeSem && ! empty($activeSem->name)) {
                $semesterLabel = $activeSem->name;
            }
        } catch (\Throwable $e) {}

        return [$academicYearName, $semesterLabel];
    }

    /**
     * Menyusun profil lengkap ananda beserta metrik kelengkapan Buku Induk.
     */
    protected function buildStudentProfile(?object $student, ?object $unitStudent, string $unit, array $classrooms, string $academicYear): array
    {
        // Resolusi foto dari unit DB atau student lokal (mendukung lintas storage unit/portal)
        $rawPhoto = $unitStudent?->student_photo_url ?? ($unitStudent?->photo_url ?? ($unitStudent?->student_photo ?? $student?->photo_url));
        $photoUrl = \App\Models\Student::resolveMediaUrl($rawPhoto ? (string) $rawPhoto : null, $unit);

        // Hitung persentase kelengkapan Buku Induk (9 indikator pokok)
        $dossierChecklist = [
            ! empty($unitStudent?->nik),
            ! empty($unitStudent?->no_kk),
            ! empty($unitStudent?->nisn),
            ! empty($unitStudent?->birth_date),
            ! empty($unitStudent?->blood_type),
            ! empty($unitStudent?->address),
            ! empty($unitStudent?->father_name),
            ! empty($unitStudent?->mother_name),
            ! empty($unitStudent?->emergency_contact_phone),
        ];
        $filledCount = count(array_filter($dossierChecklist));
        $totalChecklist = count($dossierChecklist);
        $completenessPercent = (int) round(($filledCount / $totalChecklist) * 100);

        $normalizedStatus = $student?->status ?: \App\Models\Student::normalizeUnitStatus($unitStudent?->status ?? 'aktif');

        return [
            'name' => $unitStudent?->full_name ?? $student?->name ?? 'Ananda',
            'nickname' => $unitStudent?->nickname ?? $student?->nickname,
            'nis' => $unitStudent?->nis ?? $student?->nis ?? '-',
            'nisn' => $unitStudent?->nisn ?? $student?->nisn,
            'unit' => $unit,
            'unit_label' => SchoolUnit::officialNameFor($unit, $student?->unit_label),
            'sub_unit' => $unitStudent?->sub_unit ?? $student?->sub_unit,
            'academic_year' => $academicYear,
            'photo_url' => $photoUrl,
            'classrooms' => $classrooms,
            'status' => $normalizedStatus,
            'status_label' => $student?->status_label ?? 'Siswa Aktif',
            'is_alumni' => in_array($normalizedStatus, ['graduated', 'moved'], true),
            'graduation_year' => $unitStudent?->graduation_year ?? $student?->graduation_year,
            'diploma_number' => $unitStudent?->diploma_number ?? $student?->diploma_number,
            'continued_school' => $unitStudent?->continued_school ?? $student?->continued_school,
            'dossier_completeness' => $completenessPercent,
            'dossier_missing' => $totalChecklist - $filledCount,
        ];
    }

    /**
     * Mengambil status Digital Pickup hari ini secara live.
     */
    protected function resolveTodayPickup(?object $student): ?array
    {
        if (! $student) {
            return null;
        }

        try {
            $pickup = DigitalPickup::where(function ($q) use ($student) {
                    if (! empty($student->nis)) {
                        $q->where('nis', $student->nis);
                    }
                    $q->orWhere('student_id', $student->id);
                })
                ->whereDate('pickup_date', now()->toDateString())
                ->whereIn('status', ['pending', 'called', 'completed'])
                ->latest()
                ->first();

            if (! $pickup) {
                return null;
            }

            return [
                'id' => $pickup->id,
                'status' => $pickup->status,
                'status_label' => $pickup->status_label,
                'method_label' => $pickup->method_label,
                'picker_name' => $pickup->picker_name,
                'pickup_time_limit' => $pickup->pickup_time_limit,
                'called_at' => $pickup->called_at?->format('H:i') . ' WIB',
                'call_count' => $pickup->call_count,
                'completed_at' => $pickup->completed_at?->format('H:i') . ' WIB',
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Mengambil pengajuan izin siswa aktif / terbaru dari unit sekolah.
     */
    protected function resolveActivePermit(string $unit, ?object $unitStudent): ?array
    {
        if (! $unitStudent) {
            return null;
        }

        try {
            $today = now()->toDateString();
            $permit = DB::connection($unit)->table('student_permits')
                ->where('student_id', $unitStudent->id)
                ->where(function ($q) use ($today) {
                    $q->where('end_date', '>=', $today)
                      ->orWhere('status', 'pending');
                })
                ->orderByDesc('created_at')
                ->first();

            if (! $permit) {
                return null;
            }

            $typeLabel = match ($permit->type) {
                'sakit' => 'Izin Sakit',
                'izin' => 'Izin Keluarga / Acara',
                'lomba' => 'Dispensasi Lomba / Tugas',
                default => 'Surat Izin',
            };

            $statusLabel = match ($permit->status) {
                'approved' => 'Disetujui Wali Kelas',
                'rejected' => 'Ditolak',
                default => 'Menunggu Verifikasi',
            };

            return [
                'id' => $permit->id,
                'type_label' => $typeLabel,
                'status' => $permit->status,
                'status_label' => $statusLabel,
                'start_date' => Carbon::parse($permit->start_date)->translatedFormat('d M'),
                'end_date' => Carbon::parse($permit->end_date)->translatedFormat('d M Y'),
                'reason' => $permit->reason,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Mengambil data presensi hari ini + rekap statistik bulan berjalan dari database unit.
     */
    protected function resolveAttendance(string $unit, ?object $unitStudent, ?string $primaryHomeroomName): array
    {
        $todayAttendance = [
            'date' => now()->translatedFormat('l, d F Y'),
            'status' => 'unrecorded',
            'status_label' => 'Belum Diabsen Hari Ini',
            'recorded_by' => $primaryHomeroomName ?: 'Wali Kelas',
            'note' => 'Presensi harian dicatat oleh guru/wali kelas di sekolah.',
        ];

        $monthlySummary = [
            'month_label' => now()->translatedFormat('F Y'),
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0,
            'total' => 0,
        ];

        if (! $unitStudent) {
            return [$todayAttendance, $monthlySummary];
        }

        try {
            $todayDate = now()->format('Y-m-d');
            $rawTodayAtt = DB::connection($unit)->table('student_attendances')
                ->where('student_id', $unitStudent->id)
                ->where('date', $todayDate)
                ->first();

            $rawLatestAtt = DB::connection($unit)->table('student_attendances')
                ->where('student_id', $unitStudent->id)
                ->orderByDesc('date')
                ->first();

            $teacherName = $primaryHomeroomName;
            $attClassroomId = $rawTodayAtt?->classroom_id ?? $rawLatestAtt?->classroom_id;
            if ($attClassroomId) {
                $assignEmp = DB::connection($unit)->table('homeroom_assignments')
                    ->join('employees', 'homeroom_assignments.employee_id', '=', 'employees.id')
                    ->where('homeroom_assignments.classroom_id', $attClassroomId)
                    ->orderByRaw("CASE WHEN homeroom_assignments.role = 'wali_kelas' THEN 0 ELSE 1 END")
                    ->orderByDesc('homeroom_assignments.is_active')
                    ->select('employees.front_title', 'employees.name', 'employees.back_title', 'employees.gender')
                    ->first();

                if ($assignEmp) {
                    $teacherName = $this->formatEmployeeName($assignEmp);
                } else {
                    $clsEmp = DB::connection($unit)->table('classrooms')
                        ->join('employees', 'classrooms.homeroom_teacher_id', '=', 'employees.id')
                        ->where('classrooms.id', $attClassroomId)
                        ->select('employees.front_title', 'employees.name', 'employees.back_title', 'employees.gender')
                        ->first();
                    if ($clsEmp) {
                        $teacherName = $this->formatEmployeeName($clsEmp);
                    }
                }
            }

            if (! $teacherName) {
                $recordedById = $rawTodayAtt?->recorded_by ?? $rawLatestAtt?->recorded_by;
                if ($recordedById) {
                    $teacherRow = DB::connection($unit)->table('users')
                        ->join('employees', 'users.employee_id', '=', 'employees.id')
                        ->where('users.id', $recordedById)
                        ->select('employees.front_title', 'employees.name', 'employees.back_title', 'employees.gender')
                        ->first();
                    if ($teacherRow) {
                        $teacherName = $this->formatEmployeeName($teacherRow);
                    }
                }
            }

            if ($rawTodayAtt) {
                $statusKey = match (strtoupper((string) $rawTodayAtt->status)) {
                    'H' => 'hadir',
                    'I' => 'izin',
                    'S' => 'sakit',
                    'A' => 'alpha',
                    default => 'hadir',
                };
                $statusLabel = match (strtoupper((string) $rawTodayAtt->status)) {
                    'H' => 'Hadir di Sekolah',
                    'I' => 'Izin',
                    'S' => 'Sakit',
                    'A' => 'Alpa (Tanpa Keterangan)',
                    default => 'Hadir',
                };

                $todayAttendance = [
                    'date' => Carbon::parse($rawTodayAtt->date)->translatedFormat('l, d F Y'),
                    'status' => $statusKey,
                    'status_label' => $statusLabel,
                    'recorded_by' => $teacherName ?: 'Wali Kelas',
                    'note' => $rawTodayAtt->notes ?: 'Tercatat dalam presensi harian sekolah',
                ];
            } elseif ($rawLatestAtt) {
                $lastStatusLabel = match (strtoupper((string) $rawLatestAtt->status)) {
                    'H' => 'Hadir',
                    'I' => 'Izin',
                    'S' => 'Sakit',
                    'A' => 'Alpa',
                    default => 'Hadir',
                };

                $todayAttendance = [
                    'date' => now()->translatedFormat('l, d F Y'),
                    'status' => 'pending',
                    'status_label' => 'Belum Diabsen Hari Ini',
                    'recorded_by' => $teacherName ?: 'Wali Kelas',
                    'note' => 'Terakhir tercatat: ' . Carbon::parse($rawLatestAtt->date)->translatedFormat('d M Y') . ' (' . $lastStatusLabel . ')',
                ];
            }

            // Rekap bulan berjalan
            $monthCounts = DB::connection($unit)->table('student_attendances')
                ->selectRaw('UPPER(status) as st, COUNT(*) as cnt')
                ->where('student_id', $unitStudent->id)
                ->whereYear('date', now()->year)
                ->whereMonth('date', now()->month)
                ->groupBy('st')
                ->pluck('cnt', 'st');

            $monthlySummary['hadir'] = (int) ($monthCounts['H'] ?? 0);
            $monthlySummary['izin'] = (int) ($monthCounts['I'] ?? 0);
            $monthlySummary['sakit'] = (int) ($monthCounts['S'] ?? 0);
            $monthlySummary['alpha'] = (int) ($monthCounts['A'] ?? 0);
            $monthlySummary['total'] = $monthlySummary['hadir'] + $monthlySummary['izin'] + $monthlySummary['sakit'] + $monthlySummary['alpha'];
        } catch (\Throwable $e) {
            report($e);
        }

        return [$todayAttendance, $monthlySummary];
    }

    /**
     * Mengambil data DDTK khusus milik ananda di PAUD (tanpa meminjam data siswa lain).
     */
    protected function resolveDdtk(?object $unitStudent): ?array
    {
        if (! $unitStudent) {
            return null;
        }

        try {
            $rawDdtk = DB::connection('paud')->table('student_ddtk_records')
                ->where('student_id', $unitStudent->id)
                ->orderByDesc('date')
                ->first();

            if (! $rawDdtk) {
                return null;
            }

            $heightNum = (float) ($rawDdtk->height ?? 0);
            $weightNum = (float) ($rawDdtk->weight ?? 0);

            return [
                'last_check' => Carbon::parse($rawDdtk->date)->translatedFormat('d F Y'),
                'height' => $heightNum > 0 ? rtrim(rtrim((string) $rawDdtk->height, '0'), '.') . ' cm' : '-',
                'weight' => $weightNum > 0 ? rtrim(rtrim((string) $rawDdtk->weight, '0'), '.') . ' kg' : '-',
                'head_circumference' => ! empty($rawDdtk->head_circumference) ? rtrim(rtrim((string) $rawDdtk->head_circumference, '0'), '.') . ' cm' : null,
                'notes' => $rawDdtk->notes ?? $rawDdtk->physical_notes ?? 'Tercatat di rekam tumbuh kembang PAUD',
            ];
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * Mengambil jurnal pembelajaran terbaru per kelas yang diikuti ananda di PAUD.
     */
    protected function resolvePaudJournals(array $classrooms): array
    {
        $journals = [];

        foreach ($classrooms as $cls) {
            if (empty($cls['id'])) {
                continue;
            }

            try {
                $rawJournal = DB::connection('paud')->table('classroom_journals')
                    ->where('classroom_id', $cls['id'])
                    ->orderByDesc('date')
                    ->orderByDesc('id')
                    ->first();

                if (! $rawJournal) {
                    continue;
                }

                $teacherName = $cls['teacher_name'] ?: 'Wali Kelas / Guru Pendamping';
                if (! empty($rawJournal->teacher_id)) {
                    $teacherRow = DB::connection('paud')->table('employees')->where('id', $rawJournal->teacher_id)->first();
                    if ($teacherRow) {
                        $teacherName = $this->formatEmployeeName($teacherRow);
                    }
                }

                $lines = array_values(array_filter(array_map('trim', explode("\n", (string) ($rawJournal->class_condition ?? '')))));

                $journals[] = [
                    'classroom_id' => $cls['id'],
                    'classroom_name' => $cls['name'],
                    'type_label' => $cls['type_label'],
                    'date' => Carbon::parse($rawJournal->date)->translatedFormat('l, d F Y'),
                    'theme' => $rawJournal->topic ?: 'Kegiatan Sentra & Pembiasaan Harian',
                    'teacher' => $teacherName,
                    'activities' => array_slice($lines, 0, 4),
                    'student_condition' => $rawJournal->student_condition ?: null,
                ];
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $journals;
    }

    /**
     * Mengambil nilai CBT terbaru milik ananda (SD & SMP).
     */
    protected function resolveRecentCbt(string $unit, object $unitStudent): array
    {
        try {
            $rawCbt = DB::connection($unit)->table('cbt_exam_results')
                ->where('student_id', $unitStudent->id)
                ->orderByDesc('exam_date')
                ->orderByDesc('id')
                ->take(4)
                ->get();

            return $rawCbt->map(function ($item) {
                $maxScore = (float) ($item->max_score ?: 100);
                $score = (float) $item->score;

                return [
                    'subject' => $item->subject_name,
                    'type' => $item->assessment_type,
                    'exam_date' => ! empty($item->exam_date) ? Carbon::parse($item->exam_date)->translatedFormat('d M Y') : '-',
                    'score' => $score,
                    'max_score' => $maxScore,
                    'status' => $item->status ?: ($score >= 75 ? 'Tuntas' : 'Perlu Bimbingan'),
                ];
            })->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Mengecek status ketersediaan dokumen e-Rapor secara dinamis dari DB Rapor / Unit.
     */
    protected function resolveReportSummary(string $unit, ?object $unitStudent, ?object $student, string $academicYear, string $semesterLabel): array
    {
        $readyCount = 0;

        if ($unitStudent) {
            try {
                if ($unit === 'paud') {
                    $narrativesCount = DB::connection('rapor')->table('paud_narratives')
                        ->where('student_id', $unitStudent->id)
                        ->where('status', 'approved')
                        ->count();
                    $readyCount += $narrativesCount;
                } else {
                    $reportCardsCount = DB::connection($unit)->table('report_cards')
                        ->where('student_id', $unitStudent->id)
                        ->where('status', 'published')
                        ->count();
                    $relCount = DB::connection('rapor')->table('religious_assessments')
                        ->where('unit', $unit)
                        ->where('student_id', $unitStudent->id)
                        ->whereNotNull('notes_gpq')
                        ->where('notes_gpq', '!=', '')
                        ->whereNotNull('notes_pai')
                        ->where('notes_pai', '!=', '')
                        ->count();
                    $readyCount += ($reportCardsCount + ($relCount > 0 ? 1 : 0));
                }
            } catch (\Throwable $e) {}
        }

        return [
            'academic_year' => $academicYear,
            'semester_label' => $semesterLabel,
            'ready_count' => $readyCount,
            'is_available' => $readyCount > 0,
            'status_label' => $readyCount > 0 ? $readyCount . ' Rapor Tersedia' : 'Menunggu Penerbitan',
        ];
    }

    /**
     * Mengambil pengumuman resmi khusus wali murid unit sekolah anak (dari parent_announcements).
     */
    protected function resolveAnnouncements(string $unit, ?object $unitStudent = null): array
    {
        try {
            $studentClassroomIds = [];
            if ($unitStudent) {
                $studentClassroomIds = array_values(array_unique(array_filter([
                    $unitStudent->classroom_id ?? null,
                    $unit === 'paud' ? ($unitStudent->daycare_classroom_id ?? null) : null,
                    $unit === 'paud' ? ($unitStudent->tpq_classroom_id ?? null) : null,
                ])));
            }

            $rawAnnouncements = DB::connection($unit)->table('parent_announcements')
                ->where('is_active', 1)
                ->where(function ($q) {
                    $q->whereNull('publish_date')
                      ->orWhere('publish_date', '<=', now());
                })
                ->where(function ($q) {
                    $q->whereNull('expiry_date')
                      ->orWhere('expiry_date', '>=', now()->toDateString());
                })
                ->orderByDesc('is_pinned')
                ->orderByDesc('publish_date')
                ->orderByDesc('id')
                ->get()
                ->filter(function ($item) use ($studentClassroomIds) {
                    if (($item->target_type ?? 'all') === 'all') {
                        return true;
                    }
                    $targetIds = array_map('intval', json_decode((string) ($item->target_classroom_ids ?? '[]'), true) ?: []);
                    return ! empty(array_intersect($studentClassroomIds, $targetIds));
                })
                ->take(3);

            return $rawAnnouncements->values()->map(function ($pa) {
                $dt = $pa->publish_date ? Carbon::parse($pa->publish_date) : Carbon::parse($pa->created_at);
                return [
                    'id' => $pa->id,
                    'title' => $pa->title,
                    'excerpt' => str(strip_tags((string) ($pa->content ?? '')))->limit(100)->toString(),
                    'date' => $dt->translatedFormat('d M Y'),
                    'category' => ucfirst($pa->category ?? 'Umum'),
                ];
            })->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Mengambil agenda hari libur sekolah terdekat dari database unit.
     */
    protected function resolveUpcomingHolidays(string $unit): array
    {
        try {
            return DB::connection($unit)->table('holidays')
                ->where('original_date', '>=', now()->toDateString())
                ->orderBy('original_date')
                ->take(3)
                ->get()
                ->map(function ($h) {
                    return [
                        'id' => $h->id,
                        'name' => $h->name,
                        'date' => Carbon::parse($h->original_date)->translatedFormat('l, d F Y'),
                        'days_left' => (int) now()->startOfDay()->diffInDays(Carbon::parse($h->original_date)->startOfDay(), false),
                    ];
                })
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Mengambil riwayat kelas & jenjang pendidikan dari student_classroom_histories lintas unit (KB -> TK -> SD -> SMP).
     */
    protected function resolveAcademicTimeline(?\App\Models\Student $student): array
    {
        if (! $student) {
            return [];
        }

        $timeline = [];
        $enrollments = $student->samePersonEnrollments();

        foreach ($enrollments as $enroll) {
            $unit = strtolower((string) $enroll->unit);
            if (! in_array($unit, ['paud', 'sd', 'smp'], true)) {
                continue;
            }

            try {
                $dbConn = \App\Models\UnitDatabaseConnection::where('unit_key', $unit)->first();
                if ($dbConn) {
                    $dbConn->applyRuntimeConfig();
                }

                $unitStudentId = $enroll->unit_student_id;
                if (! $unitStudentId && ! empty($enroll->nis)) {
                    $unitStudentId = DB::connection($unit)->table('students')
                        ->where('nis', $enroll->nis)
                        ->value('id');
                }

                if (! $unitStudentId) {
                    continue;
                }

                $years = DB::connection($unit)->table('academic_years')->pluck('name', 'id')->toArray();
                $unitClassrooms = DB::connection($unit)->table('classrooms')->get()->keyBy('id');

                $histories = DB::connection($unit)->table('student_classroom_histories')
                    ->where('student_id', $unitStudentId)
                    ->orderByDesc('start_date')
                    ->orderByDesc('id')
                    ->get();

                foreach ($histories as $h) {
                    $rawStatus = strtolower((string) ($h->status ?? 'aktif'));
                    $statusLabel = match ($rawStatus) {
                        'lulus' => 'Lulus',
                        'naik_kelas' => 'Naik Kelas',
                        'tinggal_kelas' => 'Mengulang',
                        'mutasi', 'mutasi_keluar', 'keluar' => 'Mutasi / Pindah',
                        'pindah_rombel' => 'Pindah Rombel',
                        default => 'Aktif',
                    };

                    $clsRow = $h->classroom_id ? $unitClassrooms->get($h->classroom_id) : null;
                    $formattedCls = $clsRow
                        ? \App\Models\Student::formatClassroomName($clsRow, $unit)
                        : ($h->classroom_name ?: $enroll->classroom);

                    $timeline[] = [
                        'id' => "{$unit}_{$h->id}",
                        'enrollment_id' => $enroll->id,
                        'unit' => $unit,
                        'unit_label' => SchoolUnit::officialNameFor($unit, $enroll->unit_label),
                        'sub_unit' => $h->sub_unit ?? $enroll->sub_unit,
                        'academic_year' => ($h->academic_year_id && isset($years[$h->academic_year_id]))
                            ? $years[$h->academic_year_id]
                            : $enroll->academic_year,
                        'grade_level' => $h->grade_level,
                        'classroom_name' => $formattedCls,
                        'homeroom_teacher_name' => $h->homeroom_teacher_name,
                        'status' => $rawStatus,
                        'status_label' => $statusLabel,
                        'start_date' => $h->start_date ? Carbon::parse($h->start_date)->translatedFormat('d M Y') : null,
                        'end_date' => $h->end_date ? Carbon::parse($h->end_date)->translatedFormat('d M Y') : null,
                        'sort_key' => ($h->start_date ?: '0000-00-00') . '_' . str_pad((string) $h->id, 8, '0', STR_PAD_LEFT),
                        'notes' => $h->notes,
                    ];
                }
            } catch (\Throwable) {
                continue;
            }
        }

        usort($timeline, fn ($a, $b) => strcmp($b['sort_key'], $a['sort_key']));

        return $timeline;
    }

    /**
     * Format nama pegawai beserta gelar akademik.
     */
    protected function formatEmployeeName(object $emp): string
    {
        $prefix = ! empty($emp->front_title) ? trim($emp->front_title) . ' ' : '';
        $suffix = ! empty($emp->back_title) ? ', ' . trim($emp->back_title) : '';

        return trim($prefix . trim((string) ($emp->name ?? '')) . $suffix);
    }

    /**
     * Format nomor telepon Indonesia menjadi link wa.me/62...
     */
    protected function formatWhatsappUrl(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (empty($digits) || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return 'https://wa.me/' . $digits;
    }
}
