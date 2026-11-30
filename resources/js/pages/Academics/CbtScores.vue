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

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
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

            <!-- Filter Jenis Asesmen Tabs (Hanya untuk SD & SMP) -->
            <div v-if="!isPaud" class="inline-flex p-1 rounded-lg bg-muted/60 border border-border/60 self-start sm:self-auto">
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

        <!-- State Khusus PAUD (Tidak ada ujian CBT) -->
        <div v-if="isPaud" class="py-8">
            <div class="max-w-2xl mx-auto rounded-2xl border border-border/70 bg-card p-6 sm:p-8 text-center space-y-4 shadow-xs">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                    <FileSpreadsheet class="w-6 h-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">Asesmen CBT Hanya Berlaku untuk Jenjang SD dan SMP</h3>
                    <p class="text-xs text-muted-foreground leading-relaxed max-w-lg mx-auto">
                        Sistem Ujian Online (CBT) saat ini hanya diperuntukkan bagi jenjang SD dan SMP. Untuk ananda pada jenjang PAUD / TK, pemantauan belajar dan perkembangan dapat dipantau melalui fitur <strong>Tumbuh Kembang (DDTK)</strong> dan <strong>Jurnal Belajar Kelas</strong>.
                    </p>
                </div>
                <div class="pt-2 flex flex-wrap justify-center items-center gap-2.5">
                    <Link href="/growth/ddtk">
                        <Button size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
                            <HeartPulse class="h-4 w-4" />
                            <span>Lihat Tumbuh Kembang (DDTK)</span>
                        </Button>
                    </Link>
                    <Link href="/academics/journal">
                        <Button variant="outline" size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
                            <BookOpen class="h-4 w-4" />
                            <span>Lihat Jurnal Belajar</span>
                        </Button>
                    </Link>
                </div>
            </div>
        </div>

        <div v-else class="space-y-5">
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
                        <Award class="h-3 w-3 text-emerald-500" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.highest_score }}</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Skor maksimal</p>
                    </div>
                </div>

                <!-- 3. Ketuntasan Belajar -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Ketuntasan Belajar</span>
                        <CheckCircle2 class="h-3 w-3 text-emerald-500" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.completion_rate }}</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Memenuhi KKTP</p>
                    </div>
                </div>

                <!-- 4. Jumlah Asesmen -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Total Evaluasi</span>
                        <Calendar class="h-3 w-3 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.total_assessments }} Tes</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Semester berjalan</p>
                    </div>
                </div>
            </div>

            <!-- Empty State jika belum ada asesmen -->
            <div v-if="scores.length === 0" class="p-10 text-center rounded-2xl border border-border/70 bg-card space-y-3">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                    <FileSpreadsheet class="w-6 h-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-foreground">Belum Ada Hasil Evaluasi CBT</h3>
                    <p class="text-xs text-muted-foreground max-w-md mx-auto">
                        Nilai asesmen CBT akan otomatis tampil di sini setelah pelaksanaan ujian tengah/akhir semester berlangsung dan dirilis oleh sekolah.
                    </p>
                </div>
            </div>

            <!-- List Kartu Nilai Per Mata Pelajaran (Kompak & Modern) -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <div
                    v-for="item in scores"
                    :key="item.id"
                    class="rounded-xl border border-border/70 bg-card p-4 space-y-3 shadow-xs hover:border-foreground/30 transition-colors"
                >
                    <!-- Header Kartu -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                                <span>{{ item.assessment_type }}</span>
                                <span>&bull;</span>
                                <span>{{ item.date }}</span>
                            </div>
                            <h2 class="text-sm font-bold text-foreground leading-snug">
                                {{ item.subject }}
                            </h2>
                        </div>

                        <!-- Badge Nilai Besar -->
                        <div class="text-right shrink-0">
                            <span class="text-xl font-bold font-mono text-foreground">{{ item.score }}</span>
                            <span class="text-xs text-muted-foreground font-normal">/{{ item.max_score }}</span>
                        </div>
                    </div>

                    <!-- Meta & Status -->
                    <div class="flex items-center justify-between text-[11px] pt-1 border-t border-border/40">
                        <div class="flex items-center gap-1.5 text-muted-foreground">
                            <Users class="h-3 w-3" />
                            <span>
                                Rata-rata kelas: {{ item.class_average }}
                            </span>
                        </div>
                        <div class="border-l border-border/50 pl-3">
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 block">
                                {{ item.status }}
                            </span>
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
    </div>
</template>
