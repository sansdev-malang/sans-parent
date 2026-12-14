<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'short_name',
        'level',
        'npsn',
        'nss',
        'headmaster',
        'address',
        'phone',
        'email',
        'logo_url',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /** @var array<string, string>|null */
    protected static ?array $officialNameCache = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::clearOfficialNameCache());
        static::deleted(fn () => static::clearOfficialNameCache());
    }

    public static function clearOfficialNameCache(): void
    {
        static::$officialNameCache = null;
    }

    /**
     * Mengambil Nama Resmi Lembaga dari master SchoolUnit berdasarkan slug unit.
     */
    public static function officialNameFor(?string $unit, ?string $fallback = null): string
    {
        $slug = strtolower(trim((string) $unit));
        if ($slug === '') {
            return $fallback ?: '';
        }

        if (static::$officialNameCache === null) {
            try {
                static::$officialNameCache = static::query()
                    ->get(['slug', 'name'])
                    ->mapWithKeys(fn (self $u) => [strtolower((string) $u->slug) => trim((string) $u->name)])
                    ->all();
            } catch (\Throwable) {
                static::$officialNameCache = [];
            }
        }

        $official = static::$officialNameCache[$slug] ?? '';
        if ($official !== '') {
            return $official;
        }

        return $fallback ?: strtoupper($slug);
    }
}
