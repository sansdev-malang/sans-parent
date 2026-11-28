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

        // Pastikan anak yang dipilih memang anak asuh dari wali murid yang sedang login
        abort_unless(
            $user->students()->where('students.id', $student->id)->exists(),
            403,
            'Anda tidak memiliki akses ke data murid ini.'
        );

        $user->update([
            'active_student_id' => $student->id,
        ]);

        return back()->with('success', "Beralih ke profil {$student->nickname} ({$student->classroom})");
    }
}

