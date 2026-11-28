<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Check,
    MessageCircle,
    Sparkles,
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
                title: 'Jurnal Belajar',
                href: '/academics/journal',
            },
        ],
    },
});

type JournalEntry = {
    id: number;
    date: string;
    date_short: string;
    theme: string;
    teacher: string;
    teacher_role: string;
    activities: string[];
    habituation: string[];
    note: string;
};

type JournalSummary = {
    total_entries_month: number;
    prayer_habituation: string;
    tahfidz_progress: string;
};

type Props = {
    journals: JournalEntry[];
    summary: JournalSummary;
};

defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);
</script>

<template>
    <Head title="Jurnal Belajar Kelas - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-5 lg:p-6 max-w-5xl mx-auto w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Aktivitas & Pembelajaran Harian
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Jurnal Kelas & KBM
                </h1>
                <p class="text-xs text-muted-foreground">
                    Memantau kegiatan belajar ananda
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>

            <a
                :href="`https://wa.me/6281234567890?text=Assalamu%27alaikum%20Ustadz/Ustadzah%20Wali%20Kelas,%20saya%20wali%20murid%20dari%20${encodeURIComponent(activeStudent?.name || '')}%20ingin%20berdiskusi%20terkait%20materi%20belajar%20ananda.`"
                target="_blank"
                rel="noopener noreferrer"
            >
                <Button variant="outline" size="sm" class="rounded-xl h-8.5 text-[11px] font-semibold gap-1.5 border-border/80">
                    <MessageCircle class="h-3.5 w-3.5 text-emerald-500" />
                    <span>Konsultasi dengan Guru Kelas</span>
                </Button>
            </a>
        </div>

        <!-- 3 Quick Metric Cards (Kompak) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <!-- 1. Jurnal Terbit -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Jurnal Bulan Ini</span>
                    <BookOpen class="h-3.5 w-3.5 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.total_entries_month }} Entri</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Terverifikasi guru pengampu</p>
                </div>
            </div>

            <!-- 2. Pembiasaan Ibadah -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Pembiasaan Sholat & Adab</span>
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">{{ summary.prayer_habituation }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Sholat Dhuha & Dzuhur</p>
                </div>
            </div>

            <!-- 3. Target Tahfidz & Quran -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Target Hafalan / Tahfidz</span>
                    <Sparkles class="h-3.5 w-3.5 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-sm sm:text-base font-bold tracking-tight text-foreground block truncate">{{ summary.tahfidz_progress }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Murojaah rutin pagi</p>
                </div>
            </div>
        </div>

        <!-- Feed Riwayat Jurnal Harian (Kompak) -->
        <div class="space-y-4">
            <div
                v-for="entry in journals"
                :key="entry.id"
                class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 space-y-4 shadow-xs"
            >
                <!-- Top Entry Info -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-border/50 gap-1.5">
                    <div class="space-y-0.5">
                        <span class="text-[11px] font-semibold text-muted-foreground">{{ entry.date }}</span>
                        <h2 class="text-sm sm:text-base font-bold text-foreground leading-snug">{{ entry.theme }}</h2>
                    </div>

                    <div class="text-left sm:text-right text-xs text-muted-foreground shrink-0">
                        <span class="font-medium text-foreground block text-xs">{{ entry.teacher }}</span>
                        <span class="text-[10px]">{{ entry.teacher_role }}</span>
                    </div>
                </div>

                <!-- Aktivitas di Kelas -->
                <div class="space-y-2">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-muted-foreground">Aktivitas Pembelajaran</p>
                    <ul class="space-y-1.5">
                        <li
                            v-for="(act, idx) in entry.activities"
                            :key="idx"
                            class="flex items-start gap-2 text-xs text-foreground/90"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-foreground/50 shrink-0 mt-1.5"></span>
                            <span class="leading-relaxed">{{ act }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Pembiasaan Ibadah Terlaksana -->
                <div class="pt-1">
                    <p class="text-[10px] font-medium uppercase tracking-wider text-muted-foreground mb-1.5">Pembiasaan Ibadah Hari Ini</p>
                    <div class="flex flex-wrap gap-1.5 text-xs">
                        <div
                            v-for="item in entry.habituation"
                            :key="item"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-muted/50 border border-border/60 text-foreground text-[11px]"
                        >
                            <Check class="h-3 w-3 text-emerald-500" />
                            <span>{{ item }}</span>
                        </div>
                    </div>
                </div>

                <!-- Catatan Khusus Guru Pengampu -->
                <div v-if="entry.note" class="p-3 rounded-lg bg-muted/30 border-l-2 border-foreground/40 text-xs text-foreground/90 space-y-0.5">
                    <p class="font-semibold text-foreground text-[10px] uppercase tracking-wider">Catatan Ustadz / Ustadzah:</p>
                    <p class="leading-relaxed text-[11px]">{{ entry.note }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
