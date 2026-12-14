<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CbtResultController extends Controller
{
    /**
     * Menampilkan hasil evaluasi dan nilai asesmen CBT ananda.
     * Mengambil langsung dari database SIM unit masing-masing (SD atau SMP).
     * Untuk jenjang PAUD tidak ada ujian CBT.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();
        $unit = strtolower($student?->unit ?? 'sd');
        $isPaud = ($unit === 'paud');

        // Untuk jenjang PAUD tidak ada ujian CBT
        if ($isPaud) {
            return mobile_inertia('Academics/CbtScores', [
                'isPaud' => true,
                'scores' => [],
                'summary' => [
                    'average_score' => 0,
                    'highest_score' => 0,
                    'total_assessments' => 0,
                    'completion_rate' => '-',
                ],
                'selectedType' => 'all',
            ]);
        }

        $selectedAssessment = $request->input('type', 'all');

        // 1. Cari data siswa di database unit masing-masing (SD atau SMP)
        $unitStudent = null;
        try {
            $unitStudent = DB::connection($unit)->table('students')
                ->where(function ($q) use ($student) {
                    $q->where('nis', $student?->nis);
                    if (! empty($student?->nisn)) {
                        $q->orWhere('nisn', $student->nisn);
                    }
                })
                ->first();

            if (! $unitStudent && $student?->name) {
                $cleanName = trim(explode(',', $student->name)[0]);
                $unitStudent = DB::connection($unit)->table('students')
                    ->where('full_name', 'like', "%{$cleanName}%")
                    ->first();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $unitStudentId = $unitStudent?->id ?? $student?->id;

        // 2. Query tabel cbt_exam_results di unit masing-masing
        $scores = [];
        try {
            $query = DB::connection($unit)->table('cbt_exam_results')
                ->where('student_id', $unitStudentId);

            if ($selectedAssessment !== 'all') {
                $query->where('assessment_type', 'like', "%{$selectedAssessment}%");
            }

            $rawScores = $query->orderBy('exam_date', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            if ($rawScores->isNotEmpty()) {
                $scores = $rawScores->map(function ($item) {
                    $scoreVal = (float) $item->score;
                    $maxScoreVal = (float) ($item->max_score ?: 100);
                    $avgScoreVal = $item->class_average !== null ? (float) $item->class_average : null;

                    return [
                        'id' => $item->id,
                        'subject' => $item->subject_name,
                        'assessment_type' => $item->assessment_type,
                        'date' => $item->exam_date ? Carbon::parse($item->exam_date)->translatedFormat('d F Y') : '-',
                        'score' => $scoreVal,
                        'max_score' => $maxScoreVal,
                        'class_average' => $avgScoreVal,
                        'status' => $item->status ?: ($scoreVal >= 75 ? 'Tuntas' : 'Perlu Bimbingan'),
                        'note' => $item->note ?? '',
                    ];
                })->toArray();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // Kalkulasi ringkasan statistik
        $allScoreValues = array_column($scores, 'score');
        $averageScore = count($allScoreValues) > 0 ? round(array_sum($allScoreValues) / count($allScoreValues), 1) : 0;
        $highestScore = count($allScoreValues) > 0 ? max($allScoreValues) : 0;
        $totalCount = count($scores);
        $tuntasCount = count(array_filter($scores, fn($item) => ($item['score'] ?? 0) >= 75));
        $completionRate = $totalCount > 0 ? round(($tuntasCount / $totalCount) * 100) . '% Tuntas' : '-';

        $summary = [
            'average_score' => $averageScore,
            'highest_score' => $highestScore,
            'total_assessments' => $totalCount,
            'completion_rate' => $completionRate,
        ];

        return mobile_inertia('Academics/CbtScores', [
            'isPaud' => false,
            'scores' => $scores,
            'summary' => $summary,
            'selectedType' => $selectedAssessment,
        ]);
    }
}
