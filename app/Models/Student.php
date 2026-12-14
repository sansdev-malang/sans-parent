<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit',
        'unit_label',
        'sub_unit',
        'unit_student_id',
        'nis',
        'nisn',
        'nik',
        'person_key',
        'no_kk',
        'name',
        'nickname',
        'gender',
        'classroom',
        'classrooms',
        'academic_year',
        'birth_date',
        'birth_place',
        'photo_url',
        'status',
        'graduation_year',
        'diploma_number',
        'continued_school',
        'graduated_at',
        'parent_name',
        'parent_phone',
        'parent_email',
    ];

    protected $appends = [
        'is_alumni',
        'status_label',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'graduated_at' => 'date',
            'unit_student_id' => 'integer',
            'classrooms' => 'array',
        ];
    }

    /**
     * Selalu resolusi label unit berdasarkan Nama Resmi Lembaga dari tabel school_units.
     */
    public function getUnitLabelAttribute(?string $value): string
    {
        $unit = (string) ($this->attributes['unit'] ?? '');

        return SchoolUnit::officialNameFor($unit, $value);
    }

    /**
     * Scope filter siswa berdasarkan nama rombel utama maupun daftar rombel multi-kelas.
     */
    public function scopeInClassroom($query, string $classroom)
    {
        return $query->where(function ($q) use ($classroom) {
            $q->where('classroom', $classroom)
                ->orWhereJsonContains('classrooms', $classroom);
        });
    }

    /**
     * Daftar lengkap rombel siswa (menggabungkan rombel utama + daycare/TPA + TPQ tanpa duplikat).
     *
     * @return array<int, string>
     */
    public function resolvedClassrooms(): array
    {
        $clean = [];
        $primary = trim((string) $this->classroom);
        if ($primary !== '' && $primary !== '-') {
            $clean[] = $primary;
        }

        if (is_array($this->classrooms)) {
            foreach ($this->classrooms as $item) {
                $name = trim((string) $item);
                if ($name !== '' && $name !== '-' && ! in_array($name, $clean, true)) {
                    $clean[] = $name;
                }
            }
        }

        return $clean;
    }

    /**
     * Menyusun daftar nama rombel dari baris siswa di database unit (termasuk PAUD Daycare/TPA & TPQ).
     *
     * @param  array<int, string>  $classroomsMap
     * @return array<int, string>
     */
    public static function resolveUnitClassrooms(string $unit, ?object $unitStudent, array $classroomsMap = []): array
    {
        if (! $unitStudent) {
            return [];
        }

        $unit = strtolower(trim($unit));
        $lookupName = static function (?int $cid) use ($unit, $classroomsMap): ?string {
            if (! $cid) {
                return null;
            }
            if (isset($classroomsMap[$cid])) {
                return $classroomsMap[$cid];
            }
            $row = DB::connection($unit)->table('classrooms')->where('id', $cid)->first();

            return $row ? static::formatClassroomName($row, $unit) : null;
        };

        $list = [];
        $push = static function (?string $name) use (&$list): void {
            $clean = trim((string) $name);
            if ($clean !== '' && $clean !== '-' && ! in_array($clean, $list, true)) {
                $list[] = $clean;
            }
        };

        $primary = ! empty($unitStudent->classroom_id) ? $lookupName((int) $unitStudent->classroom_id) : null;
        $push($primary ?: ($unitStudent->classroom ?? null));

        if ($unit === 'paud') {
            if (! empty($unitStudent->daycare_classroom_id)) {
                $push($lookupName((int) $unitStudent->daycare_classroom_id));
            }
            if (! empty($unitStudent->tpq_classroom_id)) {
                $push($lookupName((int) $unitStudent->tpq_classroom_id));
            } elseif (! empty($unitStudent->is_tpq)) {
                $tpqFallback = collect($classroomsMap)->first(fn ($n) => stripos((string) $n, 'TPQ') !== false) ?: 'TPQ';
                $push($tpqFallback);
            }
        }

        return $list;
    }

    /**
     * Normalisasi status siswa dari database unit ke status standar portal.
     */
    public static function normalizeUnitStatus(?string $rawStatus): string
    {
        $val = strtolower(trim((string) $rawStatus));

        return match ($val) {
            'lulus', 'graduated', 'alumni' => 'graduated',
            'mutasi', 'mutasi_keluar', 'keluar', 'moved', 'drop_out', 'nonaktif', 'non_aktif' => 'moved',
            default => 'active',
        };
    }

    /**
     * Menghasilkan kunci identitas anak yang konsisten lintas jenjang (KB/TK -> SD -> SMP).
     */
    public static function buildPersonKey(?string $nik, ?string $nisn, string $name, ?string $birthDate): string
    {
        $cleanNik = preg_replace('/\D/', '', (string) $nik);
        if (strlen($cleanNik) >= 12) {
            return 'nik_' . $cleanNik;
        }

        $cleanNisn = preg_replace('/\D/', '', (string) $nisn);
        if (strlen($cleanNisn) >= 8) {
            return 'nisn_' . $cleanNisn;
        }

        $normName = strtolower(trim(preg_replace('/\s+/', ' ', $name)));
        $dob = $birthDate ? substr((string) $birthDate, 0, 10) : '';

        return 'child_' . sha1($normName . '|' . $dob);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isGraduated(): bool
    {
        return $this->status === 'graduated';
    }

    public function isAlumni(): bool
    {
        return in_array($this->status, ['graduated', 'moved'], true);
    }

    public function getIsAlumniAttribute(): bool
    {
        return $this->isAlumni();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'graduated' => 'Lulus / Alumni',
            'moved' => 'Mutasi / Pindah',
            default => 'Siswa Aktif',
        };
    }

    /**
     * Mengambil seluruh enrollment (jenjang PAUD/SD/SMP) untuk anak yang sama.
     */
    public function samePersonEnrollments(): Collection
    {
        if (empty($this->person_key)) {
            return collect([$this]);
        }

        $unitOrder = ['smp' => 1, 'sd' => 2, 'paud' => 3];

        return static::where('person_key', $this->person_key)
            ->get()
            ->sortBy(function (self $s) use ($unitOrder) {
                $statusRank = $s->status === 'active' ? 0 : 1;
                $unitRank = $unitOrder[strtolower((string) $s->unit)] ?? 9;

                return "{$statusRank}_{$unitRank}_{$s->id}";
            })
            ->values();
    }

    /**
     * Sinkronisasi status, kelas, dan data kelulusan langsung dari database unit (tanpa cron).
     */
    public function syncFromUnitDatabase(): void
    {
        $unit = strtolower((string) $this->unit);
        if (! in_array($unit, ['paud', 'sd', 'smp'], true) || empty($this->nis)) {
            return;
        }

        try {
            $dbConn = UnitDatabaseConnection::where('unit_key', $unit)->first();
            if ($dbConn) {
                $dbConn->applyRuntimeConfig();
            }

            $unitStudent = DB::connection($unit)->table('students')
                ->where('nis', $this->nis)
                ->first();

            if (! $unitStudent) {
                return;
            }

            $resolvedClassrooms = static::resolveUnitClassrooms($unit, $unitStudent);
            $classroomName = $resolvedClassrooms[0] ?? $this->classroom;

            $academicYear = $this->academic_year;
            if (! empty($unitStudent->academic_year_id)) {
                $ay = DB::connection($unit)->table('academic_years')->where('id', $unitStudent->academic_year_id)->first();
                if ($ay && ! empty($ay->name)) {
                    $academicYear = (string) $ay->name;
                }
            }

            $newStatus = static::normalizeUnitStatus($unitStudent->status ?? 'aktif');
            $nik = ! empty($unitStudent->nik) ? (string) $unitStudent->nik : $this->nik;
            $nisn = ! empty($unitStudent->nisn) ? (string) $unitStudent->nisn : $this->nisn;
            $studentName = trim((string) ($unitStudent->full_name ?: $this->name));
            $birthDateStr = $unitStudent->birth_date
                ? substr((string) $unitStudent->birth_date, 0, 10)
                : $this->birth_date?->format('Y-m-d');
            $unitPhoto = $unitStudent->student_photo_url ?? ($unitStudent->photo_url ?? null);

            $updates = [
                'unit_student_id' => $unitStudent->id,
                'sub_unit' => $unitStudent->sub_unit ?? $this->sub_unit,
                'name' => $studentName ?: $this->name,
                'nickname' => $unitStudent->nickname ?: $this->nickname,
                'nik' => $nik,
                'nisn' => $nisn,
                'no_kk' => ! empty($unitStudent->no_kk) ? (string) $unitStudent->no_kk : $this->no_kk,
                'gender' => ! empty($unitStudent->gender)
                    ? (in_array(strtolower(trim((string) $unitStudent->gender)), ['l', 'laki-laki', 'male'], true) ? 'L' : 'P')
                    : $this->gender,
                'birth_place' => $unitStudent->birth_place ?: $this->birth_place,
                'birth_date' => $birthDateStr ?: $this->birth_date,
                'person_key' => static::buildPersonKey($nik, $nisn, $studentName, $birthDateStr),
                'classroom' => $classroomName ?: $this->classroom,
                'classrooms' => ! empty($resolvedClassrooms) ? $resolvedClassrooms : ($this->resolvedClassrooms()),
                'academic_year' => $academicYear,
                'photo_url' => ! empty($unitPhoto) ? (string) $unitPhoto : $this->photo_url,
                'status' => $newStatus,
                'graduation_year' => $unitStudent->graduation_year ?? $this->graduation_year,
                'diploma_number' => $unitStudent->diploma_number ?? $this->diploma_number,
                'continued_school' => $unitStudent->continued_school ?? $this->continued_school,
            ];

            $this->update($updates);
        } catch (\Throwable $e) {
            // Biarkan silent fallback ke data lokal jika koneksi unit sedang tidak tersedia
        }
    }

    /**
     * Format nama rombel agar menyertakan kode kelas (misal "1A Berlian", "7 Samudra Pasai").
     */
    public static function formatClassroomName(?object $classroom, string $unit = 'sd'): string
    {
        if (! $classroom) {
            return '-';
        }

        $code = trim((string) ($classroom->code ?? ''));
        $name = trim((string) ($classroom->name ?? ''));
        $unit = strtolower(trim($unit));

        if ($unit === 'paud') {
            return $name ?: ($code ?: '-');
        }

        if ($code !== '' && $name !== '' && stripos($name, $code) === false) {
            return "{$code} {$name}";
        }

        return $name ?: ($code ?: '-');
    }

    /**
     * Resolusi URL media (foto siswa / logo unit) agar tetap tampil baik tersimpan lokal, di storage unit, maupun URL eksternal.
     */
    public static function resolveMediaUrl(?string $rawPath, string $unit = 'sd'): ?string
    {
        $raw = trim((string) $rawPath);
        if ($raw === '') {
            return null;
        }

        if (filter_var($raw, FILTER_VALIDATE_URL)) {
            return $raw;
        }

        $rel = ltrim((string) preg_replace('#^/?storage/#', '', ltrim($raw, '/')), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }

        if (Storage::disk('public')->exists($rel)) {
            return '/storage/' . $rel;
        }

        $unit = strtolower(trim($unit));
        if (in_array($unit, ['paud', 'sd', 'smp'], true)) {
            $unitFile = base_path("../sans-{$unit}/storage/app/public/{$rel}");
            if (is_file($unitFile)) {
                return "/unit-media/{$unit}/{$rel}";
            }
        }

        return '/storage/' . $rel;
    }

    /**
     * Salin file media yang diunggah di Portal ke storage publik unit terkait (jika satu server) agar tampil juga di SIM Unit & PDF.
     */
    public static function mirrorFileToUnitStorage(string $unit, string $relativePath, string $absoluteSourcePath): void
    {
        $unit = strtolower(trim($unit));
        if (! in_array($unit, ['paud', 'sd', 'smp'], true) || ! is_file($absoluteSourcePath)) {
            return;
        }

        try {
            $unitPublicRoot = base_path("../sans-{$unit}/storage/app/public");
            if (! is_dir($unitPublicRoot)) {
                return;
            }

            $destPath = $unitPublicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($relativePath, '/'));
            $destDir = dirname($destPath);
            if (! is_dir($destDir)) {
                @mkdir($destDir, 0775, true);
            }
            @copy($absoluteSourcePath, $destPath);
        } catch (\Throwable) {
        }
    }

    /**
     * Aksesor dinamis untuk foto siswa jika tersimpan di SIM unit atau SPMB
     */
    public function getPhotoUrlAttribute($value): ?string
    {
        $unit = strtolower((string) ($this->unit ?? 'sd'));
        if (! empty($value)) {
            return static::resolveMediaUrl((string) $value, $unit);
        }

        try {
            if (in_array($unit, ['paud', 'sd', 'smp'], true)) {
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('nis', $this->nis)
                    ->first();
                if ($unitStudent) {
                    $candPhoto = $unitStudent->student_photo_url ?? ($unitStudent->photo_url ?? null);
                    if ($candPhoto) {
                        return static::resolveMediaUrl((string) $candPhoto, $unit);
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    /**
     * Relasi ke wali murid (Parent Users).
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student')
            ->withPivot('relationship', 'is_primary')
            ->withTimestamps();
    }
}
