<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Brain,
    CheckCircle2,
    Eye,
    FileSpreadsheet,
    GraduationCap,
    HeartPulse,
    Info,
    Scale,
    ShieldCheck,
    Smile,
    Sparkles,
    Stethoscope,
    TrendingUp,
    UserCheck,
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
                title: 'Tumbuh Kembang',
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
    arm_circumference?: number | null;
    head_status: string;
    arm_status: string;
    bmi: number;
    nutritional_status: string;
    stunting_status: string;
    who_percentile: string;
    vision: string;
    dental: string;
    ears: string;
    kpsp: string;
    doctor_note: string;
    recorder_name: string;
    recorder_role: string;
    medical_source: string;
};

type HistoryItem = {
    period: string;
    height: number;
    weight: number;
    head_circumference?: number | null;
    arm_circumference?: number | null;
    bmi: number;
    status: string;
};

type Props = {
    isPaud?: boolean;
    hasData?: boolean;
    latest?: LatestDdtk | null;
    history: HistoryItem[];
};

const props = withDefaults(defineProps<Props>(), {
    isPaud: true,
    hasData: false,
    latest: null,
    history: () => [],
});

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);
</script>

<template>
    <Head title="Tumbuh Kembang" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Kesehatan & Antropometri SDIDTK Siswa
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Tumbuh Kembang
                </h1>
                <p class="text-xs text-muted-foreground">
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} &bull; Rekam antropometri standar WHO & Kemenkes
                </p>
            </div>

            <div v-if="isPaud && latest" class="text-left sm:text-right text-xs text-muted-foreground">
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
                        Program Deteksi Dini Tumbuh Kembang (DDTK) dan antropometri balita diperuntukkan khusus bagi siswa pada jenjang PAUD. Untuk jenjang SD dan SMP, capaian belajar dapat dipantau melalui fitur <strong>Evaluasi CBT</strong> dan <strong>Rapor Digital</strong>.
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

        <div v-else-if="!hasData || !latest" class="py-8">
            <div class="max-w-2xl mx-auto rounded-2xl border border-border/70 bg-card p-6 sm:p-8 text-center space-y-3 shadow-xs">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                    <HeartPulse class="w-6 h-6" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-base font-bold text-foreground">Belum Ada Data Pengukuran DDTK / SDIDTK</h3>
                    <p class="text-xs text-muted-foreground leading-relaxed max-w-lg mx-auto">
                        Data tinggi badan, berat badan, lingkar kepala, dan hasil skrining kesehatan akan tampil otomatis di sini setelah dicatat oleh wali kelas atau tim pendamping PAUD pada database unit.
                    </p>
                </div>
            </div>
        </div>

        <div v-else class="space-y-5">
            <!-- 6 Stat Metric Cards: TB, BB, LiKa, LiLA, IMT, Status Gizi -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-3.5">
                <!-- 1. Tinggi Badan -->
                <div class="rounded-xl border border-border/70 p-3.5 bg-card/70 backdrop-blur-sm space-y-1 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Tinggi Badan</span>
                        <TrendingUp class="h-3 w-3 text-cyan-600" />
                    </div>
                    <div>
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground font-mono">{{ latest.height }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">cm</span>
                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate">{{ latest.stunting_status }}</p>
                    </div>
                </div>

                <!-- 2. Berat Badan -->
                <div class="rounded-xl border border-border/70 p-3.5 bg-card/70 backdrop-blur-sm space-y-1 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Berat Badan</span>
                        <Scale class="h-3 w-3 text-blue-600" />
                    </div>
                    <div>
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground font-mono">{{ latest.weight }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">kg</span>
                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate">{{ latest.who_percentile }}</p>
                    </div>
                </div>

                <!-- 3. Lingkar Kepala (LiKa) -->
                <div class="rounded-xl border border-border/70 p-3.5 bg-card/70 backdrop-blur-sm space-y-1 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Lingkar Kepala</span>
                        <Brain class="h-3 w-3 text-purple-600" />
                    </div>
                    <div>
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground font-mono">{{ latest.head_circumference ?? '-' }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">cm</span>
                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate">{{ latest.head_status }}</p>
                    </div>
                </div>

                <!-- 4. Lingkar Lengan (LiLA) -->
                <div class="rounded-xl border border-border/70 p-3.5 bg-card/70 backdrop-blur-sm space-y-1 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Lingkar Lengan</span>
                        <HeartPulse class="h-3 w-3 text-rose-600" />
                    </div>
                    <div>
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground font-mono">{{ latest.arm_circumference ?? '-' }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">cm</span>
                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate">{{ latest.arm_status }}</p>
                    </div>
                </div>

                <!-- 5. Indeks Massa Tubuh (IMT) -->
                <div class="rounded-xl border border-border/70 p-3.5 bg-card/70 backdrop-blur-sm space-y-1 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>IMT / BMI</span>
                        <Activity class="h-3 w-3 text-amber-600" />
                    </div>
                    <div>
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground font-mono">{{ latest.bmi }}</span>
                        <span class="text-[10px] text-muted-foreground font-normal ml-0.5">kg/m²</span>
                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate">Proporsi seimbang</p>
                    </div>
                </div>

                <!-- 6. Status Gizi WHO -->
                <div class="rounded-xl border border-border/70 p-3.5 bg-card/70 backdrop-blur-sm space-y-1 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Status Gizi</span>
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    </div>
                    <div>
                        <span class="text-sm sm:text-base font-bold tracking-tight text-foreground block truncate">{{ latest.nutritional_status }}</span>
                        <p class="text-[10px] text-muted-foreground mt-0.5 truncate">Standar Kemenkes RI</p>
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
                                Rekam penimbangan antropometri berkala dari sistem SIM PAUD Anak Saleh
                            </p>
                        </div>

                        <!-- Desktop Table View -->
                        <div class="hidden sm:block overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-border/60 bg-muted/30 text-muted-foreground font-semibold text-[11px]">
                                        <th class="py-2.5 px-3 sm:px-4">Periode</th>
                                        <th class="py-2.5 px-3">TB (cm)</th>
                                        <th class="py-2.5 px-3">BB (kg)</th>
                                        <th class="py-2.5 px-3">LiKa (cm)</th>
                                        <th class="py-2.5 px-3">LiLA (cm)</th>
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
                                        <td class="py-3 px-3 whitespace-nowrap text-xs text-muted-foreground">
                                            {{ row.head_circumference ? row.head_circumference.toFixed(1) : '-' }}
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap text-xs text-muted-foreground">
                                            {{ row.arm_circumference ? row.arm_circumference.toFixed(1) : '-' }}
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

                        <!-- Mobile Card View -->
                        <div class="sm:hidden divide-y divide-border/50">
                            <div
                                v-for="(row, idx) in history"
                                :key="`mob-ddtk-${idx}`"
                                class="p-4 space-y-2.5"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-foreground">{{ row.period }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                                        {{ row.status }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-5 gap-1.5 rounded-xl bg-muted/30 border border-border/50 p-2.5 text-center font-mono">
                                    <div>
                                        <span class="block font-sans text-[9.5px] text-muted-foreground">TB</span>
                                        <strong class="text-xs text-foreground">{{ row.height.toFixed(1) }}</strong>
                                    </div>
                                    <div>
                                        <span class="block font-sans text-[9.5px] text-muted-foreground">BB</span>
                                        <strong class="text-xs text-foreground">{{ row.weight.toFixed(1) }}</strong>
                                    </div>
                                    <div>
                                        <span class="block font-sans text-[9.5px] text-muted-foreground">LiKa</span>
                                        <strong class="text-xs text-muted-foreground">{{ row.head_circumference ? row.head_circumference.toFixed(1) : '-' }}</strong>
                                    </div>
                                    <div>
                                        <span class="block font-sans text-[9.5px] text-muted-foreground">LiLA</span>
                                        <strong class="text-xs text-muted-foreground">{{ row.arm_circumference ? row.arm_circumference.toFixed(1) : '-' }}</strong>
                                    </div>
                                    <div>
                                        <span class="block font-sans text-[9.5px] text-muted-foreground">IMT</span>
                                        <strong class="text-xs text-muted-foreground">{{ row.bmi.toFixed(1) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Skrining Fisik, Panca Indera & KPSP -->
                    <div class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs">
                        <div class="pb-2.5 border-b border-border/50">
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Skrining Fisik & Perkembangan (SDIDTK)</h2>
                            <p class="text-[11px] text-muted-foreground mt-0.5">Pemeriksaan fisik panca indera dan deteksi dini tumbuh kembang</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Eye class="h-3.5 w-3.5 text-cyan-600" />
                                    <span class="font-medium text-foreground text-[11px]">Penglihatan</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold leading-snug">{{ latest.vision }}</p>
                            </div>

                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Smile class="h-3.5 w-3.5 text-amber-600" />
                                    <span class="font-medium text-foreground text-[11px]">Gigi & Mulut</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold leading-snug">{{ latest.dental }}</p>
                            </div>

                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Volume2 class="h-3.5 w-3.5 text-blue-600" />
                                    <span class="font-medium text-foreground text-[11px]">Telinga</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold leading-snug">{{ latest.ears }}</p>
                            </div>

                            <div class="p-3 rounded-lg border border-border/50 bg-background/50 space-y-1">
                                <div class="flex items-center gap-1.5 text-muted-foreground text-xs">
                                    <Sparkles class="h-3.5 w-3.5 text-emerald-600" />
                                    <span class="font-medium text-foreground text-[11px]">KPSP Perkembangan</span>
                                </div>
                                <p class="text-[11px] text-foreground font-semibold leading-snug truncate">{{ latest.kpsp }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Evaluasi Wali Kelas & Tim SDIDTK (lg:col-span-5) -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 space-y-3.5 shadow-xs">
                        <div class="flex items-start gap-2.5 pb-3 border-b border-border/50">
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/10 flex items-center justify-center text-emerald-600 shrink-0 mt-0.5">
                                <UserCheck class="h-4 w-4" />
                            </div>
                            <div class="space-y-0.5">
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Evaluasi Tumbuh Kembang (SDIDTK)</h2>
                                <p class="text-xs font-semibold text-foreground/90">{{ latest.recorder_name }}</p>
                                <p class="text-[10px] text-muted-foreground">{{ latest.recorder_role }}</p>
                            </div>
                        </div>

                        <!-- Badge Sumber Medis Resmi -->
                        <div class="flex items-center gap-2 p-2.5 rounded-lg bg-cyan-500/10 border border-cyan-500/20 text-cyan-800 dark:text-cyan-300">
                            <Stethoscope class="h-4 w-4 shrink-0 text-cyan-600" />
                            <p class="text-[11px] font-medium leading-snug">
                                Data & rekomendasi berdasarkan skrining berkala <strong>{{ latest.medical_source }}</strong>.
                            </p>
                        </div>

                        <!-- Catatan Evaluasi -->
                        <div class="p-3.5 rounded-lg bg-muted/30 border-l-2 border-primary text-xs text-foreground/90 space-y-1.5">
                            <p class="font-semibold text-foreground text-[10px] uppercase tracking-wider">Catatan Pendidik / Wali Kelas:</p>
                            <p class="leading-relaxed text-[11px]">{{ latest.doctor_note }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border/60 bg-muted/20 p-4 text-xs text-muted-foreground space-y-1.5">
                        <h3 class="font-semibold text-foreground text-[11px] flex items-center gap-1.5">
                            <Info class="h-3.5 w-3.5 text-primary" />
                            <span>Standar Antropometri WHO & Kemenkes RI</span>
                        </h3>
                        <p class="leading-relaxed text-[11px]">
                            Pencatatan antropometri dan skrining SDIDTK (Stimulasi, Deteksi, dan Intervensi Dini Tumbuh Kembang) ini dilaksanakan secara berkala oleh Wali Kelas dan Tim Pendamping PAUD bekerja sama dengan Tenaga Medis Puskesmas setempat untuk memastikan tumbuh kembang optimal siswa.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
