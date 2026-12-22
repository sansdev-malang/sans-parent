<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    CalendarCheck,
    CalendarDays,
    CheckCircle2,
    ExternalLink,
    FileText,
    HelpCircle,
    MessageCircle,
    Paperclip,
    ShieldCheck,
    UserCheck,
} from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';
import { Button } from '@/components/ui/button';
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';
import type { Auth, Student } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Presensi Kehadiran',
                href: '/attendance',
            },
        ],
    },
});

type AttendanceSummary = {
    total_effective_days: number;
    present: number;
    sick: number;
    permitted: number;
    alpha: number;
    percentage: number;
};

type AttendanceRecord = {
    date: string;
    date_formatted: string;
    day_name: string;
    status: 'hadir' | 'sakit' | 'izin' | 'alpha';
    status_label: string;
    recorded_by: string;
    method: string;
    note: string;
    description: string;
    parent_reason?: string | null;
    teacher_note?: string | null;
    attachment_url?: string | null;
};

type MonthlyRecapItem = {
    ym: string;
    month_name: string;
    total_days: number;
    present: number;
    sick: number;
    permitted: number;
    alpha: number;
    percentage: number;
};

type OptionItem = {
    value: string | number;
    label: string;
};

type AcademicYearOption = {
    id: number;
    name: string;
    is_active: boolean;
};

type Props = {
    summary: AttendanceSummary;
    records?: AttendanceRecord[];
    logs?: AttendanceRecord[];
    monthlyRecap: MonthlyRecapItem[];
    selectedAcademicYearId: number | string;
    academicYears: AcademicYearOption[];
    selectedMonth: string;
    availableMonths: OptionItem[];
    initialTab?: string;
};

const props = withDefaults(defineProps<Props>(), {
    records: () => [],
    logs: () => [],
    monthlyRecap: () => [],
    initialTab: 'daily',
});

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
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
        `Assalamu'alaikum Wali Kelas / Admin Sekolah, saya wali murid dari ${activeStudent.value?.name || ''} ingin mengonfirmasi kehadiran/izin ananda.`,
    );
});

// Tab aktif: 'daily' (Presensi Harian) atau 'recap' (Rekap Bulanan)
const activeTab = ref<'daily' | 'recap'>(
    props.initialTab === 'recap' ? 'recap' : 'daily',
);

// Fallback jika backend mengirim data via records atau logs
const attendanceList = computed(() => {
    return props.records && props.records.length > 0
        ? props.records
        : props.logs;
});

// Total akumulasi untuk footer tabel Rekap Bulanan
const recapTotals = computed(() => {
    if (!props.monthlyRecap || props.monthlyRecap.length === 0) {
        return {
            total_days: 0,
            present: 0,
            sick: 0,
            permitted: 0,
            alpha: 0,
            avg_percentage: 0,
        };
    }

    const total_days = props.monthlyRecap.reduce(
        (sum, item) => sum + item.total_days,
        0,
    );
    const present = props.monthlyRecap.reduce(
        (sum, item) => sum + item.present,
        0,
    );
    const sick = props.monthlyRecap.reduce((sum, item) => sum + item.sick, 0);
    const permitted = props.monthlyRecap.reduce(
        (sum, item) => sum + item.permitted,
        0,
    );
    const alpha = props.monthlyRecap.reduce((sum, item) => sum + item.alpha, 0);
    const avg_percentage =
        total_days > 0 ? Number(((present / total_days) * 100).toFixed(1)) : 0;

    return {
        total_days,
        present,
        sick,
        permitted,
        alpha,
        avg_percentage,
    };
});

// Event Handler: Ganti Tahun Ajaran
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

// Event Handler: Ganti Bulan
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

// Aksi "Lihat Harian" dari baris Rekap Bulanan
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

const getStatusDisplay = (status: string) => {
    switch (status) {
        case 'hadir':
            return {
                label: 'Hadir',
                color: 'text-emerald-700 dark:text-emerald-300',
                badgeBg: 'bg-emerald-500/15 border-emerald-500/30',
                dot: 'bg-emerald-500',
            };
        case 'sakit':
            return {
                label: 'Sakit',
                color: 'text-amber-700 dark:text-amber-300',
                badgeBg: 'bg-amber-500/15 border-amber-500/30',
                dot: 'bg-amber-500',
            };
        case 'izin':
            return {
                label: 'Izin',
                color: 'text-blue-700 dark:text-blue-300',
                badgeBg: 'bg-blue-500/15 border-blue-500/30',
                dot: 'bg-blue-500',
            };
        default:
            return {
                label: 'Alpa',
                color: 'text-rose-700 dark:text-rose-300',
                badgeBg: 'bg-rose-500/15 border-rose-500/30',
                dot: 'bg-rose-500',
            };
    }
};
</script>

<template>
    <Head title="Presensi Kehadiran" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Halaman -->
        <div
            class="flex flex-col justify-between gap-4 border-b border-border/60 pb-4 sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <p
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Catatan Kehadiran Siswa
                </p>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Presensi & Kehadiran Kelas
                </h1>
                <p class="text-xs text-muted-foreground">
                    <strong class="font-semibold text-foreground">{{
                        activeStudent?.name
                    }}</strong>
                    &bull; {{ activeStudent?.classroom }} &bull; Rekapitulasi
                    presensi kehadiran kelas
                </p>
            </div>

            <!-- Quick Action: Ajukan Surat Izin Digital & WhatsApp Guru -->
            <div class="flex flex-wrap items-center gap-2">
                <Link href="/permits">
                    <Button
                        size="sm"
                        class="h-9 cursor-pointer gap-1.5 rounded-lg text-xs font-semibold shadow-xs"
                    >
                        <FileText class="h-4 w-4" />
                        <span>Ajukan Surat Izin Digital</span>
                    </Button>
                </Link>
                <a
                    v-if="unitAttendanceWaUrl"
                    :href="unitAttendanceWaUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-9 gap-1.5 rounded-lg border-border/80 text-xs font-semibold"
                    >
                        <MessageCircle class="h-4 w-4 text-emerald-500" />
                        <span>WhatsApp Sekolah</span>
                    </Button>
                </a>
            </div>
        </div>

        <!-- 4 Stat Metric Cards (Berbasis Data Riil Inputan Guru) -->
        <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <!-- 1. Persentase Kehadiran -->
            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Tingkat Kehadiran</span>
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span
                        class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >{{ summary.percentage }}%</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        {{ summary.present }} dari
                        {{ summary.total_effective_days }} hari tercatat
                    </p>
                </div>
            </div>

            <!-- 2. Hadir di Kelas -->
            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Hadir di Kelas</span>
                    <CheckCircle2 class="h-3.5 w-3.5 text-emerald-500" />
                </div>
                <div>
                    <span
                        class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >{{ summary.present }} Hari</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Presensi aktif kegiatan belajar
                    </p>
                </div>
            </div>

            <!-- 3. Izin & Sakit -->
            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Izin & Sakit</span>
                    <FileText class="h-3.5 w-3.5 text-muted-foreground" />
                </div>
                <div>
                    <span
                        class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >{{ summary.sick + summary.permitted }} Hari</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        {{ summary.sick }} Sakit &bull;
                        {{ summary.permitted }} Izin
                    </p>
                </div>
            </div>

            <!-- 4. Tanpa Keterangan (Alpha) -->
            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Tanpa Keterangan</span>
                    <ShieldCheck class="h-3.5 w-3.5 text-muted-foreground" />
                </div>
                <div>
                    <span
                        class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >{{ summary.alpha }} Hari</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        {{
                            summary.alpha === 0
                                ? 'Disiplin terjaga'
                                : 'Perlu konfirmasi guru'
                        }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Tab Switcher: Presensi Harian vs Rekap Bulanan -->
        <div
            class="flex items-center justify-between border-b border-border/60 pb-1"
        >
            <div class="flex items-center gap-1 sm:gap-2">
                <button
                    type="button"
                    @click="activeTab = 'daily'"
                    class="flex cursor-pointer items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition-all"
                    :class="
                        activeTab === 'daily'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                    "
                >
                    <CalendarDays class="h-4 w-4" />
                    <span>Presensi Harian</span>
                    <span
                        class="py-0.2 rounded-full px-1.5 text-[10px]"
                        :class="
                            activeTab === 'daily'
                                ? 'bg-primary-foreground/20 text-primary-foreground'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{ attendanceList.length }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'recap'"
                    class="flex cursor-pointer items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition-all"
                    :class="
                        activeTab === 'recap'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                    "
                >
                    <BarChart3 class="h-4 w-4" />
                    <span>Rekap Bulanan</span>
                    <span
                        class="py-0.2 rounded-full px-1.5 text-[10px]"
                        :class="
                            activeTab === 'recap'
                                ? 'bg-primary-foreground/20 text-primary-foreground'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{ monthlyRecap.length }}
                    </span>
                </button>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 1: PRESENSI HARIAN -->
        <!-- ============================================================== -->
        <div v-if="activeTab === 'daily'" class="space-y-4">
            <div
                class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-xs"
            >
                <div
                    class="flex flex-col justify-between gap-3 border-b border-border/60 p-4 sm:p-5 md:flex-row md:items-center"
                >
                    <div>
                        <h2
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Daftar Presensi Harian Siswa
                        </h2>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Presensi resmi kegiatan belajar yang diinput oleh
                            wali kelas / guru sentra
                        </p>
                    </div>

                    <!-- Filter Bar: Tahun Ajaran & Periode (Pojok Kanan Sejajar Judul Tabel) -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Dropdown Tahun Ajaran -->
                        <div class="flex items-center gap-1.5">
                            <label
                                for="ay-select-daily"
                                class="hidden text-xs font-medium text-muted-foreground sm:inline"
                            >
                                Tahun Ajaran:
                            </label>
                            <ModernSelect
                                id="ay-select-daily"
                                :model-value="selectedAcademicYearId"
                                :options="
                                    academicYears.map((ay) => ({
                                        value: ay.id,
                                        label: `${ay.name}${ay.is_active ? ' (Aktif)' : ''}`,
                                    }))
                                "
                                trigger-class="w-auto min-w-[155px] bg-card border-border/70"
                                @update:model-value="onAcademicYearChange"
                            />
                        </div>

                        <!-- Dropdown Periode (Bulan) -->
                        <div class="flex items-center gap-1.5">
                            <label
                                for="month-select-daily"
                                class="hidden text-xs font-medium text-muted-foreground sm:inline"
                            >
                                Periode:
                            </label>
                            <ModernSelect
                                id="month-select-daily"
                                :model-value="selectedMonth"
                                :options="availableMonths"
                                trigger-class="w-auto min-w-[135px] bg-card border-border/70"
                                @update:model-value="onMonthChange"
                            />
                        </div>
                    </div>
                </div>

                <!-- Empty State jika belum ada presensi pada filter terpilih -->
                <div
                    v-if="attendanceList.length === 0"
                    class="space-y-3 p-10 text-center"
                >
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                    >
                        <CalendarCheck
                            class="h-6 w-6 text-muted-foreground/80"
                        />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-foreground">
                            Belum Ada Presensi Tercatat
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs text-muted-foreground"
                        >
                            Presensi harian siswa dicatat secara manual oleh
                            guru / wali kelas di sekolah. Data kehadiran akan
                            otomatis muncul setelah direkap oleh pihak sekolah.
                        </p>
                    </div>
                </div>

                <!-- Desktop Table View: Presensi Harian -->
                <div v-else class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr
                                class="border-b border-border/60 bg-muted/30 text-[11px] font-semibold text-muted-foreground"
                            >
                                <th class="px-4 py-2.5 whitespace-nowrap">
                                    Hari & Tanggal
                                </th>
                                <th class="px-3 py-2.5 whitespace-nowrap">
                                    Status Kehadiran
                                </th>
                                <th class="px-3 py-2.5 whitespace-nowrap">
                                    Pencatat / Verifikator
                                </th>
                                <th class="px-4 py-2.5">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-border/50 text-foreground"
                        >
                            <tr
                                v-for="item in attendanceList"
                                :key="item.date"
                                class="transition-colors hover:bg-muted/20"
                            >
                                <!-- Hari & Tanggal -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span
                                        class="block text-xs font-semibold text-foreground"
                                        >{{ item.day_name }}</span
                                    >
                                    <span
                                        class="text-[10px] text-muted-foreground"
                                        >{{ item.date_formatted }}</span
                                    >
                                </td>

                                <!-- Status -->
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                        :class="
                                            getStatusDisplay(item.status)
                                                .badgeBg
                                        "
                                    >
                                        <span
                                            class="h-1.5 w-1.5 shrink-0 rounded-full"
                                            :class="
                                                getStatusDisplay(item.status)
                                                    .dot
                                            "
                                        ></span>
                                        <span
                                            :class="
                                                getStatusDisplay(item.status)
                                                    .color
                                            "
                                        >
                                            {{
                                                getStatusDisplay(item.status)
                                                    .label
                                            }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Guru Pencatat -->
                                <td
                                    class="px-3 py-3 text-xs font-medium whitespace-nowrap text-foreground"
                                >
                                    <div class="flex items-center gap-1.5">
                                        <UserCheck
                                            class="h-3.5 w-3.5 shrink-0 text-muted-foreground"
                                        />
                                        <span>{{ item.recorded_by }}</span>
                                    </div>
                                </td>

                                <!-- Keterangan & Lampiran -->
                                <td class="px-4 py-3">
                                    <div class="max-w-lg space-y-1">
                                        <!-- Keterangan Utama -->
                                        <p
                                            class="text-xs leading-snug text-foreground"
                                        >
                                            {{
                                                item.description ||
                                                item.note ||
                                                '-'
                                            }}
                                        </p>

                                        <!-- Catatan Tambahan dari Walikelas (jika ada pada approval) -->
                                        <p
                                            v-if="
                                                item.teacher_note &&
                                                item.teacher_note !==
                                                    item.description
                                            "
                                            class="inline-block rounded border border-border/50 bg-muted/40 px-2 py-1 text-[11px] text-muted-foreground"
                                        >
                                            <span
                                                class="font-medium text-foreground"
                                                >Catatan Walikelas:</span
                                            >
                                            {{ item.teacher_note }}
                                        </p>

                                        <!-- Tombol / Tautan Lampiran Dokumen / Surat Dokter -->
                                        <div
                                            v-if="item.attachment_url"
                                            class="pt-0.5"
                                        >
                                            <a
                                                :href="item.attachment_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 shadow-2xs transition-colors hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 dark:hover:bg-emerald-900/60"
                                            >
                                                <Paperclip
                                                    class="h-3 w-3 text-emerald-600 dark:text-emerald-400"
                                                />
                                                <span
                                                    >Lihat Surat Dokter /
                                                    Lampiran</span
                                                >
                                                <ExternalLink
                                                    class="h-3 w-3 opacity-60"
                                                />
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile View: Cards Presensi Harian -->
                <div
                    v-if="attendanceList.length > 0"
                    class="divide-y divide-border/50 sm:hidden"
                >
                    <div
                        v-for="item in attendanceList"
                        :key="item.date"
                        class="space-y-2 p-4 transition-colors hover:bg-muted/20"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <span
                                    class="text-xs font-bold text-foreground"
                                    >{{ item.day_name }}</span
                                >
                                <span
                                    class="ml-1.5 text-[11px] text-muted-foreground"
                                    >{{ item.date_formatted }}</span
                                >
                            </div>
                            <div
                                class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                                :class="getStatusDisplay(item.status).badgeBg"
                            >
                                <span
                                    class="h-1.5 w-1.5 shrink-0 rounded-full"
                                    :class="getStatusDisplay(item.status).dot"
                                ></span>
                                <span
                                    :class="getStatusDisplay(item.status).color"
                                >
                                    {{ getStatusDisplay(item.status).label }}
                                </span>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-1 text-[11px] text-muted-foreground"
                        >
                            <UserCheck class="h-3 w-3 text-muted-foreground" />
                            <span
                                >Pencatat:
                                <strong class="text-foreground">{{
                                    item.recorded_by
                                }}</strong></span
                            >
                        </div>

                        <!-- Keterangan Mobile -->
                        <div
                            class="space-y-1.5 border-t border-border/40 pt-1.5"
                        >
                            <div
                                class="text-[11px] leading-snug text-foreground"
                            >
                                <span
                                    class="block text-[10px] font-semibold text-muted-foreground uppercase"
                                    >Keterangan:</span
                                >
                                {{ item.description || item.note || '-' }}
                            </div>

                            <p
                                v-if="
                                    item.teacher_note &&
                                    item.teacher_note !== item.description
                                "
                                class="rounded border border-border/50 bg-muted/40 p-1.5 text-[10px] text-muted-foreground"
                            >
                                <strong class="text-foreground"
                                    >Catatan Walikelas:</strong
                                >
                                {{ item.teacher_note }}
                            </p>

                            <div v-if="item.attachment_url" class="pt-1">
                                <a
                                    :href="item.attachment_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
                                >
                                    <Paperclip
                                        class="h-3 w-3 text-emerald-600 dark:text-emerald-400"
                                    />
                                    <span>Lihat Surat Dokter / Lampiran</span>
                                    <ExternalLink class="h-3 w-3 opacity-60" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 2: REKAP BULANAN -->
        <!-- ============================================================== -->
        <div v-else-if="activeTab === 'recap'" class="space-y-4">
            <div
                class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-xs"
            >
                <div
                    class="flex flex-col justify-between gap-3 border-b border-border/60 p-4 sm:p-5 md:flex-row md:items-center"
                >
                    <div>
                        <h2
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Rekapitulasi Kehadiran Bulanan
                        </h2>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Ringkasan akumulasi kehadiran per bulan pada tahun
                            ajaran terpilih
                        </p>
                    </div>

                    <!-- Filter Bar: Tahun Ajaran (Pojok Kanan Sejajar Judul Tabel) -->
                    <div class="flex items-center gap-1.5">
                        <label
                            for="ay-select-recap"
                            class="hidden text-xs font-medium text-muted-foreground sm:inline"
                        >
                            Tahun Ajaran:
                        </label>
                        <ModernSelect
                            id="ay-select-recap"
                            :model-value="selectedAcademicYearId"
                            :options="
                                academicYears.map((ay) => ({
                                    value: ay.id,
                                    label: `${ay.name}${ay.is_active ? ' (Aktif)' : ''}`,
                                }))
                            "
                            trigger-class="w-auto min-w-[155px] bg-card border-border/70"
                            @update:model-value="onAcademicYearChange"
                        />
                    </div>
                </div>

                <!-- Empty State jika belum ada rekap bulanan -->
                <div
                    v-if="monthlyRecap.length === 0"
                    class="space-y-3 p-10 text-center"
                >
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                    >
                        <BarChart3 class="h-6 w-6 text-muted-foreground/80" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-foreground">
                            Belum Ada Rekap Bulanan
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs text-muted-foreground"
                        >
                            Data rekapitulasi per bulan akan otomatis terkumpul
                            seiring guru menginput presensi harian di sekolah.
                        </p>
                    </div>
                </div>

                <!-- Desktop Table View: Rekap Bulanan -->
                <div v-else class="hidden overflow-x-auto sm:block">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr
                                class="border-b border-border/60 bg-muted/30 text-[11px] font-semibold text-muted-foreground"
                            >
                                <th class="px-4 py-2.5 whitespace-nowrap">
                                    Bulan & Tahun
                                </th>
                                <th
                                    class="px-3 py-2.5 text-center whitespace-nowrap"
                                >
                                    Hari Efektif
                                </th>
                                <th
                                    class="px-3 py-2.5 text-center whitespace-nowrap text-emerald-600 dark:text-emerald-400"
                                >
                                    Hadir (H)
                                </th>
                                <th
                                    class="px-3 py-2.5 text-center whitespace-nowrap text-amber-600 dark:text-amber-400"
                                >
                                    Sakit (S)
                                </th>
                                <th
                                    class="px-3 py-2.5 text-center whitespace-nowrap text-blue-600 dark:text-blue-400"
                                >
                                    Izin (I)
                                </th>
                                <th
                                    class="px-3 py-2.5 text-center whitespace-nowrap text-rose-600 dark:text-rose-400"
                                >
                                    Alpa (A)
                                </th>
                                <th
                                    class="px-3 py-2.5 text-center whitespace-nowrap"
                                >
                                    % Kehadiran
                                </th>
                                <th
                                    class="px-4 py-2.5 text-right whitespace-nowrap"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-border/50 text-foreground"
                        >
                            <tr
                                v-for="item in monthlyRecap"
                                :key="item.ym"
                                class="transition-colors hover:bg-muted/20"
                            >
                                <!-- Bulan -->
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span
                                        class="block text-xs font-bold text-foreground"
                                        >{{ item.month_name }}</span
                                    >
                                    <span
                                        class="font-mono text-[10px] text-muted-foreground"
                                        >{{ item.ym }}</span
                                    >
                                </td>

                                <!-- Hari Efektif -->
                                <td
                                    class="px-3 py-3 text-center font-mono font-semibold"
                                >
                                    {{ item.total_days }} Hari
                                </td>

                                <!-- Hadir -->
                                <td
                                    class="px-3 py-3 text-center font-mono font-semibold text-emerald-600 dark:text-emerald-400"
                                >
                                    {{ item.present }}
                                </td>

                                <!-- Sakit -->
                                <td
                                    class="px-3 py-3 text-center font-mono font-semibold text-amber-600 dark:text-amber-400"
                                >
                                    {{ item.sick }}
                                </td>

                                <!-- Izin -->
                                <td
                                    class="px-3 py-3 text-center font-mono font-semibold text-blue-600 dark:text-blue-400"
                                >
                                    {{ item.permitted }}
                                </td>

                                <!-- Alpa -->
                                <td
                                    class="px-3 py-3 text-center font-mono font-semibold text-rose-600 dark:text-rose-400"
                                >
                                    {{ item.alpha }}
                                </td>

                                <!-- % Kehadiran -->
                                <td class="px-3 py-3 text-center">
                                    <span
                                        class="inline-block rounded-full border px-2 py-0.5 font-mono text-xs font-bold"
                                        :class="
                                            item.percentage >= 90
                                                ? 'border-emerald-500/30 bg-emerald-500/15 text-emerald-600'
                                                : item.percentage >= 75
                                                  ? 'border-amber-500/30 bg-amber-500/15 text-amber-600'
                                                  : 'border-rose-500/30 bg-rose-500/15 text-rose-600'
                                        "
                                    >
                                        {{ item.percentage }}%
                                    </span>
                                </td>

                                <!-- Aksi: Buka Detail Harian Bulan Ini -->
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap"
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        @click="viewDailyMonth(item.ym)"
                                        class="h-7.5 cursor-pointer gap-1.5 rounded-lg text-[11px] font-semibold"
                                    >
                                        <span>Lihat Harian</span>
                                        <ArrowRight class="h-3 w-3" />
                                    </Button>
                                </td>
                            </tr>
                        </tbody>

                        <!-- Footer Total Akumulasi -->
                        <tfoot
                            class="border-t-2 border-border/80 bg-muted/40 font-bold text-foreground"
                        >
                            <tr>
                                <td class="px-4 py-3">
                                    <span>Total Akumulasi</span>
                                </td>
                                <td class="px-3 py-3 text-center font-mono">
                                    {{ recapTotals.total_days }} Hari
                                </td>
                                <td
                                    class="px-3 py-3 text-center font-mono text-emerald-600 dark:text-emerald-400"
                                >
                                    {{ recapTotals.present }}
                                </td>
                                <td
                                    class="px-3 py-3 text-center font-mono text-amber-600 dark:text-amber-400"
                                >
                                    {{ recapTotals.sick }}
                                </td>
                                <td
                                    class="px-3 py-3 text-center font-mono text-blue-600 dark:text-blue-400"
                                >
                                    {{ recapTotals.permitted }}
                                </td>
                                <td
                                    class="px-3 py-3 text-center font-mono text-rose-600 dark:text-rose-400"
                                >
                                    {{ recapTotals.alpha }}
                                </td>
                                <td
                                    class="px-3 py-3 text-center font-mono text-xs"
                                >
                                    {{ recapTotals.avg_percentage }}%
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-[10px] text-muted-foreground"
                                >
                                    Semua Bulan
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Mobile View: Cards Rekap Bulanan -->
                <div
                    v-if="monthlyRecap.length > 0"
                    class="divide-y divide-border/50 sm:hidden"
                >
                    <div
                        v-for="item in monthlyRecap"
                        :key="item.ym"
                        class="space-y-2.5 p-4 transition-colors hover:bg-muted/20"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <span
                                    class="block text-xs font-bold text-foreground"
                                    >{{ item.month_name }}</span
                                >
                                <span
                                    class="font-mono text-[10px] text-muted-foreground"
                                    >{{ item.total_days }} Hari Efektif</span
                                >
                            </div>
                            <span
                                class="inline-block rounded-full border px-2.5 py-0.5 font-mono text-xs font-bold"
                                :class="
                                    item.percentage >= 90
                                        ? 'border-emerald-500/30 bg-emerald-500/15 text-emerald-600'
                                        : item.percentage >= 75
                                          ? 'border-amber-500/30 bg-amber-500/15 text-amber-600'
                                          : 'border-rose-500/30 bg-rose-500/15 text-rose-600'
                                "
                            >
                                {{ item.percentage }}%
                            </span>
                        </div>

                        <!-- Stat Breakdown Badges -->
                        <div
                            class="grid grid-cols-4 gap-1.5 text-center text-[10px]"
                        >
                            <div
                                class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-1.5"
                            >
                                <span
                                    class="block text-[9px] text-muted-foreground"
                                    >Hadir</span
                                >
                                <strong class="font-mono text-emerald-600">{{
                                    item.present
                                }}</strong>
                            </div>
                            <div
                                class="rounded-lg border border-amber-500/20 bg-amber-500/10 p-1.5"
                            >
                                <span
                                    class="block text-[9px] text-muted-foreground"
                                    >Sakit</span
                                >
                                <strong class="font-mono text-amber-600">{{
                                    item.sick
                                }}</strong>
                            </div>
                            <div
                                class="rounded-lg border border-blue-500/20 bg-blue-500/10 p-1.5"
                            >
                                <span
                                    class="block text-[9px] text-muted-foreground"
                                    >Izin</span
                                >
                                <strong class="font-mono text-blue-600">{{
                                    item.permitted
                                }}</strong>
                            </div>
                            <div
                                class="rounded-lg border border-rose-500/20 bg-rose-500/10 p-1.5"
                            >
                                <span
                                    class="block text-[9px] text-muted-foreground"
                                    >Alpa</span
                                >
                                <strong class="font-mono text-rose-600">{{
                                    item.alpha
                                }}</strong>
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <Button
                                variant="outline"
                                size="sm"
                                @click="viewDailyMonth(item.ym)"
                                class="h-7 w-full cursor-pointer gap-1 rounded-lg text-[11px] font-semibold"
                            >
                                <span>Lihat Presensi Harian Bulan Ini</span>
                                <ArrowRight class="h-3 w-3" />
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ketentuan Ringkas -->
        <div
            class="space-y-1.5 rounded-xl border border-border/60 bg-muted/20 p-4 text-xs text-muted-foreground"
        >
            <h3
                class="flex items-center gap-1.5 text-[11px] font-semibold text-foreground"
            >
                <HelpCircle class="h-3.5 w-3.5" />
                <span>Ketentuan Presensi Siswa</span>
            </h3>
            <p class="text-[11px] leading-relaxed">
                Presensi harian siswa dicatat dan diverifikasi secara manual
                oleh wali kelas di masing-masing unit sekolah (PAUD, SD, SMP).
                Apabila siswa berhalangan hadir karena sakit atau ada keperluan
                izin keluarga, wali murid dapat mengajukan surat izin digital
                lengkap dengan lampiran berkas/surat dokter agar otomatis
                terdata pada presensi kelas setelah diverifikasi.
            </p>
        </div>
    </div>
</template>
