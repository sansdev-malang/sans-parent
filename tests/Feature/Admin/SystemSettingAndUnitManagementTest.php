<?php

use App\Models\SchoolUnit;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('super admin can update system settings and old files are cleaned up', function () {
    Storage::fake('public');

    $admin = User::factory()->create([
        'role' => 'super_admin',
    ]);

    // Initial file
    $oldFile = UploadedFile::fake()->image('old_logo.png');
    $oldPath = $oldFile->store('branding', 'public');

    $settings = SystemSetting::getSettings();
    $settings->update([
        'app_logo' => Storage::url($oldPath),
    ]);

    expect(Storage::disk('public')->exists($oldPath))->toBeTrue();

    // Upload new replacement file
    $newFile = UploadedFile::fake()->image('new_logo.png');

    $response = $this->actingAs($admin)->post('/admin/system-settings', [
        'app_name' => 'SAANS Portal',
        'foundation_name' => 'Yayasan Pendidikan Anak Saleh',
        'copyright_text' => '© 2026',
        'login_bg_type' => 'gradient',
        'login_bg_overlay_opacity' => 50,
        'app_logo' => $newFile,
    ]);

    $response->assertRedirect();

    // Old file should be deleted from storage
    expect(Storage::disk('public')->exists($oldPath))->toBeFalse();

    // New file should exist
    $settings->refresh();
    $newPath = str_replace('/storage/', '', $settings->app_logo);
    expect(Storage::disk('public')->exists($newPath))->toBeTrue();
});

test('super admin can update school unit details and short name reflects in database', function () {
    $admin = User::factory()->create([
        'role' => 'super_admin',
    ]);

    $unit = SchoolUnit::create([
        'slug' => 'test-unit',
        'name' => 'TK Islam Anak Saleh',
        'short_name' => 'TK Anak Saleh',
        'level' => 'PAUD / TK',
        'is_active' => true,
        'order' => 10,
    ]);

    $response = $this->actingAs($admin)->put("/admin/school-units/{$unit->id}", [
        'name' => 'TK Terpadu Islam Anak Saleh Malang',
        'short_name' => 'TK Terpadu',
        'level' => 'Kelompok Bermain / TK',
        'is_active' => true,
        'order' => 10,
    ]);

    $response->assertRedirect();

    $unit->refresh();
    expect($unit->name)->toBe('TK Terpadu Islam Anak Saleh Malang')
        ->and($unit->short_name)->toBe('TK Terpadu')
        ->and($unit->level)->toBe('Kelompok Bermain / TK');
});
