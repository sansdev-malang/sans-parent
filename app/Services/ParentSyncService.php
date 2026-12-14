<?php

namespace App\Services;

use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\UnitDatabaseConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ParentSyncService
{
    /**
     * Label representasi unit sekolah.
     */
    protected array $unitLabels = [
        'paud' => 'PAUD / TK Anak Saleh',
        'sd' => 'SD Anak Saleh',
        'smp' => 'SMP Anak Saleh',
    ];

    /**
     * Menjalankan sinkronisasi massal seluruh unit (SD, SMP, PAUD).
     */
    public function syncAll(): array
    {
        $stats = [
            'total_students_scanned' => 0,
            'total_students_synced' => 0,
            'parents_created' => 0,
            'parents_updated' => 0,
            'relationships_linked' => 0,
            'multi_child_families' => 0,
            'units' => [],
        ];

        // Kumpulkan data siswa dan calon wali dari seluruh unit
        $familyGroups = []; // [family_key => ['parent_info' => [...], 'students' => [Student, ...]]]

        foreach (['sd', 'smp', 'paud'] as $unit) {
            $unitResult = $this->collectUnitData($unit, $familyGroups);
            $stats['units'][$unit] = $unitResult;
            $stats['total_students_scanned'] += $unitResult['scanned'];
            $stats['total_students_synced'] += $unitResult['synced'];
        }

        // Proses pembuatan akun wali murid dan penautan siswa
        $defaultPasswordHash = Hash::make('anak-saleh-2026');

        foreach ($familyGroups as $familyKey => $group) {
            $parentInfo = $group['parent_info'];
            $students = $group['students'];

            if (empty($students)) {
                continue;
            }

            if (count($students) > 1) {
                $stats['multi_child_families']++;
            }

            // Cari user eksisting berdasarkan email atau nomor telepon
            $parentUser = null;
            if (! empty($parentInfo['phone'])) {
                $parentUser = User::where('phone', $parentInfo['phone'])->first();
            }

            if (! $parentUser && ! empty($parentInfo['email'])) {
                $parentUser = User::where('email', $parentInfo['email'])->first();
            }

            if ($parentUser) {
                // Perbarui jika perlu dan bukan admin/super admin
                if ($parentUser->isParent()) {
                    $updateData = [];
                    if (empty($parentUser->phone) && ! empty($parentInfo['phone'])) {
                        $updateData['phone'] = $parentInfo['phone'];
                    }
                    if (is_null($parentUser->email_verified_at)) {
                        $updateData['email_verified_at'] = now();
                    }
                    if (in_array($parentUser->name, ['Orang Tua / Wali', 'Wali Siswa', 'Wali Murid']) && ! empty($parentInfo['name'])) {
                        $updateData['name'] = $parentInfo['name'];
                    }
                    if (! empty($updateData)) {
                        $parentUser->update($updateData);
                    }
                    $stats['parents_updated']++;
                }
            } else {
                // Buat akun wali murid baru
                $email = ! empty($parentInfo['email']) ? trim($parentInfo['email']) : null;
                if ($email && User::where('email', $email)->exists()) {
                    $email = null;
                }

                $parentUser = User::create([
                    'name' => $parentInfo['name'] ?: 'Wali Siswa',
                    'email' => $email,
                    'phone' => $parentInfo['phone'] ?: null,
                    'role' => 'parent',
                    'unit' => null, // Multi-unit wali
                    'password' => $defaultPasswordHash,
                    'email_verified_at' => now(),
                ]);

                $stats['parents_created']++;
            }

            // Tautkan siswa ke akun wali murid di tabel pivot parent_student
            $isFirst = true;
            foreach ($students as $st) {
                $relationship = $parentInfo['relationship'] ?? 'wali';

                $parentUser->students()->syncWithoutDetaching([
                    $st->id => [
                        'relationship' => $relationship,
                        'is_primary' => $isFirst,
                    ],
                ]);

                $stats['relationships_linked']++;
                $isFirst = false;
            }

            // Set anak aktif: prioritaskan enrollment yang masih berstatus 'active'
            if (count($students) > 0) {
                $activeStudent = collect($students)->first(fn (Student $s) => $s->status === 'active') ?? $students[0];
                $currentActive = $parentUser->active_student_id ? Student::find($parentUser->active_student_id) : null;

                if (! $currentActive || ($currentActive->status !== 'active' && $activeStudent->status === 'active')) {
                    $parentUser->update([
                        'active_student_id' => $activeStudent->id,
                    ]);
                }
            }
        }

        return $stats;
    }

    /**
     * Memindai data satu unit dan menyinkronkan siswa ke database lokal sans-parent.
     */
    protected function collectUnitData(string $unit, array &$familyGroups): array
    {
        $result = [
            'scanned' => 0,
            'synced' => 0,
            'errors' => null,
        ];

        try {
            // Terapkan koneksi runtime jika ada di tabel unit_database_connections
            $dbConn = UnitDatabaseConnection::where('unit_key', $unit)->first();
            if ($dbConn) {
                $dbConn->applyRuntimeConfig();
            }

            $connName = $unit;
            $rawClassrooms = DB::connection($connName)->table('classrooms')->get();
            $classroomsMap = [];
            foreach ($rawClassrooms as $c) {
                $classroomsMap[$c->id] = Student::formatClassroomName($c, $unit);
            }

            $yearsMap = [];
            try {
                $rawYears = DB::connection($connName)->table('academic_years')->get();
                foreach ($rawYears as $y) {
                    if (! empty($y->name)) {
                        $yearsMap[$y->id] = (string) $y->name;
                    }
                }
            } catch (\Throwable) {
            }

            $unitStudents = DB::connection($connName)->table('students')->get();

            $result['scanned'] = $unitStudents->count();

            foreach ($unitStudents as $st) {
                $resolvedClassrooms = Student::resolveUnitClassrooms($unit, $st, $classroomsMap);
                $classroomName = $resolvedClassrooms[0] ?? ($st->classroom ?? '-');

                // Ekstrak informasi kontak wali murid
                $rawFatherPhone = $st->father_phone ?? null;
                $rawMotherPhone = $st->mother_phone ?? null;
                $rawParentPhone = $st->parent_phone ?? null;
                $rawGuardianPhone = $st->guardian_phone ?? null;

                $phone = $this->cleanPhoneNumber($rawParentPhone ?: ($rawFatherPhone ?: ($rawMotherPhone ?: $rawGuardianPhone)));

                $rawFatherEmail = $st->father_email ?? null;
                $rawMotherEmail = $st->mother_email ?? null;
                $rawParentEmail = $st->parent_email ?? null;
                $rawGuardianEmail = $st->guardian_email ?? null;

                $email = $this->cleanEmail($rawParentEmail ?: ($rawFatherEmail ?: ($rawMotherEmail ?: $rawGuardianEmail)));

                $fatherName = trim((string) ($st->father_name ?? ''));
                $motherName = trim((string) ($st->mother_name ?? ''));
                $guardianName = trim((string) ($st->guardian_name ?? ''));
                $studentName = trim((string) ($st->full_name ?: ($st->name ?? 'Siswa')));

                $validName = function ($val) {
                    $t = trim((string) $val);
                    return ($t !== '' && $t !== '-' && $t !== '--' && !preg_match('/^[\.\-\s]+$/', $t));
                };

                if ($validName($fatherName)) {
                    $parentName = $fatherName;
                    $relationship = 'ayah';
                } elseif ($validName($motherName)) {
                    $parentName = $motherName;
                    $relationship = 'ibu';
                } elseif ($validName($guardianName)) {
                    $parentName = $guardianName;
                    $relationship = 'wali';
                } else {
                    $parentName = $studentName ? "Wali {$studentName}" : 'Wali Siswa';
                    $relationship = 'wali';
                }

                $noKk = trim((string) ($st->no_kk ?? ''));
                $nik = ! empty($st->nik) ? trim((string) $st->nik) : null;
                $nisn = ! empty($st->nisn) ? trim((string) $st->nisn) : null;

                // Simpan atau perbarui data siswa ke tabel lokal students per (unit, nis)
                $studentName = trim((string) ($st->full_name ?: ($st->name ?? 'Siswa')));
                $gender = strtoupper(trim((string) ($st->gender ?? 'L')));
                if (! in_array($gender, ['L', 'P'])) {
                    $gender = 'L';
                }

                $academicYearName = (! empty($st->academic_year_id) && isset($yearsMap[$st->academic_year_id]))
                    ? $yearsMap[$st->academic_year_id]
                    : ($st->academic_year ?? '2026/2027');

                $birthDateStr = $st->birth_date ? substr((string) $st->birth_date, 0, 10) : null;
                $normalizedStatus = Student::normalizeUnitStatus($st->status ?? 'aktif');

                $localStudent = Student::updateOrCreate(
                    [
                        'unit' => $unit,
                        'nis' => (string) $st->nis,
                    ],
                    [
                        'unit_label' => SchoolUnit::officialNameFor($unit, $this->unitLabels[$unit] ?? null),
                        'sub_unit' => $st->sub_unit ?? null,
                        'unit_student_id' => $st->id,
                        'nisn' => $nisn,
                        'nik' => $nik,
                        'person_key' => Student::buildPersonKey($nik, $nisn, $studentName, $birthDateStr),
                        'no_kk' => $noKk ?: null,
                        'name' => $studentName,
                        'nickname' => $st->nickname ?: null,
                        'gender' => $gender,
                        'classroom' => $classroomName,
                        'classrooms' => $resolvedClassrooms,
                        'academic_year' => $academicYearName,
                        'birth_date' => $st->birth_date ?: null,
                        'birth_place' => $st->birth_place ?: null,
                        'photo_url' => $st->student_photo_url ?? null,
                        'status' => $normalizedStatus,
                        'graduation_year' => $st->graduation_year ?? null,
                        'diploma_number' => $st->diploma_number ?? null,
                        'continued_school' => $st->continued_school ?? null,
                        'parent_name' => $parentName,
                        'parent_phone' => $phone,
                        'parent_email' => $email,
                    ]
                );

                $result['synced']++;

                // Tentukan Family Key unik untuk mengelompokkan saudara kandung lintas jenjang
                $familyKey = null;
                if (! empty($noKk) && strlen($noKk) >= 10) {
                    $familyKey = 'kk_' . $noKk;
                } elseif (! empty($phone) && strlen($phone) >= 8) {
                    $familyKey = 'phone_' . $phone;
                } elseif (! empty($email)) {
                    $familyKey = 'email_' . strtolower($email);
                } else {
                    $familyKey = 'nis_' . $localStudent->nis;
                }

                if (! isset($familyGroups[$familyKey])) {
                    $familyGroups[$familyKey] = [
                        'parent_info' => [
                            'name' => $parentName,
                            'phone' => $phone,
                            'email' => $email,
                            'relationship' => $relationship,
                            'no_kk' => $noKk,
                        ],
                        'students' => [],
                    ];
                }

                $familyGroups[$familyKey]['students'][] = $localStudent;
            }
        } catch (\Throwable $e) {
            $result['errors'] = $e->getMessage();
            Log::error("Error syncing unit {$unit}: " . $e->getMessage());
        }

        return $result;
    }

    /**
     * Menghubungkan satu siswa ke akun wali murid yang sedang login (Opsi C).
     */
    public function linkChildToParent(User $parent, string $identifier, ?string $verificationKey = null): array
    {
        $identifier = trim($identifier);
        $verificationKey = trim((string) $verificationKey);

        // Cari di tabel lokal terlebih dahulu
        $localStudent = Student::where('nis', $identifier)
            ->orWhere('nisn', $identifier)
            ->first();

        // Jika belum ada di lokal, cari di 3 unit database
        if (! $localStudent) {
            foreach (['sd', 'smp', 'paud'] as $unit) {
                try {
                    $st = DB::connection($unit)->table('students')
                        ->where('nis', $identifier)
                        ->orWhere('nisn', $identifier)
                        ->first();

                    if ($st) {
                        $rawClassrooms = DB::connection($unit)->table('classrooms')->get();
                        $classroomsMap = [];
                        foreach ($rawClassrooms as $c) {
                            $classroomsMap[$c->id] = Student::formatClassroomName($c, $unit);
                        }

                        $cId = $st->classroom_id ?? null;
                        $classroomName = $cId && isset($classroomsMap[$cId]) ? $classroomsMap[$cId] : ($st->classroom ?? '-');
                        $nik = ! empty($st->nik) ? trim((string) $st->nik) : null;
                        $nisn = ! empty($st->nisn) ? trim((string) $st->nisn) : null;
                        $studentName = trim((string) ($st->full_name ?: ($st->name ?? 'Siswa')));
                        $birthDateStr = $st->birth_date ? substr((string) $st->birth_date, 0, 10) : null;

                        $localStudent = Student::updateOrCreate(
                            [
                                'unit' => $unit,
                                'nis' => (string) $st->nis,
                            ],
                            [
                                'unit_label' => SchoolUnit::officialNameFor($unit, $this->unitLabels[$unit] ?? null),
                                'sub_unit' => $st->sub_unit ?? null,
                                'unit_student_id' => $st->id,
                                'nisn' => $nisn,
                                'nik' => $nik,
                                'person_key' => Student::buildPersonKey($nik, $nisn, $studentName, $birthDateStr),
                                'no_kk' => $st->no_kk ? (string) $st->no_kk : null,
                                'name' => $studentName,
                                'nickname' => $st->nickname ?: null,
                                'gender' => strtoupper(trim((string) ($st->gender ?? 'L'))),
                                'classroom' => $classroomName,
                        'classrooms' => $resolvedClassrooms,
                                'academic_year' => $st->academic_year ?? '2026/2027',
                                'birth_date' => $st->birth_date ?: null,
                                'birth_place' => $st->birth_place ?: null,
                                'status' => Student::normalizeUnitStatus($st->status ?? 'aktif'),
                                'graduation_year' => $st->graduation_year ?? null,
                                'diploma_number' => $st->diploma_number ?? null,
                                'continued_school' => $st->continued_school ?? null,
                            ]
                        );
                        break;
                    }
                } catch (\Throwable) {
                    continue;
                }
            }
        }

        if (! $localStudent) {
            return [
                'success' => false,
                'message' => 'Data ananda tidak ditemukan dengan NIS / NISN tersebut.',
            ];
        }

        // Verifikasi opsional: Tanggal lahir atau No KK jika diberikan
        if ($verificationKey) {
            $formattedBirth = $localStudent->birth_date ? $localStudent->birth_date->format('Y-m-d') : '';
            $rawBirthNoDash = str_replace('-', '', $formattedBirth);
            $inputNoDash = str_replace(['-', '/'], '', $verificationKey);

            $matchBirth = ($formattedBirth === $verificationKey || $rawBirthNoDash === $inputNoDash);
            $matchKk = ($localStudent->no_kk && $localStudent->no_kk === $verificationKey);

            if (! $matchBirth && ! $matchKk) {
                return [
                    'success' => false,
                    'message' => 'Verifikasi tanggal lahir / Nomor KK tidak cocok dengan data ananda.',
                ];
            }
        }

        // Tautkan ke akun wali murid
        $parent->students()->syncWithoutDetaching([
            $localStudent->id => [
                'relationship' => 'wali',
                'is_primary' => false,
            ],
        ]);

        // Jadikan anak aktif
        $parent->update([
            'active_student_id' => $localStudent->id,
        ]);

        return [
            'success' => true,
            'message' => "Alhamdulillah, ananda {$localStudent->name} ({$localStudent->unit_label}) berhasil dihubungkan ke akun Anda.",
            'student' => $localStudent,
        ];
    }

    /**
     * Format dan normalisasi nomor WhatsApp / telepon.
     */
    protected function cleanPhoneNumber(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $cleaned = preg_replace('/[^\d]/', '', $phone);
        if (! $cleaned || strlen($cleaned) < 8) {
            return null;
        }

        // Ubah 62... jadi 08...
        if (str_starts_with($cleaned, '62')) {
            $cleaned = '0' . substr($cleaned, 2);
        }

        return $cleaned;
    }

    /**
     * Validasi dan sanitasi email.
     */
    protected function cleanEmail(?string $email): ?string
    {
        if (! $email) {
            return null;
        }

        $email = trim(strtolower($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return null;
    }
}
