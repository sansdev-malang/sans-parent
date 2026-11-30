<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarCheck,
    CheckCircle2,
    FileText,
    HelpCircle,
    MessageCircle,
    ShieldCheck,
    UserCheck,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Auth, Student } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Presensi Kehadiran',
                href: '/attendance',
            },
        ],
    },
});

type AttendanceSummary = {
    total_effective_days: number;
    present: number;
    sick: number;
    permitted: number;
    alpha: number;
    percentage: number;
};

type AttendanceLog = {
    date: string;
    date_formatted: string;
    day_name: string;
    status: 'hadir' | 'sakit' | 'izin' | 'alpha';
    status_label: string;
    recorded_by: string;
    method: string;
    note: string;
};

type MonthOption = {
    value: string;
    label: string;
};

type Props = {
    summary: AttendanceSummary;
    logs: AttendanceLog[];
    selectedMonth: string;
    availableMonths: MonthOption[];
};

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

const onMonthChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/attendance',
        { month: target.value },
        { preserveState: true, preserveScroll: true },
    );
};

const getStatusDisplay = (status: string) => {
    switch (status) {
        case 'hadir':
            return {
                label: 'Hadir',
                color: 'text-emerald-600 dark:text-emerald-400',
                badgeBg: 'bg-emerald-500/15 border-emerald-500/25',
                dot: 'bg-emerald-500',
            };
        case 'sakit':
            return {
                label: 'Sakit',
                color: 'text-amber-600 dark:text-amber-400',
                badgeBg: 'bg-amber-500/15 border-amber-500/25',
                dot: 'bg-amber-500',
            };
        case 'izin':
            return {
                label: 'Izin',
                color: 'text-blue-600 dark:text-blue-400',
                badgeBg: 'bg-blue-500/15 border-blue-500/25',
                dot: 'bg-blue-500',
            };
        default:
            return {
                label: 'Alpa',
                color: 'text-rose-600 dark:text-rose-400',
                badgeBg: 'bg-rose-500/15 border-rose-500/25',
                dot: 'bg-rose-500',
            };
    }
};
</script>

<template>
    <Head title="Presensi Kehadiran - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Catatan Kehadiran Siswa
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Presensi & Kehadiran Kelas
                </h1>
                <p class="text-xs text-muted-foreground">
                    Rekapitulasi kehadiran ananda
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>

            <!-- Filter Bulan -->
            <div class="flex items-center gap-2">
                <label for="month-select" class="text-xs text-muted-foreground sr-only">Pilih Bulan</label>
                <select
                    id="month-select"
                    :value="selectedMonth"
                    @change="onMonthChange"
                    class="h-8.5 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-medium text-foreground shadow-xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                >
                    <option v-for="m in availableMonths" :key="m.value" :value="m.value">
                        {{ m.label }}
                    </option>
                </select>
            </div>
        </div>

        <!-- 4 Stat Metric Cards (Berbasis Data Riil Inputan Guru) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- 1. Persentase Kehadiran -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Tingkat Kehadiran</span>
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.percentage }}%</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">{{ summary.present }} dari {{ summary.total_effective_days }} hari tercatat</p>
                </div>
            </div>

            <!-- 2. Hadir di Kelas -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Hadir di Kelas</span>
                    <CheckCircle2 class="h-3 w-3 text-emerald-500" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.present }} Hari</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Presensi aktif kegiatan belajar</p>
                </div>
            </div>

            <!-- 3. Izin & Sakit -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Izin & Sakit</span>
                    <FileText class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.sick + summary.permitted }} Hari</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">{{ summary.sick }} Sakit &bull; {{ summary.permitted }} Izin</p>
                </div>
            </div>

            <!-- 4. Tanpa Keterangan (Alpha) -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Tanpa Keterangan</span>
                    <ShieldCheck class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.alpha }} Hari</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">{{ summary.alpha === 0 ? 'Disiplin terjaga' : 'Perlu konfirmasi guru' }}</p>
                </div>
            </div>
        </div>

        <!-- Tabel Log Kehadiran Harian (Inputan Guru / Wali Kelas) -->
        <div class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs">
            <div class="p-4 sm:p-5 border-b border-border/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-foreground">Log Presensi Siswa</h2>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Catatan kehadiran resmi yang diinput oleh wali kelas / guru sentra
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <Link href="/permits">
                        <Button size="sm" class="rounded-xl h-8.5 text-[11px] font-semibold gap-1.5 cursor-pointer">
                            <FileText class="h-3.5 w-3.5" />
                            <span>Ajukan Surat Izin Digital</span>
                        </Button>
                    </Link>
                    <a
                        :href="`https://wa.me/6281234567890?text=Halo%20Ustadz/Ustadzah%20Wali%20Kelas,%20saya%20wali%20murid%20dari%20${encodeURIComponent(activeStudent?.name || '')}%20ingin%20mengonfirmasi%20kehadiran/izin%20ananda.`"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Button variant="outline" size="sm" class="rounded-xl h-8.5 text-[11px] font-semibold gap-1.5 border-border/80">
                            <MessageCircle class="h-3.5 w-3.5 text-emerald-500" />
                            <span>WhatsApp Guru</span>
                        </Button>
                    </a>
                </div>
            </div>

            <!-- Empty State jika belum ada presensi di bulan ini -->
            <div v-if="logs.length === 0" class="p-10 text-center space-y-3">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                    <CalendarCheck class="w-6 h-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-foreground">Belum Ada Rekap Presensi di Bulan Ini</h3>
                    <p class="text-xs text-muted-foreground max-w-md mx-auto">
                        Presensi harian siswa dicatat secara manual oleh guru / wali kelas di sekolah. Data kehadiran ananda akan otomatis muncul setelah direkap oleh pihak sekolah.
                    </p>
                </div>
            </div>

            <!-- Desktop View: Table -->
            <div v-else class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border/60 bg-muted/30 text-muted-foreground font-semibold text-[11px]">
                            <th class="py-2.5 px-3 sm:px-4">Hari & Tanggal</th>
                            <th class="py-2.5 px-3">Status Kehadiran</th>
                            <th class="py-2.5 px-3">Pencatat / Verifikator</th>
                            <th class="py-2.5 px-3 sm:px-4">Keterangan / Catatan Guru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/50 text-foreground">
                        <tr
                            v-for="log in logs"
                            :key="log.date"
                            class="hover:bg-muted/20 transition-colors"
                        >
                            <!-- Hari & Tanggal -->
                            <td class="py-3 px-3 sm:px-4 whitespace-nowrap">
                                <span class="font-semibold block text-xs text-foreground">{{ log.day_name }}</span>
                                <span class="text-muted-foreground text-[10px]">{{ log.date_formatted }}</span>
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-semibold" :class="getStatusDisplay(log.status).badgeBg">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStatusDisplay(log.status).dot"></span>
                                    <span :class="getStatusDisplay(log.status).color">
                                        {{ getStatusDisplay(log.status).label }}
                                    </span>
                                </div>
                            </td>

                            <!-- Guru Pencatat -->
                            <td class="py-3 px-3 whitespace-nowrap text-xs text-foreground font-medium">
                                <div class="flex items-center gap-1.5">
                                    <UserCheck class="w-3.5 h-3.5 text-muted-foreground shrink-0" />
                                    <span>{{ log.recorded_by }}</span>
                                </div>
                            </td>

                            <!-- Keterangan & Metode -->
                            <td class="py-3 px-3 sm:px-4">
                                <span class="block text-foreground text-xs leading-snug">{{ log.note }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View: Cards -->
            <div v-if="logs.length > 0" class="sm:hidden divide-y divide-border/50">
                <div
                    v-for="log in logs"
                    :key="log.date"
                    class="p-4 space-y-2 hover:bg-muted/20 transition-colors"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-bold text-xs text-foreground">{{ log.day_name }}</span>
                            <span class="text-[11px] text-muted-foreground ml-1.5">{{ log.date_formatted }}</span>
                        </div>
                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full border text-[10px] font-semibold" :class="getStatusDisplay(log.status).badgeBg">
                            <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStatusDisplay(log.status).dot"></span>
                            <span :class="getStatusDisplay(log.status).color">
                                {{ getStatusDisplay(log.status).label }}
                            </span>
                        </div>
                    </div>

                    <div class="text-[11px] text-muted-foreground flex items-center gap-1">
                        <UserCheck class="w-3 h-3 text-muted-foreground" />
                        <span>Pencatat: <strong class="text-foreground">{{ log.recorded_by }}</strong></span>
                    </div>

                    <p class="text-[11px] text-foreground leading-snug pt-1 border-t border-border/40">
                        {{ log.note }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Ketentuan Ringkas -->
        <div class="rounded-xl border border-border/60 bg-muted/20 p-4 text-xs text-muted-foreground space-y-1.5">
            <h3 class="font-semibold text-foreground text-[11px] flex items-center gap-1.5">
                <HelpCircle class="h-3.5 w-3.5" />
                <span>Ketentuan Presensi Siswa</span>
            </h3>
            <p class="leading-relaxed text-[11px]">
                Presensi harian siswa dicatat dan diverifikasi secara manual oleh guru/wali kelas di masing-masing unit sekolah (PAUD, SD, SMP). Apabila ananda berhalangan hadir karena sakit atau ada keperluan izin keluarga, wali murid dapat mengajukan surat izin melalui sistem atau mengonfirmasi langsung kepada wali kelas.
            </p>
        </div>
    </div>
</template>
