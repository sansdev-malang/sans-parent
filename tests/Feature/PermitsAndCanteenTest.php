<?php

use App\Models\Student;
use App\Models\User;

test('authenticated parent can view permits index and submit a permit', function () {
    $user = User::factory()->create();
    $student = Student::create([
        'unit' => 'sd',
        'nis' => 'SD-2021-1234',
        'name' => 'Anisa Test',
        'classroom' => 'Kelas 4A',
        'academic_year' => '2026/2027',
    ]);
    $user->students()->attach($student->id, ['relationship' => 'ayah']);
    $user->update(['active_student_id' => $student->id]);

    $response = $this->actingAs($user)->get('/permits');
    $response->assertOk();

    $storeResponse = $this->actingAs($user)->post('/permits', [
        'type' => 'sakit',
        'start_date' => '2026-10-29',
        'end_date' => '2026-10-30',
        'reason' => 'Ananda flu dan demam perlu istirahat di rumah.',
    ]);
    $storeResponse->assertRedirect();
});

test('authenticated parent can view canteen card, top up, and update daily limit', function () {
    $user = User::factory()->create();
    $student = Student::create([
        'unit' => 'smp',
        'nis' => 'SMP-2024-5678',
        'name' => 'Farhan Test',
        'classroom' => 'Kelas 7B',
        'academic_year' => '2026/2027',
    ]);
    $user->students()->attach($student->id, ['relationship' => 'ayah']);
    $user->update(['active_student_id' => $student->id]);

    $response = $this->actingAs($user)->get('/canteen');
    $response->assertOk();

    $topUpResponse = $this->actingAs($user)->post('/canteen/topup', [
        'amount' => 50000,
    ]);
    $topUpResponse->assertRedirect();

    $limitResponse = $this->actingAs($user)->post('/canteen/limit', [
        'daily_limit' => 30000,
        'allergies' => 'Alergi kacang tanah',
    ]);
    $limitResponse->assertRedirect();
});

