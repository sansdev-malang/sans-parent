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
     * Memperbarui pengaturan identitas aplikasi, data yayasan, dan background login.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Pengaturan identitas dan data yayasan hanya dapat diakses oleh Super Admin.');
        }

        // Tangkap kondisi jika berkas melebihi post_max_size PHP sehingga $_POST terhapus
        $contentLength = (int) $request->header('CONTENT-LENGTH', 0);
        if ($contentLength > 0 && empty($request->all())) {
            return back()->withErrors([
                'login_bg_video' => 'Ukuran berkas melebihi batas maksimal server. Mohon gunakan video dengan ukuran maksimal 50 MB.',
            ]);
        }

        $validated = $request->validate([
            'app_name' => 'required|string|max:100',
            'app_short_name' => 'nullable|string|max:20',
            'app_tagline' => 'nullable|string|max:200',
            'login_hero_title' => 'nullable|string|max:200',
            'login_hero_subtitle' => 'nullable|string|max:500',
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
            'login_bg_type' => 'required|in:gradient,image,video',
            'login_bg_gradient' => 'nullable|string|in:emerald,blue,violet,sunset,teal,rose,slate',
            'login_bg_overlay_opacity' => 'required|integer|min:0|max:100',
            'login_bg_image_url' => 'nullable|string|max:500',
            'login_bg_video_url' => 'nullable|string|max:500',
            'app_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|extensions:jpeg,png,jpg,webp|max:2048',
            'login_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|extensions:jpeg,png,jpg,webp|max:2048',
            'foundation_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|extensions:jpeg,png,jpg,webp|max:2048',
            'app_favicon' => 'nullable|file|mimes:jpeg,png,jpg,ico,webp|extensions:jpeg,png,jpg,ico,webp|max:2048',
            'login_bg_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|extensions:jpeg,png,jpg,webp|max:10240',
            'login_bg_video' => 'nullable|file|mimes:mp4,webm,ogv,ogg,mov|extensions:mp4,webm,ogv,ogg,mov|max:51200',
        ], [
            'login_bg_video.max' => 'Ukuran berkas video maksimal adalah 50 MB.',
            'login_bg_image.max' => 'Ukuran berkas gambar maksimal adalah 10 MB.',
            'app_name.required' => 'Nama aplikasi wajib diisi.',
            'foundation_name.required' => 'Nama yayasan wajib diisi.',
        ]);

        $settings = SystemSetting::getSettings();

        // 1. Handle Upload Logo & Favicon
        if ($request->hasFile('app_logo')) {
            $this->deleteOldFile($settings->app_logo);
            $path = $request->file('app_logo')->store('branding', 'public');
            $validated['app_logo'] = Storage::url($path);
        } else {
            unset($validated['app_logo']);
        }

        if ($request->hasFile('login_logo')) {
            $this->deleteOldFile($settings->login_logo);
            $path = $request->file('login_logo')->store('branding', 'public');
            $validated['login_logo'] = Storage::url($path);
        } else {
            unset($validated['login_logo']);
        }

        if ($request->hasFile('foundation_logo')) {
            $this->deleteOldFile($settings->foundation_logo);
            $path = $request->file('foundation_logo')->store('branding', 'public');
            $validated['foundation_logo'] = Storage::url($path);
        } else {
            unset($validated['foundation_logo']);
        }

        if ($request->hasFile('app_favicon')) {
            $this->deleteOldFile($settings->app_favicon);
            $path = $request->file('app_favicon')->store('branding', 'public');
            $validated['app_favicon'] = Storage::url($path);
        } else {
            unset($validated['app_favicon']);
        }

        // 2. Handle Upload / URL Background Gambar Login
        if ($request->hasFile('login_bg_image')) {
            $this->deleteOldFile($settings->login_bg_image);
            $path = $request->file('login_bg_image')->store('backgrounds', 'public');
            $validated['login_bg_image'] = Storage::url($path);
        } elseif (! empty($validated['login_bg_image_url'])) {
            if ($validated['login_bg_image_url'] !== $settings->login_bg_image) {
                $this->deleteOldFile($settings->login_bg_image);
            }
            $validated['login_bg_image'] = $validated['login_bg_image_url'];
        } else {
            unset($validated['login_bg_image']);
        }

        // 3. Handle Upload / URL Background Video Login
        if ($request->hasFile('login_bg_video')) {
            $videoFile = $request->file('login_bg_video');
            $allowedExtensions = ['mp4', 'webm', 'ogg', 'mov'];
            $extension = strtolower($videoFile->getClientOriginalExtension());
            if (! in_array($extension, $allowedExtensions)) {
                return back()->withErrors([
                    'login_bg_video' => "Format berkas .{$extension} tidak didukung. Harap unggah video berformat MP4, WebM, OGG, atau MOV.",
                ]);
            }
            $this->deleteOldFile($settings->login_bg_video);
            $path = $videoFile->store('backgrounds', 'public');
            $validated['login_bg_video'] = Storage::url($path);
        } elseif (! empty($validated['login_bg_video_url'])) {
            if ($validated['login_bg_video_url'] !== $settings->login_bg_video) {
                $this->deleteOldFile($settings->login_bg_video);
            }
            $validated['login_bg_video'] = $validated['login_bg_video_url'];
        } else {
            unset($validated['login_bg_video']);
        }

        unset($validated['login_bg_image_url'], $validated['login_bg_video_url']);

        $settings->fill($validated);
        $settings->updated_at = now();
        $settings->save();

        $this->bumpServiceWorkerCache();

        return back()->with('success', 'Konfigurasi identitas, data yayasan, dan background login berhasil disimpan.');
    }

    /**
     * Bump CACHE_NAME in public/sw.js so browser installs updated PWA assets/icons immediately.
     */
    protected function bumpServiceWorkerCache(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $swPath = public_path('sw.js');
        if (! is_file($swPath) || ! is_writable($swPath)) {
            return;
        }

        $contents = @file_get_contents($swPath);
        if (! is_string($contents) || $contents === '') {
            return;
        }

        $nextVersion = 'sans-parent-v' . time();
        $updated = preg_replace(
            "/(const\s+CACHE_NAME\s*=\s*['\"])sans-parent-v[^'\"]*(['\"])/",
            '${1}' . $nextVersion . '${2}',
            $contents,
            1
        );

        if (is_string($updated) && $updated !== '' && $updated !== $contents) {
            @file_put_contents($swPath, $updated);
        }
    }

    /**
     * Hapus berkas lama dari public storage jika berkas tersebut tersimpan secara lokal.
     */
    protected function deleteOldFile(?string $fileUrl): void
    {
        if (empty($fileUrl)) {
            return;
        }

        $storagePrefix = '/storage/';
        $pos = strpos($fileUrl, $storagePrefix);

        if ($pos !== false) {
            $relativePath = substr($fileUrl, $pos + strlen($storagePrefix));
            $relativePath = ltrim($relativePath, '/\\');

            if (! empty($relativePath) && Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }
    }
}
