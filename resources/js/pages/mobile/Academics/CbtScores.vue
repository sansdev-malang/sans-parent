<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Award, CheckCircle2, FileSpreadsheet } from '@lucide/vue';

withDefaults(
    defineProps<{
        isPaud?: boolean;
        scores: Array<{
            id: number;
            subject: string;
            assessment_type: string;
            date: string;
            score: number;
            max_score: number;
            class_average: number;
            status: string;
            note: string;
        }>;
        summary: {
            average_score: number;
            highest_score: number;
            total_assessments: number;
            completion_rate: string;
        };
        selectedType: string;
    }>(),
    {
        isPaud: false,
        scores: () => [],
        selectedType: 'all',
    },
);

const onTypeChange = (type: string) => {
    router.get('/academics/cbt', { type: type === 'all' ? undefined : type }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Evaluasi & Nilai CBT" />

    <div class="p-4 space-y-3.5">
        <div v-if="isPaud" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center space-y-3">
            <FileSpreadsheet class="w-8 h-8 text-[#009846] mx-auto" />
            <h2 class="text-sm font-extrabold">Asesmen CBT Hanya untuk SD &amp; SMP</h2>
            <div class="flex gap-2 justify-center">
                <Link href="/academics/journal" class="px-4 py-2 rounded-2xl bg-[#009846] text-white text-xs font-bold">Jurnal Belajar</Link>
                <Link href="/growth/ddtk" class="px-4 py-2 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold">DDTK</Link>
            </div>
        </div>

        <template v-else>
            <!-- Hero Summary -->
            <section class="rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg">
                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Rata-Rata Nilai CBT</div>
                <div class="flex items-end justify-between mt-1.5">
                    <div class="text-3xl font-extrabold font-mono">{{ summary.average_score }}</div>
                    <span class="px-2.5 py-1 rounded-full bg-white/15 text-[11px] font-bold flex items-center gap-1">
                        <CheckCircle2 class="w-3.5 h-3.5 text-[#9fe870]" />{{ summary.completion_rate }} Tuntas
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-2 mt-3.5 pt-3 border-t border-white/15 text-xs">
                    <div>Tertinggi: <strong class="font-mono">{{ summary.highest_score }}</strong></div>
                    <div class="text-right">Total Tes: <strong class="font-mono">{{ summary.total_assessments }}</strong></div>
                </div>
            </section>

            <!-- Filter Pills -->
            <div class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
                <button
                    v-for="t in [
                        { key: 'all', label: 'Semua' },
                        { key: 'tengah', label: 'STS' },
                        { key: 'formatif', label: 'Formatif' },
                    ]"
                    :key="t.key"
                    type="button"
                    @click="onTypeChange(t.key)"
                    class="py-1.5 rounded-xl text-xs font-bold cursor-pointer"
                    :class="selectedType === t.key ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300'"
                >
                    {{ t.label }}
                </button>
            </div>

            <!-- Scores List -->
            <section class="space-y-2.5">
                <div
                    v-for="item in scores"
                    :key="item.id"
                    class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[10.5px] text-slate-400">{{ item.assessment_type }} &bull; {{ item.date }}</div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ item.subject }}</h3>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-xl font-black font-mono text-[#009846] dark:text-emerald-400">{{ item.score }}</span>
                            <span class="text-xs text-slate-400">/{{ item.max_score }}</span>
                        </div>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full bg-[#009846]" :style="{ width: `${Math.min(100, item.score)}%` }"></div>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500 dark:text-zinc-400">
                        <span>Rata-rata kelas: <strong>{{ item.class_average }}</strong></span>
                        <span class="font-bold text-[#009846] dark:text-emerald-400">{{ item.status }}</span>
                    </div>
                </div>
                <div v-if="scores.length === 0" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-2">
                    <Award class="w-8 h-8 text-slate-300 dark:text-zinc-600 mx-auto" />
                    <p class="text-xs text-slate-500">Belum ada hasil evaluasi CBT.</p>
                </div>
            </section>
        </template>
    </div>
</template>
