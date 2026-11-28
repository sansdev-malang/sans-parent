<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama portal wali murid.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        // Data dummy kontekstual sesuai jenjang anak (PAUD / SD / SMP)
        $todayAttendance = [
            'date' => now()->translatedFormat('l, d F Y'),
            'status' => 'hadir', // hadir, sakit, izin, alpha
            'time_in' => '06:48 WIB',
            'time_out' => null,
            'note' => 'Tepat waktu via Fingerprint Gerbang Utama',
        ];

        // Jurnal harian sesuai unit
        $todayJournal = match ($student?->unit) {
            'paud' => [
                'theme' => 'Aku Cinta Bumi (Sentra Bahan Alam)',
                'teacher' => 'Ustadzah Fatimah, S.Pd.',
                'activities' => [
                    'Mengenal tekstur pasir basah dan kering',
                    'Murojaah Surat Al-Fil & Doa Sebelum Makan',
                    'Bermain motorik kasar: Menangkap bola warna-warni',
                ],
                'note' => 'Ananda sangat antusias dan mampu berbagi mainan dengan teman.',
            ],
            'smp' => [
                'theme' => 'Penerapan Hukum Newton II & Dinamika Gerak',
                'teacher' => 'Ustadz Danang Wicaksono, M.Si.',
                'activities' => [
                    'Eksperimen bidang miring di Laboratorium Fisika',
                    'Diskusi kelompok analisis grafik percepatan',
                    'Tahsin & Setoran Hafalan Juz 29',
                ],
                'note' => 'Tugas proyek dikumpulkan maksimal hari Jumat via SANS CBT.',
            ],
            default => [ // SD
                'theme' => 'IPAS: Ekosistem Sawah & Rantai Makanan',
                'teacher' => 'Ustadzah Rahmawati, S.Pd.',
                'activities' => [
                    'Menggambar jaring-jaring makanan di buku portofolio',
                    'Literasi sains: Peran dekomposer dalam tanah',
                    'Sholat Dhuha berjamaah dan adab harian',
                ],
                'note' => 'Ananda aktif bertanya saat sesi diskusi kelompok.',
            ],
        };

        // Data tumbuh kembang (DDTK)
        $ddtk = [
            'last_check' => '10 Oktober 2026',
            'height' => match ($student?->unit) {
                'paud' => '104 cm',
                'smp' => '158 cm',
                default => '132 cm',
            },
            'weight' => match ($student?->unit) {
                'paud' => '17.5 kg',
                'smp' => '48.0 kg',
                default => '29.5 kg',
            },
            'bmi_status' => 'Ideal / Gizi Baik',
            'who_percentile' => 'Rentang Normal (P50 - P75)',
        ];

        // Hasil evaluasi CBT terbaru
        $recentCbt = [
            [
                'subject' => 'Pendidikan Agama Islam',
                'type' => 'Sumatif Tengah Semester (STS)',
                'score' => 94,
                'max_score' => 100,
                'status' => 'Tuntas',
            ],
            [
                'subject' => 'Matematika',
                'type' => 'Sumatif Lingkup Materi 2',
                'score' => 88,
                'max_score' => 100,
                'status' => 'Tuntas',
            ],
            [
                'subject' => 'Bahasa Inggris',
                'type' => 'Formatif Listening & Speaking',
                'score' => 90,
                'max_score' => 100,
                'status' => 'Tuntas',
            ],
        ];

        // Pengumuman & Agenda
        $announcements = [
            [
                'id' => 1,
                'title' => 'Pertemuan Parenting & Pembagian Portofolio Triwulan',
                'date' => 'Sabtu, 31 Oktober 2026',
                'category' => 'Agenda',
                'is_urgent' => true,
            ],
            [
                'id' => 2,
                'title' => 'Pemberitahuan Kegiatan Outing Class Semester Ganjil',
                'date' => 'Kamis, 05 November 2026',
                'category' => 'Edaran',
                'is_urgent' => false,
            ],
        ];

        return Inertia::render('Dashboard', [
            'todayAttendance' => $todayAttendance,
            'todayJournal' => $todayJournal,
            'ddtk' => $ddtk,
            'recentCbt' => $recentCbt,
            'announcements' => $announcements,
        ]);
    }
}

