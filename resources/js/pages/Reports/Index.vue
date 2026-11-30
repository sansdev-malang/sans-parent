<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowDownToLine,
    Calendar,
    CheckCircle2,
    Clock,
    FileText,
    GraduationCap,
    Info,
    ShieldCheck,
    Sparkles,
    UserCheck,
    X,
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

interface SemesterOption {
    value: string;
    label: string;
}

interface ReportItem {
    key: string;
    title: string;
    type_label: string;
    category: string;
    classroom: string;
    penanggung_jawab: string;
    description: string;
    file_format: string;
    is_available: boolean;
    status: string;
    status_label: string;
    is_confirmed: boolean;
    confirmed_at?: string | null;
    download_url: string;
}

interface Props {
    unit: 'paud' | 'sd' | 'smp';
    academicYear: string;
    availableAcademicYears: string[];
    selectedSemester: string;
    semesterLabel: string;
    availableSemesters: SemesterOption[];
    reports: ReportItem[];
}

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

// Modal Konfirmasi
const showConfirmModal = ref(false);
const activeReportToConfirm = ref<ReportItem | null>(null);
const isAgreed = ref(true);
const isSubmitting = ref(false);

const openConfirmModal = (report: ReportItem) => {
    if (!report.is_available) return;
    activeReportToConfirm.value = report;
    isAgreed.value = true;
    showConfirmModal.value = true;
};

const closeConfirmModal = () => {
    showConfirmModal.value = false;
    activeReportToConfirm.value = null;
};

// Filter change handlers
const onAcademicYearChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/reports',
        {
            academic_year: target.value,
            semester: props.selectedSemester,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const onSemesterChange = (semesterValue: string) => {
    router.get(
        '/reports',
        {
            academic_year: props.academicYear,
            semester: semesterValue,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// Eksekusi Konfirmasi & Unduh
const handleConfirmAndDownload = () => {
    if (!activeReportToConfirm.value || !isAgreed.value) return;

    isSubmitting.value = true;
    const report = activeReportToConfirm.value;

    router.post(
        '/reports/confirm',
        {
            academic_year: props.academicYear,
            semester: props.selectedSemester,
            report_key: report.key,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                // Trigger download file
                window.location.href = report.download_url;
                closeConfirmModal();
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        }
    );
};

// Download langsung jika sudah dikonfirmasi
const handleDirectDownload = (report: ReportItem) => {
    if (!report.is_available) return;
    window.location.href = report.download_url;
};
</script>

<template>
    <Head title="Rapor Digital - Portal Wali Murid" />

    <!-- Tampilan Konten Full Width (w-full) tanpa batas sempit -->
    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Identitas Murid -->
        <div class="flex flex-col md:flex-row md:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary font-black text-lg shrink-0 shadow-2xs">
                    {{ (activeStudent?.name || 'A').charAt(0) }}
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold tracking-tight text-foreground">
                            Rapor Digital
                        </h1>
                        <span
                            :class="[
                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider',
                                unit === 'paud' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20' :
                                unit === 'smp' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-400 border border-purple-500/20' :
                                'bg-blue-500/10 text-blue-700 dark:text-blue-400 border border-blue-500/20'
                            ]"
                        >
                            {{ activeStudent?.unit_label || (unit === 'paud' ? 'PAUD Anak Saleh' : unit === 'smp' ? 'SMP Anak Saleh' : 'SD Anak Saleh') }}
                        </span>
                    </div>
                    <p class="text-xs text-muted-foreground flex items-center gap-2 flex-wrap">
                        <span>Ananda: <strong class="text-foreground font-semibold">{{ activeStudent?.name }}</strong></span>
                        <span>&bull;</span>
                        <span>NIS: <strong class="text-foreground font-semibold">{{ activeStudent?.nis }}</strong></span>
                        <span>&bull;</span>
                        <span>{{ activeStudent?.classroom || 'Kelas' }}</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Baris Filter: Tab Semester (Kiri) & Filter Tahun Ajaran (Kanan Sejajar) -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 p-3 rounded-2xl bg-muted/30 border border-border/60">
            <!-- Pilihan Semester (Tabs/Pills) -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5 shrink-0">
                    <Calendar class="size-3.5 text-primary" />
                    <span>Semester:</span>
                </span>
                <div class="inline-flex p-1 rounded-xl bg-background border border-border/70 shadow-2xs gap-1 flex-wrap">
                    <button
                        v-for="s in availableSemesters"
                        :key="s.value"
                        type="button"
                        @click="onSemesterChange(s.value)"
                        :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer',
                            selectedSemester === s.value
                                ? 'bg-primary text-primary-foreground shadow-2xs'
                                : 'text-muted-foreground hover:text-foreground hover:bg-muted/40'
                        ]"
                    >
                        {{ s.label }}
                    </button>
                </div>
            </div>

            <!-- Filter Tahun Ajaran di Pojok Kanan Sejajar -->
            <div class="flex items-center gap-2 shrink-0 self-start lg:self-auto">
                <label for="ay-select" class="text-xs font-bold text-muted-foreground whitespace-nowrap">Tahun Ajaran:</label>
                <div class="relative">
                    <select
                        id="ay-select"
                        :value="academicYear"
                        @change="onAcademicYearChange"
                        class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-bold text-foreground shadow-2xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                    >
                        <option v-for="ay in availableAcademicYears" :key="ay" :value="ay">
                            TA {{ ay }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Banner Info Periode -->
        <div class="p-4 rounded-2xl border border-primary/20 bg-primary/5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-start sm:items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-primary/15 text-primary flex items-center justify-center shrink-0">
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-foreground">
                        Dokumen Rapor &bull; {{ semesterLabel }} (TA {{ academicYear }})
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Tersedia informasi dokumen laporan capaian belajar ananda. Rapor yang telah diterbitkan dapat dikonfirmasi dan diunduh langsung.
                    </p>
                </div>
            </div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-background border border-border/80 text-foreground shrink-0 self-start sm:self-auto">
                <Sparkles class="size-3 text-amber-500" />
                <span>{{ reports.filter(r => r.is_available).length }} Dokumen Siap Unduh</span>
            </div>
        </div>

        <!-- Daftar Dokumen Rapor (Cards List) -->
        <div class="space-y-4">
            <div
                v-for="report in reports"
                :key="report.key"
                :class="[
                    'rounded-2xl border bg-card p-4 sm:p-5 shadow-xs transition-all space-y-4',
                    report.is_available
                        ? 'border-border/80 hover:border-primary/40'
                        : 'border-dashed border-border/70 bg-muted/10 opacity-95'
                ]"
            >
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <!-- Sisi Kiri: Ikon PDF & Detail Rapor -->
                    <div class="flex items-start gap-4">
                        <!-- PDF Badge Icon -->
                        <div
                            :class="[
                                'w-12 h-14 rounded-xl flex flex-col items-center justify-center shrink-0 shadow-2xs border',
                                report.is_available
                                    ? 'bg-rose-500/10 border-rose-500/20 text-rose-600 dark:text-rose-400'
                                    : 'bg-muted/40 border-border/60 text-muted-foreground'
                            ]"
                        >
                            <FileText class="size-6 mb-0.5" />
                            <span class="text-[9px] font-black uppercase tracking-wider">PDF</span>
                        </div>

                        <!-- Info Dokumen -->
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-muted text-muted-foreground uppercase tracking-wider">
                                    {{ report.category }}
                                </span>
                                <!-- Status Ketersediaan Badge Kecil -->
                                <span
                                    v-if="!report.is_available"
                                    class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/20"
                                >
                                    <Clock class="size-2.5" />
                                    <span>Belum Diterbitkan</span>
                                </span>
                            </div>

                            <h3 class="text-base sm:text-lg font-bold text-foreground">
                                {{ report.title }}
                            </h3>

                            <p class="text-xs text-muted-foreground leading-relaxed max-w-3xl">
                                {{ report.description }}
                            </p>

                            <!-- Meta Info: Rombel & Penanggung Jawab -->
                            <div class="flex items-center gap-3 pt-1 text-xs text-muted-foreground flex-wrap">
                                <span>Rombel/Layanan: <strong class="text-foreground font-semibold">{{ report.classroom }}</strong></span>
                                <span>&bull;</span>
                                <span>Penanggung Jawab: <strong class="text-foreground font-semibold">{{ report.penanggung_jawab }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Sisi Kanan: Status & Tombol Konfirmasi / Unduh -->
                    <div class="flex flex-col sm:items-end justify-between gap-3 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-border/40 min-w-[200px]">
                        <!-- Status Badge -->
                        <div>
                            <!-- Jika Rapor BELUM TERSEDIA -->
                            <span
                                v-if="!report.is_available"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-muted text-muted-foreground border border-border/60"
                            >
                                <AlertCircle class="size-3.5 text-amber-500" />
                                <span>Belum Tersedia</span>
                            </span>

                            <!-- Jika Rapor TERSEDIA & SUDAH DIKONFIRMASI -->
                            <span
                                v-else-if="report.is_confirmed"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20"
                            >
                                <CheckCircle2 class="size-3.5" />
                                <span>Telah Dikonfirmasi</span>
                            </span>

                            <!-- Jika Rapor TERSEDIA tapi BELUM DIKONFIRMASI -->
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/20"
                            >
                                <Clock class="size-3.5" />
                                <span>Menunggu Konfirmasi</span>
                            </span>
                        </div>

                        <!-- Catatan Waktu Konfirmasi jika sudah -->
                        <p v-if="report.is_available && report.is_confirmed && report.confirmed_at" class="text-[11px] text-muted-foreground sm:text-right">
                            Dikonfirmasi: {{ report.confirmed_at }}
                        </p>

                        <!-- Tombol Aksi -->
                        <div class="flex items-center gap-2">
                            <!-- KASUS 1: Rapor BELUM ADA -> TIDAK ADA TOMBOL KONFIRMASI & UNDUH -->
                            <div
                                v-if="!report.is_available"
                                class="text-xs text-muted-foreground italic bg-muted/40 px-3 py-1.5 rounded-xl border border-border/50"
                            >
                                Menunggu pengesahan guru
                            </div>

                            <!-- KASUS 2: Rapor ADA dan BELUM Dikonfirmasi -> Tombol Konfirmasi & Unduh -->
                            <Button
                                v-else-if="!report.is_confirmed"
                                type="button"
                                @click="openConfirmModal(report)"
                                size="sm"
                                class="h-9 px-4 rounded-xl font-bold text-xs gap-1.5 shadow-2xs cursor-pointer bg-primary text-primary-foreground hover:bg-primary/90"
                            >
                                <CheckCircle2 class="size-3.5" />
                                <span>Konfirmasi & Unduh</span>
                            </Button>

                            <!-- KASUS 3: Rapor ADA dan SUDAH Dikonfirmasi -> Tombol Unduh Langsung -->
                            <Button
                                v-else
                                type="button"
                                @click="handleDirectDownload(report)"
                                size="sm"
                                variant="outline"
                                class="h-9 px-4 rounded-xl font-bold text-xs gap-1.5 shadow-2xs cursor-pointer border-border/80 hover:bg-muted/40"
                            >
                                <ArrowDownToLine class="size-3.5 text-primary" />
                                <span>Unduh PDF</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jika Benar-benar Kosong -->
            <div v-if="reports.length === 0" class="text-center p-8 rounded-2xl border border-dashed border-border/80 bg-card space-y-2">
                <Info class="size-8 text-muted-foreground mx-auto" />
                <h3 class="text-sm font-bold text-foreground">Tidak Ada Dokumen Rapor</h3>
                <p class="text-xs text-muted-foreground">
                    Belum ada dokumen rapor yang terdaftar untuk periode semester ini.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Penerimaan Rapor -->
    <div
        v-if="showConfirmModal && activeReportToConfirm"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs transition-opacity"
    >
        <div class="relative w-full max-w-lg rounded-2xl bg-card border border-border/80 p-5 sm:p-6 shadow-xl space-y-4">
            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-3 border-b border-border/60">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <UserCheck class="size-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-foreground">
                            Konfirmasi Penerimaan Rapor
                        </h3>
                        <p class="text-xs text-muted-foreground">
                            Verifikasi resmi penerimaan berkas oleh Orang Tua / Wali Murid
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeConfirmModal"
                    class="p-1 rounded-lg text-muted-foreground hover:text-foreground hover:bg-muted/40 transition-colors"
                >
                    <X class="size-4" />
                </button>
            </div>

            <!-- Modal Content: Rincian Rapor -->
            <div class="space-y-3">
                <div class="p-3.5 rounded-xl bg-muted/30 border border-border/60 space-y-2 text-xs">
                    <div class="flex justify-between py-0.5 border-b border-border/40">
                        <span class="text-muted-foreground">Nama Ananda:</span>
                        <span class="font-bold text-foreground">{{ activeStudent?.name }}</span>
                    </div>
                    <div class="flex justify-between py-0.5 border-b border-border/40">
                        <span class="text-muted-foreground">Nomor Induk (NIS):</span>
                        <span class="font-bold font-mono text-foreground">{{ activeStudent?.nis }}</span>
                    </div>
                    <div class="flex justify-between py-0.5 border-b border-border/40">
                        <span class="text-muted-foreground">Dokumen Rapor:</span>
                        <span class="font-bold text-primary text-right">{{ activeReportToConfirm.title }}</span>
                    </div>
                    <div class="flex justify-between py-0.5 border-b border-border/40">
                        <span class="text-muted-foreground">Penanggung Jawab:</span>
                        <span class="font-semibold text-foreground text-right">{{ activeReportToConfirm.penanggung_jawab }}</span>
                    </div>
                    <div class="flex justify-between py-0.5">
                        <span class="text-muted-foreground">Periode Belajar:</span>
                        <span class="font-bold text-foreground">{{ semesterLabel }} (TA {{ academicYear }})</span>
                    </div>
                </div>

                <!-- Checkbox Pernyataan Konfirmasi -->
                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-primary/5 border border-primary/20 cursor-pointer">
                    <input
                        type="checkbox"
                        v-model="isAgreed"
                        class="mt-0.5 size-4 rounded border-border text-primary focus:ring-primary"
                    />
                    <span class="text-xs text-foreground/90 leading-relaxed font-medium">
                        Saya selaku Orang Tua / Wali Murid mengonfirmasi telah menerima dan memeriksa dokumen laporan hasil belajar resmi ananda.
                    </span>
                </label>
            </div>

            <!-- Modal Footer -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-border/60">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="closeConfirmModal"
                    class="h-9 px-4 rounded-xl text-xs font-semibold cursor-pointer"
                >
                    Batal
                </Button>
                <Button
                    type="button"
                    size="sm"
                    :disabled="!isAgreed || isSubmitting"
                    @click="handleConfirmAndDownload"
                    class="h-9 px-4 rounded-xl text-xs font-bold gap-1.5 shadow-xs cursor-pointer bg-primary text-primary-foreground hover:bg-primary/90"
                >
                    <ArrowDownToLine class="size-3.5" />
                    <span>{{ isSubmitting ? 'Memproses...' : 'Konfirmasi & Unduh PDF' }}</span>
                </Button>
            </div>
        </div>
    </div>
</template>
