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
    clockText.value = now.toLocaleTimeString('id-ID', {
        hour12: false,
        timeZone: 'Asia/Jakarta',
    }).replace(/\./g, ':');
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
    new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', timeZone: 'Asia/Jakarta' }).format(new Date()),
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
    const ver = encodeURIComponent(String(settings.value.updated_at || raw || '1'));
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
            { title: 'Siswa & Wali', href: '/admin/students', icon: Users, color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' },
            { title: 'Unit Sekolah', href: '/admin/school-units', icon: Building2, color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400' },
            { title: 'Modul Portal', href: '/admin/settings', icon: Sliders, color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400' },
            { title: 'Broadcast', href: '/admin/announcements', icon: Megaphone, color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400' },
        ];
    }

    return [
        { title: 'Siswa & Wali', href: '/admin/students', icon: Users, color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' },
        { title: 'Modul Portal', href: '/admin/settings', icon: Sliders, color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400' },
        { title: 'Broadcast', href: '/admin/announcements', icon: Megaphone, color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400' },
        { title: 'Helpdesk', href: '/admin/helpdesk-contacts', icon: PhoneCall, color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400' },
    ];
});
</script>

<template>
    <Head :title="isSuperAdmin ? 'Beranda Super Admin' : `Beranda Admin ${userUnit.toUpperCase()}`" />

    <div class="p-4 space-y-4">
        <!-- HERO PORTAL CONFIGURATION SUMMARY CARD (Identik sans-hrd) -->
        <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg shadow-[#009846]/20">
            <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-white/10 pointer-events-none"></div>

            <div class="flex items-center justify-between gap-2 relative">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100 leading-tight">
                    {{ isSuperAdmin ? 'Konfigurasi Portal Yayasan' : `Konfigurasi Unit ${userUnit.toUpperCase()}` }}
                </span>
                <span class="px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white">
                    WIB &bull; {{ dateFormatted }}
                </span>
            </div>

            <div class="flex items-end justify-between gap-3 relative mt-2.5">
                <div class="min-w-0">
                    <div class="text-3xl font-extrabold leading-none tracking-tight">{{ stats.portal_readiness_rate }}%</div>
                    <div class="text-xs font-semibold text-emerald-100 mt-1.5 whitespace-nowrap">
                        {{ stats.active_features }} / {{ stats.total_features }} Modul Portal Aktif
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <div class="text-xl font-extrabold font-mono tracking-tight leading-none">{{ clockText }}</div>
                    <div class="text-[10px] text-emerald-100 font-semibold mt-1">{{ stats.total_students }} Siswa &bull; {{ stats.total_parents }} Wali</div>
                </div>
            </div>

            <div class="relative w-full h-2 rounded-full bg-white/20 mt-3 overflow-hidden">
                <div class="h-full rounded-full bg-[#9fe870] transition-all duration-500" :style="{ width: `${stats.portal_readiness_rate}%` }"></div>
            </div>

            <div class="relative grid grid-cols-4 gap-2 mt-4 pt-3 border-t border-white/15 text-center">
                <div>
                    <span class="block text-[10px] text-emerald-100">DB Unit</span>
                    <span class="text-sm font-extrabold font-mono">{{ stats.connected_units }}/{{ stats.total_units }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Akun Wali</span>
                    <span class="text-sm font-extrabold font-mono">{{ stats.total_parents }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Admin</span>
                    <span class="text-sm font-extrabold font-mono">{{ stats.total_admins }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Broadcast</span>
                    <span class="text-sm font-extrabold font-mono">{{ stats.total_announcements }}</span>
                </div>
            </div>
        </section>

        <!-- KARTU INSTALL APLIKASI PLAY STORE STYLE -->
        <button
            v-if="!isStandalonePwa"
            type="button"
            @click="triggerPwaInstall"
            class="w-full flex items-center justify-between gap-3 p-3 rounded-2xl border border-dashed border-[#009846]/35 bg-white dark:bg-zinc-900 active:scale-[0.99] transition-all text-left shadow-2xs cursor-pointer"
        >
            <div class="flex items-center gap-2.5 min-w-0">
                <img
                    :src="pwaIconUrl"
                    :alt="appName"
                    class="w-9 h-9 rounded-xl object-contain bg-white border border-slate-200 dark:border-zinc-700 p-1 shrink-0"
                />
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                        Install <span class="text-[#009846] dark:text-emerald-400">{{ appName }}</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 dark:text-zinc-400 truncate">
                        Akses cepat aplikasi dari layar utama HP
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#009846] dark:text-emerald-400 shrink-0">
                <Download class="w-3.5 h-3.5" />
                <span>Pasang</span>
            </span>
        </button>

        <!-- LAYANAN CEPAT (MAX 4, Identik sans-hrd) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Layanan Cepat</h2>
            </div>
            <div class="grid grid-cols-4 gap-2">
                <Link
                    v-for="item in shortcuts"
                    :key="item.href"
                    :href="item.href"
                    class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform"
                >
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="item.color">
                        <component :is="item.icon" class="w-4 h-4" />
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">
                        {{ item.title }}
                    </span>
                </Link>
            </div>
        </section>

        <!-- GRUP MENU BERKATEGORI (COLLAPSIBLE SEPERTI sans-hrd) -->
        <MobileMenuGroups :collapsible="true" />

        <!-- BROADCAST PENGUMUMAN TERBARU (Identik sans-hrd) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Broadcast Terkini</h2>
                <Link href="/admin/announcements" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                    <span>Semua</span>
                    <ChevronRight class="w-3.5 h-3.5" />
                </Link>
            </div>
            <div v-if="recentAnnouncements && recentAnnouncements.length > 0" class="space-y-2">
                <Link
                    v-for="anc in recentAnnouncements"
                    :key="anc.id"
                    href="/admin/announcements"
                    class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50/90 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800/90 active:scale-[0.99] transition-transform"
                >
                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <Megaphone class="w-4 h-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ anc.title }}</p>
                            <span class="px-1.5 py-0.5 rounded bg-amber-100/80 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 text-[9px] font-extrabold uppercase shrink-0">
                                {{ anc.unit === 'all' ? 'Semua' : anc.unit.toUpperCase() }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 line-clamp-1 mt-0.5">{{ anc.content }}</p>
                    </div>
                </Link>
            </div>
            <div v-else class="py-4 text-center text-xs text-slate-400 dark:text-zinc-500">
                Belum ada broadcast pengumuman terbaru.
            </div>
        </section>
    </div>
</template>
