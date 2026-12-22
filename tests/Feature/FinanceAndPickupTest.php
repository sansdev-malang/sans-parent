<?php

use App\Models\DigitalPickup;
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
    $receiptResponse->assertRedirect();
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

    $pickupDate = now()->toDateString();
    $pickupResponse = $this->actingAs($user)->post('/pickup', [
        'pickup_method' => 'other',
        'pickup_date' => $pickupDate,
        'picker_name' => 'Paman Joko',
        'vehicle_plate' => 'N 1234 AA',
        'notes' => 'Dijemput Paman',
    ]);
    $pickupResponse->assertRedirect();

    $this->assertDatabaseHas('digital_pickups', [
        'nis' => $student->nis,
        'pickup_method' => 'other',
        'picker_name' => 'Paman Joko',
        'status' => 'pending',
    ]);

    expect(DigitalPickup::where('nis', $student->nis)->first()?->pickup_date?->toDateString())->toBe($pickupDate);
});
