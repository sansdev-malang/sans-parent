<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudentMonitoringController extends Controller
{
    /**
     * Menampilkan daftar siswa & wali murid riil dari koneksi database unit.
     * Super Admin bisa melihat semua unit (SD, SMP, PAUD).
     * Admin Unit hanya bisa melihat siswa pada unitnya sendiri.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Tentukan unit yang dilihat
        if ($user->isSuperAdmin()) {
            $selectedUnit = in_array(strtolower((string) $request->input('unit')), ['paud', 'sd', 'smp'])
                ? strtolower((string) $request->input('unit'))
                : 'sd';
        } else {
            $selectedUnit = strtolower((string) $user->unit);
        }

        $search = $request->input('search');

        // Ambil data siswa riil dari koneksi database unit masing-masing
        $studentsList = [];
        $totalStudents = 0;
        $paginationData = null;

        try {
            $rawClassrooms = DB::connection($selectedUnit)->table('classrooms')->get();
            $classroomsMap = [];
            foreach ($rawClassrooms as $c) {
                $code = trim((string) ($c->code ?? ''));
                $name = trim((string) ($c->name ?? ''));
                if ($selectedUnit === 'paud') {
                    $classroomsMap[$c->id] = $name ?: $code;
                } elseif ($code && $name && stripos($name, $code) === false) {
                    $classroomsMap[$c->id] = "{$code} {$name}";
                } else {
                    $classroomsMap[$c->id] = $name ?: $code;
                }
            }

            $query = DB::connection($selectedUnit)->table('students');

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nickname', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            }

            $totalStudents = $query->count();
            $paginated = $query->orderBy('id', 'asc')->paginate(20)->withQueryString();

            foreach ($paginated->items() as $st) {
                $cId = $st->classroom_id ?? null;
                $classroomName = $cId && isset($classroomsMap[$cId]) ? $classroomsMap[$cId] : ($st->classroom ?? '-');

                $studentsList[] = [
                    'id' => $st->id,
                    'nis' => $st->nis,
                    'nisn' => $st->nisn ?? '-',
                    'name' => $st->full_name ?? ($st->name ?? '-'),
                    'nickname' => $st->nickname ?? null,
                    'gender' => $st->gender ?? 'L',
                    'classroom' => $classroomName,
                    'parent_phone' => $st->parent_phone ?? ($st->father_phone ?? ($st->mother_phone ?? null)),
                    'unit' => $selectedUnit,
                    'unit_label' => match ($selectedUnit) {
                        'paud' => 'PAUD Anak Saleh',
                        'smp' => 'SMP Anak Saleh',
                        default => 'SD Anak Saleh',
                    },
                ];
            }

            $paginationData = [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
                'links' => $paginated->linkCollection()->toArray(),
            ];
        } catch (\Throwable $e) {
            report($e);

            // Fallback anggun jika database unit tertentu belum siap
            $localQuery = Student::where('unit', $selectedUnit);
            if ($search) {
                $localQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            }
            $localStudents = $localQuery->get();
            $totalStudents = $localStudents->count();

            foreach ($localStudents as $st) {
                $studentsList[] = [
                    'id' => $st->id,
                    'nis' => $st->nis,
                    'nisn' => $st->nisn ?? '-',
                    'name' => $st->name,
                    'nickname' => null,
                    'gender' => $st->gender ?? 'L',
                    'classroom' => $st->classroom ?? '-',
                    'parent_phone' => null,
                    'unit' => $selectedUnit,
                    'unit_label' => $st->unit_label ?? 'SD Anak Saleh',
                ];
            }
        }

        $availableUnits = $user->isSuperAdmin()
            ? [
                ['value' => 'sd', 'label' => 'SD Anak Saleh'],
                ['value' => 'smp', 'label' => 'SMP Anak Saleh'],
                ['value' => 'paud', 'label' => 'PAUD Anak Saleh'],
            ]
            : [
                ['value' => $user->unit, 'label' => strtoupper($user->unit) . ' Anak Saleh'],
            ];

        return Inertia::render('Admin/Students/Index', [
            'isSuperAdmin' => $user->isSuperAdmin(),
            'userUnit' => $user->unit,
            'selectedUnit' => $selectedUnit,
            'availableUnits' => $availableUnits,
            'students' => $studentsList,
            'totalStudents' => $totalStudents,
            'pagination' => $paginationData,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Live Preview / Pratinjau Portal Wali:
     * Mengaitkan sementara siswa ke sesi preview admin agar admin bisa melihat persis apa yang dilihat orang tua siswa tersebut.
     */
    public function previewAsStudent(Request $request, string $unit, string $nis): RedirectResponse
    {
        $user = $request->user();
        $unit = strtolower($unit);

        if (! $user->canAccessUnit($unit)) {
            abort(403, "Akses ditolak: Anda tidak memiliki wewenang untuk melihat data unit {$unit}.");
        }

        // Cari atau buat record di students tabel sans-parent
        $student = Student::firstOrCreate(
            ['nis' => $nis],
            [
                'unit' => $unit,
                'unit_label' => match ($unit) {
                    'paud' => 'PAUD / TK Anak Saleh',
                    'smp' => 'SMP Anak Saleh',
                    default => 'SD Anak Saleh',
                },
                'name' => $request->input('name', "Siswa {$nis}"),
                'classroom' => $request->input('classroom', 'Rombel Aktif'),
                'academic_year' => '2026/2027',
                'status' => 'active',
            ]
        );

        // Pasangkan ke user admin sebagai active student preview
        $user->students()->syncWithoutDetaching([$student->id => ['relationship' => 'wali', 'is_primary' => true]]);
        $user->update(['active_student_id' => $student->id]);

        return redirect()->route('reports')->with('success', "Sedang dalam Mode Pratinjau Portal untuk ananda {$student->name} ({$student->nis})");
    }
}
