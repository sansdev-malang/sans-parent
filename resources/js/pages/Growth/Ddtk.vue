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
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);
</script>

<template>
    <Head title="Tumbuh Kembang" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div
            class="flex flex-col justify-between gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-end"
        >
            <div class="space-y-0.5">
                <p
                    class="text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Kesehatan & Antropometri SDIDTK Siswa
                </p>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Tumbuh Kembang
                </h1>
                <p class="text-xs text-muted-foreground">
                    <strong class="font-semibold text-foreground">{{
                        activeStudent?.name
                    }}</strong>
                    &bull; {{ activeStudent?.classroom }} &bull; Rekam
                    antropometri standar WHO & Kemenkes
                </p>
            </div>

            <div
                v-if="isPaud && latest"
                class="text-left text-xs text-muted-foreground sm:text-right"
            >
                <p class="text-[10px]">Pemeriksaan Terakhir</p>
                <p class="text-xs font-semibold text-foreground sm:text-sm">
                    {{ latest.check_date }}
                </p>
            </div>
        </div>

        <!-- State Khusus Non-PAUD (DDTK hanya untuk jenjang PAUD) -->
        <div v-if="!isPaud" class="py-8">
            <div
                class="mx-auto max-w-2xl space-y-4 rounded-2xl border border-border/70 bg-card p-6 text-center shadow-xs sm:p-8"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-500/10 text-rose-600"
                >
                    <HeartPulse class="h-6 w-6" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">
                        Layanan DDTK Hanya Berlaku untuk Jenjang PAUD
                    </h3>
                    <p
                        class="mx-auto max-w-lg text-xs leading-relaxed text-muted-foreground"
                    >
                        Program Deteksi Dini Tumbuh Kembang (DDTK) dan
                        antropometri balita diperuntukkan khusus bagi siswa pada
                        jenjang PAUD. Untuk jenjang SD dan SMP, capaian belajar
                        dapat dipantau melalui fitur
                        <strong>Evaluasi CBT</strong> dan
                        <strong>Rapor Digital</strong>.
                    </p>
                </div>
                <div
                    class="flex flex-wrap items-center justify-center gap-2.5 pt-2"
                >
                    <Link href="/academics/cbt">
                        <Button
                            size="sm"
                            class="h-9 cursor-pointer gap-1.5 rounded-xl text-xs font-semibold"
                        >
                            <FileSpreadsheet class="h-4 w-4" />
                            <span>Lihat Nilai CBT & Asesmen</span>
                        </Button>
                    </Link>
                    <Link href="/reports">
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-9 cursor-pointer gap-1.5 rounded-xl text-xs font-semibold"
                        >
                            <GraduationCap class="h-4 w-4" />
                            <span>Lihat Dokumen Rapor</span>
                        </Button>
                    </Link>
                </div>
            </div>
        </div>

        <div v-else-if="!hasData || !latest" class="py-8">
            <div
                class="mx-auto max-w-2xl space-y-3 rounded-2xl border border-border/70 bg-card p-6 text-center shadow-xs sm:p-8"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                >
                    <HeartPulse class="h-6 w-6" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-base font-bold text-foreground">
                        Belum Ada Data Pengukuran DDTK / SDIDTK
                    </h3>
                    <p
                        class="mx-auto max-w-lg text-xs leading-relaxed text-muted-foreground"
                    >
                        Data tinggi badan, berat badan, lingkar kepala, dan
                        hasil skrining kesehatan akan tampil otomatis di sini
                        setelah dicatat oleh wali kelas atau tim pendamping PAUD
                        pada database unit.
                    </p>
                </div>
            </div>
        </div>

        <div v-else class="space-y-5">
            <!-- 6 Stat Metric Cards: TB, BB, LiKa, LiLA, IMT, Status Gizi -->
            <div
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 lg:grid-cols-6"
            >
                <!-- 1. Tinggi Badan -->
                <div
                    class="space-y-1 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Tinggi Badan</span>
                        <TrendingUp class="h-3 w-3 text-cyan-600" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ latest.height }}</span
                        >
                        <span
                            class="ml-0.5 text-[10px] font-normal text-muted-foreground"
                            >cm</span
                        >
                        <p
                            class="mt-0.5 truncate text-[10px] text-muted-foreground"
                        >
                            {{ latest.stunting_status }}
                        </p>
                    </div>
                </div>

                <!-- 2. Berat Badan -->
                <div
                    class="space-y-1 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Berat Badan</span>
                        <Scale class="h-3 w-3 text-blue-600" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ latest.weight }}</span
                        >
                        <span
                            class="ml-0.5 text-[10px] font-normal text-muted-foreground"
                            >kg</span
                        >
                        <p
                            class="mt-0.5 truncate text-[10px] text-muted-foreground"
                        >
                            {{ latest.who_percentile }}
                        </p>
                    </div>
                </div>

                <!-- 3. Lingkar Kepala (LiKa) -->
                <div
                    class="space-y-1 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Lingkar Kepala</span>
                        <Brain class="h-3 w-3 text-purple-600" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ latest.head_circumference ?? '-' }}</span
                        >
                        <span
                            class="ml-0.5 text-[10px] font-normal text-muted-foreground"
                            >cm</span
                        >
                        <p
                            class="mt-0.5 truncate text-[10px] text-muted-foreground"
                        >
                            {{ latest.head_status }}
                        </p>
                    </div>
                </div>

                <!-- 4. Lingkar Lengan (LiLA) -->
                <div
                    class="space-y-1 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Lingkar Lengan</span>
                        <HeartPulse class="h-3 w-3 text-rose-600" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ latest.arm_circumference ?? '-' }}</span
                        >
                        <span
                            class="ml-0.5 text-[10px] font-normal text-muted-foreground"
                            >cm</span
                        >
                        <p
                            class="mt-0.5 truncate text-[10px] text-muted-foreground"
                        >
                            {{ latest.arm_status }}
                        </p>
                    </div>
                </div>

                <!-- 5. Indeks Massa Tubuh (IMT) -->
                <div
                    class="space-y-1 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>IMT / BMI</span>
                        <Activity class="h-3 w-3 text-amber-600" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ latest.bmi }}</span
                        >
                        <span
                            class="ml-0.5 text-[10px] font-normal text-muted-foreground"
                            >kg/m²</span
                        >
                        <p
                            class="mt-0.5 truncate text-[10px] text-muted-foreground"
                        >
                            Proporsi seimbang
                        </p>
                    </div>
                </div>

                <!-- 6. Status Gizi WHO -->
                <div
                    class="space-y-1 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Status Gizi</span>
                        <span
                            class="h-2 w-2 rounded-full bg-emerald-500"
                        ></span>
                    </div>
                    <div>
                        <span
                            class="block truncate text-sm font-bold tracking-tight text-foreground sm:text-base"
                            >{{ latest.nutritional_status }}</span
                        >
                        <p
                            class="mt-0.5 truncate text-[10px] text-muted-foreground"
                        >
                            Standar Kemenkes RI
                        </p>
                    </div>
                </div>
            </div>

            <!-- Multi-Column Layout (Desktop 7:5, Mobile 1-Column) -->
            <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
                <!-- Kolom Kiri: Riwayat Penimbangan & Skrining (lg:col-span-7) -->
                <div class="space-y-5 lg:col-span-7">
                    <!-- Riwayat Penimbangan Berkala -->
                    <div
                        class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-xs"
                    >
                        <div class="border-b border-border/60 p-4 sm:p-5">
                            <h2
                                class="text-sm font-bold text-foreground sm:text-base"
                            >
                                Tren Pertumbuhan Berkala
                            </h2>
                            <p class="mt-0.5 text-[11px] text-muted-foreground">
                                Rekam penimbangan antropometri berkala dari
                                sistem SIM PAUD Anak Saleh
                            </p>
                        </div>

                        <!-- Desktop Table View -->
                        <div class="hidden overflow-x-auto sm:block">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr
                                        class="border-b border-border/60 bg-muted/30 text-[11px] font-semibold text-muted-foreground"
                                    >
                                        <th class="px-3 py-2.5 sm:px-4">
                                            Periode
                                        </th>
                                        <th class="px-3 py-2.5">TB (cm)</th>
                                        <th class="px-3 py-2.5">BB (kg)</th>
                                        <th class="px-3 py-2.5">LiKa (cm)</th>
                                        <th class="px-3 py-2.5">LiLA (cm)</th>
                                        <th class="px-3 py-2.5">IMT</th>
                                        <th class="px-3 py-2.5 sm:px-4">
                                            Status Gizi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="divide-y divide-border/50 font-mono text-foreground"
                                >
                                    <tr
                                        v-for="(row, idx) in history"
                                        :key="idx"
                                        class="transition-colors hover:bg-muted/20"
                                    >
                                        <td
                                            class="px-3 py-3 font-sans text-xs font-medium whitespace-nowrap text-foreground sm:px-4"
                                        >
                                            {{ row.period }}
                                        </td>
                                        <td
                                            class="px-3 py-3 text-xs whitespace-nowrap"
                                        >
                                            {{ row.height.toFixed(1) }}
                                        </td>
                                        <td
                                            class="px-3 py-3 text-xs whitespace-nowrap"
                                        >
                                            {{ row.weight.toFixed(1) }}
                                        </td>
                                        <td
                                            class="px-3 py-3 text-xs whitespace-nowrap text-muted-foreground"
                                        >
                                            {{
                                                row.head_circumference
                                                    ? row.head_circumference.toFixed(
                                                          1,
                                                      )
                                                    : '-'
                                            }}
                                        </td>
                                        <td
                                            class="px-3 py-3 text-xs whitespace-nowrap text-muted-foreground"
                                        >
                                            {{
                                                row.arm_circumference
                                                    ? row.arm_circumference.toFixed(
                                                          1,
                                                      )
                                                    : '-'
                                            }}
                                        </td>
                                        <td
                                            class="px-3 py-3 text-xs whitespace-nowrap text-muted-foreground"
                                        >
                                            {{ row.bmi.toFixed(1) }}
                                        </td>
                                        <td
                                            class="px-3 py-3 font-sans text-xs font-medium whitespace-nowrap text-emerald-600 sm:px-4 dark:text-emerald-400"
                                        >
                                            {{ row.status }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Card View -->
                        <div class="divide-y divide-border/50 sm:hidden">
                            <div
                                v-for="(row, idx) in history"
                                :key="`mob-ddtk-${idx}`"
                                class="space-y-2.5 p-4"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="text-xs font-bold text-foreground"
                                        >{{ row.period }}</span
                                    >
                                    <span
                                        class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                                    >
                                        {{ row.status }}
                                    </span>
                                </div>
                                <div
                                    class="grid grid-cols-5 gap-1.5 rounded-xl border border-border/50 bg-muted/30 p-2.5 text-center font-mono"
                                >
                                    <div>
                                        <span
                                            class="block font-sans text-[9.5px] text-muted-foreground"
                                            >TB</span
                                        >
                                        <strong
                                            class="text-xs text-foreground"
                                            >{{ row.height.toFixed(1) }}</strong
                                        >
                                    </div>
                                    <div>
                                        <span
                                            class="block font-sans text-[9.5px] text-muted-foreground"
                                            >BB</span
                                        >
                                        <strong
                                            class="text-xs text-foreground"
                                            >{{ row.weight.toFixed(1) }}</strong
                                        >
                                    </div>
                                    <div>
                                        <span
                                            class="block font-sans text-[9.5px] text-muted-foreground"
                                            >LiKa</span
                                        >
                                        <strong
                                            class="text-xs text-muted-foreground"
                                            >{{
                                                row.head_circumference
                                                    ? row.head_circumference.toFixed(
                                                          1,
                                                      )
                                                    : '-'
                                            }}</strong
                                        >
                                    </div>
                                    <div>
                                        <span
                                            class="block font-sans text-[9.5px] text-muted-foreground"
                                            >LiLA</span
                                        >
                                        <strong
                                            class="text-xs text-muted-foreground"
                                            >{{
                                                row.arm_circumference
                                                    ? row.arm_circumference.toFixed(
                                                          1,
                                                      )
                                                    : '-'
                                            }}</strong
                                        >
                                    </div>
                                    <div>
                                        <span
                                            class="block font-sans text-[9.5px] text-muted-foreground"
                                            >IMT</span
                                        >
                                        <strong
                                            class="text-xs text-muted-foreground"
                                            >{{ row.bmi.toFixed(1) }}</strong
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Skrining Fisik, Panca Indera & KPSP -->
                    <div
                        class="space-y-3 rounded-xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                    >
                        <div class="border-b border-border/50 pb-2.5">
                            <h2
                                class="text-sm font-bold text-foreground sm:text-base"
                            >
                                Skrining Fisik & Perkembangan (SDIDTK)
                            </h2>
                            <p class="mt-0.5 text-[11px] text-muted-foreground">
                                Pemeriksaan fisik panca indera dan deteksi dini
                                tumbuh kembang
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4"
                        >
                            <div
                                class="space-y-1 rounded-lg border border-border/50 bg-background/50 p-3"
                            >
                                <div
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Eye class="h-3.5 w-3.5 text-cyan-600" />
                                    <span
                                        class="text-[11px] font-medium text-foreground"
                                        >Penglihatan</span
                                    >
                                </div>
                                <p
                                    class="text-[11px] leading-snug font-semibold text-foreground"
                                >
                                    {{ latest.vision }}
                                </p>
                            </div>

                            <div
                                class="space-y-1 rounded-lg border border-border/50 bg-background/50 p-3"
                            >
                                <div
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Smile class="h-3.5 w-3.5 text-amber-600" />
                                    <span
                                        class="text-[11px] font-medium text-foreground"
                                        >Gigi & Mulut</span
                                    >
                                </div>
                                <p
                                    class="text-[11px] leading-snug font-semibold text-foreground"
                                >
                                    {{ latest.dental }}
                                </p>
                            </div>

                            <div
                                class="space-y-1 rounded-lg border border-border/50 bg-background/50 p-3"
                            >
                                <div
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Volume2
                                        class="h-3.5 w-3.5 text-blue-600"
                                    />
                                    <span
                                        class="text-[11px] font-medium text-foreground"
                                        >Telinga</span
                                    >
                                </div>
                                <p
                                    class="text-[11px] leading-snug font-semibold text-foreground"
                                >
                                    {{ latest.ears }}
                                </p>
                            </div>

                            <div
                                class="space-y-1 rounded-lg border border-border/50 bg-background/50 p-3"
                            >
                                <div
                                    class="flex items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <Sparkles
                                        class="h-3.5 w-3.5 text-emerald-600"
                                    />
                                    <span
                                        class="text-[11px] font-medium text-foreground"
                                        >KPSP Perkembangan</span
                                    >
                                </div>
                                <p
                                    class="truncate text-[11px] leading-snug font-semibold text-foreground"
                                >
                                    {{ latest.kpsp }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Evaluasi Wali Kelas & Tim SDIDTK (lg:col-span-5) -->
                <div class="space-y-4 lg:col-span-5">
                    <div
                        class="space-y-3.5 rounded-xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                    >
                        <div
                            class="flex items-start gap-2.5 border-b border-border/50 pb-3"
                        >
                            <div
                                class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600"
                            >
                                <UserCheck class="h-4 w-4" />
                            </div>
                            <div class="space-y-0.5">
                                <h2
                                    class="text-sm font-bold text-foreground sm:text-base"
                                >
                                    Evaluasi Tumbuh Kembang (SDIDTK)
                                </h2>
                                <p
                                    class="text-xs font-semibold text-foreground/90"
                                >
                                    {{ latest.recorder_name }}
                                </p>
                                <p class="text-[10px] text-muted-foreground">
                                    {{ latest.recorder_role }}
                                </p>
                            </div>
                        </div>

                        <!-- Badge Sumber Medis Resmi -->
                        <div
                            class="flex items-center gap-2 rounded-lg border border-cyan-500/20 bg-cyan-500/10 p-2.5 text-cyan-800 dark:text-cyan-300"
                        >
                            <Stethoscope
                                class="h-4 w-4 shrink-0 text-cyan-600"
                            />
                            <p class="text-[11px] leading-snug font-medium">
                                Data & rekomendasi berdasarkan skrining berkala
                                <strong>{{ latest.medical_source }}</strong
                                >.
                            </p>
                        </div>

                        <!-- Catatan Evaluasi -->
                        <div
                            class="space-y-1.5 rounded-lg border-l-2 border-primary bg-muted/30 p-3.5 text-xs text-foreground/90"
                        >
                            <p
                                class="text-[10px] font-semibold tracking-wider text-foreground uppercase"
                            >
                                Catatan Pendidik / Wali Kelas:
                            </p>
                            <p class="text-[11px] leading-relaxed">
                                {{ latest.doctor_note }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="space-y-1.5 rounded-xl border border-border/60 bg-muted/20 p-4 text-xs text-muted-foreground"
                    >
                        <h3
                            class="flex items-center gap-1.5 text-[11px] font-semibold text-foreground"
                        >
                            <Info class="h-3.5 w-3.5 text-primary" />
                            <span>Standar Antropometri WHO & Kemenkes RI</span>
                        </h3>
                        <p class="text-[11px] leading-relaxed">
                            Pencatatan antropometri dan skrining SDIDTK
                            (Stimulasi, Deteksi, dan Intervensi Dini Tumbuh
                            Kembang) ini dilaksanakan secara berkala oleh Wali
                            Kelas dan Tim Pendamping PAUD bekerja sama dengan
                            Tenaga Medis Puskesmas setempat untuk memastikan
                            tumbuh kembang optimal siswa.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
