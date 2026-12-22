<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ChevronRight,
    Headphones,
    LogOut,
    Monitor,
    Smartphone,
    Sparkles,
} from '@lucide/vue';
import MobileMenuGroups from '@/components/mobile/MobileMenuGroups.vue';
import { useAiAssistant } from '@/composables/useAiAssistant';
import { logout } from '@/routes';

const page = usePage();
const { openAiChat } = useAiAssistant();

const user = computed(() => (page.props.auth as any)?.user);
const activeStudent = computed(() => (page.props.auth as any)?.activeStudent);
const isSuperAdmin = computed(
    () =>
        Boolean((page.props.auth as any)?.isSuperAdmin) ||
        user.value?.role === 'super_admin',
);
const isAdmin = computed(
    () =>
        Boolean((page.props.auth as any)?.isAdmin) ||
        ['super_admin', 'admin'].includes(user.value?.role || ''),
);
const isImpersonating = computed(() =>
    Boolean((page.props.auth as any)?.isImpersonating),
);
const isAdminMode = computed(() => isAdmin.value && !isImpersonating.value);
const userUnit = computed(() =>
    String(
        (page.props.auth as any)?.userUnit || user.value?.unit || '',
    ).toUpperCase(),
);

const roleBadge = computed(() => {
    if (isAdminMode.value) {
        return isSuperAdmin.value
            ? 'Super Admin'
            : `Admin ${userUnit.value || 'Unit'}`;
    }
    if (isImpersonating.value) {
        return 'Simulasi Wali Murid';
    }
    return 'Wali Murid';
});

const initials = computed(() => {
    const raw = (user.value?.name || 'SA').trim();
    const parts = raw.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return raw.slice(0, 2).toUpperCase();
});

const isStandalonePwa = computed(() => {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
});

const triggerPwaInstall = () => {
    const fn = (window as any).__saansShowPwaInstall;
    if (typeof fn === 'function') {
        void fn();
    } else {
        window.dispatchEvent(new CustomEvent('saans-show-pwa-install'));
    }
};

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <Head title="Semua Menu" />

    <div class="space-y-4 p-4">
        <!-- ACCOUNT SUMMARY CARD (Identik sans-hrd) -->
        <section
            class="flex items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-[#009846] to-teal-600 text-base font-extrabold text-white"
                >
                    {{ initials }}
                </div>
                <div class="min-w-0">
                    <h2
                        class="truncate text-sm font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ user?.name || 'Pengguna' }}
                    </h2>
                    <p
                        class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                    >
                        {{ user?.email }}
                    </p>
                    <span
                        class="mt-1 inline-block rounded-full bg-[#009846]/12 px-2 py-0.5 text-[9px] font-extrabold text-[#009846] uppercase dark:bg-emerald-500/15 dark:text-emerald-400"
                    >
                        {{ roleBadge }}
                    </span>
                </div>
            </div>
            <Link
                href="/settings/profile"
                class="flex h-9 shrink-0 items-center rounded-xl bg-slate-100 px-3 text-xs font-bold text-slate-700 dark:bg-zinc-800 dark:text-slate-200"
            >
                Profil
            </Link>
        </section>

        <!-- INFO SISWA AKTIF & HELPDESK (Untuk Wali Murid / Impersonate) -->
        <section
            v-if="!isAdminMode && activeStudent"
            class="flex items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="min-w-0">
                <div
                    class="text-[10px] font-bold tracking-wider text-slate-400 uppercase dark:text-zinc-400"
                >
                    Ananda Aktif
                </div>
                <div
                    class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                >
                    {{ activeStudent.name }}
                </div>
                <div
                    class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                >
                    {{ String(activeStudent.unit || '').toUpperCase() }} &bull;
                    {{ activeStudent.classroom }} &bull; NIS
                    {{ activeStudent.nis }}
                </div>
            </div>
            <Link
                href="/student/dossier"
                class="flex h-8 shrink-0 items-center rounded-xl bg-emerald-50 px-2.5 text-[11px] font-bold text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400"
            >
                Buku Induk
            </Link>
        </section>

        <button
            v-if="!isAdminMode"
            type="button"
            @click="openAiChat"
            class="flex w-full cursor-pointer items-center justify-between rounded-3xl border border-[#009846]/25 bg-linear-to-r from-[#009846]/12 via-teal-500/10 to-emerald-500/5 p-3.5 text-left shadow-2xs transition-all active:scale-[0.99]"
        >
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#009846] text-white shadow-xs"
                >
                    <Headphones class="h-5 w-5" />
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span
                            class="text-xs font-extrabold text-slate-900 dark:text-white"
                            >Helpdesk Layanan Sekolah</span
                        >
                        <span
                            class="rounded-full bg-emerald-500/20 px-1.5 py-0.5 text-[9px] font-bold text-[#007a38] dark:text-emerald-300"
                            >Online</span
                        >
                    </div>
                    <p
                        class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                    >
                        Bantuan presensi, rapor, jemputan &amp; portal wali
                        murid
                    </p>
                </div>
            </div>
            <Sparkles
                class="h-4 w-4 shrink-0 text-[#009846] dark:text-emerald-400"
            />
        </button>

        <!-- GRUP MENU BERKATEGORI -->
        <MobileMenuGroups :collapsible="false" />

        <!-- SYSTEM SWITCH & LOGOUT (Identik sans-hrd) -->
        <section
            class="divide-y divide-slate-100 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xs dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <button
                v-if="!isStandalonePwa"
                type="button"
                @click="triggerPwaInstall"
                class="flex w-full cursor-pointer items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] active:bg-slate-50 dark:text-emerald-400 dark:active:bg-zinc-800"
            >
                <span class="flex items-center gap-3">
                    <Smartphone class="h-4 w-4" />
                    <span>Pasang Aplikasi di HP</span>
                </span>
                <ChevronRight class="h-4 w-4 opacity-70" />
            </button>

            <a
                href="/ui-mode/desktop"
                class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 active:bg-slate-50 dark:text-slate-200 dark:active:bg-zinc-800"
            >
                <span class="flex items-center gap-3">
                    <Monitor
                        class="h-4 w-4 text-[#009846] dark:text-emerald-400"
                    />
                    <span>Buka Tampilan Desktop Penuh</span>
                </span>
                <ChevronRight class="h-4 w-4 text-slate-400" />
            </a>

            <Link
                :href="logout()"
                method="post"
                as="button"
                @click="handleLogout"
                class="flex w-full cursor-pointer items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 active:bg-rose-50/40 dark:text-rose-400 dark:active:bg-rose-950/30"
            >
                <span class="flex items-center gap-3">
                    <LogOut class="h-4 w-4" />
                    <span>Keluar Aplikasi</span>
                </span>
                <ChevronRight class="h-4 w-4 opacity-60" />
            </Link>
        </section>
    </div>
</template>
