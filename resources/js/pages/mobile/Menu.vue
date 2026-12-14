<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, Headphones, LogOut, Monitor, Smartphone, Sparkles } from '@lucide/vue';
import MobileMenuGroups from '@/components/mobile/MobileMenuGroups.vue';
import { useAiAssistant } from '@/composables/useAiAssistant';
import { logout } from '@/routes';

const page = usePage();
const { openAiChat } = useAiAssistant();

const user = computed(() => (page.props.auth as any)?.user);
const activeStudent = computed(() => (page.props.auth as any)?.activeStudent);
const isSuperAdmin = computed(() => Boolean((page.props.auth as any)?.isSuperAdmin) || user.value?.role === 'super_admin');
const isAdmin = computed(() => Boolean((page.props.auth as any)?.isAdmin) || ['super_admin', 'admin'].includes(user.value?.role || ''));
const isImpersonating = computed(() => Boolean((page.props.auth as any)?.isImpersonating));
const isAdminMode = computed(() => isAdmin.value && !isImpersonating.value);
const userUnit = computed(() => String((page.props.auth as any)?.userUnit || user.value?.unit || '').toUpperCase());

const roleBadge = computed(() => {
    if (isAdminMode.value) {
        return isSuperAdmin.value ? 'Super Admin' : `Admin ${userUnit.value || 'Unit'}`;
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

    <div class="p-4 space-y-4">
        <!-- ACCOUNT SUMMARY CARD (Identik sans-hrd) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-linear-to-br from-[#009846] to-teal-600 text-white font-extrabold text-base flex items-center justify-center shrink-0">
                    {{ initials }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">
                        {{ user?.name || 'Pengguna' }}
                    </h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                        {{ user?.email }}
                    </p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                        {{ roleBadge }}
                    </span>
                </div>
            </div>
            <Link
                href="/settings/profile"
                class="h-9 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center shrink-0"
            >
                Profil
            </Link>
        </section>

        <!-- INFO SISWA AKTIF & HELPDESK (Untuk Wali Murid / Impersonate) -->
        <section
            v-if="!isAdminMode && activeStudent"
            class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 flex items-center justify-between gap-3 shadow-2xs"
        >
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-400">Ananda Aktif</div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ activeStudent.name }}</div>
                <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                    {{ String(activeStudent.unit || '').toUpperCase() }} &bull; {{ activeStudent.classroom }} &bull; NIS {{ activeStudent.nis }}
                </div>
            </div>
            <Link
                href="/student/dossier"
                class="h-8 px-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[11px] font-bold flex items-center shrink-0"
            >
                Buku Induk
            </Link>
        </section>

        <button
            v-if="!isAdminMode"
            type="button"
            @click="openAiChat"
            class="w-full flex items-center justify-between p-3.5 rounded-3xl border border-[#009846]/25 bg-linear-to-r from-[#009846]/12 via-teal-500/10 to-emerald-500/5 active:scale-[0.99] transition-all text-left shadow-2xs cursor-pointer"
        >
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-[#009846] text-white flex items-center justify-center shrink-0 shadow-xs">
                    <Headphones class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-extrabold text-slate-900 dark:text-white">Helpdesk Layanan Sekolah</span>
                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-500/20 text-[#007a38] dark:text-emerald-300">Online</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                        Bantuan presensi, rapor, jemputan &amp; portal wali murid
                    </p>
                </div>
            </div>
            <Sparkles class="w-4 h-4 text-[#009846] dark:text-emerald-400 shrink-0" />
        </button>

        <!-- GRUP MENU BERKATEGORI -->
        <MobileMenuGroups :collapsible="false" />

        <!-- SYSTEM SWITCH & LOGOUT (Identik sans-hrd) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <button
                v-if="!isStandalonePwa"
                type="button"
                @click="triggerPwaInstall"
                class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] dark:text-emerald-400 active:bg-slate-50 dark:active:bg-zinc-800 cursor-pointer"
            >
                <span class="flex items-center gap-3">
                    <Smartphone class="w-4 h-4" />
                    <span>Pasang Aplikasi di HP</span>
                </span>
                <ChevronRight class="w-4 h-4 opacity-70" />
            </button>

            <a
                href="/ui-mode/desktop"
                class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800"
            >
                <span class="flex items-center gap-3">
                    <Monitor class="w-4 h-4 text-[#009846] dark:text-emerald-400" />
                    <span>Buka Tampilan Desktop Penuh</span>
                </span>
                <ChevronRight class="w-4 h-4 text-slate-400" />
            </a>

            <Link
                :href="logout()"
                method="post"
                as="button"
                @click="handleLogout"
                class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 dark:text-rose-400 active:bg-rose-50/40 dark:active:bg-rose-950/30 cursor-pointer"
            >
                <span class="flex items-center gap-3">
                    <LogOut class="w-4 h-4" />
                    <span>Keluar Aplikasi</span>
                </span>
                <ChevronRight class="w-4 h-4 opacity-60" />
            </Link>
        </section>
    </div>
</template>
