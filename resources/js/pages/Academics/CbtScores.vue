<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    Award,
    Calendar,
    CheckCircle2,
    FileSpreadsheet,
    GraduationCap,
    TrendingUp,
    Users,
} from '@lucide/vue';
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
    class_average: number;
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
    scores: CbtItem[];
    summary: CbtSummary;
    selectedType: string;
};

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

const onTypeChange = (type: string) => {
    router.get(
        '/academics/cbt',
        { type: type === 'all' ? undefined : type },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Evaluasi & Nilai CBT - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-5 lg:p-6 max-w-6xl mx-auto w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Hasil Belajar & Evaluasi Digital
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Nilai & Asesmen CBT
                </h1>
                <p class="text-xs text-muted-foreground">
                    Transparansi asesmen ananda
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>

            <!-- Filter Jenis Asesmen Tabs -->
            <div class="inline-flex p-1 rounded-lg bg-muted/60 border border-border/60 self-start sm:self-auto">
                <button
                    @click="onTypeChange('all')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedType === 'all' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    Semua
                </button>
                <button
                    @click="onTypeChange('tengah')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedType === 'tengah' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    STS (Tengah)
                </button>
                <button
                    @click="onTypeChange('formatif')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedType === 'formatif' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    Formatif
                </button>
            </div>
        </div>

        <!-- 4 Quick Metric Cards (Kompak) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- 1. Rata-rata Nilai -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Rata-rata Nilai</span>
                    <TrendingUp class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.average_score }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Dari {{ summary.total_assessments }} mapel</p>
                </div>
            </div>

            <!-- 2. Nilai Tertinggi -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Nilai Tertinggi</span>
                    <Award class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.highest_score }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Skala 100</p>
                </div>
            </div>

            <!-- 3. Tingkat Ketuntasan -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Ketuntasan</span>
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">{{ summary.completion_rate }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Standar kurikulum</p>
                </div>
            </div>

            <!-- 4. Sistem Ujian -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Sistem Asesmen</span>
                    <FileSpreadsheet class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-sm sm:text-base font-bold tracking-tight text-foreground block">SANS CBT</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Kurikulum Merdeka</p>
                </div>
            </div>
        </div>

        <!-- Daftar Nilai Mata Pelajaran (Kompak) -->
        <div class="space-y-3">
            <div
                v-for="item in scores"
                :key="item.id"
                class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                            <span>{{ item.assessment_type }}</span>
                            <span>&bull;</span>
                            <span>{{ item.date }}</span>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-foreground">{{ item.subject }}</h2>
                    </div>

                    <!-- Skor Nilai & Status -->
                    <div class="flex items-center gap-3 sm:text-right">
                        <div>
                            <div class="text-lg sm:text-xl font-bold font-mono text-foreground leading-none">
                                {{ item.score }}<span class="text-[11px] text-muted-foreground font-normal"> / {{ item.max_score }}</span>
                            </div>
                            <span class="text-[10px] text-muted-foreground block mt-0.5">
                                Rata-rata kelas: {{ item.class_average }}
                            </span>
                        </div>
                        <div class="border-l border-border/50 pl-3">
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 block">
                                {{ item.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Visual Comparison Bar -->
                <div class="space-y-1 pt-0.5">
                    <div class="h-1.5 w-full bg-muted/60 rounded-full overflow-hidden flex">
                        <div
                            class="bg-foreground h-full rounded-full transition-all duration-500"
                            :style="{ width: `${item.score}%` }"
                        ></div>
                    </div>
                </div>

                <!-- Catatan Evaluasi Guru -->
                <div v-if="item.note" class="p-2.5 rounded-lg bg-muted/30 border border-border/40 text-[11px] text-foreground/80 leading-relaxed">
                    <strong>Catatan Guru:</strong> {{ item.note }}
                </div>
            </div>
        </div>
    </div>
</template>
