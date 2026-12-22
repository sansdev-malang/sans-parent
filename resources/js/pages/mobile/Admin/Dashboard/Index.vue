<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Building2,
    ChevronRight,
    Download,
    Megaphone,
    PhoneCall,
    Sliders,
    Users,
} from '@lucide/vue';
import MobileMenuGroups from '@/components/mobile/MobileMenuGroups.vue';

interface UnitStat {
    name: string;
    short_name: string;
    level: string;
    headmaster: string;
    students_count: number;
    parents_count: number;
    active_features: number;
    total_features: number;
    db_connected: boolean;
    is_maintenance: boolean;
    phone?: string;
}

interface Announcement {
    id: number;
    title: string;
    content?: string;
    unit: string;
    published_at: string;
}

const props = defineProps<{
    isSuperAdmin: boolean;
    userUnit: string;
    stats: {
        total_students: number;
        total_parents: number;
        total_admins: number;
        total_announcements: number;
        active_features: number;
        total_features: number;
        portal_readiness_rate: number;
        connected_units: number;
        total_units: number;
        today_pickups: number;
    };
    unitsStats: Record<string, UnitStat>;
    recentAnnouncements: Announcement[];
    myUnitSetting?: any;
}>();

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
const appName = computed(() => settings.value.app_name || 'SAANS Parent');

const clockText = ref('');
const updateClock = () => {
    const now = new Date();
    clockText.value = now
        .toLocaleTimeString('id-ID', {
            hour12: false,
            timeZone: 'Asia/Jakarta',
        })
        .replace(/\./g, ':');
};

let timer: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
    updateClock();
    timer = setInterval(updateClock, 1000);
});
onBeforeUnmount(() => {
    if (timer) clearInterval(timer);
});

const dateFormatted = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date()),
);

const isStandalonePwa = computed(() => {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
});

const pwaIconUrl = computed(() => {
    const raw = settings.value.app_favicon || settings.value.app_logo || '';
    const ver = encodeURIComponent(
        String(settings.value.updated_at || raw || '1'),
    );
    return `/pwa-icon/192?v=${ver}`;
});

const triggerPwaInstall = () => {
    const fn = (window as any).__saansShowPwaInstall;
    if (typeof fn === 'function') {
        void fn();
    } else {
        window.dispatchEvent(new CustomEvent('saans-show-pwa-install'));
    }
};

const shortcuts = computed(() => {
    if (props.isSuperAdmin) {
        return [
            {
                title: 'Siswa & Wali',
                href: '/admin/students',
                icon: Users,
                color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
            },
            {
                title: 'Unit Sekolah',
                href: '/admin/school-units',
                icon: Building2,
                color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
            },
            {
                title: 'Modul Portal',
                href: '/admin/settings',
                icon: Sliders,
                color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
            },
            {
                title: 'Broadcast',
                href: '/admin/announcements',
                icon: Megaphone,
                color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
            },
        ];
    }

    return [
        {
            title: 'Siswa & Wali',
            href: '/admin/students',
            icon: Users,
            color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
        },
        {
            title: 'Modul Portal',
            href: '/admin/settings',
            icon: Sliders,
            color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
        },
        {
            title: 'Broadcast',
            href: '/admin/announcements',
            icon: Megaphone,
            color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
        },
        {
            title: 'Helpdesk',
            href: '/admin/helpdesk-contacts',
            icon: PhoneCall,
            color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
        },
    ];
});
</script>

<template>
    <Head
        :title="
            isSuperAdmin
                ? 'Beranda Super Admin'
                : `Beranda Admin ${userUnit.toUpperCase()}`
        "
    />

    <div class="space-y-4 p-4">
        <!-- HERO PORTAL CONFIGURATION SUMMARY CARD (Identik sans-hrd) -->
        <section
            class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg shadow-[#009846]/20 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
        >
            <div
                class="pointer-events-none absolute -top-8 -right-8 h-36 w-36 rounded-full bg-white/10"
            ></div>

            <div class="relative flex items-center justify-between gap-2">
                <span
                    class="text-[10px] leading-tight font-bold tracking-wider text-emerald-100 uppercase"
                >
                    {{
                        isSuperAdmin
                            ? 'Konfigurasi Portal Yayasan'
                            : `Konfigurasi Unit ${userUnit.toUpperCase()}`
                    }}
                </span>
                <span
                    class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-bold text-white"
                >
                    WIB &bull; {{ dateFormatted }}
                </span>
            </div>

            <div class="relative mt-2.5 flex items-end justify-between gap-3">
                <div class="min-w-0">
                    <div
                        class="text-3xl leading-none font-extrabold tracking-tight"
                    >
                        {{ stats.portal_readiness_rate }}%
                    </div>
                    <div
                        class="mt-1.5 text-xs font-semibold whitespace-nowrap text-emerald-100"
                    >
                        {{ stats.active_features }} /
                        {{ stats.total_features }} Modul Portal Aktif
                    </div>
                </div>
                <div class="shrink-0 text-right">
                    <div
                        class="font-mono text-xl leading-none font-extrabold tracking-tight"
                    >
                        {{ clockText }}
                    </div>
                    <div
                        class="mt-1 text-[10px] font-semibold text-emerald-100"
                    >
                        {{ stats.total_students }} Siswa &bull;
                        {{ stats.total_parents }} Wali
                    </div>
                </div>
            </div>

            <div
                class="relative mt-3 h-2 w-full overflow-hidden rounded-full bg-white/20"
            >
                <div
                    class="h-full rounded-full bg-[#9fe870] transition-all duration-500"
                    :style="{ width: `${stats.portal_readiness_rate}%` }"
                ></div>
            </div>

            <div
                class="relative mt-4 grid grid-cols-4 gap-2 border-t border-white/15 pt-3 text-center"
            >
                <div>
                    <span class="block text-[10px] text-emerald-100"
                        >DB Unit</span
                    >
                    <span class="font-mono text-sm font-extrabold"
                        >{{ stats.connected_units }}/{{
                            stats.total_units
                        }}</span
                    >
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100"
                        >Akun Wali</span
                    >
                    <span class="font-mono text-sm font-extrabold">{{
                        stats.total_parents
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100"
                        >Admin</span
                    >
                    <span class="font-mono text-sm font-extrabold">{{
                        stats.total_admins
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100"
                        >Broadcast</span
                    >
                    <span class="font-mono text-sm font-extrabold">{{
                        stats.total_announcements
                    }}</span>
                </div>
            </div>
        </section>

        <!-- KARTU INSTALL APLIKASI PLAY STORE STYLE -->
        <button
            v-if="!isStandalonePwa"
            type="button"
            @click="triggerPwaInstall"
            class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-2xl border border-dashed border-[#009846]/35 bg-white p-3 text-left shadow-2xs transition-all active:scale-[0.99] dark:bg-zinc-900"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <img
                    :src="pwaIconUrl"
                    :alt="appName"
                    class="h-9 w-9 shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1 dark:border-zinc-700"
                />
                <div class="min-w-0">
                    <p
                        class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                    >
                        Install
                        <span class="text-[#009846] dark:text-emerald-400">{{
                            appName
                        }}</span>
                    </p>
                    <p
                        class="truncate text-[10.5px] text-slate-500 dark:text-zinc-400"
                    >
                        Akses cepat aplikasi dari layar utama HP
                    </p>
                </div>
            </div>
            <span
                class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-[#009846] dark:text-emerald-400"
            >
                <Download class="h-3.5 w-3.5" />
                <span>Pasang</span>
            </span>
        </button>

        <!-- LAYANAN CEPAT (MAX 4, Identik sans-hrd) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Layanan Cepat
                </h2>
            </div>
            <div class="grid grid-cols-4 gap-2">
                <Link
                    v-for="item in shortcuts"
                    :key="item.href"
                    :href="item.href"
                    class="flex flex-col items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-3 text-center transition-transform active:scale-95 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                        :class="item.color"
                    >
                        <component :is="item.icon" class="h-4 w-4" />
                    </span>
                    <span
                        class="text-[10px] leading-tight font-bold text-slate-700 dark:text-zinc-200"
                    >
                        {{ item.title }}
                    </span>
                </Link>
            </div>
        </section>

        <!-- GRUP MENU BERKATEGORI (COLLAPSIBLE SEPERTI sans-hrd) -->
        <MobileMenuGroups :collapsible="true" />

        <!-- BROADCAST PENGUMUMAN TERBARU (Identik sans-hrd) -->
        <section
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between">
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Broadcast Terkini
                </h2>
                <Link
                    href="/admin/announcements"
                    class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400"
                >
                    <span>Semua</span>
                    <ChevronRight class="h-3.5 w-3.5" />
                </Link>
            </div>
            <div
                v-if="recentAnnouncements && recentAnnouncements.length > 0"
                class="space-y-2"
            >
                <Link
                    v-for="anc in recentAnnouncements"
                    :key="anc.id"
                    href="/admin/announcements"
                    class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-slate-50/90 p-3 transition-transform active:scale-[0.99] dark:border-zinc-800/90 dark:bg-zinc-950"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400"
                    >
                        <Megaphone class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p
                                class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                            >
                                {{ anc.title }}
                            </p>
                            <span
                                class="shrink-0 rounded bg-amber-100/80 px-1.5 py-0.5 text-[9px] font-extrabold text-amber-700 uppercase dark:bg-amber-950/70 dark:text-amber-300"
                            >
                                {{
                                    anc.unit === 'all'
                                        ? 'Semua'
                                        : anc.unit.toUpperCase()
                                }}
                            </span>
                        </div>
                        <p
                            class="mt-0.5 line-clamp-1 text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ anc.content }}
                        </p>
                    </div>
                </Link>
            </div>
            <div
                v-else
                class="py-4 text-center text-xs text-slate-400 dark:text-zinc-500"
            >
                Belum ada broadcast pengumuman terbaru.
            </div>
        </section>
    </div>
</template>
