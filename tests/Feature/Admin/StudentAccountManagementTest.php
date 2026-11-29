<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('super admin can view data siswa page with stats and filters', function () {
    $admin = User::factory()->create(['role' => 'super_admin']);

    $response = $this->actingAs($admin)->get(route('admin.students'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Admin/Students/Index')
        ->has('students')
        ->has('stats')
        ->has('classroomsByUnit')
    );
});

test('super admin can create parent account for a student without account', function () {
    $admin = User::factory()->create(['role' => 'super_admin']);

    $student = Student::factory()->create([
        'nis' => 'NIS_SINGLE_CREATE',
        'name' => 'Ahmad Santoso',
        'birth_date' => '2016-10-10',
        'unit' => 'sd',
    ]);

    expect($student->parents()->count())->toBe(0);

    $response = $this->actingAs($admin)->post(route('admin.students.create-account', $student->id));

    $response->assertRedirect();
    $student->refresh();
    expect($student->parents()->count())->toBe(1);

    $parent = $student->parents()->first();
    expect($parent->role)->toBe('parent')
        ->and(Hash::check('10102016', $parent->password))->toBeTrue();
});

test('super admin can reset parent password to child birth date', function () {
    $admin = User::factory()->create(['role' => 'super_admin']);

    $student = Student::factory()->create([
        'nis' => 'NIS_RESET',
        'name' => 'Fatimah Zahra',
        'birth_date' => '2017-05-15',
        'unit' => 'sd',
    ]);

    $parent = User::factory()->create([
        'role' => 'parent',
        'password' => Hash::make('custom-old-password'),
    ]);
    $parent->students()->attach($student->id, ['relationship' => 'wali', 'is_primary' => true]);

    $response = $this->actingAs($admin)->post(route('admin.students.reset-password', $student->id));

    $response->assertRedirect();
    $parent->refresh();
    expect(Hash::check('15052017', $parent->password))->toBeTrue();
});

test('super admin can bulk create parent accounts for unlinked students', function () {
    $admin = User::factory()->create(['role' => 'super_admin']);

    Student::factory()->count(3)->create([
        'unit' => 'paud',
        'classroom' => 'KB A1',
        'birth_date' => '2021-01-01',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.students.bulk-create-accounts'), [
        'unit' => 'paud',
        'classroom' => 'KB A1',
    ]);

    $response->assertRedirect();

    $unlinked = Student::where('unit', 'paud')->where('classroom', 'KB A1')->doesntHave('parents')->count();
    expect($unlinked)->toBe(0);
});
