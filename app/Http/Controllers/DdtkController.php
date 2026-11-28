<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DdtkController extends Controller
{
    /**
     * Menampilkan rekam tumbuh kembang (DDTK) dan skrining kesehatan ananda.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        // Data rekam kesehatan terkini kontekstual per unit
        $latest = match ($student?->unit) {
            'paud' => [
                'check_date' => '10 Oktober 2026',
                'height' => 104.0, // cm
                'weight' => 17.5, // kg
                'head_circumference' => 50.0, // cm
                'bmi' => 16.2,
                'nutritional_status' => 'Gizi Baik / Normal',
                'stunting_status' => 'Tinggi Normal (Sesuai Usia)',
                'who_percentile' => 'Rentang Ideal (P50)',
                'vision' => 'Normal (Tanpa Hambatan)',
                'dental' => 'Gigi Susu Bersih, Tidak Ada Karies',
                'ears' => 'Bersih & Pendengaran Baik',
                'doctor_note' => 'Pertumbuhan ananda sangat optimal. Pola makan seimbang dan asupan cairan sudah mencukupi kebutuhan aktivitas bermain aktif.',
                'doctor_name' => 'dr. Nurul Hidayati, Sp.A (Dokter Mitra UKS Anak Saleh)',
            ],
            'smp' => [
                'check_date' => '12 Oktober 2026',
                'height' => 158.0,
                'weight' => 48.0,
                'head_circumference' => null,
                'bmi' => 19.2,
                'nutritional_status' => 'Gizi Baik / Ideal',
                'stunting_status' => 'Tinggi Ideal Remaja',
                'who_percentile' => 'Rentang Normal (P65)',
                'vision' => 'Visus 6/6 (Tajam & Normal)',
                'dental' => 'Gigi Permanen Rapih & Terawat',
                'ears' => 'Bersih, Higiene Terjaga',
                'doctor_note' => 'Kebugaran fisik sangat prima. Dianjurkan tetap rutin berolahraga dan menjaga postur tubuh tegak saat belajar di depan layar laptop.',
                'doctor_name' => 'dr. H. Bambang Irawan, M.Kes (Dokter UKS)',
            ],
            default => [ // SD
                'check_date' => '10 Oktober 2026',
                'height' => 132.0,
                'weight' => 29.5,
                'head_circumference' => 52.0,
                'bmi' => 16.9,
                'nutritional_status' => 'Gizi Baik / Ideal',
                'stunting_status' => 'Tinggi Normal Sesuai Usia',
                'who_percentile' => 'Rentang Ideal (P55)',
                'vision' => 'Visus 6/6 (Normal)',
                'dental' => 'Gigi Campuran Sehat, Bebas Plak',
                'ears' => 'Bersih & Pendengaran Tajam',
                'doctor_note' => 'Pertumbuhan tinggi dan berat badan berada dalam kurva hijau baku WHO. Ananda aktif beraktivitas fisik di sekolah.',
                'doctor_name' => 'dr. Nurul Hidayati, Sp.A (Dokter Mitra UKS)',
            ],
        };

        // Riwayat penimbangan berkala 5 pemeriksaan terakhir
        $history = match ($student?->unit) {
            'paud' => [
                ['period' => 'Oktober 2026', 'height' => 104.0, 'weight' => 17.5, 'bmi' => 16.2, 'status' => 'Gizi Baik'],
                ['period' => 'Agustus 2026', 'height' => 102.5, 'weight' => 17.0, 'bmi' => 16.2, 'status' => 'Gizi Baik'],
                ['period' => 'Juni 2026', 'height' => 101.0, 'weight' => 16.6, 'bmi' => 16.3, 'status' => 'Gizi Baik'],
                ['period' => 'April 2026', 'height' => 99.5, 'weight' => 16.1, 'bmi' => 16.3, 'status' => 'Gizi Baik'],
                ['period' => 'Februari 2026', 'height' => 98.0, 'weight' => 15.6, 'bmi' => 16.2, 'status' => 'Gizi Baik'],
            ],
            'smp' => [
                ['period' => 'Oktober 2026', 'height' => 158.0, 'weight' => 48.0, 'bmi' => 19.2, 'status' => 'Ideal'],
                ['period' => 'Agustus 2026', 'height' => 156.5, 'weight' => 47.0, 'bmi' => 19.2, 'status' => 'Ideal'],
                ['period' => 'Juni 2026', 'height' => 155.0, 'weight' => 46.2, 'bmi' => 19.2, 'status' => 'Ideal'],
                ['period' => 'April 2026', 'height' => 153.5, 'weight' => 45.0, 'bmi' => 19.1, 'status' => 'Ideal'],
                ['period' => 'Februari 2026', 'height' => 152.0, 'weight' => 44.0, 'bmi' => 19.0, 'status' => 'Ideal'],
            ],
            default => [ // SD
                ['period' => 'Oktober 2026', 'height' => 132.0, 'weight' => 29.5, 'bmi' => 16.9, 'status' => 'Gizi Baik'],
                ['period' => 'Agustus 2026', 'height' => 130.5, 'weight' => 28.8, 'bmi' => 16.9, 'status' => 'Gizi Baik'],
                ['period' => 'Juni 2026', 'height' => 129.0, 'weight' => 28.0, 'bmi' => 16.8, 'status' => 'Gizi Baik'],
                ['period' => 'April 2026', 'height' => 127.5, 'weight' => 27.2, 'bmi' => 16.7, 'status' => 'Gizi Baik'],
                ['period' => 'Februari 2026', 'height' => 126.0, 'weight' => 26.5, 'bmi' => 16.7, 'status' => 'Gizi Baik'],
            ],
        };

        return Inertia::render('Growth/Ddtk', [
            'latest' => $latest,
            'history' => $history,
        ]);
    }
}

