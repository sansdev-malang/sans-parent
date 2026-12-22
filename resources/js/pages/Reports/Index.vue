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
import ModernSelect from '@/components/ModernSelect.vue';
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
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);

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
const onAcademicYearChange = (val: string | number) => {
    router.get(
        '/reports',
        {
            academic_year: val,
            semester: props.selectedSemester,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const onSemesterChange = (semesterValue: string) => {
    router.get(
        '/reports',
        {
            academic_year: props.academicYear,
            semester: semesterValue,
        },
        { preserveState: true, preserveScroll: true },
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
        },
    );
};

// Download langsung jika sudah dikonfirmasi
const handleDirectDownload = (report: ReportItem) => {
    if (!report.is_available) return;
    window.location.href = report.download_url;
};
</script>

<template>
    <Head title="Rapor Digital" />

    <!-- Tampilan Konten Full Width (w-full) tanpa batas sempit -->
    <div class="w-full flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Identitas Murid -->
        <div
            class="flex flex-col justify-between gap-4 border-b border-border/60 pb-4 md:flex-row md:items-center"
        >
            <div class="flex items-start gap-3.5">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/20 bg-primary/10 text-lg font-black text-primary shadow-2xs"
                >
                    {{ (activeStudent?.name || 'A').charAt(0) }}
                </div>
                <div class="space-y-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="text-xl font-bold tracking-tight text-foreground"
                        >
                            Rapor Digital
                        </h1>
                    </div>
                    <p
                        class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                    >
                        <strong class="font-semibold text-foreground">{{
                            activeStudent?.name
                        }}</strong>
                        <span>&bull;</span>
                        <span
                            >NIS:
                            <strong class="font-semibold text-foreground">{{
                                activeStudent?.nis
                            }}</strong></span
                        >
                        <span>&bull;</span>
                        <span>{{ activeStudent?.classroom || 'Kelas' }}</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Baris Filter: Tab Semester (Kiri) & Filter Tahun Ajaran (Kanan Sejajar) -->
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/60 bg-muted/30 p-3 lg:flex-row lg:items-center"
        >
            <!-- Pilihan Semester (Tabs/Pills) -->
            <div class="flex flex-wrap items-center gap-2.5">
                <span
                    class="flex shrink-0 items-center gap-1.5 text-xs font-bold tracking-wider text-muted-foreground uppercase"
                >
                    <Calendar class="size-3.5 text-primary" />
                    <span>Semester:</span>
                </span>
                <div
                    class="inline-flex flex-wrap gap-1 rounded-xl border border-border/70 bg-background p-1 shadow-2xs"
                >
                    <button
                        v-for="s in availableSemesters"
                        :key="s.value"
                        type="button"
                        @click="onSemesterChange(s.value)"
                        :class="[
                            'cursor-pointer rounded-lg px-3.5 py-1.5 text-xs font-bold transition-all',
                            selectedSemester === s.value
                                ? 'bg-primary text-primary-foreground shadow-2xs'
                                : 'text-muted-foreground hover:bg-muted/40 hover:text-foreground',
                        ]"
                    >
                        {{ s.label }}
                    </button>
                </div>
            </div>

            <!-- Filter Tahun Ajaran di Pojok Kanan Sejajar -->
            <div
                class="flex shrink-0 items-center gap-2 self-start lg:self-auto"
            >
                <label
                    for="ay-select"
                    class="text-xs font-bold whitespace-nowrap text-muted-foreground"
                    >Tahun Ajaran:</label
                >
                <ModernSelect
                    id="ay-select"
                    :model-value="academicYear"
                    :options="
                        availableAcademicYears.map((ay) => ({
                            value: ay,
                            label: `TA ${ay}`,
                        }))
                    "
                    trigger-class="w-auto min-w-[140px] bg-background border-border/80 font-bold"
                    @update:model-value="onAcademicYearChange"
                />
            </div>
        </div>

        <!-- Banner Info Periode -->
        <div
            class="flex flex-col justify-between gap-3 rounded-2xl border border-primary/20 bg-primary/5 p-4 shadow-2xs sm:flex-row sm:items-center"
        >
            <div class="flex items-start gap-3 sm:items-center">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-primary"
                >
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-foreground">
                        Dokumen Rapor &bull; {{ semesterLabel }} (TA
                        {{ academicYear }})
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Tersedia informasi dokumen laporan capaian belajar.
                        Rapor yang telah diterbitkan dapat dikonfirmasi dan
                        diunduh langsung.
                    </p>
                </div>
            </div>
            <div
                class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full border border-border/80 bg-background px-3 py-1 text-[11px] font-bold text-foreground sm:self-auto"
            >
                <Sparkles class="size-3 text-amber-500" />
                <span
                    >{{ reports.filter((r) => r.is_available).length }} Dokumen
                    Siap Unduh</span
                >
            </div>
        </div>

        <!-- Daftar Dokumen Rapor (Cards List) -->
        <div class="space-y-4">
            <div
                v-for="report in reports"
                :key="report.key"
                :class="[
                    'space-y-4 rounded-2xl border bg-card p-4 shadow-xs transition-all sm:p-5',
                    report.is_available
                        ? 'border-border/80 hover:border-primary/40'
                        : 'border-dashed border-border/70 bg-muted/10 opacity-95',
                ]"
            >
                <div
                    class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start"
                >
                    <!-- Sisi Kiri: Ikon PDF & Detail Rapor -->
                    <div class="flex items-start gap-4">
                        <!-- PDF Badge Icon -->
                        <div
                            :class="[
                                'flex h-14 w-12 shrink-0 flex-col items-center justify-center rounded-xl border shadow-2xs',
                                report.is_available
                                    ? 'border-rose-500/20 bg-rose-500/10 text-rose-600 dark:text-rose-400'
                                    : 'border-border/60 bg-muted/40 text-muted-foreground',
                            ]"
                        >
                            <FileText class="mb-0.5 size-6" />
                            <span
                                class="text-[9px] font-black tracking-wider uppercase"
                                >PDF</span
                            >
                        </div>

                        <!-- Info Dokumen -->
                        <div class="space-y-1">
                            <h3
                                class="text-base font-bold text-foreground sm:text-lg"
                            >
                                {{ report.title }}
                            </h3>

                            <p
                                class="max-w-3xl text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ report.description }}
                            </p>

                            <!-- Meta Info: Rombel -->
                            <div
                                class="flex flex-wrap items-center gap-3 pt-1 text-xs text-muted-foreground"
                            >
                                <span
                                    >Rombel/Layanan:
                                    <strong
                                        class="font-semibold text-foreground"
                                        >{{ report.classroom }}</strong
                                    ></span
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Sisi Kanan: Status & Tombol Konfirmasi / Unduh -->
                    <div
                        class="flex min-w-[200px] shrink-0 flex-col justify-between gap-3 border-t border-border/40 pt-2 sm:items-end sm:border-t-0 sm:pt-0"
                    >
                        <!-- Status Badge -->
                        <div>
                            <!-- Jika Rapor BELUM TERSEDIA -->
                            <span
                                v-if="!report.is_available"
                                class="inline-flex items-center gap-1.5 rounded-full border border-border/60 bg-muted px-3 py-1 text-xs font-bold text-muted-foreground"
                            >
                                <AlertCircle class="size-3.5 text-amber-500" />
                                <span>Belum Tersedia</span>
                            </span>

                            <!-- Jika Rapor TERSEDIA & SUDAH DIKONFIRMASI -->
                            <span
                                v-else-if="report.is_confirmed"
                                class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-1 text-xs font-bold text-emerald-700 dark:text-emerald-400"
                            >
                                <CheckCircle2 class="size-3.5" />
                                <span>Telah Dikonfirmasi</span>
                            </span>

                            <!-- Jika Rapor TERSEDIA tapi BELUM DIKONFIRMASI -->
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/20 bg-amber-500/10 px-3 py-1 text-xs font-bold text-amber-700 dark:text-amber-400"
                            >
                                <Clock class="size-3.5" />
                                <span>Menunggu Konfirmasi</span>
                            </span>
                        </div>

                        <!-- Catatan Waktu Konfirmasi jika sudah -->
                        <p
                            v-if="
                                report.is_available &&
                                report.is_confirmed &&
                                report.confirmed_at
                            "
                            class="text-[11px] text-muted-foreground sm:text-right"
                        >
                            Dikonfirmasi: {{ report.confirmed_at }}
                        </p>

                        <!-- Tombol Aksi -->
                        <div class="flex items-center gap-2">
                            <!-- KASUS 1: Rapor BELUM ADA -> TIDAK ADA TOMBOL KONFIRMASI & UNDUH -->
                            <div
                                v-if="!report.is_available"
                                class="rounded-xl border border-border/50 bg-muted/40 px-3 py-1.5 text-xs text-muted-foreground italic"
                            >
                                Menunggu pengesahan guru
                            </div>

                            <!-- KASUS 2: Rapor ADA dan BELUM Dikonfirmasi -> Tombol Konfirmasi & Unduh -->
                            <Button
                                v-else-if="!report.is_confirmed"
                                type="button"
                                @click="openConfirmModal(report)"
                                size="sm"
                                class="h-9 cursor-pointer gap-1.5 rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-2xs hover:bg-primary/90"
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
                                class="h-9 cursor-pointer gap-1.5 rounded-xl border-border/80 px-4 text-xs font-bold shadow-2xs hover:bg-muted/40"
                            >
                                <ArrowDownToLine
                                    class="size-3.5 text-primary"
                                />
                                <span>Unduh PDF</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jika Benar-benar Kosong -->
            <div
                v-if="reports.length === 0"
                class="space-y-2 rounded-2xl border border-dashed border-border/80 bg-card p-8 text-center"
            >
                <Info class="mx-auto size-8 text-muted-foreground" />
                <h3 class="text-sm font-bold text-foreground">
                    Tidak Ada Dokumen Rapor
                </h3>
                <p class="text-xs text-muted-foreground">
                    Belum ada dokumen rapor yang terdaftar untuk periode
                    semester ini.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Penerimaan Rapor -->
    <Teleport to="body">
        <div
            v-if="showConfirmModal && activeReportToConfirm"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 p-0 backdrop-blur-xs transition-opacity sm:items-center sm:p-4"
            @click.self="closeConfirmModal"
        >
            <div
                class="relative max-h-[90dvh] w-full max-w-lg animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-border/80 bg-card p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:p-6 sm:pb-6 sm:zoom-in-95"
            >
                <div
                    class="mx-auto -mt-1 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                ></div>
                <!-- Modal Header -->
                <div
                    class="flex items-start justify-between border-b border-border/60 pb-3"
                >
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                        >
                            <UserCheck class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-foreground">
                                Konfirmasi Penerimaan Rapor
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                Verifikasi resmi penerimaan berkas oleh Orang
                                Tua / Wali Murid
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="closeConfirmModal"
                        class="rounded-lg p-1 text-muted-foreground transition-colors hover:bg-muted/40 hover:text-foreground"
                    >
                        <X class="size-4" />
                    </button>
                </div>

                <!-- Modal Content: Rincian Rapor -->
                <div class="space-y-3">
                    <div
                        class="space-y-2 rounded-xl border border-border/60 bg-muted/30 p-3.5 text-xs"
                    >
                        <div
                            class="flex justify-between border-b border-border/40 py-0.5"
                        >
                            <span class="text-muted-foreground"
                                >Nama Siswa:</span
                            >
                            <span class="font-bold text-foreground">{{
                                activeStudent?.name
                            }}</span>
                        </div>
                        <div
                            class="flex justify-between border-b border-border/40 py-0.5"
                        >
                            <span class="text-muted-foreground"
                                >Nomor Induk (NIS):</span
                            >
                            <span class="font-mono font-bold text-foreground">{{
                                activeStudent?.nis
                            }}</span>
                        </div>
                        <div
                            class="flex justify-between border-b border-border/40 py-0.5"
                        >
                            <span class="text-muted-foreground"
                                >Dokumen Rapor:</span
                            >
                            <span class="text-right font-bold text-primary">{{
                                activeReportToConfirm.title
                            }}</span>
                        </div>
                        <div
                            class="flex justify-between border-b border-border/40 py-0.5"
                        >
                            <span class="text-muted-foreground"
                                >Rombel/Layanan:</span
                            >
                            <span
                                class="text-right font-semibold text-foreground"
                                >{{ activeReportToConfirm.classroom }}</span
                            >
                        </div>
                        <div class="flex justify-between py-0.5">
                            <span class="text-muted-foreground"
                                >Periode Belajar:</span
                            >
                            <span class="font-bold text-foreground"
                                >{{ semesterLabel }} (TA
                                {{ academicYear }})</span
                            >
                        </div>
                    </div>

                    <!-- Checkbox Pernyataan Konfirmasi -->
                    <label
                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-primary/20 bg-primary/5 p-3"
                    >
                        <input
                            type="checkbox"
                            v-model="isAgreed"
                            class="mt-0.5 size-4 rounded border-border text-primary focus:ring-primary"
                        />
                        <span
                            class="text-xs leading-relaxed font-medium text-foreground/90"
                        >
                            Saya selaku Orang Tua / Wali Murid mengonfirmasi
                            telah menerima dan memeriksa dokumen laporan hasil
                            belajar resmi siswa.
                        </span>
                    </label>
                </div>

                <!-- Modal Footer -->
                <div
                    class="flex flex-col-reverse justify-end gap-2 border-t border-border/60 pt-3 sm:flex-row sm:items-center sm:gap-2.5"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="closeConfirmModal"
                        class="h-10 w-full cursor-pointer rounded-xl px-4 text-xs font-semibold sm:h-9 sm:w-auto"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        :disabled="!isAgreed || isSubmitting"
                        @click="handleConfirmAndDownload"
                        class="h-10 w-full cursor-pointer gap-1.5 rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-xs hover:bg-primary/90 sm:h-9 sm:w-auto"
                    >
                        <ArrowDownToLine class="size-3.5" />
                        <span>{{
                            isSubmitting
                                ? 'Memproses...'
                                : 'Konfirmasi & Unduh PDF'
                        }}</span>
                    </Button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
