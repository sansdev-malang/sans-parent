<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    ExternalLink,
    ShieldCheck,
    BookOpen,
    Sparkles,
    HeartHandshake,
    Award,
    Activity,
    Heart,
    UserCheck,
    CheckCircle2,
    Info,
    Calendar,
    Flame,
    Eye,
    School,
    GraduationCap,
    Clock,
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
                title: 'Rapor Digital Resmi',
                href: '/reports',
            },
        ],
    },
});

interface PaudReportData {
    has_data: boolean;
    status: string;
    status_label: string;
    element_religion?: string | null;
    element_identity?: string | null;
    element_literacy_steam?: string | null;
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
    tahfizh_scores?: Record<string, any>;
    tathbiq_scores?: Record<string, any>;
}

interface Extracurricular {
    name: string;
    predicate: string;
    note: string;
}

interface Subject {
    name: string;
    score: number;
    predicate: string;
    achievement: string;
}

interface ReportSummary {
    academic_year: string;
    semester: string;
    curriculum: string;
    headmaster_name: string;
    homeroom_teacher: string;
    homeroom_note: string;
    verification_code: string;
    validated_at: string;
    print_url?: string | null;
}

interface SemesterOption {
    value: string;
    label: string;
}

interface Props {
    unit: 'paud' | 'sd' | 'smp';
    paudReport?: PaudReportData | null;
    mengajiReport?: MengajiReportData | null;
    subjects: Subject[];
    extracurriculars: Extracurricular[];
    reportSummary: ReportSummary;
    selectedSemester: string;
    availableSemesters: SemesterOption[];
}

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

// Active Tab for SD & SMP (mengaji vs akademik)
const activeTab = ref<'mengaji' | 'akademik'>('mengaji');

const onSemesterChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/reports',
        { semester: target.value },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Rapor Digital Resmi - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-5 lg:p-6 max-w-6xl mx-auto w-full font-sans">
        <!-- Header Identitas Siswa & Semester -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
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
                        <span>{{ activeStudent?.classroom || 'Rombel Aktif' }}</span>
                        <span>&bull;</span>
                        <span>NIS: <strong class="text-foreground">{{ activeStudent?.nis }}</strong></span>
                        <span v-if="activeStudent?.nisn">&bull;</span>
                        <span v-if="activeStudent?.nisn">NISN: {{ activeStudent.nisn }}</span>
                    </p>
                </div>
            </div>

            <!-- Filter Semester Dropdown -->
            <div class="flex items-center gap-2 shrink-0">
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

        <!-- Official Report Download Card -->
        <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2 text-[11px] font-semibold text-muted-foreground flex-wrap">
                    <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-bold">
                        <ShieldCheck class="size-3.5" />
                        Disahkan Digital Resmi
                    </span>
                    <span>&bull;</span>
                    <span>{{ reportSummary.curriculum }}</span>
                </div>
                <h2 class="text-base sm:text-lg font-extrabold text-foreground tracking-tight">
                    Dokumen Rapor {{ reportSummary.semester }} (TA {{ reportSummary.academic_year }})
                </h2>
                <p class="text-[11px] text-muted-foreground">
                    Kode Validasi: <code class="font-mono text-foreground font-semibold px-1 rounded bg-muted/50">{{ reportSummary.verification_code }}</code>
                    &bull; Tanggal Pengesahan: {{ reportSummary.validated_at }}
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <a
                    v-if="reportSummary.print_url"
                    :href="reportSummary.print_url"
                    target="_blank"
                    class="shrink-0"
                >
                    <Button variant="outline" size="sm" class="h-9 px-3.5 rounded-xl font-semibold gap-1.5 shadow-2xs cursor-pointer text-xs">
                        <Eye class="size-3.5 text-primary" />
                        <span>Pratinjau PDF</span>
                    </Button>
                </a>

                <a
                    href="/reports/download"
                    target="_blank"
                    class="shrink-0"
                >
                    <Button size="sm" class="h-9 px-4 rounded-xl font-bold gap-1.5 shadow-xs cursor-pointer text-xs">
                        <ArrowDownToLine class="size-3.5" />
                        <span>Unduh Dokumen</span>
                    </Button>
                </a>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- VIEW KHUSUS UNIT PAUD (KURIKULUM MERDEKA & EKSTRA)         -->
        <!-- ========================================================= -->
        <template v-if="unit === 'paud'">
            <!-- 3 Elemen Capaian Pembelajaran Kurikulum Merdeka -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm sm:text-base font-extrabold text-foreground tracking-tight">
                            Capaian Pembelajaran (Kurikulum Merdeka PAUD)
                        </h2>
                        <p class="text-[11px] text-muted-foreground">
                            Narasi deskriptif perkembangan nilai agama, karakter mandiri, serta literasi sains anak.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <!-- Elemen 1: Nilai Agama & Budi Pekerti -->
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
                                {{ paudReport?.element_religion || 'Ananda menunjukkan antusiasme yang sangat baik dalam kegiatan doa harian, mengenali adab islami, serta gemar melafalkan surat pendek dan hafalan doa sehari-hari.' }}
                            </p>
                        </div>
                        <div class="pt-2 border-t border-emerald-500/20 text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">
                            Berkembang Sangat Baik (BSB)
                        </div>
                    </div>

                    <!-- Elemen 2: Jati Diri & Motorik -->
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
                                {{ paudReport?.element_identity || 'Ananda menunjukkan kemandirian saat memakai sepatu dan merapikan mainan, berani berekspresi di depan teman, serta aktif bergotong royong dalam permainan kelompok.' }}
                            </p>
                        </div>
                        <div class="pt-2 border-t border-blue-500/20 text-[10px] font-bold text-blue-700 dark:text-blue-400 uppercase tracking-wider">
                            Berkembang Sesuai Harapan (BSH)
                        </div>
                    </div>

                    <!-- Elemen 3: Dasar Literasi & STEAM -->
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
                                {{ paudReport?.element_literacy_steam || 'Ananda mampu mengenal simbol huruf awal, menceritakan kembali kisah bergambar, membedakan ukuran dan bentuk bangun, serta rasa ingin tahu tinggi saat eksperimen sains sederhana.' }}
                            </p>
                        </div>
                        <div class="pt-2 border-t border-purple-500/20 text-[10px] font-bold text-purple-700 dark:text-purple-400 uppercase tracking-wider">
                            Berkembang Sangat Baik (BSB)
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tumbuh Kembang, Kesehatan & Ekstrakurikuler -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <!-- Tumbuh Kembang & Kesehatan (lg:col-span-5) -->
                <div class="lg:col-span-5 rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3.5 shadow-2xs">
                    <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                        <div class="flex items-center gap-2">
                            <Activity class="size-4 text-emerald-600 dark:text-emerald-400" />
                            <h3 class="text-xs sm:text-sm font-bold text-foreground">Tumbuh Kembang & Kesehatan</h3>
                        </div>
                        <span class="text-[10px] font-medium text-muted-foreground">Pemeriksaan Berkala</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="p-2.5 rounded-xl bg-muted/40 border border-border/50">
                            <span class="text-[10px] text-muted-foreground block font-medium">Tinggi Badan</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport?.growth_height || '108' }} <small class="text-[10px] font-normal text-muted-foreground">cm</small></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-muted/40 border border-border/50">
                            <span class="text-[10px] text-muted-foreground block font-medium">Berat Badan</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport?.growth_weight || '18.5' }} <small class="text-[10px] font-normal text-muted-foreground">kg</small></span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-muted/40 border border-border/50">
                            <span class="text-[10px] text-muted-foreground block font-medium">Lingkar Kepala</span>
                            <span class="text-sm font-black text-foreground">{{ paudReport?.growth_head_circ || '50' }} <small class="text-[10px] font-normal text-muted-foreground">cm</small></span>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-muted/30 border border-border/50 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Catatan Medis / Kebiasaan:</span>
                        <p class="text-xs text-foreground/90 leading-relaxed">
                            {{ paudReport?.health_notes || 'Pendengaran, penglihatan, dan kebersihan kuku terawat dengan baik. Ananda aktif dan memiliki nafsu makan sehat.' }}
                        </p>
                    </div>
                </div>

                <!-- Ekstrakurikuler & Refleksi Guru (lg:col-span-7) -->
                <div class="lg:col-span-7 space-y-4">
                    <!-- Ekstrakurikuler -->
                    <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                            <div class="flex items-center gap-2">
                                <Award class="size-4 text-purple-600 dark:text-purple-400" />
                                <h3 class="text-xs sm:text-sm font-bold text-foreground">Kegiatan Ekstrakurikuler Pilihan</h3>
                            </div>
                            <span class="text-[10px] font-medium text-muted-foreground">Pengembangan Minat & Bakat</span>
                        </div>

                        <div v-if="extracurriculars && extracurriculars.length > 0" class="divide-y divide-border/50">
                            <div
                                v-for="(ex, index) in extracurriculars"
                                :key="index"
                                class="py-2.5 first:pt-0 last:pb-0 space-y-0.5"
                            >
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-foreground">{{ ex.name }}</span>
                                    <span class="text-[11px] font-bold text-purple-700 dark:text-purple-300 px-2 py-0.5 rounded-full bg-purple-500/10 border border-purple-500/20">
                                        {{ ex.predicate }}
                                    </span>
                                </div>
                                <p class="text-xs text-muted-foreground leading-relaxed">{{ ex.note }}</p>
                            </div>
                        </div>
                        <div v-else class="space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-foreground">Renang & Motorik Air</span>
                                <span class="text-[11px] font-bold text-purple-700 dark:text-purple-300 px-2 py-0.5 rounded-full bg-purple-500/10 border border-purple-500/20">
                                    Berkembang Sangat Baik
                                </span>
                            </div>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                Ananda memiliki keberanian meluncur mandiri di air dan mengikuti instruksi pelatih dengan gembira.
                            </p>
                        </div>
                    </div>

                    <!-- Refleksi Pendidik -->
                    <div class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-2 shadow-2xs">
                        <div class="flex items-center gap-2 pb-2 border-b border-border/60">
                            <UserCheck class="size-4 text-primary" />
                            <h3 class="text-xs sm:text-sm font-bold text-foreground">Refleksi Pendidik & Pengasuhan</h3>
                        </div>
                        <p class="text-xs text-foreground/90 leading-relaxed italic">
                            "{{ paudReport?.teacher_reflection || reportSummary.homeroom_note }}"
                        </p>
                        <div class="pt-2 text-[11px] text-muted-foreground flex items-center justify-between">
                            <span>Wali Kelas: <strong class="text-foreground">{{ reportSummary.homeroom_teacher }}</strong></span>
                            <span>Kepala PAUD: <strong class="text-foreground">{{ reportSummary.headmaster_name }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================= -->
        <!-- VIEW KHUSUS UNIT SD & SMP (RAPOR MENGAJI & AKADEMIK)      -->
        <!-- ========================================================= -->
        <template v-else>
            <!-- Tab Switcher (Mengaji vs Akademik) -->
            <div class="flex items-center gap-2 border-b border-border/70 pb-1">
                <button
                    type="button"
                    @click="activeTab = 'mengaji'"
                    :class="[
                        'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer',
                        activeTab === 'mengaji'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                    ]"
                >
                    <BookOpen class="size-4" />
                    <span>Rapor Mengaji (Bilqolam & Keislaman)</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'akademik'"
                    :class="[
                        'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer',
                        activeTab === 'akademik'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'
                    ]"
                >
                    <GraduationCap class="size-4" />
                    <span>Rapor Mata Pelajaran (Akademik)</span>
                </button>
            </div>

            <!-- TAB 1: RAPOR MENGAJI (BILQOLAM) -->
            <div v-if="activeTab === 'mengaji'" class="space-y-4">
                <!-- Info Kelompok Mengaji & Pengampu -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Kelompok Halaqah</span>
                        <div class="text-sm font-extrabold text-foreground truncate">
                            {{ mengajiReport?.group_name || 'Halaqah An-Nur' }}
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Shift & Waktu</span>
                        <div class="text-sm font-extrabold text-foreground truncate">
                            {{ mengajiReport?.shift || 'Shift 1' }}
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Jilid / Target Saat Ini</span>
                        <div class="text-sm font-extrabold text-teal-600 dark:text-teal-400 truncate">
                            {{ mengajiReport?.active_jilid || 'Bilqolam Jilid 2' }}
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-card border border-border/70 shadow-2xs space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">Guru GPQ Pembimbing</span>
                        <div class="text-sm font-extrabold text-foreground truncate">
                            {{ mengajiReport?.gpq_teacher_name || 'Ustadzah Pembimbing' }}
                        </div>
                    </div>
                </div>

                <!-- Capaian Asesmen Mengaji & Catatan Guru (2-Col Grid) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <!-- Skor Capaian (lg:col-span-6) -->
                    <div class="lg:col-span-6 rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-4 shadow-2xs">
                        <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                            <div class="flex items-center gap-2">
                                <Sparkles class="size-4 text-teal-600 dark:text-teal-400" />
                                <h3 class="text-xs sm:text-sm font-bold text-foreground">Asesmen Bacaan Al-Qur'an (Bilqolam)</h3>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-700 dark:text-teal-300 border border-teal-500/20">
                                Metode Bilqolam
                            </span>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 rounded-xl bg-muted/30 border border-border/50 text-xs">
                                <div>
                                    <span class="font-bold text-foreground block">Tajwid & Kaidah Bacaan</span>
                                    <span class="text-[11px] text-muted-foreground">Ketepatan hukum tajwid nun sukun, mad, dan waqaf</span>
                                </div>
                                <span class="text-sm font-black text-foreground font-mono">
                                    {{ mengajiReport?.score_tajwid || 'A (Sangat Baik)' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between p-3 rounded-xl bg-muted/30 border border-border/50 text-xs">
                                <div>
                                    <span class="font-bold text-foreground block">Fashahah & Kelancaran</span>
                                    <span class="text-[11px] text-muted-foreground">Kefasihan pelafalan makharijul huruf & kelancaran ayat</span>
                                </div>
                                <span class="text-sm font-black text-foreground font-mono">
                                    {{ mengajiReport?.score_fashahah || 'A (Fasih)' }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between p-3 rounded-xl bg-muted/30 border border-border/50 text-xs">
                                <div>
                                    <span class="font-bold text-foreground block">Lagu & Irama Tartil</span>
                                    <span class="text-[11px] text-muted-foreground">Penjiwaan nada tartil Bilqolam secara tenang</span>
                                </div>
                                <span class="text-sm font-black text-foreground font-mono">
                                    {{ mengajiReport?.score_lagu || 'B+ (Baik)' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Pembimbing GPQ & PAI (lg:col-span-6) -->
                    <div class="lg:col-span-6 rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-4 shadow-2xs">
                        <div class="flex items-center justify-between pb-2.5 border-b border-border/60">
                            <div class="flex items-center gap-2">
                                <HeartHandshake class="size-4 text-primary" />
                                <h3 class="text-xs sm:text-sm font-bold text-foreground">Bimbingan & Catatan Pembina</h3>
                            </div>
                            <span class="text-[10px] font-medium text-muted-foreground">Evaluasi Karakter Islami</span>
                        </div>

                        <!-- Catatan GPQ -->
                        <div class="p-3.5 rounded-xl bg-teal-50/50 dark:bg-teal-950/20 border border-teal-500/20 space-y-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-teal-800 dark:text-teal-300 block">
                                Catatan Guru GPQ (Pengajar Al-Qur'an):
                            </span>
                            <p class="text-xs text-foreground/90 leading-relaxed italic">
                                "{{ mengajiReport?.notes_gpq || 'Alhamdulillah, ananda menunjukkan semangat mengaji yang luar biasa, tajwid tertib, dan tartil dalam membaca ayat Al-Qur\'an.' }}"
                            </p>
                            <span class="text-[10px] text-muted-foreground block text-right pt-1">
                                — {{ mengajiReport?.gpq_teacher_name || 'Guru GPQ' }}
                            </span>
                        </div>

                        <!-- Catatan Guru PAI -->
                        <div class="p-3.5 rounded-xl bg-blue-50/50 dark:bg-blue-950/20 border border-blue-500/20 space-y-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-800 dark:text-blue-300 block">
                                Catatan Guru Pendidikan Agama Islam (PAI):
                            </span>
                            <p class="text-xs text-foreground/90 leading-relaxed italic">
                                "{{ mengajiReport?.notes_pai || 'Ananda aktif dalam praktik ibadah sholat dhuha dan dhuhur berjamaah serta istiqomah menghafal doa sehari-hari.' }}"
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: RAPOR AKADEMIK (MATA PELAJARAN) -->
            <div v-else class="space-y-4">
                <div v-if="subjects && subjects.length > 0" class="rounded-2xl border border-border/70 bg-card overflow-hidden shadow-2xs">
                    <div class="p-4 sm:p-5 border-b border-border/60">
                        <h2 class="text-sm sm:text-base font-bold text-foreground">Capaian Kompetensi Mata Pelajaran</h2>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Hasil asesmen sumatif intrakurikuler sesuai Kurikulum Sekolah
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-border/60 bg-muted/30 text-muted-foreground font-semibold text-[11px]">
                                    <th class="py-2.5 px-3 sm:px-4 w-1/4">Mata Pelajaran</th>
                                    <th class="py-2.5 px-3 text-center w-20">Nilai</th>
                                    <th class="py-2.5 px-3 w-32">Predikat</th>
                                    <th class="py-2.5 px-3 sm:px-4">Capaian Kompetensi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/50 text-foreground">
                                <tr
                                    v-for="(sub, idx) in subjects"
                                    :key="idx"
                                    class="hover:bg-muted/20 transition-colors"
                                >
                                    <td class="py-3 px-3 sm:px-4 font-semibold text-foreground align-top text-xs">
                                        {{ sub.name }}
                                    </td>
                                    <td class="py-3 px-3 text-center font-mono font-bold text-sm text-foreground align-top">
                                        {{ sub.score }}
                                    </td>
                                    <td class="py-3 px-3 font-medium text-emerald-600 dark:text-emerald-400 text-[11px] align-top whitespace-nowrap">
                                        {{ sub.predicate }}
                                    </td>
                                    <td class="py-3 px-3 sm:px-4 text-[11px] text-muted-foreground leading-relaxed align-top">
                                        {{ sub.achievement }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Callout jika penilaian akademik semester berjalan sedang diproses -->
                <div v-else class="rounded-2xl border border-border/70 bg-card p-6 text-center space-y-3 shadow-2xs">
                    <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary mx-auto flex items-center justify-center">
                        <GraduationCap class="size-6" />
                    </div>
                    <div class="max-w-md mx-auto space-y-1">
                        <h3 class="font-bold text-sm text-foreground">Penilaian Sumatif Sedang Berjalan</h3>
                        <p class="text-xs text-muted-foreground leading-relaxed">
                            Nilai raport akademik lengkap akan diterbitkan secara serentak pada agenda pembagian raport akhir semester. Saat ini Anda dapat memantau capaian pada tab <strong>Rapor Mengaji (Bilqolam)</strong>.
                        </p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
