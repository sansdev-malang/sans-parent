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
     * Default konfigurasi fitur modul portal
     */
    public static function defaultFeatures(): array
    {
        return [
            'reports' => true,      // Rapor Digital Resmi
            'attendance' => true,   // Presensi & Kehadiran
            'permits' => true,      // Surat Izin Digital
            'finance' => true,      // Tagihan & SPP
            'canteen' => true,      // Kantin Sehat & Uang Saku
            'pickup' => true,       // Penjemputan & Delegasi
            'journal' => true,      // Jurnal Belajar
            'cbt' => true,          // Evaluasi & Nilai CBT
            'ddtk' => true,         // Tumbuh Kembang & Kesehatan
        ];
    }

    /**
     * Mendapatkan pengaturan untuk unit tertentu (fallback ke default jika belum ada)
     */
    public static function getForUnit(string $unit): self
    {
        return static::firstOrCreate(
            ['unit' => strtolower($unit)],
            [
                'features' => static::defaultFeatures(),
                'contact_whatsapp' => '081234567890',
                'contact_email' => "admin-{$unit}@sekolahanaksaleh.sch.id",
                'announcement_banner' => null,
                'is_maintenance' => false,
            ]
        );
    }
}
