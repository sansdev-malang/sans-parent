<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('super admin can visit the admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));
    $response->assertOk();
});

test('unit admin can visit the admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'unit' => 'sd',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));
    $response->assertOk();
});

test('regular parent cannot visit the admin dashboard', function () {
    $user = User::factory()->create([
        'role' => 'parent',
    ]);

    $response = $this->actingAs($user)->get(route('admin.dashboard'));
    $response->assertForbidden();
});
