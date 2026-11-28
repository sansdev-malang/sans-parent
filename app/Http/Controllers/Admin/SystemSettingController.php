<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SystemSettingController extends Controller
{
    /**
     * Menampilkan formulir pengaturan identitas aplikasi & data yayasan.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Pengaturan identitas dan data yayasan hanya dapat diakses oleh Super Admin.');
        }

        $settings = SystemSetting::getSettings();

        return Inertia::render('Admin/SystemSettings/Index', [
            'settings' => $settings,
        ]);
    }

    /**
     * Memperbarui pengaturan identitas aplikasi dan data yayasan.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Pengaturan identitas dan data yayasan hanya dapat diakses oleh Super Admin.');
        }

        $validated = $request->validate([
            'app_name' => 'required|string|max:100',
            'app_short_name' => 'nullable|string|max:20',
            'app_tagline' => 'nullable|string|max:200',
            'app_logo_text' => 'nullable|string|max:10',
            'copyright_text' => 'required|string|max:255',
            'foundation_name' => 'required|string|max:150',
            'foundation_legal' => 'nullable|string|max:150',
            'foundation_address' => 'nullable|string|max:300',
            'foundation_phone' => 'nullable|string|max:50',
            'foundation_email' => 'nullable|email|max:100',
            'foundation_website' => 'nullable|string|max:150',
            'helpdesk_whatsapp' => 'nullable|string|max:30',
            'helpdesk_hours' => 'nullable|string|max:100',
            'app_logo' => 'nullable|image|max:2048',
            'foundation_logo' => 'nullable|image|max:2048',
            'app_favicon' => 'nullable|image|max:1024',
        ]);

        $settings = SystemSetting::getSettings();

        // Handle File Uploads
        if ($request->hasFile('app_logo')) {
            $path = $request->file('app_logo')->store('branding', 'public');
            $validated['app_logo'] = Storage::url($path);
        } else {
            unset($validated['app_logo']);
        }

        if ($request->hasFile('foundation_logo')) {
            $path = $request->file('foundation_logo')->store('branding', 'public');
            $validated['foundation_logo'] = Storage::url($path);
        } else {
            unset($validated['foundation_logo']);
        }

        if ($request->hasFile('app_favicon')) {
            $path = $request->file('app_favicon')->store('branding', 'public');
            $validated['app_favicon'] = Storage::url($path);
        } else {
            unset($validated['app_favicon']);
        }

        $settings->update($validated);

        return back()->with('success', 'Identitas aplikasi dan data yayasan berhasil diperbarui secara dinamis.');
    }
}
