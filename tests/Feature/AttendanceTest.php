<?php

use App\Models\Student;
use App\Models\User;

test('authenticated parent can visit attendance page with default, month, and recap tab', function () {
    $user = User::factory()->create();
    $student = Student::create([
        'unit' => 'sd',
        'nis' => 'SD-2021-9999',
        'name' => 'Fatih Attendance Test',
        'classroom' => 'Kelas 5B',
        'academic_year' => '2026/2027',
    ]);
    $user->students()->attach($student->id, ['relationship' => 'ayah']);
    $user->update(['active_student_id' => $student->id]);

    // 1. Visit default page
    $response = $this->actingAs($user)->get('/attendance');
    $response->assertOk();

    // 2. Visit with specific month filter
    $responseMonth = $this->actingAs($user)->get('/attendance?month=2026-11');
    $responseMonth->assertOk();

    // 3. Visit with all months & recap tab
    $responseRecap = $this->actingAs($user)->get('/attendance?month=all&tab=recap');
    $responseRecap->assertOk();
});
