<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortalSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit',
        'features',
        'contact_whatsapp',
        'contact_email',
        'announcement_banner',
        'is_maintenance',
    ];

    protected $casts = [
        'features' => 'array',
        'is_maintenance' => 'boolean',
    ];

    /**
     * Fitur yang sementara disembunyikan dari portal & konfigurasi admin.
     */
    public const HIDDEN_FEATURES = ['canteen'];

    public static function isFeatureHidden(string $feature): bool
    {
        return in_array($feature, self::HIDDEN_FEATURES, true);
    }

    /**
     * Default konfigurasi fitur modul portal sesuai unit sekolah.
     */
    public static function defaultFeatures(?string $unit = null): array
    {
        $slug = strtolower((string) $unit);

        $common = [
            'reports' => true,       // Rapor Digital Resmi
            'attendance' => true,    // Presensi & Kehadiran
            'permits' => true,       // Surat Izin Digital
            'pickup' => true,        // Digital Pickup & Delegasi
            'dossier' => true,       // Buku Induk Siswa
            'announcements' => true, // Pengumuman Sekolah
        ];

        if ($slug === 'paud') {
            return [
                ...$common,
                'journal' => true, // Jurnal Belajar & Feedback PAUD
                'ddtk' => true,    // Tumbuh Kembang DDTK PAUD
            ];
        }

        if ($slug !== '') {
            return [
                ...$common,
                'cbt' => true,     // Evaluasi & Nilai CBT (SD / SMP / non-PAUD)
            ];
        }

        return [
            ...$common,
            'journal' => true,
            'cbt' => true,
            'ddtk' => true,
        ];
    }

    /**
     * Mengembalikan daftar fitur aktif yang sudah digabung dengan default unit.
     */
    public function resolvedFeatures(): array
    {
        $defaults = static::defaultFeatures($this->unit);
        $stored = is_array($this->features) ? $this->features : [];

        $resolved = [];
        foreach ($defaults as $key => $defaultValue) {
            $resolved[$key] = array_key_exists($key, $stored)
                ? (bool) $stored[$key]
                : $defaultValue;
        }

        return $resolved;
    }

    /**
     * Mendapatkan pengaturan untuk unit tertentu (fallback ke default jika belum ada).
     */
    public static function getForUnit(string $unit): self
    {
        $slug = strtolower($unit);

        $setting = static::firstOrCreate(
            ['unit' => $slug],
            [
                'features' => static::defaultFeatures($slug),
                'contact_whatsapp' => '081234567890',
                'contact_email' => "admin-{$slug}@sekolahanaksaleh.sch.id",
                'announcement_banner' => null,
                'is_maintenance' => false,
            ]
        );

        $setting->features = $setting->resolvedFeatures();

        return $setting;
    }
}
