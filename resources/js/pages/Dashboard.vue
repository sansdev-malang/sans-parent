<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    ArrowUpRight,
    BookOpen,
    Calendar,
    CalendarCheck,
    Car,
    Check,
    Clock,
    CreditCard,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    HeartPulse,
    MessageCircle,
    QrCode,
    UserCheck,
    UtensilsCrossed,
} from '@lucide/vue';
import PwaInstallPrompt from '@/components/PwaInstallPrompt.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Auth, BreadcrumbItem, Student } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: dashboard(),
            },
        ],
    },
});

type Attendance = {
    date: string;
    status: 'hadir' | 'sakit' | 'izin' | 'alpha' | 'pending' | 'unrecorded';
    status_label: string;
    recorded_by: string;
    note: string;
    last_recorded_date?: string | null;
    last_recorded_status?: string | null;
};

type Journal = {
    theme: string;
    teacher: string;
    activities: string[];
    note: string;
};

type Ddtk = {
    last_check: string;
    height: string;
    weight: string;
    bmi_status: string;
    who_percentile: string;
};

type CbtScore = {
    subject: string;
    type: string;
    score: number;
    max_score: number;
    status: string;
};

type Announcement = {
    id: number;
    title: string;
    date: string;
    category: string;
    is_urgent: boolean;
};

type Props = {
    todayAttendance: Attendance;
    todayJournal: Journal;
    ddtk: Ddtk | null;
    recentCbt: CbtScore[];
    announcements: Announcement[];
};

defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const user = computed(() => page.props.auth?.user);
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);
</script>

<template>
    <Head title="Beranda - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- PWA Install Banner -->
        <PwaInstallPrompt />

        <!-- Executive Greeting Header (Stunning Islamic School Hero Card) -->
        <div class="rounded-3xl bg-linear-to-br from-emerald-700 via-teal-800 to-emerald-950 text-white p-5 sm:p-6 shadow-xl shadow-emerald-950/20 relative overflow-hidden flex flex-col justify-between gap-4">
            <!-- Decorative Glow & Ambient Pattern -->
            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-emerald-400/20 blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-56 h-56 rounded-full bg-teal-400/15 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 space-y-2.5">
                <div class="flex items-center justify-end">
                    <span class="text-[11px] text-emerald-100 font-mono bg-black/25 px-2.5 py-1 rounded-xl border border-white/15 backdrop-blur-xs">
                        T.P. {{ activeStudent?.academic_year || '2024/2025' }}
                    </span>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white drop-shadow-xs">
                        Selamat Datang, {{ user?.name }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-emerald-100/90 pt-1.5">
                        <span class="font-bold text-white bg-white/20 px-2.5 py-0.5 rounded-lg border border-white/15 backdrop-blur-xs">
                            {{ activeStudent?.name }}
                        </span>
                        <span>&bull; {{ activeStudent?.classroom }}</span>
                        <span class="font-semibold text-emerald-300 bg-emerald-900/40 px-2 py-0.5 rounded-md border border-emerald-400/20">
                            {{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Access Hub (6 Colorful, Joyful & App-Grade Tiles) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
            <!-- 1. Digital Pickup -->
            <Link
                href="/pickup"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border border-emerald-500/25 bg-card hover:bg-emerald-500/5 hover:border-emerald-500/50 transition-all shadow-xs group active:scale-95 cursor-pointer"
            >
                <div class="w-10 h-10 rounded-xl bg-linear-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/25 group-hover:scale-105 transition-transform">
                    <Car class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                        Digital Pickup
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">Penjemputan siswa</div>
                </div>
            </Link>

            <!-- 2. Jurnal Belajar -->
            <Link
                href="/academics/journal"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border border-blue-500/25 bg-card hover:bg-blue-500/5 hover:border-blue-500/50 transition-all shadow-xs group active:scale-95 cursor-pointer"
            >
                <div class="w-10 h-10 rounded-xl bg-linear-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-blue-500/25 group-hover:scale-105 transition-transform">
                    <BookOpen class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                        Jurnal Belajar
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">Aktivitas kelas</div>
                </div>
            </Link>

            <!-- 3. Surat Izin -->
            <Link
                href="/permits"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border border-amber-500/25 bg-card hover:bg-amber-500/5 hover:border-amber-500/50 transition-all shadow-xs group active:scale-95 cursor-pointer"
            >
                <div class="w-10 h-10 rounded-xl bg-linear-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-amber-500/25 group-hover:scale-105 transition-transform">
                    <FileText class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                        Surat Izin
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">Izin sakit online</div>
                </div>
            </Link>

            <!-- 4. Kantin Sehat -->
            <Link
                href="/canteen"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border border-rose-500/25 bg-card hover:bg-rose-500/5 hover:border-rose-500/50 transition-all shadow-xs group active:scale-95 cursor-pointer"
            >
                <div class="w-10 h-10 rounded-xl bg-linear-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-rose-500/25 group-hover:scale-105 transition-transform">
                    <UtensilsCrossed class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate group-hover:text-rose-600 dark:group-hover:text-rose-400 transition-colors">
                        Kantin Sehat
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">Saldo & alergi</div>
                </div>
            </Link>

            <!-- 5. Presensi -->
            <Link
                href="/attendance"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border border-cyan-500/25 bg-card hover:bg-cyan-500/5 hover:border-cyan-500/50 transition-all shadow-xs group active:scale-95 cursor-pointer"
            >
                <div class="w-10 h-10 rounded-xl bg-linear-to-br from-cyan-500 to-teal-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-cyan-500/25 group-hover:scale-105 transition-transform">
                    <CalendarCheck class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate group-hover:text-cyan-600 dark:group-hover:text-cyan-400 transition-colors">
                        Presensi
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">Jam kehadiran</div>
                </div>
            </Link>

            <!-- 6. Rapor Digital -->
            <Link
                href="/reports"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border border-purple-500/25 bg-card hover:bg-purple-500/5 hover:border-purple-500/50 transition-all shadow-xs group active:scale-95 cursor-pointer"
            >
                <div class="w-10 h-10 rounded-xl bg-linear-to-br from-purple-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-purple-500/25 group-hover:scale-105 transition-transform">
                    <GraduationCap class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors">
                        Rapor Digital
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">Kurikulum</div>
                </div>
            </Link>
        </div>

        <!-- Quick Metric Cards (Vibrant Status & Accents - DDTK khusus PAUD) -->
        <div :class="activeStudent?.unit === 'paud' && ddtk ? 'grid grid-cols-1 sm:grid-cols-3 gap-3.5' : 'grid grid-cols-1 sm:grid-cols-2 gap-3.5'">
            <!-- 1. Presensi Hari Ini (Pencatatan Manual Guru / Wali Kelas) -->
            <div
                class="rounded-2xl border p-4 bg-card shadow-xs space-y-2 hover:border-emerald-500/40 transition-colors flex flex-col justify-between"
                :class="{
                    'border-emerald-500/30': todayAttendance.status === 'hadir',
                    'border-amber-500/30': ['pending', 'sakit'].includes(todayAttendance.status),
                    'border-blue-500/30': todayAttendance.status === 'izin',
                    'border-rose-500/30': todayAttendance.status === 'alpha',
                    'border-border/80': todayAttendance.status === 'unrecorded',
                }"
            >
                <div class="flex items-center justify-between text-xs text-muted-foreground">
                    <span class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="{
                                'bg-emerald-500 animate-pulse': todayAttendance.status === 'hadir',
                                'bg-amber-500': ['pending', 'sakit'].includes(todayAttendance.status),
                                'bg-blue-500': todayAttendance.status === 'izin',
                                'bg-rose-500': todayAttendance.status === 'alpha',
                                'bg-slate-400': todayAttendance.status === 'unrecorded',
                            }"
                        ></span>
                        Presensi Kehadiran
                    </span>
                    <span
                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border"
                        :class="{
                            'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': todayAttendance.status === 'hadir',
                            'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20': ['pending', 'sakit'].includes(todayAttendance.status),
                            'bg-blue-500/15 text-blue-600 dark:text-blue-400 border-blue-500/20': todayAttendance.status === 'izin',
                            'bg-rose-500/15 text-rose-600 dark:text-rose-400 border-rose-500/20': todayAttendance.status === 'alpha',
                            'bg-muted text-muted-foreground border-border': todayAttendance.status === 'unrecorded',
                        }"
                    >
                        {{ todayAttendance.status_label }}
                    </span>
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground block">
                        {{ todayAttendance.status === 'hadir' ? 'Hadir di Sekolah' : todayAttendance.status_label }}
                    </span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">{{ todayAttendance.date }}</p>
                </div>
                <div class="border-t border-border/40 pt-2 flex items-center justify-between text-[11px] text-muted-foreground gap-2">
                    <span class="truncate">{{ todayAttendance.note }}</span>
                    <span class="shrink-0 text-[10px] font-medium text-muted-foreground/80">{{ todayAttendance.recorded_by }}</span>
                </div>
            </div>

            <!-- 2. Tumbuh Kembang DDTK (Hanya untuk PAUD) -->
            <div v-if="activeStudent?.unit === 'paud' && ddtk" class="rounded-2xl border border-cyan-500/25 p-4 bg-card shadow-xs space-y-2 hover:border-cyan-500/40 transition-colors">
                <div class="flex items-center justify-between text-xs text-muted-foreground">
                    <span class="text-[11px] font-semibold text-cyan-800 dark:text-cyan-300 flex items-center gap-1.5">
                        <HeartPulse class="w-3.5 h-3.5 text-cyan-500" />
                        Tumbuh Kembang
                    </span>
                    <span class="text-[10px] text-muted-foreground font-medium">{{ ddtk.last_check }}</span>
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">{{ ddtk.bmi_status }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Tinggi {{ ddtk.height }} &bull; Berat {{ ddtk.weight }}</p>
                </div>
                <p class="text-[11px] text-muted-foreground truncate border-t border-border/40 pt-2 font-medium text-cyan-700 dark:text-cyan-400">
                    {{ ddtk.who_percentile }}
                </p>
            </div>

            <!-- 3. Rapor Semester Aktif -->
            <div class="rounded-2xl border border-purple-500/25 p-4 bg-card shadow-xs space-y-2 hover:border-purple-500/40 transition-colors flex flex-col justify-between">
                <div class="flex items-center justify-between text-xs text-muted-foreground">
                    <span class="text-[11px] font-semibold text-purple-800 dark:text-purple-300 flex items-center gap-1.5">
                        <GraduationCap class="w-3.5 h-3.5 text-purple-500" />
                        Dokumen e-Rapor
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/15 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                        Semester Ganjil
                    </span>
                </div>
                <div>
                    <span class="text-sm font-bold text-foreground block">Rapor Hasil Belajar</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Kurikulum Merdeka resmi terbit</p>
                </div>
                <div class="border-t border-border/40 pt-2">
                    <a href="/reports" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-purple-600 dark:text-purple-400 hover:underline cursor-pointer">
                        <ArrowDownToLine class="h-3 w-3" />
                        <span>Unduh PDF e-Rapor Resmi</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Main Multi-Column Section (Desktop 7:5, Mobile 1-Column) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Kolom Kiri: Jurnal & CBT (lg:col-span-7) -->
            <div class="lg:col-span-7 space-y-5">
                <!-- Jurnal Belajar Hari Ini -->
                <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-4 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <BookOpen class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Jurnal Pembelajaran Kelas</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">Guru Pengampu: {{ todayJournal.teacher }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Materi Hari Ini</p>
                        <p class="text-xs sm:text-sm font-semibold text-foreground leading-snug">{{ todayJournal.theme }}</p>
                    </div>

                    <div class="space-y-1.5 pt-0.5">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Aktivitas di Kelas</p>
                        <ul class="space-y-2">
                            <li
                                v-for="(act, idx) in todayJournal.activities"
                                :key="idx"
                                class="flex items-start gap-2.5 text-xs text-foreground"
                            >
                                <span class="h-5 w-5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5 text-[11px] font-bold">✓</span>
                                <span class="leading-relaxed">{{ act }}</span>
                            </li>
                        </ul>
                    </div>

                    <div v-if="todayJournal.note" class="p-3.5 rounded-xl bg-amber-500/10 border-l-3 border-amber-500 text-xs text-foreground space-y-0.5">
                        <p class="font-bold text-amber-900 dark:text-amber-200 text-[11px]">Catatan Guru Kelas:</p>
                        <p class="leading-relaxed text-[11px] text-amber-950/90 dark:text-amber-100/90">{{ todayJournal.note }}</p>
                    </div>
                </div>

                <!-- Evaluasi & Nilai Asesmen Terkini (CBT) - Khusus SD & SMP -->
                <div
                    v-if="activeStudent?.unit !== 'paud'"
                    class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3.5 shadow-xs"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <FileSpreadsheet class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Hasil Asesmen Terbaru (CBT)</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">Formatif & Sumatif Tengah Semester</p>
                            </div>
                        </div>
                    </div>

                    <div class="divide-y divide-border/50">
                        <div
                            v-for="(cbt, index) in recentCbt"
                            :key="index"
                            class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3 text-xs"
                        >
                            <div class="space-y-0.5 min-w-0">
                                <p class="font-semibold text-foreground truncate">{{ cbt.subject }}</p>
                                <p class="text-[11px] text-muted-foreground">{{ cbt.type }}</p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0 text-right">
                                <div>
                                    <span class="text-sm sm:text-base font-bold font-mono text-foreground">{{ cbt.score }}</span>
                                    <span class="text-[10px] text-muted-foreground font-normal">/{{ cbt.max_score }}</span>
                                </div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                    {{ cbt.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Agenda & Komunikasi (lg:col-span-5) -->
            <div class="lg:col-span-5 space-y-5">
                <!-- Agenda & Pengumuman Sekolah -->
                <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <Calendar class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Agenda & Informasi</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">Jadwal kegiatan sekolah mendatang</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div
                            v-for="item in announcements"
                            :key="item.id"
                            class="p-3 rounded-xl border border-border/50 bg-muted/20 hover:bg-muted/40 transition-colors space-y-1"
                        >
                            <div class="flex items-center justify-between text-[10px] text-muted-foreground">
                                <span class="font-bold text-foreground px-2 py-0.5 rounded-md bg-muted">{{ item.category }}</span>
                                <span>{{ item.date }}</span>
                            </div>
                            <p class="text-xs font-semibold text-foreground leading-snug">
                                {{ item.title }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Kontak Wali Kelas & Bantuan -->
                <div class="rounded-2xl border border-emerald-500/25 bg-gradient-to-br from-emerald-500/10 via-teal-500/5 to-transparent p-4 sm:p-5 space-y-3 shadow-xs">
                    <div>
                        <h3 class="text-xs sm:text-sm font-bold text-foreground">Konsultasi & Kontak Sekolah</h3>
                        <p class="text-[11px] text-muted-foreground mt-0.5 leading-relaxed">
                            Butuh koordinasi perkembangan belajar atau konsultasi akademik dengan wali kelas?
                        </p>
                    </div>

                    <a
                        href="https://wa.me/6281234567890"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl h-9.5 px-3.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-all shadow-md shadow-emerald-600/20 active:scale-98"
                    >
                        <MessageCircle class="h-4 w-4" />
                        <span>Chat WhatsApp Wali Kelas</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
