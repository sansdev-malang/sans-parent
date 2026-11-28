<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Menampilkan daftar agenda kegiatan dan surat edaran sekolah.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $selectedCategory = $request->input('category', 'all');

        // Pengumuman dan agenda kontekstual per unit
        $announcements = [
            [
                'id' => 1,
                'title' => 'Pertemuan Parenting & Pembagian Portofolio Pembelajaran Triwulan',
                'category' => 'Parenting',
                'category_slug' => 'parenting',
                'date_formatted' => 'Sabtu, 31 Oktober 2026',
                'day' => '31',
                'month' => 'Okt',
                'year' => '2026',
                'time' => '08.00 - 11.30 WIB',
                'location' => 'Aula Graha Anak Saleh (Kampus Candi Panggung)',
                'speaker' => 'Dra. Hj. Nurul Farida, M.Psi (Pakar Parenting Islami)',
                'description' => 'Pertemuan silaturahmi wali murid dan guru kelas untuk membahas perkembangan karakter, kemandirian ananda, serta penyerahan portofolio hasil karya triwulan pertama.',
                'has_attachment' => true,
                'attachment_name' => 'Undangan_Parenting_Triwulan_1.pdf',
            ],
            [
                'id' => 2,
                'title' => match ($student?->unit) {
                    'paud' => 'Pemberitahuan Kegiatan Field Trip Edukatif: Mengenal Satwa & Kebun Organik',
                    'smp' => 'Pemberitahuan Agenda Science Camp & Eksplorasi Ekosistem Gunung Bromo',
                    default => 'Pemberitahuan Kegiatan Outing Class Semester Ganjil: Kampung Edukasi',
                },
                'category' => 'Agenda',
                'category_slug' => 'agenda',
                'date_formatted' => 'Kamis, 05 November 2026',
                'day' => '05',
                'month' => 'Nov',
                'year' => '2026',
                'time' => '06.30 - 15.00 WIB',
                'location' => match ($student?->unit) {
                    'paud' => 'Taman Agrowisata Buah Batu, Malang',
                    'smp' => 'Balai Konservasi Alam Bromo Tengger Semeru',
                    default => 'Kampung Edukasi Pertanian Organik, Batu',
                },
                'speaker' => 'Tim Kesiswaan & Wali Kelas',
                'description' => 'Kegiatan pembelajaran kontekstual luar kelas untuk mengasah kepekaan sosial, tadabbur alam, kemandirian, dan kerja sama tim antar siswa.',
                'has_attachment' => true,
                'attachment_name' => 'Surat_Pemberitahuan_Outing_Class.pdf',
            ],
            [
                'id' => 3,
                'title' => 'Surat Edaran Jadwal Asesmen Sumatif Akhir Semester (SAS) Ganjil 2024/2025',
                'category' => 'Surat Edaran',
                'category_slug' => 'edaran',
                'date_formatted' => 'Senin, 30 November 2026',
                'day' => '30',
                'month' => 'Nov',
                'year' => '2026',
                'time' => 'Sesuai Jadwal SANS CBT',
                'location' => 'Laboratorium Komputer & Ruang Kelas Masing-Masing',
                'speaker' => 'Panitia Asesmen Akademik Yayasan',
                'description' => 'Pelaksanaan asesmen berbasis digital SANS CBT. Dimohon wali murid mendampingi istirahat dan kesiapan belajar ananda di rumah.',
                'has_attachment' => true,
                'attachment_name' => 'Jadwal_Resmi_SAS_Ganjil_2024.pdf',
            ],
            [
                'id' => 4,
                'title' => 'Pemberitahuan Libur Resmi Hari Santri Nasional & Kegiatan Bakti Sosial',
                'category' => 'Surat Edaran',
                'category_slug' => 'edaran',
                'date_formatted' => 'Kamis, 22 Oktober 2026',
                'day' => '22',
                'month' => 'Okt',
                'year' => '2026',
                'time' => 'Sepanjang Hari',
                'location' => 'Seluruh Unit Kampus Anak Saleh',
                'speaker' => 'Sekretariat Yayasan Anak Saleh',
                'description' => 'Kegiatan belajar mengajar ditiadakan dalam rangka memperingati Hari Santri Nasional. Seluruh siswa dihimbau berpartisipasi dalam program sedekah jumat berkah.',
                'has_attachment' => false,
                'attachment_name' => null,
            ],
        ];

        // Filter berdasarkan kategori jika ada
        if ($selectedCategory !== 'all') {
            $announcements = array_values(array_filter($announcements, function ($item) use ($selectedCategory) {
                return $item['category_slug'] === $selectedCategory;
            }));
        }

        $summary = [
            'upcoming_events' => 2,
            'active_circulars' => 2,
            'academic_period' => 'Semester Ganjil 2024/2025',
        ];

        return Inertia::render('Announcements/Index', [
            'announcements' => $announcements,
            'summary' => $summary,
            'selectedCategory' => $selectedCategory,
        ]);
    }
}

