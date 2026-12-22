<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Award,
    BookOpen,
    Calendar,
    CheckCircle2,
    FileSpreadsheet,
    GraduationCap,
    HeartPulse,
    TrendingUp,
    Users,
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
                title: 'Nilai CBT & Asesmen',
                href: '/academics/cbt',
            },
        ],
    },
});

type CbtItem = {
    id: number;
    subject: string;
    assessment_type: string;
    date: string;
    score: number;
    max_score: number;
    class_average: number | null;
    status: string;
    note: string;
};

type CbtSummary = {
    average_score: number;
    highest_score: number;
    total_assessments: number;
    completion_rate: string;
};

type Props = {
    isPaud?: boolean;
    scores: CbtItem[];
    summary: CbtSummary;
    selectedType: string;
};

const props = withDefaults(defineProps<Props>(), {
    isPaud: false,
    scores: () => [],
    selectedType: 'all',
});

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);

const onTypeChange = (type: string) => {
    router.get(
        '/academics/cbt',
        { type: type === 'all' ? undefined : type },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Evaluasi & Nilai CBT" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div
            class="flex flex-col justify-between gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-end"
        >
            <div class="space-y-0.5">
                <p
                    class="text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Hasil Belajar & Evaluasi Digital
                </p>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Nilai & Asesmen CBT
                </h1>
                <p class="text-xs text-muted-foreground">
                    <strong class="font-semibold text-foreground">{{
                        activeStudent?.name
                    }}</strong>
                    &bull; {{ activeStudent?.classroom }} &bull; Transparansi
                    asesmen belajar
                </p>
            </div>

            <!-- Filter Jenis Asesmen Tabs (Hanya untuk SD & SMP) -->
            <div
                v-if="!isPaud"
                class="inline-flex self-start rounded-lg border border-border/60 bg-muted/60 p-1 sm:self-auto"
            >
                <button
                    @click="onTypeChange('all')"
                    class="cursor-pointer rounded-md px-2.5 py-1 text-[11px] font-medium transition-all"
                    :class="[
                        selectedType === 'all'
                            ? 'bg-background font-semibold text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground',
                    ]"
                >
                    Semua
                </button>
                <button
                    @click="onTypeChange('tengah')"
                    class="cursor-pointer rounded-md px-2.5 py-1 text-[11px] font-medium transition-all"
                    :class="[
                        selectedType === 'tengah'
                            ? 'bg-background font-semibold text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground',
                    ]"
                >
                    STS (Tengah)
                </button>
                <button
                    @click="onTypeChange('formatif')"
                    class="cursor-pointer rounded-md px-2.5 py-1 text-[11px] font-medium transition-all"
                    :class="[
                        selectedType === 'formatif'
                            ? 'bg-background font-semibold text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground',
                    ]"
                >
                    Formatif
                </button>
            </div>
        </div>

        <!-- State Khusus PAUD (Tidak ada ujian CBT) -->
        <div v-if="isPaud" class="py-8">
            <div
                class="mx-auto max-w-2xl space-y-4 rounded-2xl border border-border/70 bg-card p-6 text-center shadow-xs sm:p-8"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                >
                    <FileSpreadsheet class="h-6 w-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">
                        Asesmen CBT Hanya Berlaku untuk Jenjang SD dan SMP
                    </h3>
                    <p
                        class="mx-auto max-w-lg text-xs leading-relaxed text-muted-foreground"
                    >
                        Sistem Ujian Online (CBT) saat ini hanya diperuntukkan
                        bagi jenjang SD dan SMP. Untuk jenjang PAUD, pemantauan
                        belajar dan perkembangan dapat dipantau melalui fitur
                        <strong>Tumbuh Kembang</strong> dan
                        <strong>Jurnal Belajar Kelas</strong>.
                    </p>
                </div>
                <div
                    class="flex flex-wrap items-center justify-center gap-2.5 pt-2"
                >
                    <Link href="/growth/ddtk">
                        <Button
                            size="sm"
                            class="h-9 cursor-pointer gap-1.5 rounded-xl text-xs font-semibold"
                        >
                            <HeartPulse class="h-4 w-4" />
                            <span>Lihat Tumbuh Kembang (DDTK)</span>
                        </Button>
                    </Link>
                    <Link href="/academics/journal">
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-9 cursor-pointer gap-1.5 rounded-xl text-xs font-semibold"
                        >
                            <BookOpen class="h-4 w-4" />
                            <span>Lihat Jurnal Belajar</span>
                        </Button>
                    </Link>
                </div>
            </div>
        </div>

        <div v-else class="space-y-5">
            <!-- 4 Quick Metric Cards (Kompak) -->
            <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
                <!-- 1. Rata-rata Nilai -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Rata-rata Nilai</span>
                        <TrendingUp class="h-3 w-3 text-muted-foreground" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ summary.average_score }}</span
                        >
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Dari {{ summary.total_assessments }} mapel
                        </p>
                    </div>
                </div>

                <!-- 2. Nilai Tertinggi -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Nilai Tertinggi</span>
                        <Award class="h-3 w-3 text-emerald-500" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ summary.highest_score }}</span
                        >
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Skor maksimal
                        </p>
                    </div>
                </div>

                <!-- 3. Ketuntasan Belajar -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Ketuntasan Belajar</span>
                        <CheckCircle2 class="h-3 w-3 text-emerald-500" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ summary.completion_rate }}</span
                        >
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Memenuhi KKTP
                        </p>
                    </div>
                </div>

                <!-- 4. Jumlah Asesmen -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Total Evaluasi</span>
                        <Calendar class="h-3 w-3 text-muted-foreground" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ summary.total_assessments }} Tes</span
                        >
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Semester berjalan
                        </p>
                    </div>
                </div>
            </div>

            <!-- Empty State jika belum ada asesmen -->
            <div
                v-if="scores.length === 0"
                class="space-y-3 rounded-2xl border border-border/70 bg-card p-10 text-center"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                >
                    <FileSpreadsheet class="h-6 w-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-foreground">
                        Belum Ada Hasil Evaluasi CBT
                    </h3>
                    <p class="mx-auto max-w-md text-xs text-muted-foreground">
                        Nilai asesmen CBT akan otomatis tampil di sini setelah
                        pelaksanaan ujian tengah/akhir semester berlangsung dan
                        dirilis oleh sekolah.
                    </p>
                </div>
            </div>

            <!-- List Kartu Nilai Per Mata Pelajaran (Kompak & Modern) -->
            <div v-else class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                <div
                    v-for="item in scores"
                    :key="item.id"
                    class="space-y-3 rounded-xl border border-border/70 bg-card p-4 shadow-xs transition-colors hover:border-foreground/30"
                >
                    <!-- Header Kartu -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-0.5">
                            <div
                                class="flex items-center gap-1.5 text-[11px] text-muted-foreground"
                            >
                                <span>{{ item.assessment_type }}</span>
                                <span>&bull;</span>
                                <span>{{ item.date }}</span>
                            </div>
                            <h2
                                class="text-sm leading-snug font-bold text-foreground"
                            >
                                {{ item.subject }}
                            </h2>
                        </div>

                        <!-- Badge Nilai Besar -->
                        <div class="shrink-0 text-right">
                            <span
                                class="font-mono text-xl font-bold text-foreground"
                                >{{ item.score }}</span
                            >
                            <span
                                class="text-xs font-normal text-muted-foreground"
                                >/{{ item.max_score }}</span
                            >
                        </div>
                    </div>

                    <!-- Meta & Status -->
                    <div
                        class="flex items-center justify-between border-t border-border/40 pt-1 text-[11px]"
                    >
                        <div
                            class="flex items-center gap-1.5 text-muted-foreground"
                        >
                            <Users class="h-3 w-3" />
                            <span>
                                Rata-rata kelas: {{ item.class_average ?? '-' }}
                            </span>
                        </div>
                        <div class="border-l border-border/50 pl-3">
                            <span
                                class="block text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                            >
                                {{ item.status }}
                            </span>
                        </div>
                    </div>

                    <!-- Visual Comparison Bar -->
                    <div class="space-y-1 pt-0.5">
                        <div
                            class="flex h-1.5 w-full overflow-hidden rounded-full bg-muted/60"
                        >
                            <div
                                class="h-full rounded-full bg-foreground transition-all duration-500"
                                :style="{ width: `${item.score}%` }"
                            ></div>
                        </div>
                    </div>

                    <!-- Catatan Evaluasi Guru -->
                    <div
                        v-if="item.note"
                        class="rounded-lg border border-border/40 bg-muted/30 p-2.5 text-[11px] leading-relaxed text-foreground/80"
                    >
                        <strong>Catatan Guru:</strong> {{ item.note }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
