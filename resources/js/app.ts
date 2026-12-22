import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const getAppName = (): string =>
    (window as any).__APP_NAME__ ||
    import.meta.env.VITE_APP_NAME ||
    'SAANS Parent';

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    (window as any).__saansDeferredPrompt = event;
    window.dispatchEvent(new CustomEvent('saans-pwa-prompt-ready'));
});

window.addEventListener('message', (event) => {
    const dialog = document.getElementById(
        'inertia-error-dialog',
    ) as HTMLDialogElement | null;
    const frame = dialog?.querySelector('iframe');
    if (!dialog || !frame || event.source !== frame.contentWindow) {
        return;
    }

    if (event.data?.type === 'sans-close-error-dialog') {
        dialog.close();
        return;
    }

    if (event.data?.type === 'sans-error-dialog-ready') {
        dialog.classList.add('sans-error-compact');
        frame.contentWindow?.postMessage(
            {
                type: 'sans-sync-theme',
                isDark: document.documentElement.classList.contains('dark'),
            },
            '*',
        );
    }
});

void createInertiaApp({
    title: (title) => {
        const appName = getAppName();
        return title ? `${appName} — ${title}` : appName;
    },
    layout: (name) => {
        switch (true) {
            case name === 'Welcome' ||
                name === 'mobile/Welcome' ||
                name === 'auth/Login':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
