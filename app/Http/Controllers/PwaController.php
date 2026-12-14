<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PwaController extends Controller
{
    /**
     * Serve dynamic Web App Manifest synchronized with Admin SystemSetting.
     */
    public function manifest(): JsonResponse
    {
        $settings = SystemSetting::getSettings();
        $appName = trim((string) ($settings->app_name ?? '')) ?: 'SAANS Parent';
        $description = trim((string) ($settings->app_tagline ?? '')) ?: 'Portal Resmi Wali Murid';

        $icons = $this->buildIcons($settings);

        $themeParam = request()->query('theme');
        $cookieTheme = request()->cookie('appearance') ?: ($_COOKIE['appearance'] ?? null);
        $isLight = ($themeParam === 'light') || ($themeParam === null && $cookieTheme === 'light');
        $isDark = ! $isLight;

        return response()->json([
            'id' => '/',
            'name' => $appName,
            'short_name' => $appName,
            'description' => $description,
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => $isDark ? '#0c0e12' : '#ffffff',
            'theme_color' => $isDark ? '#0c0e12' : '#009846',
            'icons' => $icons,
        ], 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Serve PNG PWA icon resized cleanly from app_favicon or fallback to app_logo / apple-touch-icon.png.
     */
    public function icon(int $size): Response|BinaryFileResponse
    {
        $settings = SystemSetting::getSettings();
        $iconUrl = trim((string) ($settings->app_favicon ?? ''));
        if ($iconUrl === '') {
            $iconUrl = trim((string) ($settings->app_logo ?? ''));
        }
        $sourcePath = $this->resolveLocalFile($iconUrl);

        if (! $sourcePath || ! is_file($sourcePath)) {
            $fallback = public_path('apple-touch-icon.png');
            if (is_file($fallback)) {
                if (extension_loaded('gd')) {
                    $pngBinary = $this->resizeToSquarePng($fallback, $size);
                    if ($pngBinary !== null) {
                        return response($pngBinary, 200, [
                            'Content-Type' => 'image/png',
                            'Cache-Control' => 'public, max-age=3600',
                        ]);
                    }
                }
                return response()->file($fallback, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
            abort(404);
        }

        $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        if ($ext === 'svg') {
            return response()->file($sourcePath, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        if (extension_loaded('gd')) {
            $pngBinary = $this->resizeToSquarePng($sourcePath, $size);
            if ($pngBinary !== null) {
                return response($pngBinary, 200, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            }
        }

        return response()->file($sourcePath, [
            'Content-Type' => $this->guessMime($iconUrl),
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @return array<int, array<string, string>>
     */
    protected function buildIcons(SystemSetting $settings): array
    {
        $iconUrl = trim((string) ($settings->app_favicon ?? ''));
        if ($iconUrl === '') {
            $iconUrl = trim((string) ($settings->app_logo ?? ''));
        }

        if ($iconUrl === '') {
            return [
                [
                    'src' => '/apple-touch-icon.png',
                    'sizes' => '180x180',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => '/favicon.svg',
                    'sizes' => 'any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any maskable',
                ],
            ];
        }

        $ver = substr(md5($iconUrl . '|' . ($settings->updated_at ?? '')), 0, 10);
        $sourcePath = $this->resolveLocalFile($iconUrl);
        $ext = $sourcePath ? strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION)) : strtolower(pathinfo(parse_url($iconUrl, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));

        if ($ext === 'svg') {
            $separator = str_contains($iconUrl, '?') ? '&' : '?';

            return [
                [
                    'src' => "{$iconUrl}{$separator}v={$ver}",
                    'sizes' => 'any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => "/pwa-icon/192?v={$ver}",
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => "/pwa-icon/512?v={$ver}",
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
            ];
        }

        // Use extensionless Laravel icon routes so Nginx static-extension rules (*.png) cannot return 404.
        return [
            [
                'src' => "/pwa-icon/192?v={$ver}",
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => "/pwa-icon/512?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => "/pwa-icon/512?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ];
    }

    protected function resolveLocalFile(string $url): ?string
    {
        if ($url === '' || preg_match('#^https?://#i', $url)) {
            return null;
        }

        $clean = ltrim(strtok($url, '?') ?: $url, '/');
        if (str_starts_with($clean, 'storage/')) {
            $rel = substr($clean, strlen('storage/'));
            $storageCandidate = storage_path('app/public/' . $rel);
            if (is_file($storageCandidate)) {
                return $storageCandidate;
            }
        }

        $publicCandidate = public_path($clean);

        return is_file($publicCandidate) ? $publicCandidate : null;
    }

    protected function guessMime(string $url): string
    {
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?: $url));

        return match (pathinfo($path, PATHINFO_EXTENSION)) {
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            default => 'image/png',
        };
    }

    protected function resizeToSquarePng(string $path, int $size): ?string
    {
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'ico') {
            $extracted = $this->extractLargestPngFromIco($raw);
            if ($extracted !== null) {
                $raw = $extracted;
            }
        }

        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);
            return null;
        }

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);

        $scale = min($size / $srcW, $size / $srcH);
        $drawW = max(1, (int) round($srcW * $scale));
        $drawH = max(1, (int) round($srcH * $scale));
        $dstX = (int) floor(($size - $drawW) / 2);
        $dstY = (int) floor(($size - $drawH) / 2);

        imagecopyresampled($dst, $src, $dstX, $dstY, 0, 0, $drawW, $drawH, $srcW, $srcH);

        ob_start();
        imagepng($dst, null, 6);
        $binary = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        return is_string($binary) && $binary !== '' ? $binary : null;
    }

    /**
     * Extract embedded PNG image inside an .ico container (picking the largest valid PNG chunk).
     */
    protected function extractLargestPngFromIco(string $icoData): ?string
    {
        if (strlen($icoData) < 6) {
            return null;
        }

        $header = unpack('vreserved/vtype/vcount', substr($icoData, 0, 6));
        if (! $header || $header['type'] !== 1 || $header['count'] < 1) {
            return null;
        }

        $bestPng = null;
        $bestWidth = -1;
        $count = min((int) $header['count'], 32);

        for ($i = 0; $i < $count; $i++) {
            $offset = 6 + ($i * 16);
            if ($offset + 16 > strlen($icoData)) {
                break;
            }
            $entry = unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbpp/Vsize/Voffset', substr($icoData, $offset, 16));
            if (! $entry || $entry['size'] <= 8) {
                continue;
            }
            $chunk = substr($icoData, $entry['offset'], $entry['size']);
            if (str_starts_with($chunk, "\x89PNG\r\n\x1a\n")) {
                $width = $entry['width'] === 0 ? 256 : (int) $entry['width'];
                if ($width > $bestWidth) {
                    $bestWidth = $width;
                    $bestPng = $chunk;
                }
            }
        }

        return $bestPng;
    }
}
