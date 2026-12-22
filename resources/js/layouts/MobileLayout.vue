<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    ArrowLeft,
    CalendarCheck,
    Car,
    Eye,
    FileText,
    GraduationCap,
    Home,
    LogOut,
    Megaphone,
    Monitor,
    Sliders,
    UserRound,
    Users,
} from '@lucide/vue';
import ChildSwitcher from '@/components/ChildSwitcher.vue';
import LiveChatHelpdesk from '@/components/LiveChatHelpdesk.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Toaster } from '@/components/ui/sonner';
import { syncThemeChrome } from '@/composables/useAppearance';
import { usePageTransition } from '@/composables/usePageTransition';
import type { Auth, BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage<{ auth: Auth }>();
const { isNavigating } = usePageTransition();

onMounted(() => {
    void nextTick(() => syncThemeChrome());
});

const user = computed(() => (page.props.auth as any)?.user);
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
const showChildSwitcher = computed(
    () => !isAdmin.value || isImpersonating.value,
);
const activeStudent = computed(() => (page.props.auth as any)?.activeStudent);
const impersonatedParent = computed(
    () => (page.props.auth as any)?.impersonatedParent,
);
const isAlumni = computed(() => Boolean((page.props.auth as any)?.isAlumni));
const portalFeatures = computed<Record<string, boolean> | null>(
    () => (page.props.auth as any)?.portalFeatures || null,
);
const userUnit = computed(() =>
    String(
        (page.props.auth as any)?.userUnit || user.value?.unit || '',
    ).toUpperCase(),
);

const systemSettings = computed(() => (page.props as any).systemSettings || {});
const appName = computed(
    () =>
        systemSettings.value.app_name ||
        (page.props as any).name ||
        'SAANS Parent',
);
const logoUrl = computed(
    () =>
        systemSettings.value.app_logo ||
        systemSettings.value.login_logo ||
        systemSettings.value.app_favicon ||
        null,
);

const homeHref = computed(() =>
    isAdminMode.value ? '/admin/dashboard' : '/dashboard',
);
const currentPath = computed(() => (page.url || '').split('?')[0]);
const isHomeRoute = computed(
    () => currentPath.value === '/' || currentPath.value === homeHref.value,
);

const dailyOperationalKeys = new Set(['pickup', 'permits', 'canteen']);
const isFeatureActive = (key: string) => {
    if (isAlumni.value && dailyOperationalKeys.has(key)) return false;
    return !portalFeatures.value ? true : portalFeatures.value[key] !== false;
};

const isTabActive = (path: string) => {
    if (path === '/dashboard') {
        return currentPath.value === '/dashboard' || currentPath.value === '/';
    }
    return currentPath.value.startsWith(path);
};

const pageTitle = computed(() => {
    if (currentPath.value.startsWith('/mobile-menu')) return 'Semua Menu';
    if (isHomeRoute.value) return 'Beranda';
    const items = props.breadcrumbs || [];
    if (items.length > 0) {
        return items[items.length - 1].title;
    }
    if (currentPath.value.startsWith('/admin/students'))
        return 'Data Siswa & Wali';
    if (currentPath.value.startsWith('/admin/settings')) return 'Modul Portal';
    if (currentPath.value.startsWith('/admin/announcements'))
        return 'Broadcast Info';
    if (currentPath.value.startsWith('/admin/system-settings'))
        return 'Branding & Identitas';
    if (currentPath.value.startsWith('/admin/school-units'))
        return 'Unit Sekolah';
    if (currentPath.value.startsWith('/admin/database-connections'))
        return 'Koneksi Database';
    if (currentPath.value.startsWith('/admin/users'))
        return 'Admin & Hak Akses';
    if (currentPath.value.startsWith('/admin/helpdesk-contacts'))
        return 'Kontak Helpdesk';
    if (currentPath.value.startsWith('/attendance')) return 'Presensi Harian';
    if (currentPath.value.startsWith('/pickup')) return 'Digital Pickup';
    if (currentPath.value.startsWith('/reports')) return 'Rapor Digital';
    if (currentPath.value.startsWith('/student/dossier'))
        return 'Buku Induk Siswa';
    if (currentPath.value.startsWith('/permits')) return 'Surat Izin Digital';
    if (currentPath.value.startsWith('/canteen')) return 'Kantin & Saku';
    if (currentPath.value.startsWith('/finance')) return 'Keuangan & SPP';
    if (currentPath.value.startsWith('/academics/journal'))
        return 'Jurnal Belajar';
    if (currentPath.value.startsWith('/academics/cbt')) return 'Evaluasi & CBT';
    if (currentPath.value.startsWith('/growth/ddtk')) return 'Tumbuh Kembang';
    if (currentPath.value.startsWith('/announcements')) return 'Pengumuman';
    if (currentPath.value.startsWith('/settings')) return 'Pengaturan Akun';
    return appName.value;
});

const pageSubtitle = computed(() => {
    if (currentPath.value.startsWith('/mobile-menu')) {
        return user.value?.name || appName.value;
    }
    if (isAdminMode.value) {
        return isSuperAdmin.value
            ? 'Super Admin Yayasan'
            : `Admin Unit ${userUnit.value || ''}`.trim();
    }
    if (activeStudent.value?.name) {
        const unit = activeStudent.value.unit
            ? String(activeStudent.value.unit).toUpperCase()
            : '';
        return [activeStudent.value.name, unit].filter(Boolean).join(' • ');
    }
    return appName.value;
});

const handleBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
        return;
    }
    router.visit(homeHref.value);
};

const isStoppingImpersonate = ref(false);
const stopImpersonate = () => {
    isStoppingImpersonate.value = true;
    router.post(
        '/admin/impersonate/stop',
        {},
        {
            onFinish: () => {
                isStoppingImpersonate.value = false;
            },
        },
    );
};

const lastShownFlashId = ref<string | null>(null);
watch(
    () => (page.props as any).flash,
    (flash) => {
        if (!flash?.id || flash.id === lastShownFlashId.value) return;
        lastShownFlashId.value = flash.id;
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
        if (flash.info) toast.info(flash.info);
        if (flash.warning) toast.warning(flash.warning);
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div
        class="min-h-dvh bg-[#f3f6f4] text-slate-900 antialiased selection:bg-[#009846]/20 dark:bg-[#090d0b] dark:text-slate-50"
    >
        <!-- BANNER IMPERSONATE -->
        <div
            v-if="isImpersonating && activeStudent"
            class="sticky top-0 z-50 flex items-center justify-between gap-2 bg-amber-500 px-3.5 py-2 text-[11px] font-bold text-slate-950 shadow-sm"
        >
            <div class="flex min-w-0 items-center gap-2">
                <Eye class="h-4 w-4 shrink-0" />
                <span class="truncate">
                    Impersonasi: {{ activeStudent.name }}
                    <template v-if="impersonatedParent?.name">
                        ({{ impersonatedParent.name }})</template
                    >
                </span>
            </div>
            <button
                type="button"
                :disabled="isStoppingImpersonate"
                @click="stopImpersonate"
                class="flex shrink-0 cursor-pointer items-center gap-1 rounded-full bg-slate-950 px-2.5 py-1 text-[10px] font-bold text-white"
            >
                <LogOut class="h-3 w-3" />
                <span>{{
                    isStoppingImpersonate ? 'Keluar...' : 'Keluar'
                }}</span>
            </button>
        </div>

        <!-- NATIVE TOP APP BAR (Identik sans-hrd) -->
        <header
            class="pt-safe sticky top-0 z-40 flex h-14 items-center justify-between gap-2 border-b border-slate-200/70 bg-white/95 px-3.5 backdrop-blur-md dark:border-zinc-800/80 dark:bg-[#0c0e12]/95"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <button
                    v-if="!isHomeRoute"
                    type="button"
                    aria-label="Kembali"
                    @click="handleBack"
                    class="-ml-1 flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full text-slate-700 transition-all hover:bg-slate-100 active:scale-90 dark:text-slate-200 dark:hover:bg-zinc-800"
                >
                    <ArrowLeft class="h-5 w-5" />
                </button>
                <Link
                    v-else
                    :href="homeHref"
                    class="flex shrink-0 items-center justify-center"
                >
                    <img
                        v-if="logoUrl"
                        :src="logoUrl"
                        :alt="appName"
                        class="h-8 w-auto max-w-9 shrink-0 object-contain"
                    />
                    <span
                        v-else
                        class="shrink-0 text-xl leading-none font-black text-[#009846] dark:text-emerald-400"
                    >
                        {{ appName.slice(0, 1).toUpperCase() }}
                    </span>
                </Link>

                <div class="min-w-0 leading-tight">
                    <h1
                        class="truncate bg-linear-to-r from-[#007a38] via-[#009846] to-teal-600 bg-clip-text text-[15.5px] font-extrabold tracking-tight text-transparent dark:from-emerald-300 dark:via-emerald-400 dark:to-teal-300"
                    >
                        {{ pageTitle }}
                    </h1>
                    <p
                        class="truncate text-[11px] font-medium text-slate-500 dark:text-zinc-400"
                    >
                        {{ pageSubtitle }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <a
                    href="/ui-mode/desktop"
                    title="Buka Tampilan Desktop"
                    aria-label="Buka Tampilan Desktop"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100/80 text-slate-700 transition-transform active:scale-90 dark:bg-zinc-900 dark:text-slate-200"
                >
                    <Monitor class="h-[17px] w-[17px]" />
                </a>

                <ThemeToggle />

                <ChildSwitcher v-if="showChildSwitcher" />
            </div>
        </header>

        <!-- MAIN MOBILE APP VIEWPORT -->
        <main class="mx-auto w-full max-w-xl pb-24">
            <!-- Play-Store style skeleton saat pindah halaman -->
            <div
                v-if="isNavigating"
                class="animate-pulse space-y-4 p-4"
                aria-hidden="true"
            >
                <div
                    class="h-32 rounded-3xl bg-slate-200/80 dark:bg-zinc-800/80"
                ></div>
                <div class="grid grid-cols-4 gap-2">
                    <div
                        v-for="n in 4"
                        :key="n"
                        class="h-20 rounded-2xl bg-slate-200/80 dark:bg-zinc-800/80"
                    ></div>
                </div>
                <div class="space-y-2.5">
                    <div
                        v-for="n in 3"
                        :key="n"
                        class="h-18 rounded-2xl bg-slate-200/80 dark:bg-zinc-800/80"
                    ></div>
                </div>
            </div>

            <div
                v-show="!isNavigating"
                id="mobile-page-content"
                class="animate-in duration-150 fade-in"
            >
                <slot />
            </div>
        </main>

        <!-- BOTTOM NAVIGATION BAR (NATIVE ANDROID MATERIAL YOU STYLE) -->
        <nav
            aria-label="Navigasi Bawah Aplikasi"
            class="saans-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/80 bg-white/95 pb-[max(0.4rem,env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(0,0,0,0.04)] backdrop-blur-lg dark:border-zinc-800/80 dark:bg-[#0c0e12] dark:shadow-none"
        >
            <!-- Navigasi Bawah Khusus Superadmin & Admin Unit -->
            <div
                v-if="isAdminMode"
                class="mx-auto grid max-w-xl grid-cols-5 gap-1 px-2 pt-1.5 pb-1"
            >
                <Link
                    href="/admin/dashboard"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/admin/dashboard')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/admin/dashboard')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <Home class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Beranda</span>
                </Link>

                <Link
                    href="/admin/students"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/admin/students')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/admin/students')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <Users class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Siswa</span>
                </Link>

                <Link
                    href="/admin/announcements"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/admin/announcements')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/admin/announcements')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <Megaphone class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Info</span>
                </Link>

                <Link
                    href="/admin/settings"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/admin/settings')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/admin/settings')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <Sliders class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Modul</span>
                </Link>

                <Link
                    href="/settings/profile"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/settings')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/settings')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <UserRound class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Profil</span>
                </Link>
            </div>

            <!-- Navigasi Bawah Khusus Wali Murid & Mode Impersonate -->
            <div
                v-else
                class="mx-auto grid max-w-xl grid-cols-5 items-end gap-1 px-2 pt-1.5 pb-1"
            >
                <Link
                    href="/dashboard"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/dashboard')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/dashboard')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <Home class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Beranda</span>
                </Link>

                <Link
                    v-if="isFeatureActive('attendance')"
                    href="/attendance"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/attendance')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/attendance')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <CalendarCheck class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Presensi</span>
                </Link>
                <div v-else></div>

                <Link
                    v-if="isFeatureActive('pickup')"
                    href="/pickup"
                    class="-mt-4 flex flex-col items-center justify-center pb-0.5 transition-transform active:scale-95"
                >
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-2xl border-2 border-white text-white shadow-lg dark:border-[#0c0e12]"
                        :class="
                            isTabActive('/pickup')
                                ? 'bg-linear-to-br from-[#009846] to-teal-600 ring-2 ring-[#009846]/30'
                                : 'bg-linear-to-br from-[#009846] to-emerald-700'
                        "
                    >
                        <Car class="h-5 w-5" />
                    </div>
                    <span
                        class="mt-1 text-[9.5px] leading-none font-bold"
                        :class="
                            isTabActive('/pickup')
                                ? 'text-[#009846] dark:text-emerald-400'
                                : 'text-slate-600 dark:text-zinc-300'
                        "
                    >
                        Jemput
                    </span>
                </Link>
                <Link
                    v-else-if="isFeatureActive('dossier')"
                    href="/student/dossier"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/student/dossier')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/student/dossier')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <FileText class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Buku Induk</span>
                </Link>
                <div v-else></div>

                <Link
                    v-if="isFeatureActive('reports')"
                    href="/reports"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/reports')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/reports')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <GraduationCap class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Rapor</span>
                </Link>
                <div v-else></div>

                <Link
                    href="/settings/profile"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-2xl py-1 transition-colors"
                    :class="
                        isTabActive('/settings')
                            ? 'font-extrabold text-[#009846] dark:text-emerald-400'
                            : 'font-semibold text-slate-500 dark:text-zinc-400'
                    "
                >
                    <span
                        class="rounded-full px-3.5 py-1 transition-colors"
                        :class="
                            isTabActive('/settings')
                                ? 'bg-[#009846]/12 dark:bg-emerald-500/15'
                                : ''
                        "
                    >
                        <UserRound class="h-5 w-5" />
                    </span>
                    <span class="text-[10px] leading-none">Profil</span>
                </Link>
            </div>
        </nav>

        <LiveChatHelpdesk v-if="!isAdminMode" />
        <Toaster rich-colors position="top-center" :close-button="true" />
    </div>
</template>

<style>
html.dark .saans-bottom-nav {
    background-color: #0c0e12 !important;
    border-bottom: 0 !important;
    bottom: -1px;
    padding-bottom: calc(max(0.4rem, env(safe-area-inset-bottom, 0px)) + 1px);
}
</style>
