<script setup lang="ts">
import { computed, nextTick, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import PwaInstallPrompt from '@/components/PwaInstallPrompt.vue';
import { syncThemeChrome, useAppearance } from '@/composables/useAppearance';

const page = usePage();
const { resolvedAppearance, updateAppearance } = useAppearance();
const toggleTheme = () => {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
};

onMounted(() => {
    void nextTick(() => syncThemeChrome());
});
const settings = computed(() => (page.props as any).systemSettings || {});
const appName = computed(
    () => settings.value.app_name || (page.props as any).name || 'SAANS Parent',
);
const foundationName = computed(
    () => settings.value.foundation_name || 'Yayasan Pendidikan Anak Saleh',
);

const brandingVer = computed(() =>
    encodeURIComponent(
        String(
            settings.value.updated_at ||
                settings.value.app_favicon ||
                settings.value.app_logo ||
                '1',
        ),
    ),
);
const embossIconUrl = computed(() => `/pwa-icon/512?v=${brandingVer.value}`);
const logoUrl = computed(
    () =>
        settings.value.app_logo ||
        settings.value.login_logo ||
        settings.value.app_favicon ||
        null,
);
</script>

<template>
    <div
        class="saans-auth-shell overflow-x-hidden text-slate-900 dark:text-slate-50"
    >
        <!-- EMERALD HERO HEADER (Identik gaya sans-hrd) -->
        <div
            class="saans-auth-hero overflow-hidden bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 px-5 text-white"
        >
            <div
                class="pointer-events-none absolute -top-12 -right-12 h-44 w-44 rounded-full bg-white/10 blur-xl"
            ></div>
            <div
                class="pointer-events-none absolute bottom-0 -left-10 h-32 w-32 rounded-full bg-black/10 blur-xl"
            ></div>

            <!-- Theme Toggle pojok kanan atas -->
            <div
                class="absolute top-[max(0.75rem,env(safe-area-inset-top))] right-4 z-20"
            >
                <button
                    type="button"
                    @click="toggleTheme"
                    :title="
                        resolvedAppearance === 'dark'
                            ? 'Ganti ke Mode Terang'
                            : 'Ganti ke Mode Gelap'
                    "
                    aria-label="Ubah Tema"
                    class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-white/15 text-white shadow-xs backdrop-blur-sm transition-all hover:bg-white/25 active:scale-90"
                >
                    <Sun
                        v-if="resolvedAppearance === 'dark'"
                        class="h-4 w-4 text-amber-300"
                    />
                    <Moon v-else class="h-4 w-4 text-white" />
                </button>
            </div>

            <div
                class="relative z-10 mx-auto flex max-w-md flex-col items-center text-center"
            >
                <div
                    class="mb-1.5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg"
                >
                    <img
                        v-if="logoUrl"
                        :src="logoUrl"
                        :alt="`Logo ${appName}`"
                        class="h-full w-full object-contain select-none"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center rounded-xl bg-[#009846] text-lg font-black text-white"
                    >
                        {{ appName.slice(0, 1).toUpperCase() }}
                    </div>
                </div>
                <h1
                    class="text-base leading-tight font-extrabold tracking-tight sm:text-lg"
                >
                    {{ appName }}
                </h1>
                <p
                    class="mt-0.5 max-w-xs truncate text-[11px] font-medium text-emerald-100/90"
                >
                    {{ foundationName }}
                </p>
            </div>
        </div>

        <!-- EMBOSS WATERMARK LOGO DI LATAR BAWAH -->
        <div aria-hidden="true" class="saans-bg-watermark">
            <img :src="embossIconUrl" alt="" class="saans-logo-emboss" />
        </div>

        <!-- CONTENT CARD + BOTTOM EMBOSS -->
        <div class="saans-auth-body relative z-10 px-4">
            <div class="relative z-10 mx-auto w-full max-w-md space-y-3">
                <div
                    class="saans-auth-card w-full space-y-2.5 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-xl sm:p-5 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <slot />
                </div>

                <slot name="after-card" />
            </div>

            <!-- Emboss Nama Aplikasi -->
            <div
                aria-hidden="true"
                class="pointer-events-none relative z-10 flex shrink-0 flex-col items-center justify-center pt-2 pb-0.5 text-center select-none"
            >
                <span
                    class="saans-footer-emboss text-sm leading-none font-black sm:text-base"
                >
                    {{ String(appName).toUpperCase() }}
                </span>
            </div>
        </div>

        <PwaInstallPrompt />
    </div>
</template>

<style>
.saans-auth-shell {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background-color: #e7ebe8;
}
html.dark .saans-auth-shell {
    background-color: #090d0b;
}
.saans-auth-hero {
    position: relative;
    z-index: 2;
    flex-shrink: 0;
    padding-top: max(0.85rem, env(safe-area-inset-top));
    padding-bottom: 1.85rem;
}
html.dark .saans-auth-hero {
    background: linear-gradient(
        135deg,
        #064e3b 0%,
        #065f46 55%,
        #115e59 100%
    ) !important;
}
.saans-auth-body {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow-y: auto;
    overscroll-behavior-y: contain;
    margin-top: -1.15rem;
    padding-bottom: max(1rem, calc(env(safe-area-inset-bottom, 0px) + 0.75rem));
}
@media all and (display-mode: standalone) {
    .saans-auth-body {
        padding-bottom: max(
            1.35rem,
            calc(env(safe-area-inset-bottom, 0px) + 0.9rem)
        );
    }
}
.saans-footer-emboss {
    display: inline-block;
    font-size: 0.95rem;
    font-weight: 900;
    line-height: 1.1;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: rgba(15, 23, 42, 0.22);
    text-shadow:
        0 1px 0 rgba(255, 255, 255, 0.95),
        0 -1px 1px rgba(15, 23, 42, 0.12);
}
html.dark .saans-footer-emboss {
    color: rgba(226, 232, 240, 0.36);
    text-shadow:
        0 1px 0 rgba(255, 255, 255, 0.16),
        0 -1px 2px rgba(0, 0, 0, 0.95);
}
.saans-bg-watermark {
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    height: 44vh;
    height: 44dvh;
    z-index: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    pointer-events: none;
    user-select: none;
}
.saans-logo-emboss {
    width: 100%;
    max-width: 480px;
    height: 100%;
    object-fit: cover;
    object-position: center;
    filter: grayscale(100%) contrast(1.18)
        drop-shadow(0 1px 0 rgba(255, 255, 255, 0.95));
    opacity: 0.11;
    mix-blend-mode: multiply;
    -webkit-mask-image: linear-gradient(
        to bottom,
        transparent 0%,
        #000 20%,
        #000 100%
    );
    mask-image: linear-gradient(to bottom, transparent 0%, #000 20%, #000 100%);
}
html.dark .saans-logo-emboss {
    filter: grayscale(100%) contrast(1.2) brightness(1.65)
        drop-shadow(0 1px 0 rgba(0, 0, 0, 0.95));
    opacity: 0.2;
    mix-blend-mode: screen;
}
.saans-auth-card {
    background: linear-gradient(180deg, #ffffff 0%, #ffffff 55%, #f1f9f4 100%);
}
html.dark .saans-auth-card {
    background: linear-gradient(180deg, #161b18 0%, #161b18 68%, #101714 100%);
    border-color: rgba(255, 255, 255, 0.14);
    box-shadow:
        0 20px 45px rgba(0, 0, 0, 0.55),
        inset 0 1px 0 rgba(255, 255, 255, 0.07);
}
</style>
