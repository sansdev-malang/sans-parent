<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Calendar,
    CalendarCheck,
    Clock,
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
    avg_arrival: string;
    gate_limit: string;
};

type AttendanceLog = {
    date: string;
    date_formatted: string;
    day_name: string;
    status: 'hadir' | 'sakit' | 'izin' | 'alpha';
    time_in: string;
    time_out: string;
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
                dot: 'bg-emerald-500',
            };
        case 'sakit':
            return {
                label: 'Sakit',
                color: 'text-amber-600 dark:text-amber-400',
                dot: 'bg-amber-500',
            };
        case 'izin':
            return {
                label: 'Izin',
                color: 'text-blue-600 dark:text-blue-400',
                dot: 'bg-blue-500',
            };
        default:
            return {
                label: 'Alpha',
                color: 'text-rose-600 dark:text-rose-400',
                dot: 'bg-rose-500',
            };
    }
};
</script>

<template>
    <Head title="Presensi Kehadiran - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-5 lg:p-6 max-w-6xl mx-auto w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Catatan Kehadiran Sekolah
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Presensi & Jam Masuk
                </h1>
                <p class="text-xs text-muted-foreground">
                    Memantau kehadiran ananda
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

        <!-- 4 Stat Metric Cards (Proporsional & Padat) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- 1. Persentase Kehadiran -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Tingkat Kehadiran</span>
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.percentage }}%</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">{{ summary.present }} dari {{ summary.total_effective_days }} hari</p>
                </div>
            </div>

            <!-- 2. Rata-rata Kedatangan -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Rata-rata Jam Tiba</span>
                    <Clock class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.avg_arrival }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Batas: {{ summary.gate_limit }}</p>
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
                    <p class="text-[11px] text-muted-foreground mt-0.5">Disiplin terjaga</p>
                </div>
            </div>
        </div>

        <!-- Tabel Log Kehadiran Harian (Tabel Kompak) -->
        <div class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs">
            <div class="p-4 sm:p-5 border-b border-border/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-foreground">Log Presensi Harian</h2>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Rekam pemindai gerbang masuk dan jam kepulangan ananda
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
                        :href="`https://wa.me/6281234567890?text=Halo%20Ustadz/Ustadzah%20Wali%20Kelas,%20saya%20wali%20murid%20dari%20${encodeURIComponent(activeStudent?.name || '')}%20ingin%20mengonfirmasi%20izin/sakit%20ananda.`"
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

            <!-- Desktop View: Table -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border/60 bg-muted/30 text-muted-foreground font-semibold text-[11px]">
                            <th class="py-2.5 px-3 sm:px-4">Hari & Tanggal</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Jam Masuk</th>
                            <th class="py-2.5 px-3">Jam Pulang</th>
                            <th class="py-2.5 px-3 sm:px-4">Keterangan / Verifikasi</th>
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
                                <div class="flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStatusDisplay(log.status).dot"></span>
                                    <span class="font-medium text-xs" :class="getStatusDisplay(log.status).color">
                                        {{ getStatusDisplay(log.status).label }}
                                    </span>
                                </div>
                            </td>

                            <!-- Jam Masuk -->
                            <td class="py-3 px-3 whitespace-nowrap font-mono text-xs">
                                {{ log.time_in }}
                            </td>

                            <!-- Jam Pulang -->
                            <td class="py-3 px-3 whitespace-nowrap font-mono text-xs text-muted-foreground">
                                {{ log.time_out }}
                            </td>

                            <!-- Keterangan & Metode -->
                            <td class="py-3 px-3 sm:px-4">
                                <span class="block text-foreground text-xs leading-snug">{{ log.note }}</span>
                                <span class="text-[10px] text-muted-foreground mt-0.5 block">
                                    Metode: {{ log.method }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View: Native App Attendance Log Cards -->
            <div class="sm:hidden divide-y divide-border/50">
                <div
                    v-for="log in logs"
                    :key="log.date"
                    class="p-4 space-y-1.5 hover:bg-muted/20 transition-colors"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-bold text-xs text-foreground">{{ log.day_name }}</span>
                            <span class="text-[11px] text-muted-foreground ml-1.5">{{ log.date_formatted }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStatusDisplay(log.status).dot"></span>
                            <span class="font-semibold text-xs" :class="getStatusDisplay(log.status).color">
                                {{ getStatusDisplay(log.status).label }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-0.5">
                        <span class="text-muted-foreground text-[11px]">
                            Masuk: <strong class="font-mono text-foreground">{{ log.time_in }}</strong>
                        </span>
                        <span class="text-muted-foreground text-[11px]">
                            Pulang: <strong class="font-mono text-foreground">{{ log.time_out }}</strong>
                        </span>
                    </div>

                    <p class="text-[11px] text-muted-foreground leading-snug pt-0.5 border-t border-border/40">
                        {{ log.note }} &bull; {{ log.method }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Ketentuan Ringkas -->
        <div class="rounded-xl border border-border/60 bg-muted/20 p-4 text-xs text-muted-foreground space-y-1.5">
            <h3 class="font-semibold text-foreground text-[11px] flex items-center gap-1.5">
                <HelpCircle class="h-3.5 w-3.5" />
                <span>Ketentuan Presensi Sekolah Anak Saleh</span>
            </h3>
            <p class="leading-relaxed text-[11px]">
                Pemindai gerbang aktif setiap hari mulai 06.00 WIB. Mohon pastikan ananda tiba sebelum batas jam masuk unit masing-masing (PAUD: 07.30 WIB, SD: 07.00 WIB, SMP: 06.50 WIB). Konfirmasi izin/sakit dapat diajukan via WhatsApp di atas.
            </p>
        </div>
    </div>
</template>
