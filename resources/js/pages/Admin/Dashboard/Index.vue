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
        today_attendance_rate: number;
        attendance_breakdown: {
            hadir: number;
            izin: number;
            sakit: number;
            alpha: number;
        };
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
    if (role === 'super_admin') return 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20';
    if (role === 'admin') return 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20';
    return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
};
</script>

<template>
    <Head :title="isSuperAdmin ? 'Dashboard Eksekutif Super Admin' : `Dashboard Admin Unit - ${userUnit.toUpperCase()}`" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- 1. EXECUTIVE WELCOME BANNER -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950 p-6 sm:p-8 text-white shadow-xl border border-white/10">
            <!-- Ambient Glow Circles -->
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-emerald-500/20 blur-[100px] pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-blue-500/15 blur-[100px] pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-xs font-semibold text-emerald-300">
                        <Sparkles class="size-3.5 text-emerald-400" />
                        <span>{{ isSuperAdmin ? 'Panel Eksekutif Yayasan' : `Panel Admin Unit ${userUnit.toUpperCase()}` }}</span>
                        <span class="size-1 rounded-full bg-emerald-400"></span>
                        <span class="text-slate-300">{{ todayFormatted }}</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-white leading-tight">
                        Selamat Datang, {{ authUser.name || 'Pimpinan' }}
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-300 font-normal leading-relaxed">
                        <template v-if="isSuperAdmin">
                            Pusat komando terpadu untuk memantau seluruh jenjang pendidikan (PAUD, SD, SMP), konfigurasi sistem, dan layanan wali murid Sekolah Alam Anak Saleh.
                        </template>
                        <template v-else>
                            Pusat pengelolaan dan pemantauan portal akademik, presensi harian siswa, dan komunikasi broadcast wali murid Unit {{ userUnit.toUpperCase() }}.
                        </template>
                    </p>
                </div>

                <!-- Action Buttons Header -->
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 shrink-0">
                    <Link
                        href="/admin/announcements"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 backdrop-blur-md border border-white/20 text-xs font-bold text-white transition-all shadow-xs"
                    >
                        <Megaphone class="size-4 text-amber-400" />
                        <span>Kirim Broadcast</span>
                    </Link>

                    <Link
                        href="/admin/students"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary/90 text-primary-foreground text-xs font-bold transition-all shadow-md"
                    >
                        <School class="size-4" />
                        <span>Monitoring Siswa</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- 2. STAT CARDS GRID (Ringkasan Metrik Kunci) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Stat 1: Total Siswa -->
            <div class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs hover:shadow-xs transition-shadow space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
                        {{ isSuperAdmin ? 'Total Seluruh Siswa' : `Siswa Unit ${userUnit.toUpperCase()}` }}
                    </span>
                    <div class="size-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <GraduationCap class="size-5" />
                    </div>
                </div>
                <div>
                    <div class="text-3xl font-black text-foreground tracking-tight">
                        {{ stats.total_students }}
                    </div>
                    <p class="text-xs text-muted-foreground mt-1 flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-emerald-500"></span>
                        <span>Aktif di sistem akademik terpadu</span>
                    </p>
                </div>
            </div>

            <!-- Stat 2: Total Wali Murid -->
            <div class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs hover:shadow-xs transition-shadow space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
                        Wali Murid Terdaftar
                    </span>
                    <div class="size-10 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                        <Users class="size-5" />
                    </div>
                </div>
                <div>
                    <div class="text-3xl font-black text-foreground tracking-tight">
                        {{ stats.total_parents }}
                    </div>
                    <p class="text-xs text-muted-foreground mt-1 flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-blue-500"></span>
                        <span>Terhubung ke Portal Orang Tua</span>
                    </p>
                </div>
            </div>

            <!-- Stat 3: Presensi Hari Ini -->
            <div class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs hover:shadow-xs transition-shadow space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
                        Kehadiran Hari Ini
                    </span>
                    <div class="size-10 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                        <CalendarCheck class="size-5" />
                    </div>
                </div>
                <div>
                    <div class="text-3xl font-black text-foreground tracking-tight">
                        {{ stats.today_attendance_rate }}%
                    </div>
                    <p class="text-xs text-muted-foreground mt-1 flex items-center gap-1.5">
                        <CheckCircle2 class="size-3.5 text-emerald-500" />
                        <span>Presensi masuk tepat waktu</span>
                    </p>
                </div>
            </div>

            <!-- Stat 4: Broadcast Pengumuman -->
            <div class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs hover:shadow-xs transition-shadow space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
                        Pengumuman Aktif
                    </span>
                    <div class="size-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <Megaphone class="size-5" />
                    </div>
                </div>
                <div>
                    <div class="text-3xl font-black text-foreground tracking-tight">
                        {{ stats.total_announcements }}
                    </div>
                    <p class="text-xs text-muted-foreground mt-1 flex items-center gap-1.5">
                        <Bell class="size-3.5 text-amber-500" />
                        <span>Tersiar di beranda wali murid</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. KONTEN UTAMA: SUPER ADMIN VS ADMIN UNIT -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- SISI KIRI (8 Kolom): Status Jenjang / Status Modul Portal -->
            <div class="lg:col-span-8 space-y-6">
                <!-- KHUSUS SUPER ADMIN: Status Seluruh Unit Sekolah -->
                <div v-if="isSuperAdmin" class="rounded-2xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border/60">
                        <div>
                            <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                                <Building2 class="size-4 text-emerald-600" />
                                Monitoring Seluruh Jenjang Sekolah
                            </h2>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                Agregasi peserta didik dan kesiapan modul portal di setiap lembaga.
                            </p>
                        </div>
                        <Link
                            href="/admin/school-units"
                            class="text-xs font-semibold text-primary hover:underline flex items-center gap-1"
                        >
                            <span>Kelola Master Unit</span>
                            <ArrowRight class="size-3" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div
                            v-for="(unit, slug) in unitsStats"
                            :key="slug"
                            class="p-4 rounded-xl border border-border/80 bg-muted/20 hover:bg-muted/40 transition-colors space-y-3"
                        >
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-bold text-xs uppercase">
                                    {{ unit.short_name }}
                                </span>
                                <span class="text-[11px] font-medium text-muted-foreground">{{ unit.level || 'Unit Sekolah' }}</span>
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-foreground">{{ unit.name }}</h3>
                                <p class="text-xs text-muted-foreground mt-0.5">Kepala: {{ unit.headmaster }}</p>
                            </div>

                            <div class="pt-2 border-t border-border/60 space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-muted-foreground">Siswa Terdaftar:</span>
                                    <span class="font-bold text-foreground">{{ unit.students_count }}</span>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-muted-foreground">Modul Aktif:</span>
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                        {{ unit.active_features }} / {{ unit.total_features }}
                                    </span>
                                </div>
                            </div>

                            <Link
                                :href="`/admin/settings?unit=${slug}`"
                                class="w-full py-1.5 px-3 rounded-lg border border-border/80 bg-background hover:bg-muted text-center text-xs font-semibold text-foreground flex items-center justify-center gap-1 transition-colors block"
                            >
                                <span>Atur Portal {{ unit.short_name }}</span>
                                <ExternalLink class="size-3" />
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- KHUSUS ADMIN UNIT: Status Modul Portal Unit Anda -->
                <div v-else class="rounded-2xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border/60">
                        <div>
                            <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                                <Sliders class="size-4 text-primary" />
                                Status Modul Portal Unit {{ userUnit.toUpperCase() }}
                            </h2>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                Kontrol modul yang dapat diakses oleh wali murid di aplikasi mereka.
                            </p>
                        </div>
                        <Link
                            href="/admin/settings"
                            class="text-xs font-semibold text-primary hover:underline flex items-center gap-1"
                        >
                            <span>Ubah Pengaturan Modul</span>
                            <ArrowRight class="size-3" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div
                            v-for="(label, key) in {
                                reports: 'Rapor Digital',
                                attendance: 'Presensi Kehadiran',
                                permits: 'Surat Izin Digital',
                                finance: 'Tagihan & SPP',
                                canteen: 'Kantin Sehat (Pay)',
                                pickup: 'Penjemputan Siswa',
                                journal: 'Jurnal Belajar',
                                cbt: 'Evaluasi & Nilai CBT',
                                ddtk: 'Tumbuh Kembang DDTK'
                            }"
                            :key="key"
                            class="p-3 rounded-xl border border-border/80 bg-muted/20 flex items-center justify-between gap-2"
                        >
                            <span class="text-xs font-medium text-foreground">{{ label }}</span>
                            <span
                                :class="[
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0',
                                    (myUnitSetting?.features?.[key] ?? true)
                                        ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'
                                        : 'bg-muted text-muted-foreground'
                                ]"
                            >
                                {{ (myUnitSetting?.features?.[key] ?? true) ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Komponen Breakdown Presensi Hari Ini -->
                <div class="rounded-2xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border/60">
                        <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                            <Activity class="size-4 text-teal-600" />
                            Rincian Kehadiran Siswa Hari Ini
                        </h2>
                        <span class="text-xs font-medium text-muted-foreground">
                            Update Real-time
                        </span>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-emerald-600 dark:text-emerald-400">Hadir ({{ stats.attendance_breakdown.hadir }}%)</span>
                                <span class="text-muted-foreground font-medium">Tepat waktu via Fingerprint & Presensi</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-muted overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full" :style="{ width: stats.attendance_breakdown.hadir + '%' }"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3 pt-2">
                            <div class="p-3 rounded-xl border border-border/70 bg-muted/20 space-y-0.5">
                                <div class="text-[10px] font-bold text-amber-600 dark:text-amber-400">Izin Terkonfirmasi</div>
                                <div class="text-lg font-black text-foreground">{{ stats.attendance_breakdown.izin }}%</div>
                            </div>
                            <div class="p-3 rounded-xl border border-border/70 bg-muted/20 space-y-0.5">
                                <div class="text-[10px] font-bold text-blue-600 dark:text-blue-400">Sakit (Surat Dokter)</div>
                                <div class="text-lg font-black text-foreground">{{ stats.attendance_breakdown.sakit }}%</div>
                            </div>
                            <div class="p-3 rounded-xl border border-border/70 bg-muted/20 space-y-0.5">
                                <div class="text-[10px] font-bold text-rose-600 dark:text-rose-400">Alpha / Tanpa Ket.</div>
                                <div class="text-lg font-black text-foreground">{{ stats.attendance_breakdown.alpha }}%</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SISI KANAN (4 Kolom): Pengumuman Terkini & Pintasan Cepat -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Pengumuman Terkini -->
                <div class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border/60">
                        <h2 class="text-sm font-bold text-foreground flex items-center gap-2">
                            <Megaphone class="size-4 text-amber-600" />
                            Broadcast Terkini
                        </h2>
                        <Link href="/admin/announcements" class="text-xs text-primary font-semibold hover:underline">
                            Lihat Semua
                        </Link>
                    </div>

                    <div v-if="recentAnnouncements && recentAnnouncements.length > 0" class="space-y-3">
                        <div
                            v-for="anc in recentAnnouncements"
                            :key="anc.id"
                            class="p-3 rounded-xl border border-border/70 bg-muted/20 space-y-1.5"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold uppercase bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                    {{ anc.unit === 'all' ? 'Semua Unit' : anc.unit.toUpperCase() }}
                                </span>
                                <span class="text-[10px] text-muted-foreground">{{ anc.published_at ? new Date(anc.published_at).toLocaleDateString('id-ID') : '-' }}</span>
                            </div>
                            <h4 class="text-xs font-bold text-foreground line-clamp-1">{{ anc.title }}</h4>
                            <p class="text-[11px] text-muted-foreground line-clamp-2 leading-relaxed">{{ anc.content }}</p>
                        </div>
                    </div>
                    <div v-else class="text-center py-6 text-xs text-muted-foreground">
                        Belum ada broadcast pengumuman.
                    </div>
                </div>

                <!-- Pintasan Cepat Sistem -->
                <div class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs space-y-3">
                    <h2 class="text-sm font-bold text-foreground pb-2 border-b border-border/60 flex items-center gap-2">
                        <Sliders class="size-4 text-primary" />
                        Pintasan Cepat Panel
                    </h2>

                    <div class="space-y-1.5">
                        <Link
                            v-if="isSuperAdmin"
                            href="/admin/system-settings"
                            class="p-2.5 rounded-xl border border-border/70 bg-muted/20 hover:bg-muted/60 transition-colors flex items-center justify-between text-xs font-semibold text-foreground"
                        >
                            <div class="flex items-center gap-2">
                                <Palette class="size-4 text-pink-600" />
                                <span>Branding & Background Login</span>
                            </div>
                            <ArrowRight class="size-3.5 text-muted-foreground" />
                        </Link>

                        <Link
                            v-if="isSuperAdmin"
                            href="/admin/users"
                            class="p-2.5 rounded-xl border border-border/70 bg-muted/20 hover:bg-muted/60 transition-colors flex items-center justify-between text-xs font-semibold text-foreground"
                        >
                            <div class="flex items-center gap-2">
                                <Users class="size-4 text-purple-600" />
                                <span>Kelola Pengguna & Hak Akses</span>
                            </div>
                            <ArrowRight class="size-3.5 text-muted-foreground" />
                        </Link>

                        <Link
                            href="/admin/settings"
                            class="p-2.5 rounded-xl border border-border/70 bg-muted/20 hover:bg-muted/60 transition-colors flex items-center justify-between text-xs font-semibold text-foreground"
                        >
                            <div class="flex items-center gap-2">
                                <Sliders class="size-4 text-blue-600" />
                                <span>Pengaturan Modul Portal</span>
                            </div>
                            <ArrowRight class="size-3.5 text-muted-foreground" />
                        </Link>

                        <Link
                            href="/admin/students"
                            class="p-2.5 rounded-xl border border-border/70 bg-muted/20 hover:bg-muted/60 transition-colors flex items-center justify-between text-xs font-semibold text-foreground"
                        >
                            <div class="flex items-center gap-2">
                                <School class="size-4 text-teal-600" />
                                <span>Monitoring Siswa & Live Preview</span>
                            </div>
                            <ArrowRight class="size-3.5 text-muted-foreground" />
                        </Link>

                        <Link
                            href="/dashboard"
                            class="p-2.5 rounded-xl border border-border/70 bg-emerald-500/10 hover:bg-emerald-500/15 transition-colors flex items-center justify-between text-xs font-bold text-emerald-700 dark:text-emerald-300"
                        >
                            <div class="flex items-center gap-2">
                                <LayoutGrid class="size-4 text-emerald-600" />
                                <span>Buka Pratinjau Portal Wali</span>
                            </div>
                            <ExternalLink class="size-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
