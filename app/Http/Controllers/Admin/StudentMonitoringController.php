<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class StudentMonitoringController extends Controller
{
    /**
     * Menampilkan master data siswa lengkap dengan filter bertingkat, status akun wali, dan pagination.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Tentukan unit yang dipilih
        if ($user->isSuperAdmin()) {
            $selectedUnit = strtolower((string) $request->input('unit', 'all'));
            if (! in_array($selectedUnit, ['all', 'paud', 'sd', 'smp'])) {
                $selectedUnit = 'all';
            }
        } else {
            $selectedUnit = strtolower((string) $user->unit);
        }

        $search = trim((string) $request->input('search', ''));
        $classroom = trim((string) $request->input('classroom', ''));
        $accountStatus = trim((string) $request->input('account_status', 'all'));
        $studentStatus = trim((string) $request->input('student_status', 'all'));
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 20;
        }

        // Query utama siswa dengan relasi akun orang tua
        $query = Student::with(['parents' => function ($q) {
            $q->select('users.id', 'users.name', 'users.email', 'users.phone');
        }]);

        // Filter Unit
        if ($selectedUnit !== 'all') {
            $query->where('unit', $selectedUnit);
        }

        // Filter Rombel / Kelas
        if (! empty($classroom) && $classroom !== 'all') {
            $query->inClassroom($classroom);
        }

        // Filter Pencarian (Nama, NIS, NISN, Orang Tua)
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nickname', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('parent_name', 'like', "%{$search}%")
                    ->orWhere('parent_phone', 'like', "%{$search}%");
            });
        }

        // Filter Status Akun Wali
        if ($accountStatus === 'registered') {
            $query->has('parents');
        } elseif ($accountStatus === 'unregistered') {
            $query->doesntHave('parents');
        }

        // Filter Status Siswa (Aktif / Lulus / Mutasi)
        if (in_array($studentStatus, ['active', 'graduated', 'moved'], true)) {
            $query->where('status', $studentStatus);
        }

        // Sorting
        $query->orderBy('unit', 'asc')
            ->orderBy('classroom', 'asc')
            ->orderBy('name', 'asc');

        $paginated = $query->paginate($perPage)->withQueryString();

        // Hitung statistik untuk badge ringkasan
        $statsQuery = Student::query();
        if ($selectedUnit !== 'all') {
            $statsQuery->where('unit', $selectedUnit);
        }
        $totalStudents = (clone $statsQuery)->count();
        $totalWithAccount = (clone $statsQuery)->has('parents')->count();
        $totalWithoutAccount = (clone $statsQuery)->doesntHave('parents')->count();

        // Format data siswa untuk frontend
        $studentsList = [];
        foreach ($paginated->items() as $st) {
            $parentUser = $st->parents->first();
            $birthDateFormatted = $st->birth_date ? $st->birth_date->format('d/m/Y') : '-';
            $birthDateRaw = $st->birth_date ? $st->birth_date->format('dmY') : 'anak-saleh-2026';

            $studentsList[] = [
                'id' => $st->id,
                'nis' => $st->nis,
                'nisn' => $st->nisn ?: '-',
                'name' => $st->name,
                'nickname' => $st->nickname,
                'gender' => $st->gender ?? 'L',
                'classroom' => $st->classroom ?: '-',
                'classrooms' => $st->resolvedClassrooms(),
                'unit' => $st->unit,
                'sub_unit' => $st->sub_unit,
                'unit_label' => match ($st->unit) {
                    'paud' => 'PAUD Anak Saleh',
                    'smp' => 'SMP Anak Saleh',
                    default => 'SD Anak Saleh',
                },
                'status' => $st->status ?: 'active',
                'status_label' => $st->status_label,
                'graduation_year' => $st->graduation_year,
                'continued_school' => $st->continued_school,
                'birth_date' => $birthDateFormatted,
                'birth_date_raw' => $birthDateRaw,
                'parent_name' => $st->parent_name ?: ($parentUser?->name ?: '-'),
                'parent_phone' => $st->parent_phone ?: ($parentUser?->phone ?: '-'),
                'has_account' => $parentUser !== null,
                'parent_user' => $parentUser ? [
                    'id' => $parentUser->id,
                    'name' => $parentUser->name,
                    'email' => $parentUser->email,
                    'phone' => $parentUser->phone,
                ] : null,
            ];
        }

        // Daftar rombel bertingkat per unit (gabungan rombel utama + multi-rombel TPA/TPQ)
        $collectClassrooms = static function (string $unit): array {
            $names = Student::where('unit', $unit)
                ->get(['classroom', 'classrooms'])
                ->flatMap(fn (Student $s) => $s->resolvedClassrooms())
                ->unique()
                ->values()
                ->all();

            natcasesort($names);

            return array_values($names);
        };

        $classroomsByUnit = [
            'paud' => $collectClassrooms('paud'),
            'sd' => $collectClassrooms('sd'),
            'smp' => $collectClassrooms('smp'),
        ];

        $availableUnits = $user->isSuperAdmin()
            ? [
                ['value' => 'all', 'label' => 'Semua Unit'],
                ['value' => 'paud', 'label' => 'PAUD Anak Saleh'],
                ['value' => 'sd', 'label' => 'SD Anak Saleh'],
                ['value' => 'smp', 'label' => 'SMP Anak Saleh'],
            ]
            : [
                ['value' => $user->unit, 'label' => strtoupper((string) $user->unit) . ' Anak Saleh'],
            ];

        return mobile_inertia('Admin/Students/Index', [
            'isSuperAdmin' => $user->isSuperAdmin(),
            'userUnit' => $user->unit,
            'selectedUnit' => $selectedUnit,
            'availableUnits' => $availableUnits,
            'classroomsByUnit' => $classroomsByUnit,
            'students' => $studentsList,
            'stats' => [
                'total' => $totalStudents,
                'with_account' => $totalWithAccount,
                'without_account' => $totalWithoutAccount,
            ],
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
                'links' => $paginated->linkCollection()->toArray(),
            ],
            'filters' => [
                'search' => $search,
                'unit' => $selectedUnit,
                'classroom' => $classroom,
                'account_status' => $accountStatus,
                'student_status' => $studentStatus,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Membuat akun wali murid untuk siswa tertentu.
     */
    public function createParentAccount(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canAccessUnit($student->unit)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk unit ini.');
        }

        if ($student->parents()->exists()) {
            return back()->with('info', "Ananda {$student->name} sudah memiliki akun wali murid terdaftar.");
        }

        // Cek apakah ada saudara kandung yang sudah punya akun berdasarkan No. KK atau No. HP
        $existingParent = null;
        if ($student->no_kk || $student->parent_phone) {
            $existingParent = User::where('role', 'parent')
                ->whereHas('students', function ($q) use ($student) {
                    if ($student->no_kk) {
                        $q->where('no_kk', $student->no_kk);
                    }
                    if ($student->parent_phone) {
                        $q->orWhere('parent_phone', $student->parent_phone);
                    }
                })->first();
        }

        $dobPass = $student->birth_date ? $student->birth_date->format('dmY') : 'anak-saleh-2026';

        if ($existingParent) {
            $parentUser = $existingParent;
            $parentUser->students()->syncWithoutDetaching([
                $student->id => ['relationship' => 'wali', 'is_primary' => false],
            ]);
        } else {
            $parentName = $student->parent_name ?: "Wali {$student->name}";
            $parentPhone = $student->parent_phone;
            $cleanPhone = preg_replace('/\D/', '', $parentPhone ?? '');
            $email = $cleanPhone
                ? "wali.{$cleanPhone}@sekolahanaksaleh.sch.id"
                : "wali.{$student->nis}@sekolahanaksaleh.sch.id";

            if (User::where('email', $email)->exists()) {
                $email = "wali.{$student->nis}." . uniqid() . "@sekolahanaksaleh.sch.id";
            }

            $parentUser = User::create([
                'name' => $parentName,
                'email' => $email,
                'phone' => $parentPhone,
                'role' => 'parent',
                'unit' => null,
                'password' => Hash::make($dobPass),
                'email_verified_at' => now(),
                'active_student_id' => $student->id,
            ]);

            $parentUser->students()->syncWithoutDetaching([
                $student->id => ['relationship' => 'wali', 'is_primary' => true],
            ]);

            // Hubungkan juga saudara kandung lain jika ada
            if ($student->no_kk || $student->parent_phone) {
                $siblings = Student::where('id', '!=', $student->id)
                    ->where(function ($q) use ($student) {
                        if ($student->no_kk) {
                            $q->where('no_kk', $student->no_kk);
                        }
                        if ($student->parent_phone) {
                            $q->orWhere('parent_phone', $student->parent_phone);
                        }
                    })->get();

                foreach ($siblings as $sib) {
                    $parentUser->students()->syncWithoutDetaching([
                        $sib->id => ['relationship' => 'wali', 'is_primary' => false],
                    ]);
                }
            }
        }

        return back()->with('success', "Akun wali untuk ananda {$student->name} berhasil dibuat! Kredensial masuk: NIS {$student->nis} dan kata sandi tanggal lahir ({$dobPass}).");
    }

    /**
     * Membuat akun wali murid secara massal untuk siswa yang belum punya akun.
     */
    public function createBulkParentAccounts(Request $request): RedirectResponse
    {
        $user = $request->user();

        $unit = strtolower((string) $request->input('unit', 'all'));
        $classroom = trim((string) $request->input('classroom', ''));

        if (! $user->canAccessUnit($unit === 'all' ? null : $unit)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk unit ini.');
        }

        $query = Student::doesntHave('parents');
        if ($unit !== 'all') {
            $query->where('unit', $unit);
        }
        if (! empty($classroom) && $classroom !== 'all') {
            $query->inClassroom($classroom);
        }

        $students = $query->get();
        $createdCount = 0;

        foreach ($students as $student) {
            $dobPass = $student->birth_date ? $student->birth_date->format('dmY') : 'anak-saleh-2026';
            $parentName = $student->parent_name ?: "Wali {$student->name}";
            $parentPhone = $student->parent_phone;
            $cleanPhone = preg_replace('/\D/', '', $parentPhone ?? '');
            $email = $cleanPhone
                ? "wali.{$cleanPhone}@sekolahanaksaleh.sch.id"
                : "wali.{$student->nis}@sekolahanaksaleh.sch.id";

            if (User::where('email', $email)->exists()) {
                $email = "wali.{$student->nis}." . uniqid() . "@sekolahanaksaleh.sch.id";
            }

            $parentUser = User::create([
                'name' => $parentName,
                'email' => $email,
                'phone' => $parentPhone,
                'role' => 'parent',
                'unit' => null,
                'password' => Hash::make($dobPass),
                'email_verified_at' => now(),
                'active_student_id' => $student->id,
            ]);

            $parentUser->students()->syncWithoutDetaching([
                $student->id => ['relationship' => 'wali', 'is_primary' => true],
            ]);

            $createdCount++;
        }

        return back()->with('success', "Berhasil membuat {$createdCount} akun wali murid baru secara massal. Akun langsung aktif dan dapat login dengan NIS & tanggal lahir masing-masing.");
    }

    /**
     * Reset kata sandi wali murid ke tanggal lahir anak (format DDMMYYYY).
     */
    public function resetParentPassword(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canAccessUnit($student->unit)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk unit ini.');
        }

        $parents = $student->parents;
        if ($parents->isEmpty()) {
            return back()->with('error', "Siswa {$student->name} belum memiliki akun wali murid terdaftar.");
        }

        $dobPass = $student->birth_date ? $student->birth_date->format('dmY') : 'anak-saleh-2026';
        $hashed = Hash::make($dobPass);

        foreach ($parents as $parent) {
            $parent->update(['password' => $hashed]);
        }

        return back()->with('success', "Kata sandi wali murid ananda {$student->name} berhasil direset ke tanggal lahir ({$dobPass}).");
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

        $student = Student::where('nis', $nis)->first();
        if (! $student) {
            $student = Student::create([
                'nis' => $nis,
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
            ]);
        }

        // Bersihkan sisa penautan permanen pada akun admin (jika ada dari versi lama)
        if ($user->active_student_id !== null) {
            $user->update(['active_student_id' => null]);
        }
        $user->students()->detach();

        // Simpan target impersonate di session agar tidak mencemari data akun admin
        $request->session()->put('impersonating_student_id', $student->id);

        return redirect()->route('dashboard')->with('success', "Mode Impersonate aktif: melihat Portal Wali Murid ananda {$student->name} ({$student->nis}).");
    }

    /**
     * Keluar dari Mode Impersonate dan kembali ke halaman Data Siswa & Akun Wali.
     */
    public function stopImpersonate(Request $request): RedirectResponse
    {
        $request->session()->forget('impersonating_student_id');

        $user = $request->user();
        if ($user && $user->isAdmin()) {
            if ($user->active_student_id !== null) {
                $user->update(['active_student_id' => null]);
            }
            $user->students()->detach();
        }

        return redirect()->route('admin.students')->with('success', 'Keluar dari Mode Impersonate, kembali ke Panel Admin.');
    }
}
