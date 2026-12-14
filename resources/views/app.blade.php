@php
    $sysSettings = \App\Models\SystemSetting::getSettings();
    $brandingVer = substr(md5(($sysSettings->updated_at ?? '') . '|' . ($sysSettings->app_name ?? '') . '|' . ($sysSettings->app_favicon ?? '') . '|' . ($sysSettings->app_logo ?? '') . '|darkbar1'), 0, 10);
    $resolvedAppName = trim((string) ($sysSettings->app_name ?? '')) ?: config('app.name', 'SAANS Parent');
    $hasCustomPwaIcon = !empty($sysSettings->app_favicon) || !empty($sysSettings->app_logo);
    $rawAppearance = $_COOKIE['appearance'] ?? ($appearance ?? 'system');
    $ssrAppearance = in_array($rawAppearance, ['dark', 'light', 'system'], true) ? $rawAppearance : 'system';
    $compName = (string) ($page['component'] ?? '');
    $isAuthScreen = $compName === 'mobile/Welcome' || str_starts_with($compName, 'auth/');
    $darkThemeHex = $isAuthScreen ? '#064e3b' : '#0c0e12';
    $ssrBgHex = $isAuthScreen ? '#090d0b' : '#0c0e12';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => $ssrAppearance === 'dark']) @if($ssrAppearance === 'dark') style="color-scheme: dark; background-color: {{ $ssrBgHex }};" @elseif($ssrAppearance === 'light') style="color-scheme: light; background-color: #ffffff;" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">

        @if ($ssrAppearance === 'dark')
            <meta name="theme-color" content="{{ $darkThemeHex }}">
        @elseif ($ssrAppearance === 'light')
            <meta name="theme-color" content="#009846">
        @else
            <meta name="theme-color" media="(prefers-color-scheme: light)" content="#009846">
            <meta name="theme-color" media="(prefers-color-scheme: dark)" content="{{ $darkThemeHex }}">
        @endif
        <link id="saans-pwa-manifest" rel="manifest" href="/pwa-manifest?v={{ $brandingVer }}{{ $ssrAppearance !== 'system' ? '&theme=' . $ssrAppearance : '' }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ $resolvedAppName }}">

        {{-- Inline script to detect saved/system dark mode immediately before paint --}}
        <script>
            (function() {
                var saved = null;
                try { saved = localStorage.getItem('appearance'); } catch (e) {}
                var mode = saved || @json($ssrAppearance);
                var isDark = mode === 'dark' || (mode === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                var themeName = isDark ? 'dark' : 'light';
                var isAuth = @json($isAuthScreen);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = themeName;
                document.documentElement.style.backgroundColor = isDark ? (isAuth ? '#090d0b' : '#0c0e12') : '#ffffff';
                document.querySelectorAll('meta[name="theme-color"]').forEach(function (el) { el.remove(); });
                var meta = document.createElement('meta');
                meta.name = 'theme-color';
                meta.content = isDark ? (isAuth ? '#064e3b' : '#0c0e12') : '#009846';
                document.head.appendChild(meta);
                var manifestEl = document.getElementById('saans-pwa-manifest');
                if (manifestEl && manifestEl.href) {
                    try {
                        var u = new URL(manifestEl.href, window.location.origin);
                        u.searchParams.set('theme', themeName);
                        if (manifestEl.href !== u.toString()) manifestEl.href = u.toString();
                    } catch (e) {}
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #ffffff;
            }

            html.dark {
                background-color: {{ $ssrBgHex }};
                color-scheme: dark;
            }
        </style>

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
