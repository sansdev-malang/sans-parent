<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CbtResultController extends Controller
{
    /**
     * Menampilkan hasil evaluasi dan nilai asesmen CBT ananda.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $selectedAssessment = $request->input('type', 'all');

        // Nilai CBT kontekstual per unit
        $scores = match ($student?->unit) {
            'paud' => [
                [
                    'id' => 1,
                    'subject' => 'Nilai Agama & Budi Pekerti',
                    'assessment_type' => 'Ceklist Capaian Triwulan',
                    'date' => '20 Oktober 2026',
                    'score' => 95,
                    'max_score' => 100,
                    'class_average' => 88.5,
                    'status' => 'Berkembang Sangat Baik (BSB)',
                    'note' => 'Mampu melafalkan doa harian dan adab makan mandiri.',
                ],
                [
                    'id' => 2,
                    'subject' => 'Jati Diri & Motorik Kasar',
                    'assessment_type' => 'Observasi Perkembangan',
                    'date' => '15 Oktober 2026',
                    'score' => 90,
                    'max_score' => 100,
                    'class_average' => 85.0,
                    'status' => 'Berkembang Sesuai Harapan (BSH)',
                    'note' => 'Keseimbangan berjalan di papan titian dan kelenturan melompat sangat baik.',
                ],
                [
                    'id' => 3,
                    'subject' => 'Dasar Literasi & Matematika Awal',
                    'assessment_type' => 'Penilaian Portofolio Anak',
                    'date' => '10 Oktober 2026',
                    'score' => 92,
                    'max_score' => 100,
                    'class_average' => 86.0,
                    'status' => 'Berkembang Sangat Baik (BSB)',
                    'note' => 'Mampu mengelompokkan bentuk geometri dan mengenal simbol angka 1-10.',
                ],
            ],
            'smp' => [
                [
                    'id' => 1,
                    'subject' => 'Pendidikan Agama Islam (PAI)',
                    'assessment_type' => 'Sumatif Tengah Semester (STS)',
                    'date' => '22 Oktober 2026',
                    'score' => 96,
                    'max_score' => 100,
                    'class_average' => 87.2,
                    'status' => 'Tuntas Sangat Baik',
                    'note' => 'Pemahaman hukum tajwid nun sukun/tanwin dan sejarah peradaban Islam sempurna.',
                ],
                [
                    'id' => 2,
                    'subject' => 'Ilmu Pengetahuan Alam (Fisika)',
                    'assessment_type' => 'Sumatif Tengah Semester (STS)',
                    'date' => '21 Oktober 2026',
                    'score' => 91,
                    'max_score' => 100,
                    'class_average' => 82.4,
                    'status' => 'Tuntas',
                    'note' => 'Penguasaan konsep dinamika gerak dan Hukum Newton II sangat solid.',
                ],
                [
                    'id' => 3,
                    'subject' => 'Matematika',
                    'assessment_type' => 'Sumatif Tengah Semester (STS)',
                    'date' => '20 Oktober 2026',
                    'score' => 89,
                    'max_score' => 100,
                    'class_average' => 79.5,
                    'status' => 'Tuntas',
                    'note' => 'Ketelitian pada aljabar PLSV sangat baik, tingkatkan latihan pada soal kontekstual pecahan.',
                ],
                [
                    'id' => 4,
                    'subject' => 'Bahasa Inggris',
                    'assessment_type' => 'Sumatif Lingkup Materi 2',
                    'date' => '14 Oktober 2026',
                    'score' => 94,
                    'max_score' => 100,
                    'class_average' => 84.0,
                    'status' => 'Tuntas Sangat Baik',
                    'note' => 'Reading comprehension dan grammar past tense tuntas tanpa kendala.',
                ],
                [
                    'id' => 5,
                    'subject' => 'Bahasa Arab',
                    'assessment_type' => 'Formatif Qiraah & Kitabah',
                    'date' => '08 Oktober 2026',
                    'score' => 92,
                    'max_score' => 100,
                    'class_average' => 81.0,
                    'status' => 'Tuntas',
                    'note' => 'Penyusunan kalimat hiwar dan penguasaan mufradat perpustakaan sangat memuaskan.',
                ],
                [
                    'id' => 6,
                    'subject' => 'Informatika & Koding',
                    'assessment_type' => 'Praktik Algoritma Pemrograman',
                    'date' => '02 Oktober 2026',
                    'score' => 95,
                    'max_score' => 100,
                    'class_average' => 86.5,
                    'status' => 'Tuntas Sangat Baik',
                    'note' => 'Logika pemrograman visual blok dan penyelesaian problem solving mandiri.',
                ],
            ],
            default => [ // SD
                [
                    'id' => 1,
                    'subject' => 'Pendidikan Agama Islam (PAI)',
                    'assessment_type' => 'Sumatif Tengah Semester (STS)',
                    'date' => '22 Oktober 2026',
                    'score' => 95,
                    'max_score' => 100,
                    'class_average' => 86.5,
                    'status' => 'Tuntas Sangat Baik',
                    'note' => 'Pemahaman kisah nabi dan hafalan doa harian mendapat nilai tertinggi di kelas.',
                ],
                [
                    'id' => 2,
                    'subject' => 'IPAS (Ilmu Pengetahuan Alam & Sosial)',
                    'assessment_type' => 'Sumatif Tengah Semester (STS)',
                    'date' => '21 Oktober 2026',
                    'score' => 92,
                    'max_score' => 100,
                    'class_average' => 83.0,
                    'status' => 'Tuntas',
                    'note' => 'Mampu menganalisis rantai makanan dan ekosistem sawah dengan runtut.',
                ],
                [
                    'id' => 3,
                    'subject' => 'Matematika',
                    'assessment_type' => 'Sumatif Tengah Semester (STS)',
                    'date' => '20 Oktober 2026',
                    'score' => 88,
                    'max_score' => 100,
                    'class_average' => 78.5,
                    'status' => 'Tuntas',
                    'note' => 'Operasi pecahan campuran tuntas, perbanyak latihan soal cerita berbasis KPK.',
                ],
                [
                    'id' => 4,
                    'subject' => 'Bahasa Indonesia',
                    'assessment_type' => 'Sumatif Lingkup Materi 2',
                    'date' => '15 Oktober 2026',
                    'score' => 94,
                    'max_score' => 100,
                    'class_average' => 85.0,
                    'status' => 'Tuntas Sangat Baik',
                    'note' => 'Keterampilan menyimpulkan ide pokok paragraf dan ejaan EYD sangat baik.',
                ],
                [
                    'id' => 5,
                    'subject' => 'Pendidikan Pancasila',
                    'assessment_type' => 'Formatif Sikap & Toleransi',
                    'date' => '09 Oktober 2026',
                    'score' => 96,
                    'max_score' => 100,
                    'class_average' => 88.0,
                    'status' => 'Tuntas Sangat Baik',
                    'note' => 'Refleksi penerapan sila-sila Pancasila dalam pergaulan sekolah sangat menonjol.',
                ],
                [
                    'id' => 6,
                    'subject' => 'Bahasa Inggris',
                    'assessment_type' => 'Formatif Daily Activity Vocabulary',
                    'date' => '03 Oktober 2026',
                    'score' => 90,
                    'max_score' => 100,
                    'class_average' => 82.0,
                    'status' => 'Tuntas',
                    'note' => 'Pronunciation kosakata waktu dan aktivitas harian sangat lancar.',
                ],
            ],
        };

        // Filter berdasarkan jenis asesmen jika ada
        if ($selectedAssessment !== 'all') {
            $scores = array_values(array_filter($scores, function ($item) use ($selectedAssessment) {
                return str_contains(strtolower($item['assessment_type']), strtolower($selectedAssessment));
            }));
        }

        // Kalkulasi ringkasan statistik
        $allScoreValues = array_column($scores, 'score');
        $averageScore = count($allScoreValues) > 0 ? round(array_sum($allScoreValues) / count($allScoreValues), 1) : 0;
        $highestScore = count($allScoreValues) > 0 ? max($allScoreValues) : 0;

        $summary = [
            'average_score' => $averageScore,
            'highest_score' => $highestScore,
            'total_assessments' => count($scores),
            'completion_rate' => '100% Tuntas',
        ];

        return Inertia::render('Academics/CbtScores', [
            'scores' => $scores,
            'summary' => $summary,
            'selectedType' => $selectedAssessment,
        ]);
    }
}

