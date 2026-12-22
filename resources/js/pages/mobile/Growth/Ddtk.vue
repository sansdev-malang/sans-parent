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

    <div class="space-y-3.5 p-4">
        <div
            v-if="!isPaud"
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-6 text-center dark:border-zinc-800 dark:bg-zinc-900"
        >
            <HeartPulse class="mx-auto h-8 w-8 text-rose-500" />
            <h2 class="text-sm font-extrabold">
                Layanan DDTK Khusus Jenjang PAUD
            </h2>
            <div class="flex justify-center gap-2">
                <Link
                    href="/academics/cbt"
                    class="rounded-2xl bg-[#009846] px-4 py-2 text-xs font-bold text-white"
                    >Nilai CBT</Link
                >
                <Link
                    href="/reports"
                    class="rounded-2xl bg-slate-100 px-4 py-2 text-xs font-bold dark:bg-zinc-800"
                    >Rapor</Link
                >
            </div>
        </div>

        <div
            v-else-if="!hasData || !latest"
            class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-6 text-center dark:border-zinc-800 dark:bg-zinc-900"
        >
            <HeartPulse
                class="mx-auto h-8 w-8 text-slate-300 dark:text-zinc-600"
            />
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">
                Belum Ada Data Pengukuran DDTK
            </h2>
            <p class="text-xs text-slate-500 dark:text-zinc-400">
                Catatan tinggi, berat badan, dan skrining SDIDTK akan tampil
                otomatis setelah diinput oleh tim PAUD.
            </p>
        </div>

        <template v-else>
            <!-- Hero Antropometri -->
            <section
                class="space-y-3 rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
            >
                <div
                    class="flex items-center justify-between text-[10.5px] text-emerald-100"
                >
                    <span class="font-bold tracking-wider uppercase"
                        >Pemeriksaan Terakhir</span
                    >
                    <span>{{ latest.check_date }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-2xl bg-white/15 p-2.5">
                        <div class="text-[10px] text-emerald-100">Tinggi</div>
                        <div class="font-mono text-lg font-extrabold">
                            {{ latest.height }} cm
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white/15 p-2.5">
                        <div class="text-[10px] text-emerald-100">Berat</div>
                        <div class="font-mono text-lg font-extrabold">
                            {{ latest.weight }} kg
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white/15 p-2.5">
                        <div class="text-[10px] text-emerald-100">IMT</div>
                        <div class="font-mono text-lg font-extrabold">
                            {{ latest.bmi }}
                        </div>
                    </div>
                </div>
                <div
                    class="flex justify-between border-t border-white/15 pt-2 text-xs"
                >
                    <span
                        >Status Gizi:
                        <strong>{{ latest.nutritional_status }}</strong></span
                    >
                    <span>{{ latest.kpsp }}</span>
                </div>
            </section>

            <!-- Skrining Fisik -->
            <section
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-4 text-xs shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Pemeriksaan Fisik
                </h2>
                <div
                    class="flex justify-between border-b border-slate-100 py-1 dark:border-zinc-800"
                >
                    <span class="text-slate-500">Penglihatan</span
                    ><strong>{{ latest.vision }}</strong>
                </div>
                <div
                    class="flex justify-between border-b border-slate-100 py-1 dark:border-zinc-800"
                >
                    <span class="text-slate-500">Gigi &amp; Mulut</span
                    ><strong>{{ latest.dental }}</strong>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-slate-500">Pendengaran</span
                    ><strong>{{ latest.ears }}</strong>
                </div>
                <div
                    v-if="latest.doctor_note"
                    class="mt-1 rounded-2xl bg-slate-50 p-3 text-[11px] text-slate-600 dark:bg-zinc-950 dark:text-zinc-300"
                >
                    <strong>Catatan:</strong> {{ latest.doctor_note }}
                </div>
            </section>

            <!-- Riwayat Berkala -->
            <section
                class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Riwayat Pengukuran
                </h2>
                <div
                    v-for="h in history"
                    :key="h.period"
                    class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div>
                        <div
                            class="font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ h.period }}
                        </div>
                        <div class="font-mono text-[11px] text-slate-500">
                            {{ h.height }} cm &bull; {{ h.weight }} kg
                        </div>
                    </div>
                    <span
                        class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-extrabold text-[#007a38] dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        {{ h.status }}
                    </span>
                </div>
            </section>
        </template>
    </div>
</template>
