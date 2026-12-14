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
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);
const activeTab = ref<'daily' | 'recap'>(props.initialTab === 'recap' ? 'recap' : 'daily');
const attendanceList = computed(() => (props.records && props.records.length > 0 ? props.records : props.logs));

const unitAttendanceWaUrl = computed(() => {
    const unit = (activeStudent.value?.unit || '').toLowerCase();
    const contacts: HelpdeskContactItem[] = (page.props as any).helpdeskContacts || [];
    const matched = contacts.find((c) => c.is_active && c.unit === unit) || contacts.find((c) => c.is_active && c.unit === 'all');
    const phone = matched?.whatsapp || (page.props as any).systemSettings?.helpdesk_whatsapp;
    return buildWhatsappUrl(phone, `Assalamu'alaikum Wali Kelas / Admin Sekolah, saya wali murid dari ${activeStudent.value?.name || ''} ingin konfirmasi presensi ananda.`);
});

const onAcademicYearChange = (val: string | number) => {
    router.get('/attendance', {
        academic_year_id: val,
        month: 'all',
        tab: activeTab.value,
    }, { preserveState: true, preserveScroll: true });
};

const onMonthChange = (val: string | number) => {
    router.get('/attendance', {
        academic_year_id: props.selectedAcademicYearId,
        month: val,
        tab: activeTab.value,
    }, { preserveState: true, preserveScroll: true });
};

const viewDailyMonth = (ym: string) => {
    activeTab.value = 'daily';
    router.get('/attendance', {
        academic_year_id: props.selectedAcademicYearId,
        month: ym,
        tab: 'daily',
    }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Presensi Kehadiran" />

    <div class="p-4 space-y-3.5">
        <!-- Hero Presensi Ala sans-hrd -->
        <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Tingkat Kehadiran</span>
                <a
                    v-if="unitAttendanceWaUrl"
                    :href="unitAttendanceWaUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/15 text-[10px] font-bold text-white"
                >
                    <MessageCircle class="w-3 h-3" />
                    <span>Konfirmasi</span>
                </a>
            </div>
            <div class="flex items-end justify-between mt-2">
                <div>
                    <div class="text-3xl font-extrabold font-mono leading-none">{{ summary.percentage }}%</div>
                    <div class="text-xs text-emerald-100 mt-1">{{ summary.present }} dari {{ summary.total_effective_days }} hari efektif</div>
                </div>
            </div>
            <div class="w-full h-2 rounded-full bg-white/20 mt-3 overflow-hidden">
                <div class="h-full rounded-full bg-[#9fe870]" :style="{ width: `${Math.min(100, summary.percentage)}%` }"></div>
            </div>
            <div class="grid grid-cols-4 gap-2 mt-3.5 pt-3 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Hadir</span><span class="text-sm font-extrabold font-mono">{{ summary.present }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Izin</span><span class="text-sm font-extrabold font-mono">{{ summary.permitted }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Sakit</span><span class="text-sm font-extrabold font-mono">{{ summary.sick }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Alpa</span><span class="text-sm font-extrabold font-mono">{{ summary.alpha }}</span></div>
            </div>
        </section>

        <!-- Filter & Tabs -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 space-y-2.5 shadow-2xs">
            <div class="grid grid-cols-2 gap-2">
                <ModernSelect
                    :model-value="selectedAcademicYearId"
                    :options="academicYears.map((ay) => ({ value: ay.id, label: ay.name }))"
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
            <div class="grid grid-cols-2 gap-1 p-1 rounded-2xl bg-slate-100 dark:bg-zinc-950">
                <button type="button" @click="activeTab = 'daily'" class="py-1.5 rounded-xl text-xs font-bold transition cursor-pointer" :class="activeTab === 'daily' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300'">
                    Riwayat Harian
                </button>
                <button type="button" @click="activeTab = 'recap'" class="py-1.5 rounded-xl text-xs font-bold transition cursor-pointer" :class="activeTab === 'recap' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300'">
                    Rekap Bulanan
                </button>
            </div>
        </section>

        <!-- Tab Harian -->
        <section v-if="activeTab === 'daily'" class="space-y-2">
            <div
                v-for="item in attendanceList"
                :key="item.date"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 flex items-start justify-between gap-3 shadow-2xs"
            >
                <div class="min-w-0 space-y-0.5">
                    <div class="text-xs font-extrabold text-slate-900 dark:text-white">{{ item.day_name }}, {{ item.date_formatted }}</div>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 leading-snug">{{ item.note || item.recorded_by }}</p>
                    <a v-if="item.attachment_url" :href="item.attachment_url" target="_blank" class="inline-flex items-center gap-1 text-[10.5px] font-bold text-[#009846] pt-0.5">
                        <Paperclip class="w-3 h-3" />
                        <span>Lampiran</span>
                    </a>
                </div>
                <span
                    class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase shrink-0"
                    :class="{
                        'bg-emerald-50 dark:bg-emerald-950/60 text-[#007a38] dark:text-emerald-300': item.status === 'hadir',
                        'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300': item.status === 'izin',
                        'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300': item.status === 'sakit',
                        'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300': item.status === 'alpha',
                    }"
                >
                    {{ item.status_label }}
                </span>
            </div>

            <div v-if="attendanceList.length === 0" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-2">
                <CalendarDays class="w-8 h-8 text-slate-300 dark:text-zinc-600 mx-auto" />
                <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Belum ada data presensi pada periode ini.</p>
            </div>
        </section>

        <!-- Tab Rekap Bulanan -->
        <section v-else class="space-y-2.5">
            <button
                v-for="row in monthlyRecap"
                :key="row.ym"
                type="button"
                @click="viewDailyMonth(row.ym)"
                class="w-full text-left bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2 cursor-pointer active:scale-[0.99] transition"
            >
                <div class="flex items-center justify-between">
                    <span class="text-sm font-extrabold text-slate-900 dark:text-white">{{ row.month_name }}</span>
                    <span class="text-xs font-extrabold text-[#009846] dark:text-emerald-400 font-mono">{{ row.percentage }}%</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                    <div class="h-full rounded-full bg-[#009846]" :style="{ width: `${Math.min(100, row.percentage)}%` }"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500 dark:text-zinc-400">
                    <span>Hadir: <strong class="text-slate-900 dark:text-white">{{ row.present }}</strong></span>
                    <span>Izin: <strong class="text-amber-600">{{ row.permitted }}</strong></span>
                    <span>Sakit: <strong class="text-sky-600">{{ row.sick }}</strong></span>
                    <span>Alpa: <strong class="text-rose-600">{{ row.alpha }}</strong></span>
                </div>
            </button>
        </section>
    </div>
</template>
