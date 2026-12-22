<?php

namespace App\Http\Controllers;

use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Response;

class StudentDossierController extends Controller
{
    /**
     * Menampilkan lembar Buku Induk & Data Pokok Murid (Dossier) ala tampilan kertas A4 SPMB.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        if (! $student) {
            return mobile_inertia('Student/Dossier', [
                'hasStudent' => false,
                'student' => null,
                'dossier' => null,
                'schoolInfo' => null,
            ]);
        }

        $student->syncFromUnitDatabase();
        $unit = strtolower((string) ($student->unit ?? 'sd'));
        $unitStudent = null;
        $classroom = null;
        $academicYear = null;

        try {
            if (! empty($student->nis)) {
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('nis', $student->nis)
                    ->first();
            }

            if (! $unitStudent && ! empty($student->name)) {
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('full_name', 'like', '%'.$student->name.'%')
                    ->first();
            }

            if ($unitStudent && ! empty($unitStudent->classroom_id)) {
                $classroom = DB::connection($unit)->table('classrooms')
                    ->where('id', $unitStudent->classroom_id)
                    ->first();
            }

            if ($unitStudent && ! empty($unitStudent->academic_year_id)) {
                $academicYear = DB::connection($unit)->table('academic_years')
                    ->where('id', $unitStudent->academic_year_id)
                    ->first();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // Susun Informasi Unit Sekolah & Kop Surat
        $schoolInfo = $this->resolveSchoolInfo($unit, $student);

        // Susun Data Dossier Lengkap
        $dossier = $this->buildDossierData($unitStudent, $student, $classroom, $academicYear);

        return mobile_inertia('Student/Dossier', [
            'hasStudent' => true,
            'unit' => $unit,
            'schoolInfo' => $schoolInfo,
            'dossier' => $dossier,
        ]);
    }

    /**
     * Memperbarui data Buku Induk Siswa dari Portal Wali Murid ke Database Unit Sekolah.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        if (! $student || empty($student->nis)) {
            return back()->with('error', 'Data siswa tidak valid.');
        }

        if ($student->isAlumni()) {
            return back()->with('error', "Buku Induk dalam Mode Arsip (status: {$student->status_label}) dan tidak dapat diubah oleh wali murid.");
        }

        $unit = strtolower((string) ($student->unit ?? 'sd'));

        $validated = $request->validate([
            // Identitas Pribadi
            'nickname' => 'nullable|string|max:50',
            'birth_certificate_no' => 'nullable|string|max:100',
            'nik' => 'nullable|string|max:30',
            'no_kk' => 'nullable|string|max:30',
            'nisn' => 'nullable|string|max:30',
            'gender' => 'nullable|string|in:L,P',
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'religion' => 'nullable|string|max:50',
            'citizenship' => 'nullable|string|max:50',
            'child_number' => 'nullable|integer|min:1|max:20',
            'siblings_count' => 'nullable|integer|min:0|max:20',
            'home_language' => 'nullable|string|max:50',
            'special_needs_type' => 'nullable|string|max:100',

            // Data Fisik & Kesehatan
            'blood_type' => 'nullable|string|max:5',
            'height' => 'nullable|numeric|min:30|max:250',
            'weight' => 'nullable|numeric|min:3|max:200',
            'frequent_disease' => 'nullable|string|max:255',
            'severe_disease_history' => 'nullable|string|max:255',

            // Domisili & Tempat Tinggal
            'address' => 'nullable|string|max:255',
            'rt' => 'nullable|string|max:10',
            'rw' => 'nullable|string|max:10',
            'dusun' => 'nullable|string|max:100',
            'village' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'living_with' => 'nullable|string|max:50',
            'transportation' => 'nullable|string|max:50',

            // Data Orang Tua (Ayah)
            'father_name' => 'nullable|string|max:150',
            'father_nik' => 'nullable|string|max:30',
            'father_birth_place' => 'nullable|string|max:100',
            'father_birth_date' => 'nullable|date',
            'father_education' => 'nullable|string|max:50',
            'father_job' => 'nullable|string|max:100',
            'father_income' => 'nullable|string|max:100',
            'father_phone' => 'nullable|string|max:30',

            // Data Orang Tua (Ibu)
            'mother_name' => 'nullable|string|max:150',
            'mother_nik' => 'nullable|string|max:30',
            'mother_birth_place' => 'nullable|string|max:100',
            'mother_birth_date' => 'nullable|date',
            'mother_education' => 'nullable|string|max:50',
            'mother_job' => 'nullable|string|max:100',
            'mother_income' => 'nullable|string|max:100',
            'mother_phone' => 'nullable|string|max:30',

            // Kontak Darurat & Minat
            'emergency_contact_name' => 'nullable|string|max:100',
            'emergency_contact_phone' => 'nullable|string|max:30',
            'emergency_contact_relation' => 'nullable|string|max:50',
            'student_hobby' => 'nullable|string|max:150',
            'student_aspiration' => 'nullable|string|max:150',

            // File Pas Foto Siswa (Bila diupload)
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:3072',
        ]);

        try {
            // Upload Foto jika ada (simpan ke storage portal + mirror ke storage unit terkait agar terbaca di kedua aplikasi)
            if ($request->hasFile('photo')) {
                $validated['student_photo_url'] = $this->storeAndSyncStudentPhoto($request->file('photo'), $student, $unit);
            }
            unset($validated['photo']);

            // Petakan kolom agar kompatibel dengan schema unit (PAUD / SD / SMP)
            $unitCols = Schema::connection($unit)->getColumnListing('students');
            $unitColSet = array_flip($unitCols);

            $rawUpdate = array_filter($validated, fn ($val) => $val !== null);
            $unitUpdate = [];

            $aliases = [
                'birth_certificate_no' => 'no_akta',
                'child_number' => 'child_order',
                'special_needs_type' => 'special_needs',
                'village' => 'kelurahan',
                'district' => 'kecamatan',
            ];

            $existingUnitStudent = null;
            if ($unit === 'paud') {
                $existingUnitStudent = DB::connection($unit)->table('students')->where('nis', $student->nis)->first();
            }

            $extraFamily = [];
            $extraHealth = [];

            foreach ($rawUpdate as $field => $value) {
                if (isset($unitColSet[$field])) {
                    $unitUpdate[$field] = $value;

                    continue;
                }

                $altField = $aliases[$field] ?? null;
                if ($altField && isset($unitColSet[$altField])) {
                    $unitUpdate[$altField] = $value;

                    continue;
                }

                if ($field === 'home_language' && isset($unitColSet['family_data'])) {
                    $extraFamily['home_language'] = $value;
                } elseif (in_array($field, ['frequent_disease', 'severe_disease_history'], true) && isset($unitColSet['health_habits'])) {
                    $extraHealth[$field] = $value;
                }
            }

            if (! empty($extraFamily) && isset($unitColSet['family_data'])) {
                $baseFamily = is_string($existingUnitStudent?->family_data ?? null)
                    ? (json_decode((string) $existingUnitStudent->family_data, true) ?: [])
                    : [];
                $unitUpdate['family_data'] = json_encode(array_merge($baseFamily, $extraFamily));
            }

            if (! empty($extraHealth) && isset($unitColSet['health_habits'])) {
                $baseHealth = is_string($existingUnitStudent?->health_habits ?? null)
                    ? (json_decode((string) $existingUnitStudent->health_habits, true) ?: [])
                    : [];
                $unitUpdate['health_habits'] = json_encode(array_merge($baseHealth, $extraHealth));
            }

            if (isset($unitColSet['photo_url']) && isset($rawUpdate['student_photo_url'])) {
                $unitUpdate['photo_url'] = $rawUpdate['student_photo_url'];
            }

            $unitUpdate['updated_at'] = now();

            // 1. Simpan ke Database Unit Sekolah
            DB::connection($unit)->table('students')
                ->where('nis', $student->nis)
                ->update($unitUpdate);

            // 2. Sinkronkan juga field terkait di tabel students lokal sans-parent
            $localSyncData = [];
            if (isset($validated['nickname'])) {
                $localSyncData['nickname'] = $validated['nickname'];
            }
            if (isset($validated['nik'])) {
                $localSyncData['nik'] = $validated['nik'];
            }
            if (isset($validated['nisn'])) {
                $localSyncData['nisn'] = $validated['nisn'];
            }
            if (isset($validated['no_kk'])) {
                $localSyncData['no_kk'] = $validated['no_kk'];
            }
            if (isset($validated['gender'])) {
                $localSyncData['gender'] = $validated['gender'];
            }
            if (isset($validated['birth_place'])) {
                $localSyncData['birth_place'] = $validated['birth_place'];
            }
            if (isset($validated['birth_date'])) {
                $localSyncData['birth_date'] = $validated['birth_date'];
            }
            if (isset($validated['student_photo_url'])) {
                $localSyncData['photo_url'] = $validated['student_photo_url'];
            }
            if (! empty($validated['father_name']) || ! empty($validated['mother_name'])) {
                $localSyncData['parent_name'] = $validated['father_name'] ?: ($validated['mother_name'] ?? $student->parent_name);
            }
            if (! empty($validated['father_phone']) || ! empty($validated['mother_phone'])) {
                $localSyncData['parent_phone'] = $validated['father_phone'] ?: ($validated['mother_phone'] ?? $student->parent_phone);
            }

            $newNik = $localSyncData['nik'] ?? $student->nik;
            $newNisn = $localSyncData['nisn'] ?? $student->nisn;
            $newBirthDate = $localSyncData['birth_date'] ?? $student->birth_date?->format('Y-m-d');
            $localSyncData['person_key'] = Student::buildPersonKey($newNik, $newNisn, (string) $student->name, $newBirthDate);

            if (! empty($localSyncData)) {
                $student->update($localSyncData);
            }

            return back()->with('success', 'Data Buku Induk Siswa berhasil diperbarui dan disinkronkan ke SIM sekolah.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal memperbarui data: '.$e->getMessage());
        }
    }

    /**
     * Unggah / ganti pas foto anak secara langsung dari Buku Induk.
     */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $student = $user?->currentStudent();

        if (! $student || empty($student->nis)) {
            return back()->with('error', 'Data siswa tidak valid.');
        }

        if ($student->isAlumni()) {
            return back()->with('error', "Buku Induk dalam Mode Arsip (status: {$student->status_label}) dan tidak dapat diubah oleh wali murid.");
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $unit = strtolower((string) ($student->unit ?? 'sd'));

        try {
            $photoPath = $this->storeAndSyncStudentPhoto($request->file('photo'), $student, $unit);

            $unitCols = Schema::connection($unit)->getColumnListing('students');
            $unitColSet = array_flip($unitCols);
            $unitUpdate = ['updated_at' => now()];

            if (isset($unitColSet['student_photo_url'])) {
                $unitUpdate['student_photo_url'] = $photoPath;
            }
            if (isset($unitColSet['photo_url'])) {
                $unitUpdate['photo_url'] = $photoPath;
            }

            if (count($unitUpdate) > 1) {
                DB::connection($unit)->table('students')
                    ->where('nis', $student->nis)
                    ->update($unitUpdate);
            }

            $student->update(['photo_url' => $photoPath]);

            return back()->with('success', 'Foto siswa berhasil diperbarui dan disinkronkan ke SIM sekolah.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengunggah foto siswa: '.$e->getMessage());
        }
    }

    private function storeAndSyncStudentPhoto(UploadedFile $file, Student $student, string $unit): string
    {
        $safeNis = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $student->nis);
        $safeExt = strtolower((string) $file->extension());
        if (! in_array($safeExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $safeExt = 'jpg';
        }

        $filename = 'photo_'.$safeNis.'_'.time().'.'.$safeExt;
        $path = $file->storeAs('students/photos', $filename, 'public');

        Student::mirrorFileToUnitStorage($unit, $path, Storage::disk('public')->path($path));

        return '/storage/'.$path;
    }

    /**
     * Menyusun data identitas sekolah dan alamat kop resmi dari SystemSetting, SchoolUnit, dan setting unit live.
     */
    protected function resolveSchoolInfo(string $unit, $student): array
    {
        $isPaud = ($unit === 'paud');
        $system = SystemSetting::getSettings();
        $schoolUnit = SchoolUnit::where('slug', $unit)->first();

        $unitSettings = [];
        try {
            if (Schema::connection($unit)->hasTable('settings')) {
                $unitSettings = DB::connection($unit)->table('settings')
                    ->whereIn('key', ['app_name', 'unit_name', 'app_logo', 'app_address', 'app_phone', 'app_email'])
                    ->pluck('value', 'key')
                    ->toArray();
            }
        } catch (\Throwable) {
        }

        $defaultSchoolName = match ($unit) {
            'paud' => 'KB-TK & Daycare Anak Saleh Malang',
            'smp' => 'SMP Anak Saleh Malang',
            default => 'SD Anak Saleh Malang',
        };

        $schoolName = $schoolUnit?->name
            ?: ($unitSettings['unit_name'] ?? null)
            ?: $defaultSchoolName;

        $address = $schoolUnit?->address
            ?: ($unitSettings['app_address'] ?? null)
            ?: ($isPaud
                ? 'Jl. Candi Panggung Indah No. 1-3, Mojolangu, Kec. Lowokwaru, Kota Malang, Jawa Timur 65142'
                : 'Jl. Arumba No. 31, Tunggulwulung, Kec. Lowokwaru, Kota Malang, Jawa Timur 65143');

        $phone = $schoolUnit?->phone
            ?: ($unitSettings['app_phone'] ?? null)
            ?: ($isPaud ? '(0341) 404848' : '(0341) 491410');

        $email = $schoolUnit?->email
            ?: ($unitSettings['app_email'] ?? null)
            ?: match ($unit) {
                'paud' => 'paud@sekolahanaksaleh.sch.id',
                'smp' => 'smp@sekolahanaksaleh.sch.id',
                default => 'sd@sekolahanaksaleh.sch.id',
            };

        $website = $system->foundation_website
            ? preg_replace('#^https?://#', '', (string) $system->foundation_website)
            : 'www.sekolahanaksaleh.sch.id';

        $unitLogoUrl = Student::resolveMediaUrl(
            $schoolUnit?->logo_url ?: ($unitSettings['app_logo'] ?? null),
            $unit
        );

        $foundationLogoRaw = $system->foundation_logo ?: ($system->app_logo ?: null);
        $foundationLogoUrl = $foundationLogoRaw
            ? Student::resolveMediaUrl((string) $foundationLogoRaw, $unit)
            : (file_exists(public_path('branding/logo_yayasan.png'))
                ? asset('branding/logo_yayasan.png')
                : asset('apple-touch-icon.png'));

        return [
            'foundation' => $system->foundation_name ?: 'Yayasan Pendidikan Anak Saleh Malang',
            'school_name' => $schoolName,
            'unit_code' => strtoupper($unit),
            'address' => $address,
            'phone' => $phone,
            'website' => $website,
            'email' => $email,
            'logo_url' => $unitLogoUrl ?: $foundationLogoUrl,
            'foundation_logo_url' => $foundationLogoUrl,
            'unit_logo_url' => $unitLogoUrl,
        ];
    }

    /**
     * Memetakan data siswa dari SIM unit ke dalam struktur Buku Induk yang rapi.
     */
    protected function buildDossierData($st, $parentStudent, $classroom, $academicYear): array
    {
        $unit = strtolower((string) ($parentStudent?->unit ?? 'sd'));

        // Pas Foto Siswa (resolusi lintas storage portal & unit + eksternal SPMB)
        $rawPhoto = $st?->student_photo_url ?? ($st?->photo_url ?? ($parentStudent?->photo_url ?? null));
        $photoUrl = Student::resolveMediaUrl($rawPhoto ? (string) $rawPhoto : null, $unit);

        $familyData = is_string($st?->family_data ?? null)
            ? (json_decode((string) $st->family_data, true) ?: [])
            : [];
        $healthHabits = is_string($st?->health_habits ?? null)
            ? (json_decode((string) $st->health_habits, true) ?: [])
            : [];

        $birthDateFormatted = '-';
        if (! empty($st?->birth_date)) {
            try {
                $birthDateFormatted = Carbon::parse($st->birth_date)->translatedFormat('d F Y');
            } catch (\Throwable $e) {
            }
        }

        $fatherBirthFormatted = '-';
        if (! empty($st?->father_birth_date)) {
            try {
                $fatherBirthFormatted = Carbon::parse($st->father_birth_date)->translatedFormat('d F Y');
            } catch (\Throwable $e) {
            }
        }

        $motherBirthFormatted = '-';
        if (! empty($st?->mother_birth_date)) {
            try {
                $motherBirthFormatted = Carbon::parse($st->mother_birth_date)->translatedFormat('d F Y');
            } catch (\Throwable $e) {
            }
        }

        $classroomFullName = $classroom
            ? Student::formatClassroomName($classroom, $unit)
            : ($parentStudent?->classroom ?: '-');
        $academicYearName = $academicYear?->name ?? ($parentStudent?->academic_year ?: '-');

        return [
            // Identitas Pokok
            'full_name' => $st?->full_name ?? $parentStudent?->name ?? '-',
            'nickname' => $st?->nickname ?? $parentStudent?->nickname ?? '-',
            'gender' => $st?->gender ?? $parentStudent?->gender ?? '-',
            'gender_label' => (in_array(strtoupper((string) ($st?->gender ?? $parentStudent?->gender ?? '')), ['L', 'LAKI-LAKI'], true))
                ? 'Laki-laki (L)'
                : ((in_array(strtoupper((string) ($st?->gender ?? $parentStudent?->gender ?? '')), ['P', 'PEREMPUAN'], true)) ? 'Perempuan (P)' : '-'),
            'nis' => $st?->nis ?? $parentStudent?->nis ?? '-',
            'nisn' => $st?->nisn ?? $parentStudent?->nisn ?? '-',
            'nik' => $st?->nik ?? $parentStudent?->nik ?? '-',
            'no_kk' => $st?->no_kk ?? $parentStudent?->no_kk ?? '-',
            'birth_certificate_no' => $st?->birth_certificate_no ?? ($st?->no_akta ?? '-'),
            'birth_place' => $st?->birth_place ?? $parentStudent?->birth_place ?? '-',
            'birth_date' => $st?->birth_date ?? ($parentStudent?->birth_date?->format('Y-m-d')),
            'birth_date_formatted' => $birthDateFormatted,
            'religion' => $st?->religion ?? 'Islam',
            'citizenship' => $st?->citizenship ?? 'Indonesia (WNI)',
            'student_type' => $st?->student_type ?? 'REGULER',
            'special_needs_type' => $st?->special_needs_type ?? ($st?->special_needs ?? 'Tidak Ada (Reguler)'),
            'special_needs_notes' => $st?->special_needs_notes ?? ($st?->special_needs_detail ?? '-'),
            'child_number' => $st?->child_number ?? ($st?->child_order ?? 1),
            'siblings_count' => $st?->siblings_count ?? 1,
            'home_language' => $st?->home_language ?? ($familyData['home_language'] ?? 'Bahasa Indonesia'),
            'ethnic_group' => $st?->ethnic_group ?? ($familyData['ethnic_group'] ?? 'Jawa'),
            'photo_url' => $photoUrl,

            // Akademik & Rombel
            'classroom' => $classroomFullName,
            'academic_year' => $academicYearName,
            'enrolled_date' => $st?->enrolled_date ? Carbon::parse($st->enrolled_date)->translatedFormat('d F Y') : '-',
            'previous_school' => $st?->previous_school ?? '-',
            'previous_school_address' => $st?->previous_school_address ?? '-',

            // Fisik & Kesehatan
            'blood_type' => $st?->blood_type ?? '-',
            'weight' => $st?->weight ? $st->weight.' kg' : '-',
            'weight_num' => $st?->weight ?? '',
            'height' => $st?->height ? $st->height.' cm' : '-',
            'height_num' => $st?->height ?? '',
            'skin_color' => $st?->skin_color ?? '-',
            'hair_type' => $st?->hair_type ?? '-',
            'frequent_disease' => $st?->frequent_disease ?? ($healthHabits['frequent_disease'] ?? 'Tidak ada riwayat penyakit berat'),
            'severe_disease_history' => $st?->severe_disease_history ?? ($healthHabits['severe_disease_history'] ?? '-'),

            // Domisili
            'address' => $st?->address ?? '-',
            'rt' => $st?->rt ?? '-',
            'rw' => $st?->rw ?? '-',
            'dusun' => $st?->dusun ?? '-',
            'village' => $st?->village ?? ($st?->kelurahan ?? '-'),
            'district' => $st?->district ?? ($st?->kecamatan ?? '-'),
            'city' => $st?->city ?? 'Malang',
            'province' => $st?->province ?? 'Jawa Timur',
            'postal_code' => $st?->postal_code ?? '-',
            'living_with' => $st?->living_with ?? 'Bersama Orang Tua Kandung',
            'residence_status' => $st?->residence_status ?? 'Milik Sendiri',
            'transportation' => $st?->transportation ?? 'Kendaraan Pribadi / Antar Jemput',

            // Data Ayah
            'father_name' => $st?->father_name ?? '-',
            'father_nik' => $st?->father_nik ?? '-',
            'father_birth_place' => $st?->father_birth_place ?? '-',
            'father_birth_date' => $st?->father_birth_date ?? null,
            'father_birth_formatted' => $fatherBirthFormatted,
            'father_education' => $st?->father_education ?? '-',
            'father_job' => $st?->father_job ?? '-',
            'father_income' => $st?->father_income ?? '-',
            'father_phone' => $st?->father_phone ?? '-',

            // Data Ibu
            'mother_name' => $st?->mother_name ?? '-',
            'mother_nik' => $st?->mother_nik ?? '-',
            'mother_birth_place' => $st?->mother_birth_place ?? '-',
            'mother_birth_date' => $st?->mother_birth_date ?? null,
            'mother_birth_formatted' => $motherBirthFormatted,
            'mother_education' => $st?->mother_education ?? '-',
            'mother_job' => $st?->mother_job ?? '-',
            'mother_income' => $st?->mother_income ?? '-',
            'mother_phone' => $st?->mother_phone ?? ($st?->parent_phone ?? '-'),

            // Wali & Kontak Darurat
            'guardian_name' => $st?->guardian_name ?? '-',
            'guardian_relation' => $st?->guardian_relation ?? '-',
            'guardian_phone' => $st?->guardian_phone ?? '-',
            'emergency_contact_name' => $st?->emergency_contact_name ?? ($st?->father_name ?? $st?->mother_name ?? '-'),
            'emergency_contact_phone' => $st?->emergency_contact_phone ?? ($st?->mother_phone ?? $st?->father_phone ?? '-'),
            'emergency_contact_relation' => $st?->emergency_contact_relation ?? 'Orang Tua',

            // Minat & Harapan
            'student_hobby' => $st?->student_hobby ?? '-',
            'student_aspiration' => $st?->student_aspiration ?? '-',
        ];
    }
}
