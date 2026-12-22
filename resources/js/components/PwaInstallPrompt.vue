<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Download, Share, X } from '@lucide/vue';

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{
        outcome: 'accepted' | 'dismissed';
        platform: string;
    }>;
}

const INSTALLED_KEY = 'sans_parent_pwa_installed_v1';
const SNOOZE_KEY = 'sans_parent_pwa_snooze_until_v1';
const SNOOZE_MS = 6 * 60 * 60 * 1000;

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
const appName = computed(
    () =>
        settings.value.app_name ||
        (window as any).__APP_NAME__ ||
        'SAANS Parent',
);
const iconUrl = computed(() => {
    const raw = settings.value.app_favicon || settings.value.app_logo || '';
    if (!raw) return '/apple-touch-icon.png';
    const ver = encodeURIComponent(
        String(settings.value.updated_at || raw || '1'),
    );
    return `/pwa-icon/192?v=${ver}`;
});

const visible = ref(false);
const showGuide = ref(false);
const mode = ref<'native' | 'ios' | 'inapp' | 'browser'>('native');

const getDeferredPrompt = (): BeforeInstallPromptEvent | null => {
    return (window as any).__saansDeferredPrompt || null;
};

const isStandalone = (): boolean => {
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
};

const isMarkedInstalled = (): boolean => {
    try {
        return localStorage.getItem(INSTALLED_KEY) === '1';
    } catch {
        return false;
    }
};

const isSnoozed = (): boolean => {
    try {
        const until = Number(localStorage.getItem(SNOOZE_KEY) || '0');
        return until > Date.now();
    } catch {
        return false;
    }
};

const detectPlatform = () => {
    const ua = navigator.userAgent || '';
    const isAndroid = /Android/i.test(ua);
    const isIOS =
        /iPad|iPhone|iPod/.test(ua) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isInApp =
        /FBAN|FBAV|Instagram|Line|MicroMessenger|WhatsApp|Twitter/i.test(ua);
    return { isAndroid, isIOS, isInApp };
};

const showForNative = () => {
    if (isStandalone() || isMarkedInstalled() || isSnoozed()) return;
    if (getDeferredPrompt()) {
        mode.value = 'native';
        visible.value = true;
    }
};

const openInstallPromptManually = async () => {
    if (isStandalone()) return;
    try {
        localStorage.removeItem(INSTALLED_KEY);
        localStorage.removeItem(SNOOZE_KEY);
    } catch {}

    const deferred = getDeferredPrompt();
    if (deferred) {
        mode.value = 'native';
        visible.value = true;
        showGuide.value = false;
        await handleInstallClick();
        return;
    }

    const { isIOS, isInApp } = detectPlatform();
    mode.value = isInApp ? 'inapp' : isIOS ? 'ios' : 'browser';
    visible.value = true;
    showGuide.value = true;
};

const handleInstallClick = async () => {
    const deferred = getDeferredPrompt();
    if (mode.value === 'native' && deferred) {
        try {
            await deferred.prompt();
            const choice = await deferred.userChoice;
            (window as any).__saansDeferredPrompt = null;
            visible.value = false;
            if (choice.outcome === 'accepted') {
                try {
                    localStorage.setItem(INSTALLED_KEY, '1');
                } catch {}
            } else {
                try {
                    localStorage.setItem(
                        SNOOZE_KEY,
                        String(Date.now() + SNOOZE_MS),
                    );
                } catch {}
            }
        } catch {
            visible.value = false;
        }
        return;
    }

    showGuide.value = !showGuide.value;
};

const dismiss = () => {
    visible.value = false;
    showGuide.value = false;
    try {
        localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_MS));
    } catch {}
};

const onPromptReady = () => {
    if (!isStandalone()) {
        try {
            localStorage.removeItem(INSTALLED_KEY);
        } catch {}
    }
    setTimeout(showForNative, 450);
};

const onAppInstalled = () => {
    (window as any).__saansDeferredPrompt = null;
    visible.value = false;
    showGuide.value = false;
    try {
        localStorage.setItem(INSTALLED_KEY, '1');
    } catch {}
};

const onManualShow = () => {
    void openInstallPromptManually();
};

onMounted(() => {
    (window as any).__saansShowPwaInstall = openInstallPromptManually;
    window.addEventListener('saans-show-pwa-install', onManualShow);

    if (isStandalone()) {
        try {
            localStorage.setItem(INSTALLED_KEY, '1');
        } catch {}
        return;
    }

    window.addEventListener('saans-pwa-prompt-ready', onPromptReady);
    window.addEventListener('appinstalled', onAppInstalled);

    if (getDeferredPrompt()) {
        try {
            localStorage.removeItem(INSTALLED_KEY);
        } catch {}
        setTimeout(showForNative, 450);
        return;
    }

    const { isAndroid, isIOS, isInApp } = detectPlatform();
    if (!isMarkedInstalled() && !isSnoozed()) {
        if (isIOS || isInApp) {
            mode.value = isInApp ? 'inapp' : 'ios';
            setTimeout(() => {
                if (!isStandalone() && !isSnoozed() && !getDeferredPrompt()) {
                    visible.value = true;
                }
            }, 900);
        } else if (isAndroid) {
            setTimeout(() => {
                if (
                    !isStandalone() &&
                    !isMarkedInstalled() &&
                    !isSnoozed() &&
                    !getDeferredPrompt() &&
                    !visible.value
                ) {
                    mode.value = 'browser';
                    visible.value = true;
                }
            }, 1500);
        }
    }
});

onBeforeUnmount(() => {
    if ((window as any).__saansShowPwaInstall === openInstallPromptManually) {
        delete (window as any).__saansShowPwaInstall;
    }
    window.removeEventListener('saans-show-pwa-install', onManualShow);
    window.removeEventListener('saans-pwa-prompt-ready', onPromptReady);
    window.removeEventListener('appinstalled', onAppInstalled);
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="visible"
            class="pointer-events-none fixed inset-x-3 top-0 z-[9990] flex flex-col items-center sm:inset-x-auto sm:right-4 sm:items-end"
            style="padding-top: calc(10px + env(safe-area-inset-top, 0px))"
        >
            <div
                role="region"
                aria-label="Pasang Aplikasi"
                class="pointer-events-auto flex w-full max-w-[390px] animate-in items-center justify-between gap-2.5 rounded-2xl border border-slate-200/90 bg-white/95 px-3 py-2 shadow-[0_10px_30px_rgba(15,23,42,0.14)] backdrop-blur-md duration-200 fade-in slide-in-from-top-3 dark:border-zinc-800 dark:bg-zinc-900/95 dark:shadow-[0_12px_32px_rgba(0,0,0,0.5)]"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <img
                        :src="iconUrl"
                        :alt="appName"
                        class="h-8 w-8 shrink-0 rounded-xl border border-slate-200/80 bg-white object-contain p-0.5 dark:border-zinc-800 dark:bg-zinc-950"
                    />
                    <div class="min-w-0 leading-tight">
                        <p
                            class="truncate text-xs font-bold text-slate-900 dark:text-white"
                        >
                            {{ appName }}
                        </p>
                        <p
                            class="mt-0.5 truncate text-[10.5px] text-slate-500 dark:text-zinc-400"
                        >
                            Install untuk akses cepat
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <button
                        type="button"
                        @click="handleInstallClick"
                        class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-xl bg-emerald-600 px-3 text-[11px] font-bold text-white shadow-xs transition-all hover:bg-emerald-700 active:scale-[0.97]"
                    >
                        <Download class="size-3" />
                        <span>Install</span>
                    </button>
                    <button
                        type="button"
                        @click="dismiss"
                        aria-label="Tutup notifikasi install"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-full text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>
            </div>

            <!-- Panduan Ringkas Mengambang untuk iOS Safari / In-App Browser -->
            <div
                v-if="showGuide"
                class="pointer-events-auto mt-2 w-full max-w-[390px] space-y-1.5 rounded-2xl border border-slate-200/90 bg-white/95 p-3 text-[11px] leading-relaxed text-slate-700 shadow-lg backdrop-blur-md dark:border-zinc-800 dark:bg-zinc-900/95 dark:text-zinc-300"
            >
                <template v-if="mode === 'ios'">
                    <p
                        class="flex items-center gap-1.5 font-bold text-slate-900 dark:text-white"
                    >
                        <Share class="size-3.5 text-emerald-600" />
                        <span>Cara Pasang di iPhone / iPad (Safari):</span>
                    </p>
                    <p>
                        1. Ketuk ikon <strong>Bagikan (Share)</strong> di bar
                        bawah Safari.
                    </p>
                    <p>
                        2. Pilih
                        <strong
                            >Tambah ke Layar Utama (Add to Home Screen)</strong
                        >
                        lalu ketuk <strong>Tambah</strong>.
                    </p>
                </template>
                <template v-else-if="mode === 'inapp'">
                    <p class="font-bold text-slate-900 dark:text-white">
                        Buka di Browser Chrome / Safari:
                    </p>
                    <p>
                        Ketuk menu titik tiga di pojok browser, lalu pilih
                        <strong>Buka di Chrome/Safari</strong> untuk memasang
                        aplikasi.
                    </p>
                </template>
                <template v-else>
                    <p class="font-bold text-slate-900 dark:text-white">
                        Cara Pasang Aplikasi di Perangkat:
                    </p>
                    <p>
                        Buka menu browser (ikon titik tiga / bagikan di pojok
                        kanan atas atau bawah), lalu pilih
                        <strong>Install App</strong> atau
                        <strong>Tambahkan ke Layar Utama</strong>.
                    </p>
                </template>
            </div>
        </div>
    </Teleport>
</template>
