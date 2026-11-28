<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    /**
     * Menampilkan riwayat jurnal belajar kelas harian ananda.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        // Data jurnal sesuai jenjang ananda aktif (PAUD / SD / SMP)
        $journals = match ($student?->unit) {
            'paud' => [
                [
                    'id' => 1,
                    'date' => 'Rabu, 28 Oktober 2026',
                    'date_short' => '28 Okt',
                    'theme' => 'Sentra Bahan Alam: Mengenal Karunia Air & Tanah',
                    'teacher' => 'Ustadzah Fatimah, S.Pd.',
                    'teacher_role' => 'Guru Sentra Bahan Alam',
                    'activities' => [
                        'Eksplorasi sensorik tekstur pasir basah dan kering',
                        'Murojaah Surat Al-Fil ayat 1-5 dan Doa Sebelum Makan',
                        'Latihan motorik kasar: Melompat dan menangkap bola warna',
                        'Pembiasaan kemandirian: Merapikan sepatu dan mencuci tangan mandiri',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Terbimbing',
                        'Murojaah Pagi',
                        'Makan Sehat Mandiri',
                    ],
                    'note' => 'Ananda sangat ceria saat bereksperimen dengan air dan mau berbagi wadah pasir bersama teman sebangku.',
                ],
                [
                    'id' => 2,
                    'date' => 'Selasa, 27 Oktober 2026',
                    'date_short' => '27 Okt',
                    'theme' => 'Sentra Balok & Kreativitas: Rumah Impian',
                    'teacher' => 'Ustadzah Aisyah, S.Pd.',
                    'teacher_role' => 'Guru Sentra Balok',
                    'activities' => [
                        'Menyusun balok kayu geometri membentuk miniatur masjid',
                        'Mengenal bentuk segitiga, kubus, dan lingkaran',
                        'Mendengarkan kisah teladan Nabi Nuh AS',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Terbimbing',
                        'Toilet Training Mandiri',
                    ],
                    'note' => 'Konsentrasi ananda saat merancang balok sangat baik dan fokus hingga bangunan selesai.',
                ],
                [
                    'id' => 3,
                    'date' => 'Senin, 26 Oktober 2026',
                    'date_short' => '26 Okt',
                    'theme' => 'Sentra Ibadah & Bahasa: Adab Berbicara Lembut',
                    'teacher' => 'Ustadzah Fatimah, S.Pd.',
                    'teacher_role' => 'Wali Kelas TK B2',
                    'activities' => [
                        'Pengenalan huruf hijaiyah Jim, Ha, Kho dengan kartu raba',
                        'Praktik wudhu bertahap di selasar wudhu ramah anak',
                        'Gerak dan lagu islami menyambut pagi',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Terbimbing',
                        'Murojaah Surat Pendek',
                    ],
                    'note' => 'Ananda mampu melafalkan huruf Kho dengan artikulasi makhraj yang semakin jelas.',
                ],
            ],
            'smp' => [
                [
                    'id' => 1,
                    'date' => 'Rabu, 28 Oktober 2026',
                    'date_short' => '28 Okt',
                    'theme' => 'IPA Terpadu: Hukum Newton II & Dinamika Gerak Lurus',
                    'teacher' => 'Ustadz Danang Wicaksono, M.Si.',
                    'teacher_role' => 'Guru Pengampu Fisika',
                    'activities' => [
                        'Eksperimen bidang miring menggunakan ticker timer di Laboratorium Sains',
                        'Pengolahan data kecepatan dan percepatan pada lembar kerja digital',
                        'Presentasi hasil uji coba hubungan gaya dan massa benda',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Berjamaah',
                        'Sholat Dzuhur Berjamaah',
                        'Kultum Bahasa Arab',
                    ],
                    'note' => 'Kerja sama ananda dalam tim eksperimen sangat kompak. Laporan praktikum dikumpulkan via SANS CBT paling lambat Jumat.',
                ],
                [
                    'id' => 2,
                    'date' => 'Selasa, 27 Oktober 2026',
                    'date_short' => '27 Okt',
                    'theme' => 'Matematika: Persamaan Linear Satu Variabel (PLSV)',
                    'teacher' => 'Ustadz Fajar Sidiq, S.Pd.',
                    'teacher_role' => 'Guru Matematika',
                    'activities' => [
                        'Penyelesaian soal kontekstual neraca timbangan menggunakan PLSV',
                        'Kuis interaktif uji pemahaman aljabar 15 menit',
                        'Pendampingan tutor sebaya untuk kelompok belajar',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Berjamaah',
                        'Setoran Hafalan Juz 29 (Surat Al-Mulk)',
                    ],
                    'note' => 'Skor kuis harian ananda mencapai 95, mampu menyelesaikan variasi soal cerita dengan teliti.',
                ],
                [
                    'id' => 3,
                    'date' => 'Senin, 26 Oktober 2026',
                    'date_short' => '26 Okt',
                    'theme' => 'Bahasa Arab: Hiwar (Percakapan) di Perpustakaan',
                    'teacher' => 'Ustadz Mahmud Yunus, Lc.',
                    'teacher_role' => 'Guru Bahasa Arab',
                    'activities' => [
                        'Praktik percakapan dua arah meminjam kitab & referensi ilmiah',
                        'Penambahan 15 mufradat (kosakata) baru seputar dunia literasi',
                        'Latihan menulis insya’ qashir (paragraf pendek)',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Berjamaah',
                        'Upacara Bendera Khidmat',
                    ],
                    'note' => 'Kelancaran berbicara dan intonasi hiwar ananda berkembang sangat pesat.',
                ],
            ],
            default => [ // SD
                [
                    'id' => 1,
                    'date' => 'Rabu, 28 Oktober 2026',
                    'date_short' => '28 Okt',
                    'theme' => 'IPAS: Ekosistem Rantai Makanan & Peran Dekomposer',
                    'teacher' => 'Ustadzah Rahmawati, S.Pd.',
                    'teacher_role' => 'Wali Kelas 4A Umar bin Khattab',
                    'activities' => [
                        'Membaca teks literasi sains tentang keseimbangan ekosistem sawah',
                        'Membuat diagram rantai makanan interaktif di buku portofolio siswa',
                        'Eksplorasi tanaman obat keluarga (TOGA) di kebun sekolah',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Berjamaah',
                        'Sholat Dzuhur Berjamaah',
                        'Murojaah Surat An-Naba',
                    ],
                    'note' => 'Ananda sangat aktif bertanya saat pembahasan peran dekomposer tanah dan mampu menjelaskan kembali kepada teman.',
                ],
                [
                    'id' => 2,
                    'date' => 'Selasa, 27 Oktober 2026',
                    'date_short' => '27 Okt',
                    'theme' => 'Matematika: Operasi Hitung Pecahan Campuran',
                    'teacher' => 'Ustadzah Rahmawati, S.Pd.',
                    'teacher_role' => 'Wali Kelas 4A',
                    'activities' => [
                        'Konsep penjumlahan pecahan dengan penyebut berbeda menggunakan media gambar piza',
                        'Latihan mandiri 5 butir soal pemahaman dasar',
                        'Game edukasi adu cepat hitung kelompok meja',
                    ],
                    'habituation' => [
                        'Sholat Dhuha Berjamaah',
                        'Literasi 15 Menit Sebelum KBM',
                    ],
                    'note' => 'Ananda sudah memahami cara menyamakan penyebut pecahan dengan metode KPK secara mandiri.',
                ],
                [
                    'id' => 3,
                    'date' => 'Senin, 26 Oktober 2026',
                    'date_short' => '26 Okt',
                    'theme' => 'PAI & Budi Pekerti: Meneladani Sifat Amanah Rasulullah SAW',
                    'teacher' => 'Ustadz Ilham Pratama, S.Pd.I.',
                    'teacher_role' => 'Guru Pendidikan Agama Islam',
                    'activities' => [
                        'Menyimak video kisah Rasulullah SAW saat berniaga ke negeri Syam',
                        'Refleksi penerapan sifat amanah: menjaga barang milik teman dan tugas piket',
                        'Menuliskan 3 komitmen perilaku jujur di pohon kebaikan kelas',
                    ],
                    'habituation' => [
                        'Upacara Bendera',
                        'Sholat Dhuha Berjamaah',
                        'Zikir Pagi',
                    ],
                    'note' => 'Ananda terpilih menjadi petugas piket teladan hari ini, bertanggung jawab penuh membersihkan area belajar.',
                ],
            ],
        };

        $summary = [
            'total_entries_month' => count($journals),
            'prayer_habituation' => '100% Terlaksana',
            'tahfidz_progress' => match ($student?->unit) {
                'paud' => 'Juz 30 (Al-Fil s.d. An-Nas)',
                'smp' => 'Juz 29 (Al-Mulk s.d. Al-Insan)',
                default => 'Juz 30 (An-Naba s.d. Al-Insyiqaq)',
            },
        ];

        return Inertia::render('Academics/Journal', [
            'journals' => $journals,
            'summary' => $summary,
        ]);
    }
}

