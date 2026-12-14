<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { HeartPulse } from '@lucide/vue';

withDefaults(
    defineProps<{
        isPaud?: boolean;
        hasData?: boolean;
        latest?: {
            check_date: string;
            height: number;
            weight: number;
            head_circumference?: number | null;
            bmi: number;
            nutritional_status: string;
            stunting_status: string;
            vision: string;
            dental: string;
            ears: string;
            kpsp: string;
            doctor_note: string;
        } | null;
        history: Array<{
            period: string;
            height: number;
            weight: number;
            bmi: number;
            status: string;
        }>;
    }>(),
    {
        isPaud: true,
        hasData: false,
        latest: null,
        history: () => [],
    },
);
</script>

<template>
    <Head title="Tumbuh Kembang (DDTK)" />

    <div class="p-4 space-y-3.5">
        <div v-if="!isPaud" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center space-y-3">
            <HeartPulse class="w-8 h-8 text-rose-500 mx-auto" />
            <h2 class="text-sm font-extrabold">Layanan DDTK Khusus Jenjang PAUD</h2>
            <div class="flex gap-2 justify-center">
                <Link href="/academics/cbt" class="px-4 py-2 rounded-2xl bg-[#009846] text-white text-xs font-bold">Nilai CBT</Link>
                <Link href="/reports" class="px-4 py-2 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold">Rapor</Link>
            </div>
        </div>

        <div v-else-if="!hasData || !latest" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center space-y-2">
            <HeartPulse class="w-8 h-8 text-slate-300 dark:text-zinc-600 mx-auto" />
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Belum Ada Data Pengukuran DDTK</h2>
            <p class="text-xs text-slate-500 dark:text-zinc-400">Catatan tinggi, berat badan, dan skrining SDIDTK akan tampil otomatis setelah diinput oleh tim PAUD.</p>
        </div>

        <template v-else>
            <!-- Hero Antropometri -->
            <section class="rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg space-y-3">
                <div class="flex justify-between items-center text-[10.5px] text-emerald-100">
                    <span class="font-bold uppercase tracking-wider">Pemeriksaan Terakhir</span>
                    <span>{{ latest.check_date }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="p-2.5 rounded-2xl bg-white/15">
                        <div class="text-[10px] text-emerald-100">Tinggi</div>
                        <div class="text-lg font-extrabold font-mono">{{ latest.height }} cm</div>
                    </div>
                    <div class="p-2.5 rounded-2xl bg-white/15">
                        <div class="text-[10px] text-emerald-100">Berat</div>
                        <div class="text-lg font-extrabold font-mono">{{ latest.weight }} kg</div>
                    </div>
                    <div class="p-2.5 rounded-2xl bg-white/15">
                        <div class="text-[10px] text-emerald-100">IMT</div>
                        <div class="text-lg font-extrabold font-mono">{{ latest.bmi }}</div>
                    </div>
                </div>
                <div class="flex justify-between text-xs pt-2 border-t border-white/15">
                    <span>Status Gizi: <strong>{{ latest.nutritional_status }}</strong></span>
                    <span>{{ latest.kpsp }}</span>
                </div>
            </section>

            <!-- Skrining Fisik -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2 text-xs">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pemeriksaan Fisik</h2>
                <div class="flex justify-between py-1 border-b border-slate-100 dark:border-zinc-800"><span class="text-slate-500">Penglihatan</span><strong>{{ latest.vision }}</strong></div>
                <div class="flex justify-between py-1 border-b border-slate-100 dark:border-zinc-800"><span class="text-slate-500">Gigi &amp; Mulut</span><strong>{{ latest.dental }}</strong></div>
                <div class="flex justify-between py-1"><span class="text-slate-500">Pendengaran</span><strong>{{ latest.ears }}</strong></div>
                <div v-if="latest.doctor_note" class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 text-[11px] text-slate-600 dark:text-zinc-300 mt-1">
                    <strong>Catatan:</strong> {{ latest.doctor_note }}
                </div>
            </section>

            <!-- Riwayat Berkala -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Riwayat Pengukuran</h2>
                <div v-for="h in history" :key="h.period" class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between text-xs">
                    <div>
                        <div class="font-extrabold text-slate-900 dark:text-white">{{ h.period }}</div>
                        <div class="text-[11px] font-mono text-slate-500">{{ h.height }} cm &bull; {{ h.weight }} kg</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-[#007a38] dark:text-emerald-300 text-[10px] font-extrabold">
                        {{ h.status }}
                    </span>
                </div>
            </section>
        </template>
    </div>
</template>
