<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentSwitchController extends Controller
{
    /**
     * Mengganti anak yang sedang aktif dilihat oleh wali murid.
     */
    public function __invoke(Request $request, Student $student): RedirectResponse
    {
        $user = $request->user();

        // Jika admin sedang dalam Mode Impersonate, ganti siswa impersonate di session
        if ($user->isAdmin() && $request->session()->has('impersonating_student_id')) {
            abort_unless(
                $user->canAccessUnit($student->unit),
                403,
                'Anda tidak memiliki akses ke unit siswa ini.'
            );

            $student->syncFromUnitDatabase();
            $request->session()->put('impersonating_student_id', $student->id);

            $displayName = $student->nickname ?: $student->name;
            $unitTag = strtoupper((string) $student->unit);

            return back()->with('success', "Beralih pratinjau ke profil {$displayName} ({$unitTag} &bull; {$student->classroom})");
        }

        // Pastikan anak yang dipilih memang anak asuh (atau enrollment jenjang lain dari anak yang sama)
        $hasDirectAccess = $user->students()->where('students.id', $student->id)->exists();
        $hasSamePersonAccess = ! empty($student->person_key) && $user->students()->where('students.person_key', $student->person_key)->exists();

        abort_unless(
            $hasDirectAccess || $hasSamePersonAccess,
            403,
            'Anda tidak memiliki akses ke data murid ini.'
        );

        if (! $hasDirectAccess) {
            $user->students()->syncWithoutDetaching([
                $student->id => ['relationship' => 'wali', 'is_primary' => false],
            ]);
        }

        $student->syncFromUnitDatabase();

        $user->update([
            'active_student_id' => $student->id,
        ]);

        $displayName = $student->nickname ?: $student->name;
        $unitTag = strtoupper((string) $student->unit);

        return back()->with('success', "Beralih ke {$displayName} ({$unitTag} • {$student->classroom})");
    }
}

