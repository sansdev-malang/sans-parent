<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalAnnouncement extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit',
        'title',
        'content',
        'category',
        'is_pinned',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope pengumuman yang relevan untuk unit tertentu atau pengumuman global ('all')
     */
    public function scopeForUnit($query, ?string $unit)
    {
        if (! $unit) {
            return $query;
        }

        return $query->where(function ($q) use ($unit) {
            $q->where('unit', 'all')
                ->orWhere('unit', strtolower($unit));
        });
    }
}
