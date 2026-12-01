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
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);
const isAlumni = computed(() => Boolean(page.props.auth?.isAlumni));
const flashSuccess = computed(() => (page.props.flash as any)?.success);
const flashError = computed(() => (page.props.flash as any)?.error);

const unitConsultWaUrl = computed(() => {
    const unit = (activeStudent.value?.unit || '').toLowerCase();
    const contacts: HelpdeskContactItem[] = (page.props as any).helpdeskContacts || [];
    const matched = contacts.find((c) => c.is_active && c.unit === unit) || contacts.find((c) => c.is_active && c.unit === 'all');
    const phone = matched?.whatsapp || (page.props as any).systemSettings?.helpdesk_whatsapp;
    return buildWhatsappUrl(
        phone,
        `Assalamu'alaikum Ustadz/Ustadzah, saya wali murid dari ${activeStudent.value?.name || ''} ingin berdiskusi terkait kegiatan belajar ananda.`,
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

const feedbackForms = ref<Record<number, { parent_feedback: string; parent_mood: string }>>({});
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
const activePhotoModal = ref<{ url: string; title: string; date: string } | null>(null);

const openPhotoModal = (url: string, title: string, date: string) => {
    activePhotoModal.value = { url, title, date };
};

const closePhotoModal = () => {
    activePhotoModal.value = null;
};

// Event Handler: Ganti Rombel / Kelas (Untuk PAUD Multi-Rombel)
const onClassroomChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/academics/journal',
        {
            classroom_id: target.value,
            academic_year_id: props.selectedAcademicYearId,
            month: 'all',
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Event Handler: Ganti Tahun Ajaran
const onAcademicYearChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/academics/journal',
        {
            classroom_id: props.selectedClassroomId,
            academic_year_id: target.value,
            month: 'all',
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Event Handler: Ganti Bulan / Periode
const onMonthChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/academics/journal',
        {
            classroom_id: props.selectedClassroomId,
            academic_year_id: props.selectedAcademicYearId,
            month: target.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Jurnal Belajar Kelas - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-semibold">
                    Aktivitas & Pembelajaran Harian
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Jurnal Kelas & KBM
                </h1>
                <p class="text-xs text-muted-foreground">
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} &bull; Aktivitas kegiatan belajar kelas
                </p>
            </div>

            <a
                v-if="unitConsultWaUrl"
                :href="unitConsultWaUrl"
                target="_blank"
                rel="noopener noreferrer"
            >
                <Button variant="outline" size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 border-border/80">
                    <MessageCircle class="h-4 w-4 text-emerald-500" />
                    <span>Konsultasi dengan Sekolah</span>
                </Button>
            </a>
        </div>

        <!-- ============================================================== -->
        <!-- STATE 1: BUKAN UNIT PAUD (SD / SMP) -->
        <!-- ============================================================== -->
        <div v-if="!isPaud" class="py-8">
            <div class="max-w-2xl mx-auto rounded-2xl border border-border/70 bg-card p-6 sm:p-8 text-center space-y-4 shadow-xs">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                    <BookOpen class="w-6 h-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">Jurnal Belajar Belum Tersedia untuk Jenjang Ini</h3>
                    <p class="text-xs text-muted-foreground leading-relaxed max-w-lg mx-auto">
                        Fitur Jurnal Belajar harian saat ini khusus aktif untuk unit PAUD / TK. Untuk jenjang
                        <strong class="text-foreground">{{ unitName || 'SD & SMP' }}</strong>, informasi agenda pembelajaran dan kegiatan kelas dikoordinasikan langsung bersama pihak sekolah dan wali kelas masing-masing.
                    </p>
                </div>
                <div class="pt-2 flex flex-wrap justify-center items-center gap-2.5">
                    <Link href="/dashboard">
                        <Button variant="outline" size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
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
                        <Button size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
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
                class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-xs font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-2"
            >
                <CheckCircle2 class="w-4 h-4 shrink-0" />
                <span>{{ flashSuccess }}</span>
            </div>
            <div
                v-if="flashError"
                class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-xs font-semibold text-rose-700 dark:text-rose-300"
            >
                {{ flashError }}
            </div>

            <!-- Tab Switcher: Jurnal Harian vs Narasi & Umpan Balik Mingguan -->
            <div class="inline-flex flex-wrap gap-1.5 p-1.5 rounded-2xl bg-muted/60 border border-border/60">
                <button
                    type="button"
                    @click="activeTab = 'daily'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
                    :class="activeTab === 'daily'
                        ? 'bg-background text-foreground shadow-xs border border-border/70'
                        : 'text-muted-foreground hover:text-foreground'"
                >
                    <BookOpen class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                    <span>Jurnal Harian Kelas</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'weekly'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
                    :class="activeTab === 'weekly'
                        ? 'bg-background text-foreground shadow-xs border border-border/70'
                        : 'text-muted-foreground hover:text-foreground'"
                >
                    <MessageSquareHeart class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    <span>Narasi & Feedback Mingguan</span>
                    <span
                        v-if="pendingFeedbackCount > 0"
                        class="px-1.5 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-bold leading-none"
                    >
                        {{ pendingFeedbackCount }}
                    </span>
                </button>
            </div>

            <!-- 3 Quick Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <!-- 1. Jurnal Terbit -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Jurnal Pembelajaran</span>
                        <BookOpen class="h-3.5 w-3.5 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.total_entries_month }} Entri</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Terverifikasi ustadzah sentra</p>
                    </div>
                </div>

                <!-- 2. Pembiasaan Ibadah -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Pembiasaan Ibadah & Adab</span>
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">{{ summary.prayer_habituation }}</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Sholat Dhuha & Doa Harian</p>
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
                        <p class="text-[11px] text-muted-foreground mt-0.5">Murojaah rutin pagi sentra</p>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- TAB 1: JURNAL HARIAN KELAS -->
            <!-- ============================================================== -->
            <div v-if="activeTab === 'daily'" class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs">
                <!-- Header Card dengan Filter Tahun Ajaran & Periode Sejajar di Pojok Kanan -->
                <div class="p-4 sm:p-5 border-b border-border/60 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Daftar Jurnal Pembelajaran Harian</h2>
                            <span v-if="classroomName" class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-primary/10 text-primary border border-primary/20">
                                {{ classroomName }}
                            </span>
                        </div>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            <span v-if="homeroomTeacherName">
                                Wali Kelas / Pengasuh: <strong class="text-foreground">{{ homeroomTeacherName }}</strong> &bull;
                            </span>
                            Catatan resmi kegiatan belajar sentra dan perkembangan ananda di kelas
                        </p>
                    </div>

                    <!-- Filter Bar: Rombel, Tahun Ajaran & Periode (Sejajar di Pojok Kanan) -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Dropdown Pilihan Rombel / Kelas (Untuk PAUD Multi-Rombel) -->
                        <div v-if="enrolledClassrooms && enrolledClassrooms.length > 1" class="flex items-center gap-1.5">
                            <label for="classroom-select" class="text-xs text-muted-foreground font-medium hidden sm:inline">
                                Rombel:
                            </label>
                            <select
                                id="classroom-select"
                                :value="selectedClassroomId"
                                @change="onClassroomChange"
                                class="h-9 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-semibold text-foreground shadow-xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                            >
                                <option v-for="cr in enrolledClassrooms" :key="cr.id" :value="cr.id">
                                    {{ cr.full_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Dropdown Tahun Ajaran -->
                        <div v-if="academicYears && academicYears.length > 0" class="flex items-center gap-1.5">
                            <label for="ay-select" class="text-xs text-muted-foreground font-medium hidden sm:inline">
                                Tahun Ajaran:
                            </label>
                            <select
                                id="ay-select"
                                :value="selectedAcademicYearId"
                                @change="onAcademicYearChange"
                                class="h-9 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-semibold text-foreground shadow-xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                            >
                                <option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                    {{ ay.name }} {{ ay.is_active ? '(Aktif)' : '' }}
                                </option>
                            </select>
                        </div>

                        <!-- Dropdown Periode (Bulan) -->
                        <div v-if="availableMonths && availableMonths.length > 0" class="flex items-center gap-1.5">
                            <label for="month-select" class="text-xs text-muted-foreground font-medium hidden sm:inline">
                                Periode:
                            </label>
                            <select
                                id="month-select"
                                :value="selectedMonth"
                                @change="onMonthChange"
                                class="h-9 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-semibold text-foreground shadow-xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                            >
                                <option v-for="m in availableMonths" :key="m.value" :value="m.value">
                                    {{ m.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Empty State jika belum ada jurnal pada periode terpilih -->
                <div v-if="journals.length === 0" class="p-10 text-center space-y-3">
                    <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                        <CalendarCheck class="w-6 h-6 text-muted-foreground/80" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-foreground">Belum Ada Jurnal Pembelajaran</h3>
                        <p class="text-xs text-muted-foreground max-w-md mx-auto">
                            Jurnal pembelajaran harian dicatat oleh ustadzah setelah kegiatan sentra selesai. Data jurnal ananda akan otomatis tampil setelah diisi oleh pihak sekolah.
                        </p>
                    </div>
                </div>

                <!-- Feed Entri Jurnal Harian -->
                <div v-else class="divide-y divide-border/50 p-4 sm:p-5 space-y-5">
                    <div
                        v-for="entry in journals"
                        :key="entry.id"
                        class="rounded-xl border border-border/60 bg-muted/10 p-4 sm:p-5 space-y-4 hover:bg-muted/20 transition-colors shadow-2xs"
                    >
                        <!-- Top Info: Tanggal, Waktu KBM, Tema, & Ustadzah Pengampu -->
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between pb-3 border-b border-border/50 gap-2">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-foreground">{{ entry.date }}</span>
                                    <span
                                        v-if="entry.time"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-muted text-[10px] font-semibold text-muted-foreground border border-border/50"
                                    >
                                        <Clock class="h-3 w-3" />
                                        <span>{{ entry.time }}</span>
                                    </span>
                                </div>
                                <h3 class="text-sm sm:text-base font-bold text-foreground leading-snug">
                                    {{ entry.theme }}
                                </h3>
                            </div>

                            <div class="text-left sm:text-right text-xs shrink-0 bg-card/60 sm:bg-transparent p-2.5 sm:p-0 rounded-lg border sm:border-0 border-border/40">
                                <div class="flex items-center sm:justify-end gap-1.5">
                                    <UserCheck class="h-3.5 w-3.5 text-muted-foreground shrink-0 sm:hidden" />
                                    <span class="font-bold text-foreground text-xs">{{ entry.teacher }}</span>
                                </div>
                                <span class="text-[11px] text-muted-foreground block">{{ entry.teacher_role }}</span>
                            </div>
                        </div>

                        <!-- Uraian Aktivitas Pembelajaran -->
                        <div class="space-y-2">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                                Uraian Kegiatan Pembelajaran & Sentra
                            </p>

                            <!-- Jika hanya ada 1 uraian teks panjang -->
                            <div
                                v-if="entry.activities.length === 1"
                                class="text-xs text-foreground/90 leading-relaxed whitespace-pre-line bg-card/60 p-3.5 rounded-xl border border-border/50"
                            >
                                {{ entry.activities[0] }}
                            </div>

                            <!-- Jika berbentuk poin-poin aktivitas -->
                            <ul v-else class="space-y-1.5 bg-card/60 p-3.5 rounded-xl border border-border/50">
                                <li
                                    v-for="(act, idx) in entry.activities"
                                    :key="idx"
                                    class="flex items-start gap-2 text-xs text-foreground/90"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shrink-0 mt-1.5"></span>
                                    <span class="leading-relaxed">{{ act }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Foto Dokumentasi KBM (Jika Ada) -->
                        <div v-if="entry.photo_url" class="space-y-1.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                                Foto Dokumentasi Kegiatan
                            </p>
                            <div
                                class="relative group cursor-pointer overflow-hidden rounded-xl border border-border/60 max-w-sm max-h-56 bg-muted/30"
                                @click="openPhotoModal(entry.photo_url, entry.theme, entry.date)"
                            >
                                <img
                                    :src="entry.photo_url"
                                    :alt="entry.theme"
                                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    loading="lazy"
                                />
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5 text-white text-xs font-semibold">
                                    <ZoomIn class="h-4 w-4" />
                                    <span>Lihat Foto Penuh</span>
                                </div>
                            </div>
                        </div>

                        <!-- Pembiasaan Ibadah Terlaksana -->
                        <div class="pt-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">
                                Pembiasaan Ibadah & Karakter Hari Ini
                            </p>
                            <div class="flex flex-wrap gap-1.5 text-xs">
                                <div
                                    v-for="item in entry.habituation"
                                    :key="item"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-card border border-border/60 text-foreground text-[11px] font-medium"
                                >
                                    <Check class="h-3 w-3 text-emerald-500" />
                                    <span>{{ item }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Khusus Ustadzah / Evaluasi -->
                        <div
                            v-if="entry.note"
                            class="p-3.5 rounded-xl bg-amber-500/10 border-l-3 border-amber-500 text-xs text-foreground/90 space-y-1"
                        >
                            <p class="font-bold text-foreground text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                <span>Catatan Ustadzah:</span>
                            </p>
                            <p class="leading-relaxed text-[11px] whitespace-pre-line text-foreground/90">
                                {{ entry.note }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- TAB 2: NARASI & FEEDBACK MINGGUAN PAUD -->
            <!-- ============================================================== -->
            <div v-else class="rounded-2xl border border-border/70 bg-card overflow-hidden shadow-xs">
                <div class="p-4 sm:p-5 border-b border-border/60 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Narasi Perkembangan & Feedback Mingguan</h2>
                            <span v-if="classroomName" class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                                {{ classroomName }}
                            </span>
                        </div>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Laporan mingguan personal ananda dari ustadzah dan kolom tanggapan dua arah wali murid
                        </p>
                    </div>

                    <div v-if="enrolledClassrooms && enrolledClassrooms.length > 1" class="flex items-center gap-1.5">
                        <label for="wf-classroom-select" class="text-xs text-muted-foreground font-medium hidden sm:inline">Rombel:</label>
                        <select
                            id="wf-classroom-select"
                            :value="selectedClassroomId"
                            @change="onClassroomChange"
                            class="h-9 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-semibold text-foreground shadow-xs cursor-pointer"
                        >
                            <option v-for="cr in enrolledClassrooms" :key="cr.id" :value="cr.id">
                                {{ cr.full_name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div v-if="weeklyFeedbacks.length === 0" class="p-10 text-center space-y-3">
                    <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                        <HeartHandshake class="w-6 h-6 text-muted-foreground/80" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-foreground">Belum Ada Narasi Mingguan</h3>
                        <p class="text-xs text-muted-foreground max-w-md mx-auto">
                            Wali kelas atau pendamping sentra belum menerbitkan catatan perkembangan mingguan untuk ananda pada rombel ini.
                        </p>
                    </div>
                </div>

                <div v-else class="p-4 sm:p-5 space-y-4">
                    <div
                        v-for="wf in weeklyFeedbacks"
                        :key="wf.id"
                        class="rounded-2xl border border-border/70 bg-muted/15 p-4 sm:p-5 space-y-4 shadow-2xs"
                    >
                        <!-- Header Pekan -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-border/50">
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-emerald-600/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                                        {{ wf.week_label }}
                                    </span>
                                    <span class="text-[11px] text-muted-foreground font-medium">{{ wf.classroom_name }}</span>
                                </div>
                                <p class="text-[11px] text-muted-foreground">Disusun oleh <strong class="text-foreground">{{ wf.teacher }}</strong></p>
                            </div>

                            <span
                                class="self-start sm:self-center px-2.5 py-1 rounded-full text-[10px] font-bold border"
                                :class="wf.parent_feedback
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25'
                                    : 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/25'"
                            >
                                {{ wf.parent_feedback ? 'Sudah Direspon Wali Murid' : 'Menunggu Tanggapan Anda' }}
                            </span>
                        </div>

                        <!-- Pencapaian Positif -->
                        <div v-if="wf.highlights" class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/25 flex items-start gap-2.5">
                            <Sparkles class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                            <div class="text-xs">
                                <p class="font-bold text-emerald-800 dark:text-emerald-300 text-[11px]">Momen & Pencapaian Positif Minggu Ini</p>
                                <p class="text-foreground font-medium mt-0.5">{{ wf.highlights }}</p>
                            </div>
                        </div>

                        <!-- Narasi Guru -->
                        <div class="space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Catatan Perkembangan di Sekolah</p>
                            <p class="text-xs text-foreground/90 leading-relaxed whitespace-pre-line bg-card p-3.5 rounded-xl border border-border/60">
                                {{ wf.teacher_narrative }}
                            </p>
                        </div>

                        <!-- Saran Stimulasi di Rumah -->
                        <div v-if="wf.home_suggestion" class="p-3.5 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-start gap-2.5">
                            <Home class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                            <div class="text-xs space-y-0.5">
                                <p class="font-bold text-blue-800 dark:text-blue-300 text-[11px]">Saran Pembiasaan / Stimulasi di Rumah</p>
                                <p class="text-foreground/90 leading-relaxed whitespace-pre-line">{{ wf.home_suggestion }}</p>
                            </div>
                        </div>

                        <!-- Feedback Orang Tua & Balasan Guru -->
                        <div class="pt-3 border-t border-border/50 space-y-3">
                            <!-- Tampilan Sudah Dibalas (dan tidak sedang mode edit) -->
                            <div v-if="wf.parent_feedback && editingFeedbackId !== wf.id" class="space-y-2.5">
                                <div class="p-3.5 rounded-xl bg-card border border-border/70 space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="text-[11px] font-bold text-foreground">Feedback Anda ({{ wf.parent_name || 'Wali Murid' }})</span>
                                            <span v-if="wf.parent_mood" class="px-2 py-0.5 rounded-md bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 text-[10px] font-semibold">
                                                {{ getMoodLabel(wf.parent_mood) }}
                                            </span>
                                        </div>
                                        <button
                                            v-if="!isAlumni"
                                            type="button"
                                            @click="editingFeedbackId = wf.id"
                                            class="text-[11px] font-semibold text-primary hover:underline cursor-pointer"
                                        >
                                            Ubah Tanggapan
                                        </button>
                                    </div>
                                    <p class="text-xs text-foreground/90 leading-relaxed whitespace-pre-line">{{ wf.parent_feedback }}</p>
                                    <p v-if="wf.parent_responded_at" class="text-[10px] text-muted-foreground">{{ wf.parent_responded_at }}</p>
                                </div>

                                <!-- Balasan Guru -->
                                <div v-if="wf.teacher_reply" class="ml-4 sm:ml-6 p-3.5 rounded-xl bg-emerald-500/10 border-l-3 border-emerald-500 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold text-emerald-800 dark:text-emerald-300">Balasan {{ wf.teacher }}</span>
                                        <span v-if="wf.teacher_replied_at" class="text-[10px] text-muted-foreground">{{ wf.teacher_replied_at }}</span>
                                    </div>
                                    <p class="text-xs text-foreground/90 leading-relaxed whitespace-pre-line">{{ wf.teacher_reply }}</p>
                                </div>
                            </div>

                            <!-- Form Kirim / Edit Tanggapan Ortu -->
                            <form v-else-if="!isAlumni" @submit.prevent="submitFeedback(wf)" class="p-3.5 rounded-xl bg-card border border-border/70 space-y-3">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-bold text-foreground">Kirim Feedback / Cerita Perkembangan di Rumah</p>
                                    <button
                                        v-if="wf.parent_feedback"
                                        type="button"
                                        @click="editingFeedbackId = null"
                                        class="text-[11px] text-muted-foreground hover:text-foreground cursor-pointer"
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
                                        @click="getFeedbackDraft(wf).parent_mood = m.value"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer"
                                        :class="getFeedbackDraft(wf).parent_mood === m.value
                                            ? 'bg-emerald-600 text-white border-emerald-600'
                                            : 'bg-muted/40 text-muted-foreground border-border/60 hover:bg-muted'"
                                    >
                                        {{ m.label }}
                                    </button>
                                </div>

                                <textarea
                                    v-model="getFeedbackDraft(wf).parent_feedback"
                                    rows="3"
                                    required
                                    placeholder="Bagikan kesan, perkembangan ananda saat di rumah, atau hal yang ingin didiskusikan dengan ustadzah..."
                                    class="w-full p-3 text-xs rounded-xl border border-border/70 bg-background text-foreground focus:outline-none focus:ring-1 focus:ring-emerald-500"
                                ></textarea>

                                <div class="flex justify-end">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        :disabled="submittingFeedbackId === wf.id"
                                        class="h-8.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold gap-1.5 cursor-pointer"
                                    >
                                        <Send class="w-3.5 h-3.5" />
                                        <span>{{ wf.parent_feedback ? 'Perbarui Feedback' : 'Kirim Feedback' }}</span>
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
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-xs p-4 animate-in fade-in duration-200 overscroll-contain"
                @click.self="closePhotoModal"
            >
            <div class="relative max-w-3xl w-full bg-card rounded-2xl overflow-hidden shadow-2xl border border-border/80 space-y-3 p-4 sm:p-5">
                <div class="flex items-center justify-between pb-2 border-b border-border/60">
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-foreground leading-snug">
                            {{ activePhotoModal.title }}
                        </h4>
                        <span class="text-[11px] text-muted-foreground">{{ activePhotoModal.date }}</span>
                    </div>
                    <button
                        type="button"
                        @click="closePhotoModal"
                        class="p-1.5 rounded-lg text-muted-foreground hover:text-foreground hover:bg-muted cursor-pointer transition-colors"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="max-h-[70vh] overflow-hidden rounded-xl flex items-center justify-center bg-muted/40">
                    <img
                        :src="activePhotoModal.url"
                        :alt="activePhotoModal.title"
                        class="max-h-[70vh] w-auto object-contain rounded-lg"
                    />
                </div>

                <div class="flex justify-end pt-1">
                    <Button
                        variant="outline"
                        size="sm"
                        @click="closePhotoModal"
                        class="rounded-xl h-8.5 text-xs font-semibold cursor-pointer"
                    >
                        Tutup
                    </Button>
                </div>
            </div>
        </div>
        </Teleport>
    </div>
</template>
