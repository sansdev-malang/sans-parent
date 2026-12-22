<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpen,
    CalendarCheck,
    Check,
    CheckCircle2,
    Clock,
    HeartHandshake,
    Home,
    MessageCircle,
    MessageSquareHeart,
    Send,
    Sparkles,
    UserCheck,
    X,
    ZoomIn,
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
    time?: string | null;
    theme: string;
    teacher: string;
    teacher_role: string;
    activities: string[];
    raw_condition?: string;
    habituation: string[];
    note?: string | null;
    photo_url?: string | null;
};

type JournalSummary = {
    total_entries_month: number;
    prayer_habituation: string;
    tahfidz_progress: string;
};

type AcademicYearOption = {
    id: number;
    name: string;
    is_active: boolean;
};

type OptionItem = {
    value: string | number;
    label: string;
};

type EnrolledClassroom = {
    id: number;
    name: string;
    full_name: string;
    type: string;
    type_label: string;
    teacher_name?: string | null;
};

type WeeklyFeedbackItem = {
    id: number;
    classroom_name: string;
    week_label: string;
    week_range: string;
    teacher: string;
    highlights?: string | null;
    teacher_narrative: string;
    home_suggestion?: string | null;
    parent_feedback?: string | null;
    parent_mood?: string | null;
    parent_name?: string | null;
    parent_responded_at?: string | null;
    teacher_reply?: string | null;
    teacher_replied_at?: string | null;
};

type Props = {
    isPaud: boolean;
    unitName: string;
    classroomName?: string | null;
    enrolledClassrooms?: EnrolledClassroom[];
    selectedClassroomId?: number | string | null;
    homeroomTeacherName?: string | null;
    journals: JournalEntry[];
    weeklyFeedbacks?: WeeklyFeedbackItem[];
    pendingFeedbackCount?: number;
    summary: JournalSummary;
    selectedAcademicYearId?: number | string;
    academicYears?: AcademicYearOption[];
    selectedMonth?: string;
    availableMonths?: OptionItem[];
};

const props = withDefaults(defineProps<Props>(), {
    isPaud: false,
    unitName: 'PAUD',
    classroomName: null,
    enrolledClassrooms: () => [],
    selectedClassroomId: null,
    homeroomTeacherName: null,
    journals: () => [],
    weeklyFeedbacks: () => [],
    pendingFeedbackCount: 0,
    academicYears: () => [],
    availableMonths: () => [],
    selectedMonth: 'all',
});

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);
const isAlumni = computed(() => Boolean(page.props.auth?.isAlumni));
const flashSuccess = computed(() => (page.props.flash as any)?.success);
const flashError = computed(() => (page.props.flash as any)?.error);

const unitConsultWaUrl = computed(() => {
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
        `Assalamu'alaikum Wali Kelas / Guru Sentra, saya wali murid dari ${activeStudent.value?.name || ''} ingin berdiskusi terkait kegiatan belajar ananda.`,
    );
});

// Tab aktif di PAUD: 'daily' (Jurnal Harian) | 'weekly' (Narasi & Umpan Balik Mingguan)
const activeTab = ref<'daily' | 'weekly'>('daily');
const editingFeedbackId = ref<number | null>(null);

const moodOptions = [
    { value: 'senang', label: 'Senang Melihat Perkembangannya' },
    { value: 'bangga', label: 'Bangga' },
    { value: 'terbantu', label: 'Saran Sangat Membantu' },
    { value: 'perlu_diskusi', label: 'Ingin Diskusi Lebih Lanjut' },
] as const;

const getMoodLabel = (mood?: string | null) => {
    const found = moodOptions.find((m) => m.value === mood);
    return found ? found.label : 'Tanggapan Wali Murid';
};

const feedbackForms = ref<
    Record<number, { parent_feedback: string; parent_mood: string }>
>({});
const getFeedbackDraft = (item: WeeklyFeedbackItem) => {
    if (!feedbackForms.value[item.id]) {
        feedbackForms.value[item.id] = {
            parent_feedback: item.parent_feedback || '',
            parent_mood: item.parent_mood || 'senang',
        };
    }
    return feedbackForms.value[item.id];
};

const submittingFeedbackId = ref<number | null>(null);
const submitFeedback = (item: WeeklyFeedbackItem) => {
    const draft = getFeedbackDraft(item);
    if (!draft.parent_feedback.trim()) return;

    submittingFeedbackId.value = item.id;
    useForm({
        feedback_id: item.id,
        parent_feedback: draft.parent_feedback,
        parent_mood: draft.parent_mood,
    }).post('/academics/journal/feedback', {
        preserveScroll: true,
        onSuccess: () => {
            editingFeedbackId.value = null;
        },
        onFinish: () => {
            submittingFeedbackId.value = null;
        },
    });
};

// Modal Photo Preview / Lightbox
const activePhotoModal = ref<{
    url: string;
    title: string;
    date: string;
} | null>(null);

const openPhotoModal = (url: string, title: string, date: string) => {
    activePhotoModal.value = { url, title, date };
};

const closePhotoModal = () => {
    activePhotoModal.value = null;
};

// Event Handler: Ganti Rombel / Kelas (Untuk PAUD Multi-Rombel)
const onClassroomChange = (val: string | number) => {
    router.get(
        '/academics/journal',
        {
            classroom_id: val,
            academic_year_id: props.selectedAcademicYearId,
            month: 'all',
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Event Handler: Ganti Tahun Ajaran
const onAcademicYearChange = (val: string | number) => {
    router.get(
        '/academics/journal',
        {
            classroom_id: props.selectedClassroomId,
            academic_year_id: val,
            month: 'all',
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Event Handler: Ganti Bulan / Periode
const onMonthChange = (val: string | number) => {
    router.get(
        '/academics/journal',
        {
            classroom_id: props.selectedClassroomId,
            academic_year_id: props.selectedAcademicYearId,
            month: val,
        },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Jurnal Belajar Kelas" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div
            class="flex flex-col justify-between gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-center"
        >
            <div class="space-y-0.5">
                <p
                    class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Aktivitas & Pembelajaran Harian
                </p>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Jurnal Kelas & KBM
                </h1>
                <p class="text-xs text-muted-foreground">
                    <strong class="font-semibold text-foreground">{{
                        activeStudent?.name
                    }}</strong>
                    &bull; {{ activeStudent?.classroom }} &bull; Aktivitas
                    kegiatan belajar kelas
                </p>
            </div>

            <a
                v-if="unitConsultWaUrl"
                :href="unitConsultWaUrl"
                target="_blank"
                rel="noopener noreferrer"
            >
                <Button
                    variant="outline"
                    size="sm"
                    class="h-9 gap-1.5 rounded-xl border-border/80 text-xs font-semibold"
                >
                    <MessageCircle class="h-4 w-4 text-emerald-500" />
                    <span>Konsultasi dengan Sekolah</span>
                </Button>
            </a>
        </div>

        <!-- ============================================================== -->
        <!-- STATE 1: BUKAN UNIT PAUD (SD / SMP) -->
        <!-- ============================================================== -->
        <div v-if="!isPaud" class="py-8">
            <div
                class="mx-auto max-w-2xl space-y-4 rounded-2xl border border-border/70 bg-card p-6 text-center shadow-xs sm:p-8"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                >
                    <BookOpen class="h-6 w-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">
                        Jurnal Belajar Belum Tersedia untuk Jenjang Ini
                    </h3>
                    <p
                        class="mx-auto max-w-lg text-xs leading-relaxed text-muted-foreground"
                    >
                        Fitur Jurnal Belajar harian saat ini khusus aktif untuk
                        unit PAUD / TK. Untuk jenjang
                        <strong class="text-foreground">{{
                            unitName || 'SD & SMP'
                        }}</strong
                        >, informasi agenda pembelajaran dan kegiatan kelas
                        dikoordinasikan langsung bersama pihak sekolah dan wali
                        kelas masing-masing.
                    </p>
                </div>
                <div
                    class="flex flex-wrap items-center justify-center gap-2.5 pt-2"
                >
                    <Link href="/dashboard">
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-9 cursor-pointer gap-1.5 rounded-xl text-xs font-semibold"
                        >
                            <ArrowLeft class="h-3.5 w-3.5" />
                            <span>Kembali ke Beranda</span>
                        </Button>
                    </Link>
                    <a
                        v-if="unitConsultWaUrl"
                        :href="unitConsultWaUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Button
                            size="sm"
                            class="h-9 cursor-pointer gap-1.5 rounded-xl text-xs font-semibold"
                        >
                            <MessageCircle class="h-3.5 w-3.5" />
                            <span>Hubungi Sekolah</span>
                        </Button>
                    </a>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- STATE 2: UNIT PAUD (DATA RIIL DARI SIM PAUD) -->
        <!-- ============================================================== -->
        <div v-else class="space-y-5">
            <!-- Flash Alerts -->
            <div
                v-if="flashSuccess"
                class="flex items-center gap-2 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
            >
                <CheckCircle2 class="h-4 w-4 shrink-0" />
                <span>{{ flashSuccess }}</span>
            </div>
            <div
                v-if="flashError"
                class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-3.5 text-xs font-semibold text-rose-700 dark:text-rose-300"
            >
                {{ flashError }}
            </div>

            <!-- Tab Switcher: Jurnal Harian vs Narasi & Umpan Balik Mingguan -->
            <div
                class="inline-flex flex-wrap gap-1.5 rounded-2xl border border-border/60 bg-muted/60 p-1.5"
            >
                <button
                    type="button"
                    @click="activeTab = 'daily'"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-all"
                    :class="
                        activeTab === 'daily'
                            ? 'border border-border/70 bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    <BookOpen
                        class="h-4 w-4 text-blue-600 dark:text-blue-400"
                    />
                    <span>Jurnal Harian Kelas</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'weekly'"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-all"
                    :class="
                        activeTab === 'weekly'
                            ? 'border border-border/70 bg-background text-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    <MessageSquareHeart
                        class="h-4 w-4 text-emerald-600 dark:text-emerald-400"
                    />
                    <span>Narasi & Feedback Mingguan</span>
                    <span
                        v-if="pendingFeedbackCount > 0"
                        class="rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] leading-none font-bold text-white"
                    >
                        {{ pendingFeedbackCount }}
                    </span>
                </button>
            </div>

            <!-- 3 Quick Metric Cards -->
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                <!-- 1. Jurnal Terbit -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Jurnal Pembelajaran</span>
                        <BookOpen class="h-3.5 w-3.5 text-muted-foreground" />
                    </div>
                    <div>
                        <span
                            class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ summary.total_entries_month }} Entri</span
                        >
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Terverifikasi wali kelas &amp; guru sentra
                        </p>
                    </div>
                </div>

                <!-- 2. Catatan & Feedback Mingguan -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Catatan &amp; Feedback Mingguan</span>
                        <span
                            class="h-2 w-2 rounded-full bg-emerald-500"
                        ></span>
                    </div>
                    <div>
                        <span
                            class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ (summary as any).prayer_habituation }}</span
                        >
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Laporan mingguan kelas pada periode ini
                        </p>
                    </div>
                </div>

                <!-- 3. Wali Kelas / Pendidik -->
                <div
                    class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
                >
                    <div
                        class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                    >
                        <span>Wali Kelas / Guru Sentra</span>
                        <Sparkles class="h-3.5 w-3.5 text-muted-foreground" />
                    </div>
                    <div>
                        <span
                            class="block truncate text-sm font-bold tracking-tight text-foreground sm:text-base"
                            >{{ (summary as any).tahfidz_progress }}</span
                        >
                        <p
                            class="mt-0.5 truncate text-[11px] text-muted-foreground"
                        >
                            {{
                                (summary as any).active_classroom ||
                                classroomName ||
                                'Kelas PAUD'
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- TAB 1: JURNAL HARIAN KELAS -->
            <!-- ============================================================== -->
            <div
                v-if="activeTab === 'daily'"
                class="overflow-hidden rounded-xl border border-border/70 bg-card shadow-xs"
            >
                <!-- Header Card dengan Filter Tahun Ajaran & Periode Sejajar di Pojok Kanan -->
                <div
                    class="flex flex-col justify-between gap-3 border-b border-border/60 p-4 sm:p-5 md:flex-row md:items-center"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="text-sm font-bold text-foreground sm:text-base"
                            >
                                Daftar Jurnal Pembelajaran Harian
                            </h2>
                            <span
                                v-if="classroomName"
                                class="rounded-full border border-primary/20 bg-primary/10 px-2.5 py-0.5 text-[10.5px] font-bold text-primary"
                            >
                                {{ classroomName }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            <span v-if="homeroomTeacherName">
                                Wali Kelas / Pengasuh:
                                <strong class="text-foreground">{{
                                    homeroomTeacherName
                                }}</strong>
                                &bull;
                            </span>
                            Catatan resmi kegiatan belajar sentra dan
                            perkembangan ananda di kelas
                        </p>
                    </div>

                    <!-- Filter Bar: Rombel, Tahun Ajaran & Periode (Sejajar di Pojok Kanan) -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Dropdown Pilihan Rombel / Kelas (Untuk PAUD Multi-Rombel) -->
                        <div
                            v-if="
                                enrolledClassrooms &&
                                enrolledClassrooms.length > 1
                            "
                            class="flex items-center gap-1.5"
                        >
                            <label
                                for="classroom-select"
                                class="hidden text-xs font-medium text-muted-foreground sm:inline"
                            >
                                Rombel:
                            </label>
                            <ModernSelect
                                id="classroom-select"
                                :model-value="selectedClassroomId"
                                :options="
                                    enrolledClassrooms.map((cr) => ({
                                        value: cr.id,
                                        label: cr.full_name,
                                    }))
                                "
                                trigger-class="w-auto min-w-[140px] bg-card border-border/70"
                                @update:model-value="onClassroomChange"
                            />
                        </div>

                        <!-- Dropdown Tahun Ajaran -->
                        <div
                            v-if="academicYears && academicYears.length > 0"
                            class="flex items-center gap-1.5"
                        >
                            <label
                                for="ay-select"
                                class="hidden text-xs font-medium text-muted-foreground sm:inline"
                            >
                                Tahun Ajaran:
                            </label>
                            <ModernSelect
                                id="ay-select"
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
                        <div
                            v-if="availableMonths && availableMonths.length > 0"
                            class="flex items-center gap-1.5"
                        >
                            <label
                                for="month-select"
                                class="hidden text-xs font-medium text-muted-foreground sm:inline"
                            >
                                Periode:
                            </label>
                            <ModernSelect
                                id="month-select"
                                :model-value="selectedMonth"
                                :options="availableMonths"
                                trigger-class="w-auto min-w-[135px] bg-card border-border/70"
                                @update:model-value="onMonthChange"
                            />
                        </div>
                    </div>
                </div>

                <!-- Empty State jika belum ada jurnal pada periode terpilih -->
                <div
                    v-if="journals.length === 0"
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
                            Belum Ada Jurnal Pembelajaran
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs text-muted-foreground"
                        >
                            Jurnal pembelajaran harian dicatat oleh ustadzah
                            setelah kegiatan sentra selesai. Data jurnal ananda
                            akan otomatis tampil setelah diisi oleh pihak
                            sekolah.
                        </p>
                    </div>
                </div>

                <!-- Feed Entri Jurnal Harian -->
                <div
                    v-else
                    class="space-y-5 divide-y divide-border/50 p-4 sm:p-5"
                >
                    <div
                        v-for="entry in journals"
                        :key="entry.id"
                        class="space-y-4 rounded-xl border border-border/60 bg-muted/10 p-4 shadow-2xs transition-colors hover:bg-muted/20 sm:p-5"
                    >
                        <!-- Top Info: Tanggal, Waktu KBM, Tema, & Ustadzah Pengampu -->
                        <div
                            class="flex flex-col justify-between gap-2 border-b border-border/50 pb-3 sm:flex-row sm:items-start"
                        >
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="text-xs font-bold text-foreground"
                                        >{{ entry.date }}</span
                                    >
                                    <span
                                        v-if="entry.time"
                                        class="inline-flex items-center gap-1 rounded-md border border-border/50 bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground"
                                    >
                                        <Clock class="h-3 w-3" />
                                        <span>{{ entry.time }}</span>
                                    </span>
                                </div>
                                <h3
                                    class="text-sm leading-snug font-bold text-foreground sm:text-base"
                                >
                                    {{ entry.theme }}
                                </h3>
                            </div>

                            <div
                                class="shrink-0 rounded-lg border border-border/40 bg-card/60 p-2.5 text-left text-xs sm:border-0 sm:bg-transparent sm:p-0 sm:text-right"
                            >
                                <div
                                    class="flex items-center gap-1.5 sm:justify-end"
                                >
                                    <UserCheck
                                        class="h-3.5 w-3.5 shrink-0 text-muted-foreground sm:hidden"
                                    />
                                    <span
                                        class="text-xs font-bold text-foreground"
                                        >{{ entry.teacher }}</span
                                    >
                                </div>
                                <span
                                    class="block text-[11px] text-muted-foreground"
                                    >{{ entry.teacher_role }}</span
                                >
                            </div>
                        </div>

                        <!-- Uraian Aktivitas Pembelajaran -->
                        <div class="space-y-2">
                            <p
                                class="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Uraian Kegiatan Pembelajaran & Sentra
                            </p>

                            <!-- Jika hanya ada 1 uraian teks panjang -->
                            <div
                                v-if="entry.activities.length === 1"
                                class="rounded-xl border border-border/50 bg-card/60 p-3.5 text-xs leading-relaxed whitespace-pre-line text-foreground/90"
                            >
                                {{ entry.activities[0] }}
                            </div>

                            <!-- Jika berbentuk poin-poin aktivitas -->
                            <ul
                                v-else
                                class="space-y-1.5 rounded-xl border border-border/50 bg-card/60 p-3.5"
                            >
                                <li
                                    v-for="(act, idx) in entry.activities"
                                    :key="idx"
                                    class="flex items-start gap-2 text-xs text-foreground/90"
                                >
                                    <span
                                        class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"
                                    ></span>
                                    <span class="leading-relaxed">{{
                                        act
                                    }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Foto Dokumentasi KBM (Jika Ada) -->
                        <div v-if="entry.photo_url" class="space-y-1.5">
                            <p
                                class="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Foto Dokumentasi Kegiatan
                            </p>
                            <div
                                class="group relative max-h-56 max-w-sm cursor-pointer overflow-hidden rounded-xl border border-border/60 bg-muted/30"
                                @click="
                                    openPhotoModal(
                                        entry.photo_url,
                                        entry.theme,
                                        entry.date,
                                    )
                                "
                            >
                                <img
                                    :src="entry.photo_url"
                                    :alt="entry.theme"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    loading="lazy"
                                />
                                <div
                                    class="absolute inset-0 flex items-center justify-center gap-1.5 bg-black/40 text-xs font-semibold text-white opacity-0 transition-opacity group-hover:opacity-100"
                                >
                                    <ZoomIn class="h-4 w-4" />
                                    <span>Lihat Foto Penuh</span>
                                </div>
                            </div>
                        </div>

                        <!-- Pembiasaan Ibadah Terlaksana -->
                        <div
                            v-if="
                                entry.habituation &&
                                entry.habituation.length > 0
                            "
                            class="pt-1"
                        >
                            <p
                                class="mb-1.5 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Pembiasaan Ibadah & Karakter Hari Ini
                            </p>
                            <div class="flex flex-wrap gap-1.5 text-xs">
                                <div
                                    v-for="item in entry.habituation"
                                    :key="item"
                                    class="inline-flex items-center gap-1 rounded-lg border border-border/60 bg-card px-2.5 py-1 text-[11px] font-medium text-foreground"
                                >
                                    <Check class="h-3 w-3 text-emerald-500" />
                                    <span>{{ item }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Khusus Ustadzah / Evaluasi -->
                        <div
                            v-if="entry.note"
                            class="space-y-1 rounded-xl border-l-3 border-amber-500 bg-amber-500/10 p-3.5 text-xs text-foreground/90"
                        >
                            <p
                                class="flex items-center gap-1.5 text-[11px] font-bold tracking-wider text-foreground uppercase"
                            >
                                <span
                                    class="h-1.5 w-1.5 rounded-full bg-amber-500"
                                ></span>
                                <span>Catatan Wali Kelas / Guru Sentra:</span>
                            </p>
                            <p
                                class="text-[11px] leading-relaxed whitespace-pre-line text-foreground/90"
                            >
                                {{ entry.note }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- TAB 2: NARASI & FEEDBACK MINGGUAN PAUD -->
            <!-- ============================================================== -->
            <div
                v-else
                class="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-xs"
            >
                <div
                    class="flex flex-col justify-between gap-3 border-b border-border/60 p-4 sm:p-5 md:flex-row md:items-center"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2
                                class="text-sm font-bold text-foreground sm:text-base"
                            >
                                Narasi Perkembangan & Feedback Mingguan
                            </h2>
                            <span
                                v-if="classroomName"
                                class="rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-0.5 text-[10.5px] font-bold text-emerald-700 dark:text-emerald-300"
                            >
                                {{ classroomName }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            Laporan mingguan personal ananda dari wali kelas dan
                            kolom tanggapan dua arah wali murid
                        </p>
                    </div>

                    <div
                        v-if="
                            enrolledClassrooms && enrolledClassrooms.length > 1
                        "
                        class="flex items-center gap-1.5"
                    >
                        <label
                            for="wf-classroom-select"
                            class="hidden text-xs font-medium text-muted-foreground sm:inline"
                            >Rombel:</label
                        >
                        <ModernSelect
                            id="wf-classroom-select"
                            :model-value="selectedClassroomId"
                            :options="
                                enrolledClassrooms.map((cr) => ({
                                    value: cr.id,
                                    label: cr.full_name,
                                }))
                            "
                            trigger-class="w-auto min-w-[140px] bg-card border-border/70"
                            @update:model-value="onClassroomChange"
                        />
                    </div>
                </div>

                <div
                    v-if="weeklyFeedbacks.length === 0"
                    class="space-y-3 p-10 text-center"
                >
                    <div
                        class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                    >
                        <HeartHandshake
                            class="h-6 w-6 text-muted-foreground/80"
                        />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-foreground">
                            Belum Ada Narasi Mingguan
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs text-muted-foreground"
                        >
                            Wali kelas atau pendamping sentra belum menerbitkan
                            catatan perkembangan mingguan untuk ananda pada
                            rombel ini.
                        </p>
                    </div>
                </div>

                <div v-else class="space-y-4 p-4 sm:p-5">
                    <div
                        v-for="wf in weeklyFeedbacks"
                        :key="wf.id"
                        class="space-y-4 rounded-2xl border border-border/70 bg-muted/15 p-4 shadow-2xs sm:p-5"
                    >
                        <!-- Header Pekan -->
                        <div
                            class="flex flex-col justify-between gap-2 border-b border-border/50 pb-3 sm:flex-row sm:items-center"
                        >
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="rounded-lg bg-emerald-600/15 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:text-emerald-300"
                                    >
                                        {{ wf.week_label }}
                                    </span>
                                    <span
                                        class="text-[11px] font-medium text-muted-foreground"
                                        >{{ wf.classroom_name }}</span
                                    >
                                </div>
                                <p class="text-[11px] text-muted-foreground">
                                    Disusun oleh
                                    <strong class="text-foreground">{{
                                        wf.teacher
                                    }}</strong>
                                </p>
                            </div>

                            <span
                                class="self-start rounded-full border px-2.5 py-1 text-[10px] font-bold sm:self-center"
                                :class="
                                    wf.parent_feedback
                                        ? 'border-emerald-500/25 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                        : 'border-amber-500/25 bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                "
                            >
                                {{
                                    wf.parent_feedback
                                        ? 'Sudah Direspon Wali Murid'
                                        : 'Menunggu Tanggapan Anda'
                                }}
                            </span>
                        </div>

                        <!-- Pencapaian Positif -->
                        <div
                            v-if="wf.highlights"
                            class="flex items-start gap-2.5 rounded-xl border border-emerald-500/25 bg-emerald-500/10 p-3"
                        >
                            <Sparkles
                                class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                            />
                            <div class="text-xs">
                                <p
                                    class="text-[11px] font-bold text-emerald-800 dark:text-emerald-300"
                                >
                                    Momen & Pencapaian Positif Minggu Ini
                                </p>
                                <p class="mt-0.5 font-medium text-foreground">
                                    {{ wf.highlights }}
                                </p>
                            </div>
                        </div>

                        <!-- Narasi Guru -->
                        <div class="space-y-1">
                            <p
                                class="text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Catatan Perkembangan di Sekolah
                            </p>
                            <p
                                class="rounded-xl border border-border/60 bg-card p-3.5 text-xs leading-relaxed whitespace-pre-line text-foreground/90"
                            >
                                {{ wf.teacher_narrative }}
                            </p>
                        </div>

                        <!-- Saran Stimulasi di Rumah -->
                        <div
                            v-if="wf.home_suggestion"
                            class="flex items-start gap-2.5 rounded-xl border border-blue-500/20 bg-blue-500/10 p-3.5"
                        >
                            <Home
                                class="mt-0.5 h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400"
                            />
                            <div class="space-y-0.5 text-xs">
                                <p
                                    class="text-[11px] font-bold text-blue-800 dark:text-blue-300"
                                >
                                    Saran Pembiasaan / Stimulasi di Rumah
                                </p>
                                <p
                                    class="leading-relaxed whitespace-pre-line text-foreground/90"
                                >
                                    {{ wf.home_suggestion }}
                                </p>
                            </div>
                        </div>

                        <!-- Feedback Orang Tua & Balasan Guru -->
                        <div class="space-y-3 border-t border-border/50 pt-3">
                            <!-- Tampilan Sudah Dibalas (dan tidak sedang mode edit) -->
                            <div
                                v-if="
                                    wf.parent_feedback &&
                                    editingFeedbackId !== wf.id
                                "
                                class="space-y-2.5"
                            >
                                <div
                                    class="space-y-1.5 rounded-xl border border-border/70 bg-card p-3.5"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="text-[11px] font-bold text-foreground"
                                                >Feedback Anda ({{
                                                    wf.parent_name ||
                                                    'Wali Murid'
                                                }})</span
                                            >
                                            <span
                                                v-if="wf.parent_mood"
                                                class="rounded-md bg-indigo-500/10 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:text-indigo-300"
                                            >
                                                {{
                                                    getMoodLabel(wf.parent_mood)
                                                }}
                                            </span>
                                        </div>
                                        <button
                                            v-if="!isAlumni"
                                            type="button"
                                            @click="editingFeedbackId = wf.id"
                                            class="cursor-pointer text-[11px] font-semibold text-primary hover:underline"
                                        >
                                            Ubah Tanggapan
                                        </button>
                                    </div>
                                    <p
                                        class="text-xs leading-relaxed whitespace-pre-line text-foreground/90"
                                    >
                                        {{ wf.parent_feedback }}
                                    </p>
                                    <p
                                        v-if="wf.parent_responded_at"
                                        class="text-[10px] text-muted-foreground"
                                    >
                                        {{ wf.parent_responded_at }}
                                    </p>
                                </div>

                                <!-- Balasan Guru -->
                                <div
                                    v-if="wf.teacher_reply"
                                    class="ml-4 space-y-1 rounded-xl border-l-3 border-emerald-500 bg-emerald-500/10 p-3.5 sm:ml-6"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span
                                            class="text-[11px] font-bold text-emerald-800 dark:text-emerald-300"
                                            >Balasan {{ wf.teacher }}</span
                                        >
                                        <span
                                            v-if="wf.teacher_replied_at"
                                            class="text-[10px] text-muted-foreground"
                                            >{{ wf.teacher_replied_at }}</span
                                        >
                                    </div>
                                    <p
                                        class="text-xs leading-relaxed whitespace-pre-line text-foreground/90"
                                    >
                                        {{ wf.teacher_reply }}
                                    </p>
                                </div>
                            </div>

                            <!-- Form Kirim / Edit Tanggapan Ortu -->
                            <form
                                v-else-if="!isAlumni"
                                @submit.prevent="submitFeedback(wf)"
                                class="space-y-3 rounded-xl border border-border/70 bg-card p-3.5"
                            >
                                <div class="flex items-center justify-between">
                                    <p
                                        class="text-xs font-bold text-foreground"
                                    >
                                        Kirim Feedback / Cerita Perkembangan di
                                        Rumah
                                    </p>
                                    <button
                                        v-if="wf.parent_feedback"
                                        type="button"
                                        @click="editingFeedbackId = null"
                                        class="cursor-pointer text-[11px] text-muted-foreground hover:text-foreground"
                                    >
                                        Batal
                                    </button>
                                </div>

                                <!-- Mood Chips -->
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="m in moodOptions"
                                        :key="m.value"
                                        type="button"
                                        @click="
                                            getFeedbackDraft(wf).parent_mood =
                                                m.value
                                        "
                                        class="cursor-pointer rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors"
                                        :class="
                                            getFeedbackDraft(wf).parent_mood ===
                                            m.value
                                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                                : 'border-border/60 bg-muted/40 text-muted-foreground hover:bg-muted'
                                        "
                                    >
                                        {{ m.label }}
                                    </button>
                                </div>

                                <textarea
                                    v-model="
                                        getFeedbackDraft(wf).parent_feedback
                                    "
                                    rows="3"
                                    required
                                    placeholder="Bagikan kesan, perkembangan ananda saat di rumah, atau hal yang ingin didiskusikan dengan ustadzah..."
                                    class="w-full rounded-xl border border-border/70 bg-background p-3 text-xs text-foreground focus:ring-1 focus:ring-emerald-500 focus:outline-none"
                                ></textarea>

                                <div class="flex justify-end">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        :disabled="
                                            submittingFeedbackId === wf.id
                                        "
                                        class="h-8.5 cursor-pointer gap-1.5 rounded-xl bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-700"
                                    >
                                        <Send class="h-3.5 w-3.5" />
                                        <span>{{
                                            wf.parent_feedback
                                                ? 'Perbarui Feedback'
                                                : 'Kirim Feedback'
                                        }}</span>
                                    </Button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL LIGHTBOX FOTO DOKUMENTASI -->
        <!-- ============================================================== -->
        <Teleport to="body">
            <div
                v-if="activePhotoModal"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex animate-in items-end justify-center overscroll-contain bg-black/80 p-0 backdrop-blur-xs duration-200 fade-in sm:items-center sm:p-4"
                @click.self="closePhotoModal"
            >
                <div
                    class="relative max-h-[90dvh] w-full max-w-3xl animate-in space-y-3 overflow-hidden overflow-y-auto rounded-t-3xl border-t border-border/80 bg-card p-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:p-5 sm:pb-5 sm:zoom-in-95"
                >
                    <div
                        class="mx-auto -mt-0.5 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                    ></div>
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-2"
                    >
                        <div>
                            <h4
                                class="text-xs leading-snug font-bold text-foreground sm:text-sm"
                            >
                                {{ activePhotoModal.title }}
                            </h4>
                            <span class="text-[11px] text-muted-foreground">{{
                                activePhotoModal.date
                            }}</span>
                        </div>
                        <button
                            type="button"
                            @click="closePhotoModal"
                            class="cursor-pointer rounded-lg p-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div
                        class="flex max-h-[70vh] items-center justify-center overflow-hidden rounded-xl bg-muted/40"
                    >
                        <img
                            :src="activePhotoModal.url"
                            :alt="activePhotoModal.title"
                            class="max-h-[70vh] w-auto rounded-lg object-contain"
                        />
                    </div>

                    <div class="flex justify-end pt-1">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="closePhotoModal"
                            class="h-8.5 cursor-pointer rounded-xl text-xs font-semibold"
                        >
                            Tutup
                        </Button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
