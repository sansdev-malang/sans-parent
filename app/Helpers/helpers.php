<?php

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

if (! function_exists('native_ui_device')) {
    /**
     * Detect the device UI type strictly from the current HTTP User-Agent.
     */
    function native_ui_device(?Request $request = null): string
    {
        $request ??= request();
        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return 'desktop';
        }

        return preg_match('/Mobile|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini|webOS/i', $ua)
            ? 'mobile'
            : 'desktop';
    }
}

if (! function_exists('set_ui_mode_cookie')) {
    /**
     * Persist manual UI override for the current browser session only,
     * tagged with the originating User-Agent device class.
     */
    function set_ui_mode_cookie(string $targetMode, ?Request $request = null): void
    {
        if (! in_array($targetMode, ['mobile', 'desktop'], true)) {
            return;
        }

        $nativeDevice = native_ui_device($request);
        if ($targetMode === $nativeDevice) {
            cookie()->queue(cookie()->forget('sans_ui_mode', '/'));
            return;
        }

        cookie()->queue(cookie('sans_ui_mode', "{$targetMode}|{$nativeDevice}", 0, '/', null, false, false));
    }
}

if (! function_exists('is_mobile_ui')) {
    /**
     * Determine whether the current request should render the dedicated mobile UI.
     */
    function is_mobile_ui(): bool
    {
        $request = request();

        $forced = $request->attributes->get('sans_ui_mode') ?: $request->query('ui');
        if (in_array($forced, ['mobile', 'desktop'], true)) {
            return $forced === 'mobile';
        }

        $nativeDevice = native_ui_device($request);
        $cookieMode = (string) $request->cookie('sans_ui_mode', '');
        if ($cookieMode !== '' && str_contains($cookieMode, '|')) {
            [$target, $originDevice] = explode('|', $cookieMode, 2);
            if ($originDevice === $nativeDevice && in_array($target, ['mobile', 'desktop'], true)) {
                return $target === 'mobile';
            }
        }

        return $nativeDevice === 'mobile';
    }
}

if (! function_exists('mobile_inertia')) {
    /**
     * Render dedicated mobile Inertia page component when running in mobile UI
     * and the mobile component exists, falling back cleanly to desktop component.
     */
    function mobile_inertia(string $component, array $props = []): Response
    {
        if (is_mobile_ui()) {
            $mobileComponent = 'mobile/' . ltrim($component, '/');
            $mobilePath = resource_path('js/pages/' . str_replace('/', DIRECTORY_SEPARATOR, $mobileComponent) . '.vue');
            if (is_file($mobilePath)) {
                return Inertia::render($mobileComponent, $props);
            }
        }

        return Inertia::render($component, $props);
    }
}
