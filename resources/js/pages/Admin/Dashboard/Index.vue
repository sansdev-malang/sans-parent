<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    Bell,
    Building2,
    Calendar,
    CalendarCheck,
    CheckCircle2,
    Clock,
    CreditCard,
    ExternalLink,
    GraduationCap,
    HeartPulse,
    LayoutGrid,
    Megaphone,
    Palette,
    School,
    ShieldCheck,
    Sliders,
    Sparkles,
    UserCheck,
    Users,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface UnitStat {
    name: string;
    short_name: string;
    level: string;
    headmaster: string;
    students_count: number;
    active_features: number;
    total_features: number;
    phone?: string;
}

interface Announcement {
    id: number;
    title: string;
    content?: string;
    unit: string;
    category?: string;
    published_at: string;
    creator?: {
        name: string;
    };
}

interface RecentUser {
    id: number;
    name: string;
    email: string;
    phone?: string;
    role: string;
    unit?: string;
    created_at: string;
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
    recentUsers: RecentUser[];
    myUnitSetting?: any;
}>();

const page = usePage();
const authUser = computed(() => (page.props as any).auth?.user || {});
const systemSettings = computed(() => (page.props as any).systemSettings || {});

const todayFormatted = computed(() => {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
});

const getRoleLabel = (role: string, unit?: string) => {
    if (role === 'super_admin') return 'Super Admin';
    if (role === 'admin') return `Admin ${(unit || '').toUpperCase()}`;
    return 'Wali Murid';
};

const getRoleBadgeClass = (role: string) => {
    if (role === 'super_admin')
        return 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20';
    if (role === 'admin')
        return 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20';
    return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
};
</script>

<template>
    <Head
        :title="
            isSuperAdmin
                ? 'Dashboard Eksekutif Super Admin'
                : `Dashboard Admin Unit - ${userUnit.toUpperCase()}`
        "
    />

    <div class="w-full flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- 1. EXECUTIVE WELCOME BANNER -->
        <div
            class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950 p-6 text-white shadow-xl sm:p-8"
        >
            <!-- Ambient Glow Circles -->
            <div
                class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-emerald-500/20 blur-[100px]"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-blue-500/15 blur-[100px]"
            ></div>

            <div
                class="relative z-10 flex flex-col justify-between gap-6 lg:flex-row lg:items-center"
            >
                <div class="max-w-2xl space-y-3">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold text-emerald-300 backdrop-blur-md"
                    >
                        <Sparkles class="size-3.5 text-emerald-400" />
                        <span>{{
                            isSuperAdmin
                                ? 'Panel Eksekutif Yayasan'
                                : `Panel Admin Unit ${userUnit.toUpperCase()}`
                        }}</span>
                        <span class="size-1 rounded-full bg-emerald-400"></span>
                        <span class="text-slate-300">{{ todayFormatted }}</span>
                    </div>

                    <h1
                        class="text-2xl leading-tight font-extrabold tracking-tight text-white sm:text-3xl lg:text-4xl"
                    >
                        Selamat Datang, {{ authUser.name || 'Pimpinan' }}
                    </h1>

                    <p
                        class="text-xs leading-relaxed font-normal text-slate-300 sm:text-sm"
                    >
                        <template v-if="isSuperAdmin">
                            Pusat komando terpadu untuk memantau seluruh jenjang
                            pendidikan (PAUD, SD, SMP), konfigurasi sistem, dan
                            layanan wali murid Sekolah Alam Anak Saleh.
                        </template>
                        <template v-else>
                            Pusat pengelolaan dan pemantauan portal akademik,
                            presensi harian siswa, dan komunikasi broadcast wali
                            murid Unit {{ userUnit.toUpperCase() }}.
                        </template>
                    </p>
                </div>

                <!-- Action Buttons Header -->
                <div
                    class="flex shrink-0 flex-wrap items-center gap-2.5 sm:gap-3"
                >
                    <Link
                        href="/admin/announcements"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white shadow-xs backdrop-blur-md transition-all hover:bg-white/15"
                    >
                        <Megaphone class="size-4 text-amber-400" />
                        <span>Kirim Broadcast</span>
                    </Link>

                    <Link
                        href="/admin/students"
                        class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-bold text-primary-foreground shadow-md transition-all hover:bg-primary/90"
                    >
                        <School class="size-4" />
                        <span>Monitoring Siswa</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- 2. STAT CARDS GRID (Ringkasan Metrik Kunci) -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Stat 1: Total Siswa -->
            <div
                class="space-y-3 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs transition-shadow hover:shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        {{
                            isSuperAdmin
                                ? 'Total Seluruh Siswa'
                                : `Siswa Unit ${userUnit.toUpperCase()}`
                        }}
                    </span>
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                    >
                        <GraduationCap class="size-5" />
                    </div>
                </div>
                <div>
                    <div
                        class="text-3xl font-black tracking-tight text-foreground"
                    >
                        {{ stats.total_students }}
                    </div>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <span class="size-2 rounded-full bg-emerald-500"></span>
                        <span>Aktif di sistem akademik terpadu</span>
                    </p>
                </div>
            </div>

            <!-- Stat 2: Total Wali Murid -->
            <div
                class="space-y-3 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs transition-shadow hover:shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Wali Murid Terdaftar
                    </span>
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400"
                    >
                        <Users class="size-5" />
                    </div>
                </div>
                <div>
                    <div
                        class="text-3xl font-black tracking-tight text-foreground"
                    >
                        {{ stats.total_parents }}
                    </div>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <span class="size-2 rounded-full bg-blue-500"></span>
                        <span>Terhubung ke Portal Orang Tua</span>
                    </p>
                </div>
            </div>

            <!-- Stat 3: Kesiapan Modul Portal -->
            <div
                class="space-y-3 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs transition-shadow hover:shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Modul Portal Aktif
                    </span>
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400"
                    >
                        <Sliders class="size-5" />
                    </div>
                </div>
                <div>
                    <div
                        class="text-3xl font-black tracking-tight text-foreground"
                    >
                        {{ stats.active_features }}/{{ stats.total_features }}
                    </div>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <CheckCircle2 class="size-3.5 text-emerald-500" />
                        <span
                            >{{ stats.portal_readiness_rate }}% layanan portal
                            diaktifkan</span
                        >
                    </p>
                </div>
            </div>

            <!-- Stat 4: Broadcast Pengumuman -->
            <div
                class="space-y-3 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs transition-shadow hover:shadow-xs"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                    >
                        Pengumuman Aktif
                    </span>
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400"
                    >
                        <Megaphone class="size-5" />
                    </div>
                </div>
                <div>
                    <div
                        class="text-3xl font-black tracking-tight text-foreground"
                    >
                        {{ stats.total_announcements }}
                    </div>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <Bell class="size-3.5 text-amber-500" />
                        <span>Tersiar di beranda wali murid</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. KONTEN UTAMA: SUPER ADMIN VS ADMIN UNIT -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- SISI KIRI (8 Kolom): Status Jenjang / Status Modul Portal -->
            <div class="space-y-6 lg:col-span-8">
                <!-- KHUSUS SUPER ADMIN: Status Seluruh Unit Sekolah -->
                <div
                    v-if="isSuperAdmin"
                    class="space-y-4 rounded-2xl border border-border/80 bg-card p-4 shadow-2xs sm:p-6"
                >
                    <div
                        class="flex flex-col justify-between gap-2 border-b border-border/60 pb-3 sm:flex-row sm:items-center"
                    >
                        <div>
                            <h2
                                class="flex items-center gap-2 text-base font-bold text-foreground"
                            >
                                <Building2 class="size-4 text-emerald-600" />
                                Monitoring Seluruh Jenjang Sekolah
                            </h2>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Agregasi peserta didik dan kesiapan modul portal
                                di setiap lembaga.
                            </p>
                        </div>
                        <Link
                            href="/admin/school-units"
                            class="flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                        >
                            <span>Kelola Master Unit</span>
                            <ArrowRight class="size-3" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div
                            v-for="(unit, slug) in unitsStats"
                            :key="slug"
                            class="space-y-3 rounded-xl border border-border/80 bg-muted/20 p-4 transition-colors hover:bg-muted/40"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="rounded-md bg-emerald-500/10 px-2 py-0.5 text-xs font-bold text-emerald-700 uppercase dark:text-emerald-300"
                                >
                                    {{ unit.short_name }}
                                </span>
                                <span
                                    class="text-[11px] font-medium text-muted-foreground"
                                    >{{ unit.level || 'Unit Sekolah' }}</span
                                >
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-foreground">
                                    {{ unit.name }}
                                </h3>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Kepala: {{ unit.headmaster }}
                                </p>
                            </div>

                            <div
                                class="space-y-1.5 border-t border-border/60 pt-2"
                            >
                                <div
                                    class="flex items-center justify-between text-xs"
                                >
                                    <span class="text-muted-foreground"
                                        >Siswa Terdaftar:</span
                                    >
                                    <span class="font-bold text-foreground">{{
                                        unit.students_count
                                    }}</span>
                                </div>
                                <div
                                    class="flex items-center justify-between text-xs"
                                >
                                    <span class="text-muted-foreground"
                                        >Modul Aktif:</span
                                    >
                                    <span
                                        class="font-bold text-emerald-600 dark:text-emerald-400"
                                    >
                                        {{ unit.active_features }} /
                                        {{ unit.total_features }}
                                    </span>
                                </div>
                            </div>

                            <Link
                                :href="`/admin/settings?unit=${slug}`"
                                class="block flex w-full items-center justify-center gap-1 rounded-lg border border-border/80 bg-background px-3 py-1.5 text-center text-xs font-semibold text-foreground transition-colors hover:bg-muted"
                            >
                                <span>Atur Portal {{ unit.short_name }}</span>
                                <ExternalLink class="size-3" />
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- KHUSUS ADMIN UNIT: Status Modul Portal Unit Anda -->
                <div
                    v-else
                    class="space-y-4 rounded-2xl border border-border/80 bg-card p-4 shadow-2xs sm:p-6"
                >
                    <div
                        class="flex flex-col justify-between gap-2 border-b border-border/60 pb-3 sm:flex-row sm:items-center"
                    >
                        <div>
                            <h2
                                class="flex items-center gap-2 text-base font-bold text-foreground"
                            >
                                <Sliders class="size-4 text-primary" />
                                Status Modul Portal Unit
                                {{ userUnit.toUpperCase() }}
                            </h2>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Kontrol modul yang dapat diakses oleh wali murid
                                di aplikasi mereka.
                            </p>
                        </div>
                        <Link
                            href="/admin/settings"
                            class="flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                        >
                            <span>Ubah Pengaturan Modul</span>
                            <ArrowRight class="size-3" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div
                            v-for="(label, key) in {
                                reports: 'Rapor Digital',
                                attendance: 'Presensi Kehadiran',
                                permits: 'Surat Izin Digital',
                                pickup: 'Penjemputan Siswa',
                                dossier: 'Buku Induk Siswa',
                                announcements: 'Pengumuman Sekolah',
                                journal: 'Jurnal Belajar',
                                cbt: 'Evaluasi & Nilai CBT',
                                ddtk: 'Tumbuh Kembang DDTK',
                            }"
                            :key="key"
                            class="flex items-center justify-between gap-2 rounded-xl border border-border/80 bg-muted/20 p-3"
                        >
                            <span class="text-xs font-medium text-foreground">{{
                                label
                            }}</span>
                            <span
                                :class="[
                                    'shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold',
                                    (myUnitSetting?.features?.[key] ?? true)
                                        ? 'border border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground',
                                ]"
                            >
                                {{
                                    (myUnitSetting?.features?.[key] ?? true)
                                        ? 'Aktif'
                                        : 'Nonaktif'
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Komponen Status Konfigurasi & Aktivasi Portal -->
                <div
                    class="space-y-4 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs sm:p-6"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-bold text-foreground"
                        >
                            <Activity class="size-4 text-teal-600" />
                            Status Kesiapan Konfigurasi Portal
                        </h2>
                        <span class="text-xs font-medium text-muted-foreground">
                            Data Konfigurasi Aktual
                        </span>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <div
                                class="mb-1 flex items-center justify-between text-xs"
                            >
                                <span
                                    class="font-bold text-emerald-600 dark:text-emerald-400"
                                    >Modul Layanan Aktif ({{
                                        stats.portal_readiness_rate
                                    }}%)</span
                                >
                                <span class="font-medium text-muted-foreground"
                                    >{{ stats.active_features }} dari
                                    {{ stats.total_features }} modul terbuka
                                    untuk wali</span
                                >
                            </div>
                            <div
                                class="h-2 w-full overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    class="h-full rounded-full bg-emerald-500"
                                    :style="{
                                        width:
                                            stats.portal_readiness_rate + '%',
                                    }"
                                ></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3 pt-2">
                            <div
                                class="space-y-0.5 rounded-xl border border-border/70 bg-muted/20 p-3"
                            >
                                <div
                                    class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400"
                                >
                                    Database Unit
                                </div>
                                <div class="text-lg font-black text-foreground">
                                    {{ stats.connected_units }}/{{
                                        stats.total_units
                                    }}
                                </div>
                            </div>
                            <div
                                class="space-y-0.5 rounded-xl border border-border/70 bg-muted/20 p-3"
                            >
                                <div
                                    class="text-[10px] font-bold text-blue-600 dark:text-blue-400"
                                >
                                    Pengelola Admin
                                </div>
                                <div class="text-lg font-black text-foreground">
                                    {{ stats.total_admins }}
                                </div>
                            </div>
                            <div
                                class="space-y-0.5 rounded-xl border border-border/70 bg-muted/20 p-3"
                            >
                                <div
                                    class="text-[10px] font-bold text-amber-600 dark:text-amber-400"
                                >
                                    Pickup Hari Ini
                                </div>
                                <div class="text-lg font-black text-foreground">
                                    {{ stats.today_pickups }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SISI KANAN (4 Kolom): Pengumuman Terkini & Pintasan Cepat -->
            <div class="space-y-6 lg:col-span-4">
                <!-- Pengumuman Terkini -->
                <div
                    class="space-y-4 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <h2
                            class="flex items-center gap-2 text-sm font-bold text-foreground"
                        >
                            <Megaphone class="size-4 text-amber-600" />
                            Broadcast Terkini
                        </h2>
                        <Link
                            href="/admin/announcements"
                            class="text-xs font-semibold text-primary hover:underline"
                        >
                            Lihat Semua
                        </Link>
                    </div>

                    <div
                        v-if="
                            recentAnnouncements &&
                            recentAnnouncements.length > 0
                        "
                        class="space-y-3"
                    >
                        <div
                            v-for="anc in recentAnnouncements"
                            :key="anc.id"
                            class="space-y-1.5 rounded-xl border border-border/70 bg-muted/20 p-3"
                        >
                            <div
                                class="flex items-center justify-between gap-1"
                            >
                                <span
                                    class="py-0.2 rounded bg-amber-500/10 px-1.5 text-[9px] font-bold text-amber-700 uppercase dark:text-amber-300"
                                >
                                    {{
                                        anc.unit === 'all'
                                            ? 'Semua Unit'
                                            : anc.unit.toUpperCase()
                                    }}
                                </span>
                                <span
                                    class="text-[10px] text-muted-foreground"
                                    >{{
                                        anc.published_at
                                            ? new Date(
                                                  anc.published_at,
                                              ).toLocaleDateString('id-ID')
                                            : '-'
                                    }}</span
                                >
                            </div>
                            <h4
                                class="line-clamp-1 text-xs font-bold text-foreground"
                            >
                                {{ anc.title }}
                            </h4>
                            <p
                                class="line-clamp-2 text-[11px] leading-relaxed text-muted-foreground"
                            >
                                {{ anc.content }}
                            </p>
                        </div>
                    </div>
                    <div
                        v-else
                        class="py-6 text-center text-xs text-muted-foreground"
                    >
                        Belum ada broadcast pengumuman.
                    </div>
                </div>

                <!-- Pintasan Cepat Sistem -->
                <div
                    class="space-y-3 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs"
                >
                    <h2
                        class="flex items-center gap-2 border-b border-border/60 pb-2 text-sm font-bold text-foreground"
                    >
                        <Sliders class="size-4 text-primary" />
                        Pintasan Cepat Panel
                    </h2>

                    <div class="space-y-1.5">
                        <Link
                            v-if="isSuperAdmin"
                            href="/admin/system-settings"
                            class="flex items-center justify-between rounded-xl border border-border/70 bg-muted/20 p-2.5 text-xs font-semibold text-foreground transition-colors hover:bg-muted/60"
                        >
                            <div class="flex items-center gap-2">
                                <Palette class="size-4 text-pink-600" />
                                <span>Branding & Background Login</span>
                            </div>
                            <ArrowRight
                                class="size-3.5 text-muted-foreground"
                            />
                        </Link>

                        <Link
                            v-if="isSuperAdmin"
                            href="/admin/users"
                            class="flex items-center justify-between rounded-xl border border-border/70 bg-muted/20 p-2.5 text-xs font-semibold text-foreground transition-colors hover:bg-muted/60"
                        >
                            <div class="flex items-center gap-2">
                                <ShieldCheck class="size-4 text-purple-600" />
                                <span>Admin & Hak Akses</span>
                            </div>
                            <ArrowRight
                                class="size-3.5 text-muted-foreground"
                            />
                        </Link>

                        <Link
                            href="/admin/settings"
                            class="flex items-center justify-between rounded-xl border border-border/70 bg-muted/20 p-2.5 text-xs font-semibold text-foreground transition-colors hover:bg-muted/60"
                        >
                            <div class="flex items-center gap-2">
                                <Sliders class="size-4 text-blue-600" />
                                <span>Pengaturan Modul Portal</span>
                            </div>
                            <ArrowRight
                                class="size-3.5 text-muted-foreground"
                            />
                        </Link>

                        <Link
                            href="/admin/students"
                            class="flex items-center justify-between rounded-xl border border-border/70 bg-emerald-500/10 p-2.5 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-500/15 dark:text-emerald-300"
                        >
                            <div class="flex items-center gap-2">
                                <Users class="size-4 text-teal-600" />
                                <span>Data Siswa, Akun Wali & Impersonate</span>
                            </div>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
