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
#[Fillable(['name', 'email', 'role', 'unit', 'phone', 'password', 'active_student_id', 'email_verified_at'])]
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
        if ($this->active_student_id && $this->relationLoaded('activeStudent') && $this->activeStudent) {
            return $this->activeStudent;
        }

        if ($this->active_student_id) {
            $student = $this->activeStudent()->first();
            if ($student) {
                return $student;
            }
        }

        return $this->students()->first();
    }
}
