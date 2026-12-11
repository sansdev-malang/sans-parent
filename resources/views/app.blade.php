<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        @php
            $sysSettings = \App\Models\SystemSetting::getSettings();
            $brandingVer = substr(md5(($sysSettings->updated_at ?? '') . '|' . ($sysSettings->app_name ?? '') . '|' . ($sysSettings->app_favicon ?? '') . '|' . ($sysSettings->app_logo ?? '')), 0, 10);
            $resolvedAppName = trim((string) ($sysSettings->app_name ?? '')) ?: config('app.name', 'SAANS Parent');
            $hasCustomPwaIcon = !empty($sysSettings->app_favicon) || !empty($sysSettings->app_logo);
        @endphp
        @if (!empty($sysSettings->app_favicon))
            <link rel="icon" href="{{ $sysSettings->app_favicon }}?v={{ $brandingVer }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @endif
        @if ($hasCustomPwaIcon)
            <link rel="apple-touch-icon" href="/pwa-icon/180?v={{ $brandingVer }}">
        @else
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif
        <link rel="manifest" href="/pwa-manifest?v={{ $brandingVer }}">
        <meta name="theme-color" content="#059669">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ $resolvedAppName }}">
        <script>
            window.__APP_NAME__ = @json($resolvedAppName);
        </script>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ $resolvedAppName }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js?v={{ $brandingVer }}', { updateViaCache: 'none' }).catch(() => {});
                });
            }
        </script>
    </body>
</html>
