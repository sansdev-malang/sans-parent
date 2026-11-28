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
        'name',
        'nickname',
        'gender',
        'classroom',
        'academic_year',
        'birth_date',
        'birth_place',
        'photo_url',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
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

