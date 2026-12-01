<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit',
        'unit_label',
        'nis',
        'nisn',
        'no_kk',
        'name',
        'nickname',
        'gender',
        'classroom',
        'academic_year',
        'birth_date',
        'birth_place',
        'photo_url',
        'status',
        'parent_name',
        'parent_phone',
        'parent_email',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /**
     * Aksesor dinamis untuk foto siswa jika tersimpan di SIM unit atau SPMB
     */
    public function getPhotoUrlAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        try {
            $unit = strtolower((string) $this->unit);
            if (in_array($unit, ['paud', 'sd', 'smp'])) {
                $unitStudent = \Illuminate\Support\Facades\DB::connection($unit)->table('students')
                    ->where('nis', $this->nis)
                    ->first();
                if ($unitStudent) {
                    $candPhoto = $unitStudent->photo_url ?: ($unitStudent->student_photo_url ?? null);
                    if ($candPhoto) {
                        return asset('storage/' . ltrim($candPhoto, '/'));
                    }
                }
            }
        } catch (\Throwable $e) {}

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
