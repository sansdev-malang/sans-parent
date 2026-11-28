<?php

namespace Database\Seeders;

use App\Models\PortalAnnouncement;
use App\Models\PortalSetting;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FamilySampleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ==========================================
        // 0. Pengaturan Sistem Global & Unit Sekolah
        // ==========================================
        SystemSetting::updateOrCreate(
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
            ]
        );

        // Data Unit Sekolah Resmi
        SchoolUnit::updateOrCreate(
            ['slug' => 'paud'],
            [
                'name' => 'PAUD / TK Anak Saleh',
                'short_name' => 'PAUD Anak Saleh',
                'level' => 'PAUD / TK',
                'npsn' => '69901234',
                'nss' => '001056104001',
                'headmaster' => 'Dra. Hj. Mike Supraptiwi, S.Psi, M.Pd.',
                'address' => 'Jl. Arumba No. 31 Malang',
                'phone' => '(0341) 487088',
                'email' => 'paud@sekolahanaksaleh.sch.id',
                'is_active' => true,
                'order' => 1,
            ]
        );

        SchoolUnit::updateOrCreate(
            ['slug' => 'sd'],
            [
                'name' => 'Sekolah Dasar Anak Saleh',
                'short_name' => 'SD Anak Saleh',
                'level' => 'SD / MI',
                'npsn' => '20539410',
                'nss' => '102056104008',
                'headmaster' => 'Andreas Setiyono, S.Pd.Gr., M.Kom.',
                'address' => 'Jl. Arumba No. 31 Malang',
                'phone' => '(0341) 487088',
                'email' => 'sd@sekolahanaksaleh.sch.id',
                'is_active' => true,
                'order' => 2,
            ]
        );

        SchoolUnit::updateOrCreate(
            ['slug' => 'smp'],
            [
                'name' => 'Sekolah Menengah Pertama Anak Saleh',
                'short_name' => 'SMP Anak Saleh',
                'level' => 'SMP / MTs',
                'npsn' => '69956789',
                'nss' => '202056104009',
                'headmaster' => 'Kepala SMP Anak Saleh',
                'address' => 'Jl. Arumba No. 31 Malang',
                'phone' => '(0341) 487088',
                'email' => 'smp@sekolahanaksaleh.sch.id',
                'is_active' => true,
                'order' => 3,
            ]
        );
        // ==========================================
        // 1. Akun Super Admin & Admin Unit
        // ==========================================

        // Super Admin (Yayasan Anak Saleh) - Akses Penuh Semua Unit
        User::updateOrCreate(
            ['email' => 'superadmin@sans.dev'],
            [
                'name' => 'Super Admin Yayasan',
                'role' => 'super_admin',
                'unit' => null,
                'phone' => '081111111111',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Admin Unit PAUD
        User::updateOrCreate(
            ['email' => 'admin-paud@sans.dev'],
            [
                'name' => 'Admin Unit PAUD',
                'role' => 'admin',
                'unit' => 'paud',
                'phone' => '081222222222',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Admin Unit SD
        User::updateOrCreate(
            ['email' => 'admin-sd@sans.dev'],
            [
                'name' => 'Admin Unit SD',
                'role' => 'admin',
                'unit' => 'sd',
                'phone' => '081333333333',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Admin Unit SMP
        User::updateOrCreate(
            ['email' => 'admin-smp@sans.dev'],
            [
                'name' => 'Admin Unit SMP',
                'role' => 'admin',
                'unit' => 'smp',
                'phone' => '081444444444',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // ==========================================
        // 2. Akun Wali Murid Contoh (Multi-Child)
        // ==========================================
        $parent = User::updateOrCreate(
            ['email' => 'ahmad.fauzi@example.com'],
            [
                'name' => 'Ir. H. Ahmad Fauzi, M.T.',
                'role' => 'parent',
                'unit' => null,
                'phone' => '081234567890',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Data Anak 1: SD Anak Saleh (Real: MUHAMMAD NADEEM ALFARIZI)
        $student1 = Student::updateOrCreate(
            ['nis' => '2293'],
            [
                'unit' => 'sd',
                'unit_label' => 'SD Anak Saleh',
                'nisn' => '3195727699',
                'name' => 'MUHAMMAD NADEEM ALFARIZI',
                'nickname' => 'Nadeem',
                'gender' => 'L',
                'classroom' => 'IIA - Giok',
                'academic_year' => '2026/2027',
                'birth_date' => '2019-11-28',
                'birth_place' => 'Malang',
                'status' => 'active',
            ]
        );

        // Data Anak 2: SMP Anak Saleh (Real: ABIDA AL ADIBA ANJANI)
        $student2 = Student::updateOrCreate(
            ['nis' => '26875001'],
            [
                'unit' => 'smp',
                'unit_label' => 'SMP Anak Saleh',
                'nisn' => '0131332112',
                'name' => 'ABIDA AL ADIBA ANJANI',
                'nickname' => 'Abida',
                'gender' => 'P',
                'classroom' => 'VII - Bilal bin Rabah',
                'academic_year' => '2026/2027',
                'birth_date' => '2013-05-15',
                'birth_place' => 'Malang',
                'status' => 'active',
            ]
        );

        // Data Anak 3: PAUD / TK Anak Saleh (Real: Adelard Adiramu Pratama Akbar)
        $student3 = Student::updateOrCreate(
            ['nis' => '26871001'],
            [
                'unit' => 'paud',
                'unit_label' => 'PAUD / TK Anak Saleh',
                'nisn' => '3229272966',
                'name' => 'Adelard Adiramu Pratama Akbar',
                'nickname' => 'Ael',
                'gender' => 'L',
                'classroom' => 'TK B - Lebah Ceria',
                'academic_year' => '2026/2027',
                'birth_date' => '2021-12-07',
                'birth_place' => 'Malang',
                'status' => 'active',
            ]
        );

        // Hubungkan ke Wali Murid
        $parent->students()->syncWithoutDetaching([
            $student1->id => ['relationship' => 'ayah', 'is_primary' => true],
            $student2->id => ['relationship' => 'ayah', 'is_primary' => false],
            $student3->id => ['relationship' => 'ayah', 'is_primary' => false],
        ]);

        if (! $parent->active_student_id) {
            $parent->update(['active_student_id' => $student1->id]);
        }

        // ==========================================
        // 3. Konfigurasi Awal Portal Settings Per Unit
        // ==========================================
        foreach (['paud', 'sd', 'smp'] as $u) {
            PortalSetting::updateOrCreate(
                ['unit' => $u],
                [
                    'features' => PortalSetting::defaultFeatures(),
                    'contact_whatsapp' => match ($u) {
                        'paud' => '081234567891',
                        'sd' => '081234567892',
                        'smp' => '081234567893',
                    },
                    'contact_email' => "layanan-{$u}@sekolahanaksaleh.sch.id",
                    'announcement_banner' => "Selamat datang di Portal Resmi Wali Murid {$u} Anak Saleh. Pantau perkembangan putra-putri Anda secara berkala.",
                    'is_maintenance' => false,
                ]
            );
        }

        // ==========================================
        // 4. Contoh Pengumuman Broadcast Portal
        // ==========================================
        PortalAnnouncement::updateOrCreate(
            ['title' => 'Pemberitahuan Distribusi Rapor Digital Semester Ganjil'],
            [
                'unit' => 'all',
                'content' => 'Dokumen resmi Rapor Digital Semester Ganjil telah disahkan dan dapat diunduh langsung melalui menu Rapor Digital di portal ini.',
                'category' => 'Akademik',
                'is_pinned' => true,
                'published_at' => now(),
            ]
        );

        PortalAnnouncement::updateOrCreate(
            ['title' => 'Sosialisasi Metode Pembelajaran Bilqolam SD & SMP'],
            [
                'unit' => 'sd',
                'content' => 'Pengembangan munaqasyah dan tahfizh Al-Quran juz 30 menggunakan modul Bilqolam edisi terbaru mulai aktif diujikan.',
                'category' => 'Kegiatan',
                'is_pinned' => false,
                'published_at' => now(),
            ]
        );
    }
}
