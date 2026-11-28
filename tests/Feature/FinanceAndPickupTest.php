<?php

use App\Models\Student;
use App\Models\User;

test('authenticated parent can view finance dashboard and receipt', function () {
    $user = User::factory()->create();
    $student = Student::create([
        'unit' => 'sd',
        'nis' => 'SD-2021-9999',
        'name' => 'Test Student',
        'classroom' => 'Kelas 4A',
        'academic_year' => '2026/2027',
    ]);
    $user->students()->attach($student->id, ['relationship' => 'ayah']);
    $user->update(['active_student_id' => $student->id]);

    $response = $this->actingAs($user)->get('/finance');
    $response->assertOk();

    $receiptResponse = $this->actingAs($user)->get('/finance/receipt/301');
    $receiptResponse->assertOk();
    $receiptResponse->assertHeader('content-type', 'application/pdf');
});

test('authenticated parent can view pickup pass and register delegate', function () {
    $user = User::factory()->create();
    $student = Student::create([
        'unit' => 'smp',
        'nis' => 'SMP-2024-8888',
        'name' => 'Test Student SMP',
        'classroom' => 'Kelas 7B',
        'academic_year' => '2026/2027',
    ]);
    $user->students()->attach($student->id, ['relationship' => 'ayah']);
    $user->update(['active_student_id' => $student->id]);

    $response = $this->actingAs($user)->get('/pickup');
    $response->assertOk();

    $delegateResponse = $this->actingAs($user)->post('/pickup/delegate', [
        'name' => 'Paman Joko',
        'relation' => 'Paman',
        'phone' => '081234567890',
        'vehicle_plate' => 'N 1234 AA',
        'valid_until' => '31 Desember 2026',
    ]);
    $delegateResponse->assertRedirect();
});
