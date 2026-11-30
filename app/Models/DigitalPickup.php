<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalPickup extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'unit',
        'nis',
        'student_name',
        'classroom',
        'user_id',
        'parent_name',
        'parent_phone',
        'pickup_method',
        'picker_name',
        'vehicle_plate',
        'notes',
        'pickup_date',
        'pickup_time_limit',
        'status',
        'called_at',
        'called_by',
        'call_count',
        'completed_at',
        'confirmed_by',
    ];

    protected $casts = [
        'pickup_date' => 'date',
        'called_at' => 'datetime',
        'completed_at' => 'datetime',
        'call_count' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label metode penjemputan dalam bahasa Indonesia.
     */
    public function getMethodLabelAttribute(): string
    {
        return match ($this->pickup_method) {
            'self' => 'Dijemput Sendiri',
            'ojol' => 'Ojek Online',
            'shuttle' => 'Antar Jemput',
            'other' => 'Lainnya',
            default => 'Dijemput Sendiri',
        };
    }

    /**
     * Label status penjemputan.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Penjemputan',
            'called' => 'Sedang Dipanggil',
            'completed' => 'Selesai Dijemput',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu Penjemputan',
        };
    }
}
