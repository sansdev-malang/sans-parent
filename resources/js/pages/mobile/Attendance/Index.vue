<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { CalendarDays, MessageCircle, Paperclip } from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';
import type { Auth, Student } from '@/types';

const props = withDefaults(
    defineProps<{
        summary: {
            total_effective_days: number;
            present: number;
            sick: number;
            permitted: number;
            alpha: number;
            percentage: number;
        };
        records?: Array<{
            date: string;
            date_formatted: string;
            day_name: string;
            status: 'hadir' | 'sakit' | 'izin' | 'alpha';
            status_label: string;
            recorded_by: string;
            note: string;
            attachment_url?: string | null;
        }>;
        logs?: Array<any>;
        monthlyRecap: Array<{
            ym: string;
            month_name: string;
            total_days: number;
            present: number;
            sick: number;
            permitted: number;
            alpha: number;
            percentage: number;
        }>;
        selectedAcademicYearId: number | string;
        academicYears: Array<{ id: number; name: string; is_active: boolean }>;
        selectedMonth: string;
        availableMonths: Array<{ value: string | number; label: string }>;
        initialTab?: string;
    }>(),
    {
        records: () => [],
        logs: () => [],
        monthlyRecap: () => [],
        initialTab: 'daily',
    },
);

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);
const activeTab = ref<'daily' | 'recap'>(
    props.initialTab === 'recap' ? 'recap' : 'daily',
);
const attendanceList = computed(() =>
    props.records && props.records.length > 0 ? props.records : props.logs,
);

const unitAttendanceWaUrl = computed(() => {
    const unit = (activeStudent.value?.unit || '').toLowerCase();
    const contacts: HelpdeskContactItem[] =
        (page.props as any).helpdeskContacts || [];
    const matched =
        contacts.find((c) => c.is_active && c.unit === unit) ||
        contacts.find((c) => c.is_active && c.unit === 'all');
    const phone =
        matched?.whatsapp ||
        (page.props as any).systemSettings?.helpdesk_whatsapp;
    return buildWhatsappUrl(
        phone,
        `Assalamu'alaikum Wali Kelas / Admin Sekolah, saya wali murid dari ${activeStudent.value?.name || ''} ingin konfirmasi presensi ananda.`,
    );
});

const onAcademicYearChange = (val: string | number) => {
    router.get(
        '/attendance',
        {
            academic_year_id: val,
            month: 'all',
            tab: activeTab.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const onMonthChange = (val: string | number) => {
    router.get(
        '/attendance',
        {
            academic_year_id: props.selectedAcademicYearId,
            month: val,
            tab: activeTab.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const viewDailyMonth = (ym: string) => {
    activeTab.value = 'daily';
    router.get(
        '/attendance',
        {
            academic_year_id: props.selectedAcademicYearId,
            month: ym,
            tab: 'daily',
        },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Presensi Kehadiran" />

    <div class="space-y-3.5 p-4">
        <!-- Hero Presensi Ala sans-hrd -->
        <section
            class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
        >
            <div class="flex items-center justify-between gap-2">
                <span
                    class="text-[10px] font-bold tracking-wider text-emerald-100 uppercase"
                    >Tingkat Kehadiran</span
                >
                <a
                    v-if="unitAttendanceWaUrl"
                    :href="unitAttendanceWaUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold text-white"
                >
                    <MessageCircle class="h-3 w-3" />
                    <span>Konfirmasi</span>
                </a>
            </div>
            <div class="mt-2 flex items-end justify-between">
                <div>
                    <div class="font-mono text-3xl leading-none font-extrabold">
                        {{ summary.percentage }}%
                    </div>
                    <div class="mt-1 text-xs text-emerald-100">
                        {{ summary.present }} dari
                        {{ summary.total_effective_days }} hari efektif
                    </div>
                </div>
            </div>
            <div
                class="mt-3 h-2 w-full overflow-hidden rounded-full bg-white/20"
            >
                <div
                    class="h-full rounded-full bg-[#9fe870]"
                    :style="{ width: `${Math.min(100, summary.percentage)}%` }"
                ></div>
            </div>
            <div
                class="mt-3.5 grid grid-cols-4 gap-2 border-t border-white/15 pt-3 text-center"
            >
                <div>
                    <span class="block text-[10px] text-emerald-100">Hadir</span
                    ><span class="font-mono text-sm font-extrabold">{{
                        summary.present
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Izin</span
                    ><span class="font-mono text-sm font-extrabold">{{
                        summary.permitted
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Sakit</span
                    ><span class="font-mono text-sm font-extrabold">{{
                        summary.sick
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Alpa</span
                    ><span class="font-mono text-sm font-extrabold">{{
                        summary.alpha
                    }}</span>
                </div>
            </div>
        </section>

        <!-- Filter & Tabs -->
        <section
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="grid grid-cols-2 gap-2">
                <ModernSelect
                    :model-value="selectedAcademicYearId"
                    :options="
                        academicYears.map((ay) => ({
                            value: ay.id,
                            label: ay.name,
                        }))
                    "
                    trigger-class="text-[11px]"
                    @update:model-value="onAcademicYearChange"
                />
                <ModernSelect
                    :model-value="selectedMonth"
                    :options="availableMonths"
                    trigger-class="text-[11px]"
                    @update:model-value="onMonthChange"
                />
            </div>
            <div
                class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 dark:bg-zinc-950"
            >
                <button
                    type="button"
                    @click="activeTab = 'daily'"
                    class="cursor-pointer rounded-xl py-1.5 text-xs font-bold transition"
                    :class="
                        activeTab === 'daily'
                            ? 'bg-[#009846] text-white'
                            : 'text-slate-600 dark:text-zinc-300'
                    "
                >
                    Riwayat Harian
                </button>
                <button
                    type="button"
                    @click="activeTab = 'recap'"
                    class="cursor-pointer rounded-xl py-1.5 text-xs font-bold transition"
                    :class="
                        activeTab === 'recap'
                            ? 'bg-[#009846] text-white'
                            : 'text-slate-600 dark:text-zinc-300'
                    "
                >
                    Rekap Bulanan
                </button>
            </div>
        </section>

        <!-- Tab Harian -->
        <section v-if="activeTab === 'daily'" class="space-y-2">
            <div
                v-for="item in attendanceList"
                :key="item.date"
                class="flex items-start justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="min-w-0 space-y-0.5">
                    <div
                        class="text-xs font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ item.day_name }}, {{ item.date_formatted }}
                    </div>
                    <p
                        class="text-[11px] leading-snug text-slate-500 dark:text-zinc-400"
                    >
                        {{ item.note || item.recorded_by }}
                    </p>
                    <a
                        v-if="item.attachment_url"
                        :href="item.attachment_url"
                        target="_blank"
                        class="inline-flex items-center gap-1 pt-0.5 text-[10.5px] font-bold text-[#009846]"
                    >
                        <Paperclip class="h-3 w-3" />
                        <span>Lampiran</span>
                    </a>
                </div>
                <span
                    class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold uppercase"
                    :class="{
                        'bg-emerald-50 text-[#007a38] dark:bg-emerald-950/60 dark:text-emerald-300':
                            item.status === 'hadir',
                        'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300':
                            item.status === 'izin',
                        'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300':
                            item.status === 'sakit',
                        'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300':
                            item.status === 'alpha',
                    }"
                >
                    {{ item.status_label }}
                </span>
            </div>

            <div
                v-if="attendanceList.length === 0"
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-8 text-center dark:border-zinc-800 dark:bg-zinc-900"
            >
                <CalendarDays
                    class="mx-auto h-8 w-8 text-slate-300 dark:text-zinc-600"
                />
                <p
                    class="text-xs font-semibold text-slate-500 dark:text-zinc-400"
                >
                    Belum ada data presensi pada periode ini.
                </p>
            </div>
        </section>

        <!-- Tab Rekap Bulanan -->
        <section v-else class="space-y-2.5">
            <button
                v-for="row in monthlyRecap"
                :key="row.ym"
                type="button"
                @click="viewDailyMonth(row.ym)"
                class="w-full cursor-pointer space-y-2 rounded-3xl border border-slate-200/80 bg-white p-4 text-left shadow-2xs transition active:scale-[0.99] dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-center justify-between">
                    <span
                        class="text-sm font-extrabold text-slate-900 dark:text-white"
                        >{{ row.month_name }}</span
                    >
                    <span
                        class="font-mono text-xs font-extrabold text-[#009846] dark:text-emerald-400"
                        >{{ row.percentage }}%</span
                    >
                </div>
                <div
                    class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-zinc-800"
                >
                    <div
                        class="h-full rounded-full bg-[#009846]"
                        :style="{ width: `${Math.min(100, row.percentage)}%` }"
                    ></div>
                </div>
                <div
                    class="flex items-center justify-between text-[11px] font-bold text-slate-500 dark:text-zinc-400"
                >
                    <span
                        >Hadir:
                        <strong class="text-slate-900 dark:text-white">{{
                            row.present
                        }}</strong></span
                    >
                    <span
                        >Izin:
                        <strong class="text-amber-600">{{
                            row.permitted
                        }}</strong></span
                    >
                    <span
                        >Sakit:
                        <strong class="text-sky-600">{{
                            row.sick
                        }}</strong></span
                    >
                    <span
                        >Alpa:
                        <strong class="text-rose-600">{{
                            row.alpha
                        }}</strong></span
                    >
                </div>
            </button>
        </section>
    </div>
</template>
