<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can authenticate using phone number', function () {
    $user = User::factory()->create([
        'phone' => '081234567890',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => '081234567890',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can authenticate using normalized phone number with country code', function () {
    $user = User::factory()->create([
        'phone' => '081234567890',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => '6281234567890',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('validation error messages are localized in indonesian', function () {
    $response = $this->post(route('login.store'), [
        'email' => '',
        'password' => '',
    ]);

    $response->assertSessionHasErrors([
        'email' => 'Kolom Email atau Nomor WhatsApp wajib diisi.',
        'password' => 'Kolom Kata Sandi wajib diisi.',
    ]);
});

test('parents can authenticate using student NIS and student birth date (dmY)', function () {
    $student = \App\Models\Student::factory()->create([
        'nis' => '20269999',
        'birth_date' => '2016-08-17',
    ]);

    $parent = User::factory()->create([
        'role' => 'parent',
    ]);
    $parent->students()->attach($student->id, ['relationship' => 'wali', 'is_primary' => true]);

    $response = $this->post(route('login.store'), [
        'email' => '20269999',
        'password' => '17082016',
    ]);

    $this->assertAuthenticatedAs($parent);
    $response->assertRedirect(route('dashboard', absolute: false));
    expect($parent->fresh()->active_student_id)->toBe($student->id);
});

test('logging in with child NIS sets that specific child as active for multi-child parents', function () {
    $parent = User::factory()->create([
        'role' => 'parent',
        'email_verified_at' => now(),
    ]);

    $child1 = \App\Models\Student::factory()->create([
        'nis' => 'NIS001',
        'birth_date' => '2015-01-01',
    ]);
    $child2 = \App\Models\Student::factory()->create([
        'nis' => 'NIS002',
        'birth_date' => '2018-05-20',
    ]);

    $parent->students()->attach($child1->id, ['relationship' => 'wali', 'is_primary' => false]);
    $parent->students()->attach($child2->id, ['relationship' => 'wali', 'is_primary' => false]);

    // Login with child2 NIS & birth date (20052018)
    $response = $this->post(route('login.store'), [
        'email' => 'NIS002',
        'password' => '20052018',
    ]);

    $this->assertAuthenticatedAs($parent);
    expect($parent->fresh()->active_student_id)->toBe($child2->id);
});

test('logging in with NIS auto creates parent account on the fly if not exists', function () {
    $student = \App\Models\Student::factory()->create([
        'nis' => 'NIS_NEW',
        'name' => 'Fulan bin Fulan',
        'parent_name' => 'Bapak Fulan',
        'birth_date' => '2017-12-25',
    ]);

    expect($student->parents()->count())->toBe(0);

    $response = $this->post(route('login.store'), [
        'email' => 'NIS_NEW',
        'password' => '25122017',
    ]);

    $this->assertAuthenticated();
    $authUser = auth()->user();
    expect($authUser->role)->toBe('parent')
        ->and($student->fresh()->parents()->count())->toBe(1)
        ->and($authUser->active_student_id)->toBe($student->id);
});

test('invalid credentials error message is in indonesian', function () {
    $response = $this->post(route('login.store'), [
        'email' => 'unknown@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors([
        'email' => 'Kombinasi email / nomor WhatsApp atau kata sandi yang Anda masukkan tidak sesuai.',
    ]);
});

test('super admins and unit admins are redirected to admin dashboard after login', function (string $role) {
    $admin = User::factory()->create([
        'role' => $role,
        'unit' => $role === 'admin' ? 'sd' : null,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('admin.dashboard'));
})->with(['super_admin', 'admin']);

test('admin visiting parent dashboard without impersonation is redirected to admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin',
    ]);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertRedirect(route('admin.dashboard'));
});

test('admin impersonating a student can access parent dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin',
    ]);
    $student = \App\Models\Student::factory()->create();

    $response = $this->actingAs($admin)
        ->withSession(['impersonating_student_id' => $student->id])
        ->get(route('dashboard'));

    $response->assertOk();
});
