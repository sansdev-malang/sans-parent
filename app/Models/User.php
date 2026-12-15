<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $role
 * @property string|null $unit
 * @property string|null $phone
 * @property string|null $avatar
 * @property int|null $active_student_id
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'role', 'unit', 'phone', 'avatar', 'password', 'active_student_id', 'email_verified_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Memeriksa apakah user adalah Super Admin (Yayasan).
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Memeriksa apakah user adalah Admin Unit (PAUD / SD / SMP).
     */
    public function isUnitAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Memeriksa apakah user memiliki hak akses admin (Super Admin atau Admin Unit).
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin']);
    }

    /**
     * Memeriksa apakah user adalah Wali Murid.
     */
    public function isParent(): bool
    {
        return $this->role === 'parent' || empty($this->role);
    }

    /**
     * Memeriksa otorisasi apakah user bisa mengakses unit tertentu.
     */
    public function canAccessUnit(?string $targetUnit): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $targetUnit || $targetUnit === 'all') {
            return false;
        }

        return strtolower((string) $this->unit) === strtolower($targetUnit);
    }

    /**
     * Relasi ke seluruh anak yang diasuh wali murid (Multi-Child).
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student')
            ->withPivot('relationship', 'is_primary')
            ->withTimestamps();
    }

    /**
     * Anak yang sedang aktif dipilih dalam portal.
     */
    public function activeStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'active_student_id');
    }

    /**
     * Mendapatkan anak aktif atau default ke anak pertama jika belum diset.
     */
    public function currentStudent(): ?Student
    {
        if ($this->isAdmin()) {
            $impersonatedId = session('impersonating_student_id');
            if (! $impersonatedId) {
                return null;
            }

            $impersonated = Student::find($impersonatedId);
            if ($impersonated && $this->canAccessUnit($impersonated->unit)) {
                return $impersonated;
            }

            return null;
        }

        if ($this->active_student_id && $this->relationLoaded('activeStudent') && $this->activeStudent) {
            return $this->activeStudent;
        }

        if ($this->active_student_id) {
            $student = $this->activeStudent()->first();
            if ($student) {
                return $student;
            }
        }

        return $this->students()
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->first();
    }

    /**
     * Mengelompokkan siswa berdasarkan person_key agar anak yang sama lintas jenjang (KB/TK -> SD -> SMP)
     * tampil sebagai 1 anak dengan daftar enrollments.
     */
    public function groupedStudentsForPortal(?Student $activeStudent = null): array
    {
        $all = $this->students()->get();

        return static::groupEnrollmentsByPerson($all, $activeStudent);
    }

    /**
     * Helper statis untuk menyatukan daftar enrollment menjadi daftar anak unik per person_key.
     *
     * @param  iterable<int, Student>  $enrollments
     */
    public static function groupEnrollmentsByPerson(iterable $enrollments, ?Student $activeStudent = null): array
    {
        $unitRankMap = ['smp' => 1, 'sd' => 2, 'paud' => 3];
        $grouped = [];

        foreach ($enrollments as $st) {
            $key = $st->person_key ?: ('student_' . $st->id);
            $grouped[$key][] = $st;
        }

        $result = [];
        foreach ($grouped as $items) {
            usort($items, function (Student $a, Student $b) use ($unitRankMap) {
                $statusDiff = ($a->status === 'active' ? 0 : 1) <=> ($b->status === 'active' ? 0 : 1);
                if ($statusDiff !== 0) {
                    return $statusDiff;
                }
                $rankA = $unitRankMap[strtolower((string) $a->unit)] ?? 9;
                $rankB = $unitRankMap[strtolower((string) $b->unit)] ?? 9;

                return $rankA <=> $rankB ?: ($b->id <=> $a->id);
            });

            // Jika activeStudent berada di grup ini, jadikan representasi utama grup ini
            $primary = collect($items)->first(fn (Student $s) => $activeStudent && $s->id === $activeStudent->id) ?? $items[0];

            $serialized = $primary->toArray();
            $serialized['has_active_enrollment'] = collect($items)->contains(fn (Student $s) => $s->status === 'active');
            $serialized['is_alumni'] = ! $serialized['has_active_enrollment'];
            $serialized['enrollments'] = collect($items)->map(fn (Student $e) => [
                'id' => $e->id,
                'unit' => $e->unit,
                'unit_label' => $e->unit_label ?: strtoupper((string) $e->unit),
                'sub_unit' => $e->sub_unit,
                'nis' => $e->nis,
                'classroom' => $e->classroom,
                'academic_year' => $e->academic_year,
                'status' => $e->status,
                'status_label' => $e->status_label,
                'is_alumni' => $e->is_alumni,
                'graduation_year' => $e->graduation_year,
                'continued_school' => $e->continued_school,
            ])->values()->all();

            $result[] = $serialized;
        }

        return $result;
    }
}
