<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    Activity,
    ArrowDownToLine,
    Award,
    BookOpen,
    Brain,
    Calendar,
    CheckCircle2,
    Clock,
    Eye,
    FileSpreadsheet,
    Flame,
    GraduationCap,
    Heart,
    HeartHandshake,
    Info,
    Layers,
    School,
    ShieldCheck,
    Sparkles,
    Star,
    TrendingUp,
    UserCheck,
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
                title: 'Rapor Digital',
                href: '/reports',
            },
        ],
    },
});

interface EnrolledClassroom {
    id: number;
    name: string;
    type: 'reguler' | 'daycare' | 'tpq';
    label: string;
    sub_unit: string;
}

interface SemesterOption {
    value: string;
    label: string;
}

interface PaudReportData {
    classroom_type: 'reguler' | 'daycare' | 'tpq';
    classroom_name: string;
    status: string;
    status_label: string;
    element_religion?: string | null;
    element_identity?: string | null;
    element_literacy_steam?: string | null;
    p5_project_name?: string | null;
    p5_narrative?: string | null;
    daycare_narrative?: string | null;
    habits?: Array<{ label: string; value: string }>;
    tpq_jilid?: string | null;
    tpq_surah?: string | null;
    tpq_hadith_doa?: string | null;
    tpq_narrative?: string | null;
    scores?: Array<{ materi: string; score: number; predicate: string }>;
    growth_height?: number | string | null;
    growth_weight?: number | string | null;
    growth_head_circ?: number | string | null;
    health_notes?: string | null;
    teacher_reflection?: string | null;
    attendance?: {
        sick: number;
        permission: number;
        unexcused: number;
    };
}

interface PaudEkstraItem {
    id: number;
    name: string;
    type: string;
    coach_name: string;
    attendance_present: number;
    attendance_total: number;
    indicators: Record<string, string>;
    teacher_advice: string;
}

interface MengajiReportData {
    has_data: boolean;
    status: string;
    status_label: string;
    group_name: string;
    shift: string;
    location: string;
    active_jilid: string;
    gpq_teacher_name: string;
    notes_gpq?: string | null;
    notes_pai?: string | null;
    score_tajwid?: string | number | null;
    score_fashahah?: string | number | null;
    score_lagu?: string | number | null;
    tahfizh_scores?: Array<{ surah: string; status: string; score: number }>;
    tathbiq_scores?: Array<{ materi: string; predicate: string }>;
}

interface ReportSummary {
    academic_year: string;
    semester: string;
    report_title: string;
    curriculum: string;
    headmaster_name: string;
    homeroom_teacher: string;
    verification_code: string;
    validated_at: string;
    download_url: string;
}

interface Props {
    unit: 'paud' | 'sd' | 'smp';
    reportType: 'reguler' | 'ekstra' | 'mengaji';
    enrolledClassrooms: EnrolledClassroom[];
    selectedClassroomId: number;
    activeClassroom: EnrolledClassroom;
    paudReport?: PaudReportData | null;
    paudEkstraReport?: PaudEkstraItem[];
    mengajiReport?: MengajiReportData | null;
    reportSummary: ReportSummary;
    selectedSemester: string;
    availableSemesters: SemesterOption[];
}

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

const onClassroomChange = (classroomId: number) => {
    router.get(
        '/reports',
        {
            classroom_id: classroomId,
            report_type: props.reportType,
            semester: props.selectedSemester,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const onReportTypeChange = (type: 'reguler' | 'ekstra') => {
    let sem = props.selectedSemester;
    if (type === 'ekstra' && (sem === 'PTS-1' || sem === 'PTS-2')) {
        sem = sem === 'PTS-2' ? 'PAT-2' : 'PAS-1';
    }
    router.get(
        '/reports',
        {
            classroom_id: props.selectedClassroomId,
            report_type: type,
            semester: sem,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const onSemesterChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/reports',
        {
            classroom_id: props.selectedClassroomId,
            report_type: props.reportType,
            semester: target.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Rapor Digital - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Identitas Siswa & Filter Periode -->
        <div class="flex flex-col md:flex-row md:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary font-black text-lg shrink-0 shadow-2xs">
                    {{ (activeStudent?.name || 'A').charAt(0) }}
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-bold tracking-tight text-foreground">
                            {{ activeStudent?.name }}
                        </h1>
                        <span
                            :class="[
                                'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider',
                                unit === 'paud' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20' :
                                unit === 'smp' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-400 border border-purple-500/20' :
                                'bg-blue-500/10 text-blue-700 dark:text-blue-400 border border-blue-500/20'
                            ]"
                        >
                            {{ activeStudent?.unit_label || (unit === 'paud' ? 'PAUD Anak Saleh' : unit === 'smp' ? 'SMP Anak Saleh' : 'SD Anak Saleh') }}
                        </span>
                    </div>
                    <p class="text-xs text-muted-foreground flex items-center gap-2 flex-wrap">
                        <span>{{ activeClassroom?.label || activeStudent?.classroom || 'Rombel Aktif' }}</span>
                        <span>&bull;</span>
                        <span>NIS: <strong class="text-foreground">{{ activeStudent?.nis }}</strong></span>
                        <span v-if="activeStudent?.nisn">&bull;</span>
                        <span v-if="activeStudent?.nisn">NISN: {{ activeStudent.nisn }}</span>
                    </p>
                </div>
            </div>

            <!-- Filter Controls: Tahun Ajaran & Semester Dropdown -->
            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <!-- Badge Tahun Ajaran -->
                <div class="h-9 px-3 rounded-xl border border-border/80 bg-muted/40 flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Calendar class="size-3.5 text-primary" />
                    <span class="font-semibold text-foreground font-sans">TA {{ reportSummary.academic_year }}</span>
                </div>

                <!-- Dropdown Semester -->
                <div class="flex items-center gap-1.5">
                    <label for="semester-select" class="text-xs text-muted-foreground sr-only">Pilih Semester</label>
                    <select
                        id="semester-select"
                        :value="selectedSemester"
                        @change="onSemesterChange"
                        class="h-9 rounded-xl border border-border/80 bg-card px-3 text-xs font-semibold text-foreground shadow-2xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                    >
                        <option v-for="s in availableSemesters" :key="s.value" :value="s.value">
                            {{ s.label }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- FILTER KHUSUS PAUD: MULTI-JENJANG & TIPE RAPOR            -->
        <!-- ========================================================= -->
        <div v-if="unit === 'paud'" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-2xl bg-muted/30 border border-border/60">
            <!-- Pilihan Jenjang/Rombel Siswa (Jika punya beberapa kelas) -->
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[11px] font-bold text-muted-foreground uppercase tracking-wider flex items-center gap-1">
                    <Layers class="size-3.5 text-primary" />
                    <span>Layanan / Jenjang:</span>
                </span>
                <div class="inline-flex p-1 rounded-xl bg-background border border-border/70 shadow-2xs gap-1">
                    <button
                        v-for="c in enrolledClassrooms"
                        :key="c.id"
                        type="button"
                        @click="onClassroomChange(c.id)"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer',
                            selectedClassroomId === c.id
                                ? 'bg-primary text-primary-foreground shadow-2xs'
                                : 'text-muted-foreground hover:text-foreground hover:bg-muted/40'
                        ]"
                    >
                        {{ c.label }}
                    </button>
                </div>
            </div>

            <!-- Switcher Tipe Rapor PAUD (Reguler vs Ekstrakurikuler) -->
            <div class="inline-flex p-1 rounded-xl bg-background border border-border/70 shadow-2xs gap-1 self-start sm:self-auto">
                <button
                    type="button"
                    @click="onReportTypeChange('reguler')"
                    :class="[
                        'inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer',
                        reportType === 'reguler'
                            ? 'bg-emerald-600 text-white shadow-2xs'
                            : 'text-muted-foreground hover:text-foreground hover:bg-muted/40'
                    ]"
                >
                    <BookOpen class="size-3.5" />
                    <span>Rapor Reguler</span>
                </button>
                <button
                    type="button"
                    @click="onReportTypeChange('ekstra')"
                    :class="[
                        'inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer',
                        reportType === 'ekstra'
                            ? 'bg-purple-600 text-white shadow-2xs'
                            : 'text-muted-foreground hover:text-foreground hover:bg-muted/40'
                    ]"
                >
                    <Award class="size-3.5" />
                    <span>Rapor Ekstrakurikuler</span>
                </button>
            </div>
        </div>

        <!-- Official Report Summary & Download Card -->
        <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2 text-[11px] font-semibold text-muted-foreground flex-wrap">
                    <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-bold">
                        <ShieldCheck class="size-3.5" />
                        Tervalidasi Digital
                    </span>
                    <span>&bull;</span>
                    <span>{{ reportSummary.curriculum }}</span>
                </div>
                <h2 class="text-base sm:text-lg font-extrabold text-foreground tracking-tight">
                    {{ reportSummary.report_title }} &bull; {{ reportSummary.semester }}
                </h2>
                <p class="text-[11px] text-muted-foreground">
                    Kode Validasi: <code class="font-mono text-foreground font-semibold px-1 rounded bg-muted/50">{{ reportSummary.verification_code }}</code>
                    &bull; Tanggal: {{ reportSummary.validated_at }}
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a
                    :href="reportSummary.download_url"
                    class="shrink-0"
                >
                    <Button size="sm" class="h-9 px-4 rounded-xl font-bold gap-1.5 shadow-xs cursor-pointer text-xs">
                        <ArrowDownToLine class="size-3.5" />
                        <span>Unduh Dokumen Rapor (PDF)</span>
                    </Button>
                </a>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- VIEW 1: PAUD - RAPOR EKSTRAKURIKULER                      -->
        <!-- ========================================================= -->
        <div v-if="unit === 'paud' && reportType === 'ekstra'" class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-foreground tracking-tight">
                        Capaian Kegiatan Ekstrakurikuler (Bakat & Minat)
                    </h2>
                    <p class="text-[11px] text-muted-foreground">
                        Penilaian aktivitas pengembangan potensi dan kreativitas anak di luar jam intrakurikuler.
                    </p>
                </div>
                <span class="text-[11px] font-semibold text-purple-700 dark:text-purple-300 px-2.5 py-0.5 rounded-full bg-purple-500/10 border border-purple-500/20">
                    {{ paudEkstraReport?.length || 0 }} Kegiatan Terdaftar
                </span>
            </div>

            <!-- List Kegiatan Ekstrakurikuler -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="item in paudEkstraReport"
                    :key="item.id"
                    class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3.5 shadow-2xs hover:border-purple-500/30 transition-colors"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-[10px] font-bold text-purple-600 dark:text-purple-400 uppercase tracking-wider block">
                                Ekstrakurikuler {{ item.type }}
                            </span>
                            <h3 class="text-base font-bold text-foreground">
                                {{ item.name }}
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                Pembina / Pelatih: <strong class="text-foreground font-medium">{{ item.coach_name }}</strong>
                            </p>
                        </div>

                        <!-- Kehadiran Badge -->
                        <div class="p-2 rounded-xl bg-muted/40 border border-border/50 text-right shrink-0">
                            <span class="text-[10px] text-muted-foreground block font-medium">Kehadiran</span>
                            <span class="text-xs font-black font-mono text-foreground">
                                {{ item.attendance_present }} / {{ item.attendance_total }} Sesi
                            </span>
                        </div>
                    </div>

                    <!-- Indikator Capaian -->
                    <div class="space-y-1.5 pt-1 border-t border-border/40">
                        <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider block">Indikator Penilaian:</span>
                        <div class="space-y-1">
                            <div
                                v-for="(grade, aspect) in item.indicators"
                                :key="aspect"
                                class="flex items-center justify-between text-xs p-1.5 rounded-lg bg-muted/20"
                            >
                                <span class="text-foreground/90 font-medium">{{ aspect }}</span>
                                <span class="font-bold text-[11px] text-emerald-600 dark:text-emerald-400">
                                    {{ grade }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Nasehat / Evaluasi Pembina -->
                    <div class="p-3 rounded-xl bg-purple-50/40 dark:bg-purple-950/20 border border-purple-500/20 text-xs text-foreground/90 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700 dark:text-purple-300 block">Catatan & Motivasi Pembina:</span>
                        <p class="leading-relaxed text-[11px] italic">
                            "{{ item.teacher_advice }}"
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- VIEW 2: PAUD - RAPOR REGULER (TK, DAYCARE, ATAU TPQ)       -->
        <!-- ========================================================= -->
        <template v-else-if="unit === 'paud' && reportType === 'reguler'">
            <!-- 2.A: TIPE KELAS DAYCARE / TPA -->
            <div v-if="paudReport?.classroom_type === 'daycare'" class="space-y-4">
                <div class="rounded-2xl border border-amber-500/20 bg-amber-50/30 dark:bg-amber-950/10 p-5 space-y-4 shadow-2xs">
                    <div class="flex items-center justify-between pb-3 border-b border-amber-500/20">
                        <div class="flex items-center gap-2">
                            <Heart class="size-5 text-amber-600" />
                            <h2 class="text-base font-bold text-foreground">
                                Rapor Pengasuhan & Tumbuh Kembang Daycare (TPA)
                            </h2>
                        </div>
                        <span class="text-xs font-bold text-amber-700 dark:text-amber-400">
                            {{ paudReport.classroom_name }}
                        </span>
                    </div>

                    <!-- Narasi Utama Daycare -->
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold text-muted-foreground uppercase tracking-wider block">Catatan Pengasuhan & Kebiasaan:</span>
                        <p class="text-xs text-foreground leading-relaxed text-justify bg-background/80 p-3.5 rounded-xl border border-border/60 shadow-2xs">
                            {{ paudReport.daycare_narrative }}
                        </p>
                    </div>

                    <!-- Aspek Kebiasaan Sehari-hari -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div
                            v-for="(h, idx) in paudReport.habits"
                            :key="idx"
                            class="p-3 rounded-xl bg-background/80 border border-border/60 space-y-0.5"
                        >
                            <span class="text-[11px] text-muted-foreground font-medium block">{{ h.label }}</span>
                            <span class="text-xs font-bold text-foreground">{{ h.value }}</span>
                        </div>
                    </div>

                    <!-- Kehadiran & Fisik Daycare -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center pt-2">
                        <div class="p-2.5 rounded-xl bg-background/80 border border-border/60">
                            <span class="text-[10px] text-muted-foreground block font-medium">Tinggi Badan</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport.growth_height }} cm</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-background/80 border border-border/60">
                            <span class="text-[10px] text-muted-foreground block font-medium">Berat Badan</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport.growth_weight }} kg</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-background/80 border border-border/60">
                            <span class="text-[10px] text-muted-foreground block font-medium">Sakit</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport.attendance?.sick || 0 }} Hari</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-background/80 border border-border/60">
                            <span class="text-[10px] text-muted-foreground block font-medium">Izin</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport.attendance?.permission || 0 }} Hari</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2.B: TIPE KELAS TPQ (MENGAJI) -->
            <div v-else-if="paudReport?.classroom_type === 'tpq'" class="space-y-4">
                <div class="rounded-2xl border border-emerald-500/20 bg-emerald-50/30 dark:bg-emerald-950/10 p-5 space-y-4 shadow-2xs">
                    <div class="flex items-center justify-between pb-3 border-b border-emerald-500/20">
                        <div class="flex items-center gap-2">
                            <BookOpen class="size-5 text-emerald-600" />
                            <h2 class="text-base font-bold text-foreground">
                                Rapor Pembelajaran Al-Qur'an (TPQ Anak Saleh)
                            </h2>
                        </div>
                        <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400">
                            {{ paudReport.classroom_name }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-background/80 border border-border/60 space-y-1">
                            <span class="text-[10px] font-bold text-muted-foreground uppercase">Jilid Mengaji</span>
                            <p class="text-sm font-black text-foreground">{{ paudReport.tpq_jilid }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-background/80 border border-border/60 space-y-1">
                            <span class="text-[10px] font-bold text-muted-foreground uppercase">Hafalan Surah</span>
                            <p class="text-xs font-semibold text-foreground leading-snug">{{ paudReport.tpq_surah }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-background/80 border border-border/60 space-y-1">
                            <span class="text-[10px] font-bold text-muted-foreground uppercase">Hadits & Doa</span>
                            <p class="text-xs font-semibold text-foreground leading-snug">{{ paudReport.tpq_hadith_doa }}</p>
                        </div>
                    </div>

                    <!-- Nilai Evaluasi TPQ -->
                    <div class="space-y-1.5">
                        <span class="text-xs font-bold text-muted-foreground uppercase tracking-wider block">Evaluasi Capaian TPQ:</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div
                                v-for="(sc, i) in paudReport.scores"
                                :key="i"
                                class="p-3 rounded-xl bg-background/80 border border-border/60 flex items-center justify-between"
                            >
                                <span class="text-xs font-medium text-foreground">{{ sc.materi }}</span>
                                <span class="text-xs font-bold text-emerald-600 font-mono">{{ sc.score }} ({{ sc.predicate }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-background/80 border border-border/60 space-y-1">
                        <span class="text-[10px] font-bold text-muted-foreground uppercase">Catatan Guru TPQ:</span>
                        <p class="text-xs text-foreground/90 leading-relaxed italic">
                            "{{ paudReport.tpq_narrative }}"
                        </p>
                    </div>
                </div>
            </div>

            <!-- 2.C: TIPE KELAS REGULER (TK / KB - KURIKULUM MERDEKA) -->
            <div v-else class="space-y-4">
                <!-- 3 Elemen Capaian Pembelajaran -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold text-foreground tracking-tight">
                                Capaian Pembelajaran Kurikulum Merdeka PAUD
                            </h2>
                            <p class="text-[11px] text-muted-foreground">
                                Narasi capaian nilai agama, karakter mandiri, serta literasi sains anak.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <!-- Elemen 1: NABP -->
                        <div class="rounded-2xl border border-emerald-500/20 bg-emerald-50/40 dark:bg-emerald-950/20 p-4 space-y-2 shadow-2xs flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                        <Sparkles class="size-4" />
                                    </div>
                                    <h3 class="font-bold text-xs text-emerald-950 dark:text-emerald-200">
                                        Nilai Agama & Budi Pekerti
                                    </h3>
                                </div>
                                <p class="text-xs text-foreground/90 leading-relaxed text-justify">
                                    {{ paudReport?.element_religion }}
                                </p>
                            </div>
                            <div class="pt-2 border-t border-emerald-500/20 text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">
                                Berkembang Sangat Baik (BSB)
                            </div>
                        </div>

                        <!-- Elemen 2: Jati Diri -->
                        <div class="rounded-2xl border border-blue-500/20 bg-blue-50/40 dark:bg-blue-950/20 p-4 space-y-2 shadow-2xs flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                        <HeartHandshake class="size-4" />
                                    </div>
                                    <h3 class="font-bold text-xs text-blue-950 dark:text-blue-200">
                                        Jati Diri & Kemandirian
                                    </h3>
                                </div>
                                <p class="text-xs text-foreground/90 leading-relaxed text-justify">
                                    {{ paudReport?.element_identity }}
                                </p>
                            </div>
                            <div class="pt-2 border-t border-blue-500/20 text-[10px] font-bold text-blue-700 dark:text-blue-400 uppercase tracking-wider">
                                Berkembang Sesuai Harapan (BSH)
                            </div>
                        </div>

                        <!-- Elemen 3: STEAM -->
                        <div class="rounded-2xl border border-purple-500/20 bg-purple-50/40 dark:bg-purple-950/20 p-4 space-y-2 shadow-2xs flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                        <BookOpen class="size-4" />
                                    </div>
                                    <h3 class="font-bold text-xs text-purple-950 dark:text-purple-200">
                                        Dasar Literasi & STEAM
                                    </h3>
                                </div>
                                <p class="text-xs text-foreground/90 leading-relaxed text-justify">
                                    {{ paudReport?.element_literacy_steam }}
                                </p>
                            </div>
                            <div class="pt-2 border-t border-purple-500/20 text-[10px] font-bold text-purple-700 dark:text-purple-400 uppercase tracking-wider">
                                Berkembang Sangat Baik (BSB)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Projek P5 & Tumbuh Kembang -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <!-- Projek Profil Pelajar Pancasila (P5) -->
                    <div class="lg:col-span-7 rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                            <div class="flex items-center gap-2">
                                <Award class="size-4 text-emerald-600 dark:text-emerald-400" />
                                <h3 class="text-xs sm:text-sm font-bold text-foreground">Projek Penguatan Profil Pelajar Pancasila (P5)</h3>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Kurikulum Merdeka</span>
                        </div>

                        <div class="space-y-1">
                            <h4 class="text-xs font-bold text-foreground">{{ paudReport?.p5_project_name }}</h4>
                            <p class="text-xs text-foreground/90 leading-relaxed text-justify">
                                {{ paudReport?.p5_narrative }}
                            </p>
                        </div>

                        <!-- Refleksi Pendidik -->
                        <div class="pt-2.5 border-t border-border/50 space-y-1">
                            <span class="text-[10px] font-bold text-muted-foreground uppercase">Refleksi & Catatan Wali Kelas:</span>
                            <p class="text-xs text-foreground/90 italic leading-relaxed">
                                "{{ paudReport?.teacher_reflection }}"
                            </p>
                        </div>
                    </div>

                    <!-- Fisik & Kehadiran -->
                    <div class="lg:col-span-5 rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                            <div class="flex items-center gap-2">
                                <Activity class="size-4 text-primary" />
                                <h3 class="text-xs sm:text-sm font-bold text-foreground">Fisik & Kehadiran Murid</h3>
                            </div>
                            <span class="text-[10px] text-muted-foreground">Semester Berjalan</span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="p-2.5 rounded-xl bg-muted/40 border border-border/50">
                                <span class="text-[10px] text-muted-foreground block font-medium">Tinggi Badan</span>
                                <span class="text-sm font-black text-foreground">{{ paudReport?.growth_height }} <small class="text-[10px] font-normal text-muted-foreground">cm</small></span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-muted/40 border border-border/50">
                                <span class="text-[10px] text-muted-foreground block font-medium">Berat Badan</span>
                                <span class="text-sm font-black text-foreground">{{ paudReport?.growth_weight }} <small class="text-[10px] font-normal text-muted-foreground">kg</small></span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-muted/40 border border-border/50">
                                <span class="text-[10px] text-muted-foreground block font-medium">Lingkar Kepala</span>
                                <span class="text-sm font-black text-foreground">{{ paudReport?.growth_head_circ }} <small class="text-[10px] font-normal text-muted-foreground">cm</small></span>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center pt-1">
                            <div class="p-2 rounded-xl bg-muted/20 border border-border/40">
                                <span class="text-[10px] text-muted-foreground block font-medium">Sakit</span>
                                <span class="text-xs font-bold text-foreground">{{ paudReport?.attendance?.sick || 0 }} Hari</span>
                            </div>
                            <div class="p-2 rounded-xl bg-muted/20 border border-border/40">
                                <span class="text-[10px] text-muted-foreground block font-medium">Izin</span>
                                <span class="text-xs font-bold text-foreground">{{ paudReport?.attendance?.permission || 0 }} Hari</span>
                            </div>
                            <div class="p-2 rounded-xl bg-muted/20 border border-border/40">
                                <span class="text-[10px] text-muted-foreground block font-medium">Alpa</span>
                                <span class="text-xs font-bold text-foreground">{{ paudReport?.attendance?.unexcused || 0 }} Hari</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================= -->
        <!-- VIEW 3: UNIT SD & SMP (RAPOR MENGAJI METODE BILQOLAM)      -->
        <!-- ========================================================= -->
        <div v-else class="space-y-4">
            <!-- Info Kelompok Mengaji & Pengampu -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Kelompok Halaqah</span>
                    <div class="text-sm font-extrabold text-foreground truncate">
                        {{ mengajiReport?.group_name }}
                    </div>
                    <span class="text-[11px] text-muted-foreground block truncate">{{ mengajiReport?.shift }}</span>
                </div>

                <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Capaian Jilid</span>
                    <div class="text-sm font-extrabold text-emerald-600 truncate">
                        {{ mengajiReport?.active_jilid }}
                    </div>
                    <span class="text-[11px] text-muted-foreground block truncate">Metode Bilqolam</span>
                </div>

                <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Guru Pembimbing GPQ</span>
                    <div class="text-sm font-extrabold text-foreground truncate">
                        {{ mengajiReport?.gpq_teacher_name }}
                    </div>
                    <span class="text-[11px] text-muted-foreground block truncate">{{ mengajiReport?.location }}</span>
                </div>

                <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Status Asesmen</span>
                    <div class="text-sm font-extrabold text-emerald-600 flex items-center gap-1.5">
                        <CheckCircle2 class="size-4" />
                        <span>{{ mengajiReport?.status_label }}</span>
                    </div>
                    <span class="text-[11px] text-muted-foreground block">Semester {{ reportSummary.semester }}</span>
                </div>
            </div>

            <!-- Penilaian Aspek Membaca Al-Qur'an (Tajwid, Fashahah, Lagu) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <div class="p-4 rounded-2xl border border-emerald-500/20 bg-emerald-50/30 dark:bg-emerald-950/20 flex items-center justify-between shadow-2xs">
                    <div class="space-y-0.5">
                        <span class="text-xs text-muted-foreground font-semibold">Penilaian Tajwid</span>
                        <h4 class="text-sm font-bold text-foreground">Kaidah Hukum Bacaan</h4>
                    </div>
                    <span class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">
                        {{ mengajiReport?.score_tajwid || 'A' }}
                    </span>
                </div>

                <div class="p-4 rounded-2xl border border-blue-500/20 bg-blue-50/30 dark:bg-blue-950/20 flex items-center justify-between shadow-2xs">
                    <div class="space-y-0.5">
                        <span class="text-xs text-muted-foreground font-semibold">Penilaian Fashahah</span>
                        <h4 class="text-sm font-bold text-foreground">Makharijul Huruf & Kelancaran</h4>
                    </div>
                    <span class="text-2xl font-black font-mono text-blue-600 dark:text-blue-400">
                        {{ mengajiReport?.score_fashahah || 'A' }}
                    </span>
                </div>

                <div class="p-4 rounded-2xl border border-purple-500/20 bg-purple-50/30 dark:bg-purple-950/20 flex items-center justify-between shadow-2xs">
                    <div class="space-y-0.5">
                        <span class="text-xs text-muted-foreground font-semibold">Penilaian Lagu / Irama</span>
                        <h4 class="text-sm font-bold text-foreground">Langgam Tartil Bilqolam</h4>
                    </div>
                    <span class="text-2xl font-black font-mono text-purple-600 dark:text-purple-400">
                        {{ mengajiReport?.score_lagu || 'B+' }}
                    </span>
                </div>
            </div>

            <!-- Rincian Hafalan Surah (Tahfizh) & Praktik Ibadah (Tathbiq) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Tahfizh Al-Qur'an (Juz 30) -->
                <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-2xs">
                    <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                        <div class="flex items-center gap-2">
                            <BookOpen class="size-4 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-xs sm:text-sm font-bold text-foreground">Capaian Tahfizh Al-Qur'an (Juz 30)</h3>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-600 uppercase">Target Tercapai</span>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="(t, idx) in mengajiReport?.tahfizh_scores"
                            :key="idx"
                            class="flex items-center justify-between p-2.5 rounded-xl bg-muted/20 border border-border/40 text-xs"
                        >
                            <span class="font-bold text-foreground">{{ t.surah }}</span>
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-semibold text-emerald-600 px-2 py-0.5 rounded-full bg-emerald-500/10">
                                    {{ t.status }}
                                </span>
                                <span class="font-mono font-bold text-foreground">{{ t.score }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tathbiq Ibadah & Doa Harian -->
                <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-2xs">
                    <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                        <div class="flex items-center gap-2">
                            <Sparkles class="size-4 text-blue-600 dark:text-blue-400" />
                            <h3 class="text-xs sm:text-sm font-bold text-foreground">Tathbiq Ibadah & Adab Keseharian</h3>
                        </div>
                        <span class="text-[10px] font-bold text-blue-600 uppercase">Karakter Islami</span>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="(tb, idx) in mengajiReport?.tathbiq_scores"
                            :key="idx"
                            class="flex items-center justify-between p-2.5 rounded-xl bg-muted/20 border border-border/40 text-xs"
                        >
                            <span class="font-bold text-foreground">{{ tb.materi }}</span>
                            <span class="text-[11px] font-semibold text-blue-600 px-2 py-0.5 rounded-full bg-blue-500/10">
                                {{ tb.predicate }}
                            </span>
                        </div>
                    </div>

                    <!-- Catatan Evaluasi GPQ -->
                    <div class="pt-2 border-t border-border/40 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Catatan Guru Pembimbing GPQ:</span>
                        <p class="text-xs text-foreground/90 leading-relaxed italic">
                            "{{ mengajiReport?.notes_gpq }}"
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
