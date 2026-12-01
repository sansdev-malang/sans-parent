<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'app_name',
        'app_short_name',
        'app_tagline',
        'login_hero_title',
        'login_hero_subtitle',
        'app_logo',
        'login_logo',
        'app_logo_text',
        'app_favicon',
        'copyright_text',
        'foundation_name',
        'foundation_legal',
        'foundation_address',
        'foundation_phone',
        'foundation_email',
        'foundation_website',
        'foundation_logo',
        'helpdesk_whatsapp',
        'helpdesk_hours',
        'show_demo_accounts',
        'login_bg_type',
        'login_bg_gradient',
        'login_bg_image',
        'login_bg_video',
        'login_bg_overlay_opacity',
    ];

    protected $casts = [
        'login_bg_overlay_opacity' => 'integer',
        'show_demo_accounts' => 'boolean',
    ];

    /**
     * Mendapatkan data konfigurasi sistem global aktif (singleton pattern).
     */
    public static function getSettings(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'app_name' => 'SAANS Parent',
                'app_short_name' => 'SAANS',
                'app_tagline' => 'Portal Resmi Wali Murid Sekolah Alam Anak Saleh',
                'login_hero_title' => 'Mendampingi tumbuh kembang & prestasi ananda.',
                'login_hero_subtitle' => 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.',
                'app_logo_text' => 'SAANS',
                'copyright_text' => '© 2026 Yayasan Sekolah Alam Anak Saleh Malang. All rights reserved.',
                'foundation_name' => 'Yayasan Sekolah Alam Anak Saleh Malang',
                'foundation_legal' => 'KEMENKUMHAM RI AHU-0011983.AH.01.04.Tahun 2016',
                'foundation_address' => 'Jl. Arumba No. 31, Tunggulwulung, Kec. Lowokwaru, Kota Malang, Jawa Timur 65143',
                'foundation_phone' => '(0341) 487088',
                'foundation_email' => 'yayasan@sekolahanaksaleh.sch.id',
                'foundation_website' => 'https://sekolahanaksaleh.sch.id',
                'helpdesk_whatsapp' => '081234567890',
                'helpdesk_hours' => 'Senin - Jumat: 07.00 - 15.30 WIB',
                'show_demo_accounts' => true,
                'login_bg_type' => 'gradient',
                'login_bg_image' => null,
                'login_bg_video' => null,
                'login_bg_overlay_opacity' => 60,
            ]
        );
    }
}
