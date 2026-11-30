<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Eye,
    FileSpreadsheet,
    GraduationCap,
    HeartPulse,
    Info,
    Scale,
    Smile,
    Stethoscope,
    TrendingUp,
    Volume2,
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
                title: 'Tumbuh Kembang (DDTK)',
                href: '/growth/ddtk',
            },
        ],
    },
});

type LatestDdtk = {
    check_date: string;
    height: number;
    weight: number;
    head_circumference?: number | null;
    bmi: number;
    nutritional_status: string;
    stunting_status: string;
    who_percentile: string;
    vision: string;
    dental: string;
    ears: string;
    doctor_note: string;
    doctor_name: string;
};

type HistoryItem = {
    period: string;
    height: number;
    weight: number;
    bmi: number;
    status: string;
};

type Props = {
    isPaud?: boolean;
    latest: LatestDdtk;
    history: HistoryItem[];
};

const props = withDefaults(defineProps<Props>(), {
    isPaud: true,
    history: () => [],
});

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);
</script>

<template>
    <Head title="Tumbuh Kembang DDTK - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Kesehatan & Antropometri Siswa
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Tumbuh Kembang (DDTK)
                </h1>
                <p class="text-xs text-muted-foreground">
                    Rekam antropometri standar WHO ananda
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>

            <div v-if="isPaud" class="text-left sm:text-right text-xs text-muted-foreground">
                <p class="text-[10px]">Pemeriksaan Terakhir</p>
                <p class="font-semibold text-foreground text-xs sm:text-sm">{{ latest.check_date }}</p>
            </div>
        </div>

        <!-- State Khusus Non-PAUD (DDTK hanya untuk jenjang PAUD) -->
        <div v-if="!isPaud" class="py-8">
            <div class="max-w-2xl mx-auto rounded-2xl border border-border/70 bg-card p-6 sm:p-8 text-center space-y-4 shadow-xs">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-rose-500/10 flex items-center justify-center text-rose-600">
                    <HeartPulse class="w-6 h-6" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">Layanan DDTK Hanya Berlaku untuk Jenjang PAUD</h3>
                    <p class="text-xs text-muted-foreground leading-relaxed max-w-lg mx-auto">
                        Program Deteksi Dini Tumbuh Kembang (DDTK) dan antropometri balita diperuntukkan khusus bagi ananda pada jenjang PAUD / TK. Untuk jenjang SD dan SMP, capaian belajar dapat dipantau melalui fitur <strong>Evaluasi CBT</strong> dan <strong>Rapor Digital</strong>.
                    </p>
                </div>
                <div class="pt-2 flex flex-wrap justify-center items-center gap-2.5">
                    <Link href="/academics/cbt">
                        <Button size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
                            <FileSpreadsheet class="h-4 w-4" />
                            <span>Lihat Nilai CBT & Asesmen</span>
                        </Button>
                    </Link>
                    <Link href="/reports">
                        <Button variant="outline" size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
                            <GraduationCap class="h-4 w-4" />
                            <span>Lihat Dokumen Rapor</span>
                        </Button>
                    </Link>
                </div>
            </div>
        </div>

        <div v-else class="space-y-5">
            <!-- 4 Stat Metric Cards (Kompak) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                <!-- 1. Tinggi Badan -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Tinggi Badan</span>
                        <TrendingUp class="h-3 w-3 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ latest.height }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">cm</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">{{ latest.stunting_status }}</p>
                    </div>
                </div>

                <!-- 2. Berat Badan -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Berat Badan</span>
                        <Scale class="h-3 w-3 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ latest.weight }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">kg</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">{{ latest.who_percentile }}</p>
                    </div>
                </div>

                <!-- 3. Indeks Massa Tubuh (IMT) -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Indeks Massa Tubuh</span>
                        <Activity class="h-3 w-3 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ latest.bmi }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">kg/m²</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Proporsi seimbang</p>
                    </div>
                </div>

                <!-- 4. Status Gizi WHO -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Status Gizi (WHO)</span>
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    </div>
                    <div>
                        <span class="text-base sm:text-lg font-bold tracking-tight text-foreground block truncate">{{ latest.nutritional_status }}</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Standar Kemenkes RI</p>
                    </div>
                </div>
            </div>

            <!-- Multi-Column Layout (Desktop 7:5, Mobile 1-Column) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Kolom Kiri: Riwayat Penimbangan & Skrining (lg:col-span-7) -->
                <div class="lg:col-span-7 space-y-5">
                    <!-- Riwayat Penimbangan Berkala -->
                    <div class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs">
                        <div class="p-4 sm:p-5 border-b border-border/60">
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Tren Pertumbuhan Berkala</h2>
                            <p class="text-[11px] text-muted-foreground mt-0.5">
                                Pencatatan antropometri rutin dari sistem SIM PAUD Anak Saleh
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-border/60 bg-muted/30 text-muted-foreground font-semibold text-[11px]">
                                        <th class="py-2.5 px-3 sm:px-4">Periode</th>
                                        <th class="py-2.5 px-3">Tinggi (cm)</th>
                                        <th class="py-2.5 px-3">Berat (kg)</th>
                                        <th class="py-2.5 px-3">IMT</th>
                                        <th class="py-2.5 px-3 sm:px-4">Status Gizi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border/50 text-foreground font-mono">
                                    <tr
                                        v-for="(row, idx) in history"
                                        :key="idx"
                                        class="hover:bg-muted/20 transition-colors"
                                    >
                                        <td class="py-3 px-3 sm:px-4 font-sans font-medium text-foreground whitespace-nowrap text-xs">
                                            {{ row.period }}
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap text-xs">
                                            {{ row.height.toFixed(1) }}
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap text-xs">
                                            {{ row.weight.toFixed(1) }}
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap text-muted-foreground text-xs">
                                            {{ row.bmi.toFixed(1) }}
                                        </td>
                                        <td class="py-3 px-3 sm:px-4 font-sans text-xs whitespace-nowrap text-emerald-600 dark:text-emerald-400 font-medium">
                                            {{ row.status }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Skrining Fisik UKS -->
                    <div class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs">
                        <div class="pb-2.5 border-b border-border/50">
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Skrining Fisik & Panca Indera</h2>
                            <p class="text-[11px] text-muted-foreground mt-0.5">Pemeriksaan berkala dokter mitra sekolah</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Eye class="h-3.5 w-3.5" />
                                    <span class="font-medium text-foreground text-[11px]">Penglihatan</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold">{{ latest.vision }}</p>
                            </div>

                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Smile class="h-3.5 w-3.5" />
                                    <span class="font-medium text-foreground text-[11px]">Gigi & Mulut</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold">{{ latest.dental }}</p>
                            </div>

                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Volume2 class="h-3.5 w-3.5" />
                                    <span class="font-medium text-foreground text-[11px]">Telinga</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold">{{ latest.ears }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Evaluasi Dokter UKS (lg:col-span-5) -->
                <div class="lg:col-span-5 space-y-5">
                    <div class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs">
                        <div class="flex items-center gap-2 pb-2.5 border-b border-border/50">
                            <Stethoscope class="h-4 w-4 text-muted-foreground" />
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Evaluasi Dokter UKS</h2>
                                <p class="text-[10px] text-muted-foreground">{{ latest.doctor_name }}</p>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-lg bg-muted/30 border-l-2 border-foreground/40 text-xs text-foreground/90 space-y-1">
                            <p class="font-semibold text-foreground text-[10px] uppercase tracking-wider">Catatan Tumbuh Kembang:</p>
                            <p class="leading-relaxed text-[11px]">{{ latest.doctor_note }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border/60 bg-muted/20 p-4 text-xs text-muted-foreground space-y-1.5">
                        <h3 class="font-semibold text-foreground text-[11px] flex items-center gap-1.5">
                            <Info class="h-3.5 w-3.5" />
                            <span>Standar Kurva Pertumbuhan WHO</span>
                        </h3>
                        <p class="leading-relaxed text-[11px]">
                            Data antropometri merujuk kurva baku World Health Organization (WHO) dan Kemenkes RI untuk deteksi dini stunting dan gizi seimbang.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
