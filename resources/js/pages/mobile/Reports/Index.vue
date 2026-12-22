<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    CheckCircle2,
    GraduationCap,
    UserCheck,
    X,
} from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';
import type { Auth, Student } from '@/types';

interface ReportItem {
    key: string;
    title: string;
    type_label: string;
    classroom: string;
    penanggung_jawab: string;
    description: string;
    file_format: string;
    is_available: boolean;
    status_label: string;
    is_confirmed: boolean;
    download_url: string;
}

const props = defineProps<{
    unit: 'paud' | 'sd' | 'smp';
    academicYear: string;
    availableAcademicYears: string[];
    selectedSemester: string;
    semesterLabel: string;
    availableSemesters: Array<{ value: string; label: string }>;
    reports: ReportItem[];
}>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);

const showConfirmModal = ref(false);
const activeReport = ref<ReportItem | null>(null);
const isAgreed = ref(true);
const isSubmitting = ref(false);

const onYearChange = (val: string | number) => {
    router.get(
        '/reports',
        {
            academic_year: val,
            semester: props.selectedSemester,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const onSemesterChange = (semester: string) => {
    router.get(
        '/reports',
        {
            academic_year: props.academicYear,
            semester,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const openConfirm = (r: ReportItem) => {
    if (!r.is_available) return;
    if (r.is_confirmed) {
        window.location.href = r.download_url;
        return;
    }
    activeReport.value = r;
    isAgreed.value = true;
    showConfirmModal.value = true;
};

const handleConfirmDownload = () => {
    if (!activeReport.value || !isAgreed.value) return;
    isSubmitting.value = true;
    const r = activeReport.value;
    router.post(
        '/reports/confirm',
        {
            academic_year: props.academicYear,
            semester: props.selectedSemester,
            report_key: r.key,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                window.location.href = r.download_url;
                showConfirmModal.value = false;
                activeReport.value = null;
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Rapor Digital" />

    <div class="space-y-3.5 p-4">
        <!-- Filter Periode -->
        <section
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <ModernSelect
                :model-value="academicYear"
                :options="
                    availableAcademicYears.map((ay) => ({
                        value: ay,
                        label: `Tahun Ajaran ${ay}`,
                    }))
                "
                size="default"
                trigger-class="rounded-2xl text-xs font-bold"
                @update:model-value="onYearChange"
            />

            <div
                class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 dark:bg-zinc-950"
            >
                <button
                    v-for="s in availableSemesters"
                    :key="s.value"
                    type="button"
                    @click="onSemesterChange(s.value)"
                    class="cursor-pointer rounded-xl py-2 text-xs font-bold transition"
                    :class="
                        selectedSemester === s.value
                            ? 'bg-[#009846] text-white'
                            : 'text-slate-600 dark:text-zinc-300'
                    "
                >
                    {{ s.label }}
                </button>
            </div>
        </section>

        <!-- Daftar Dokumen Rapor -->
        <section class="space-y-2.5">
            <div
                v-for="r in reports"
                :key="r.key"
                class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-purple-50 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400"
                        >
                            <GraduationCap class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <span
                                class="text-[10px] font-bold text-purple-600 uppercase dark:text-purple-400"
                                >{{ r.type_label }}</span
                            >
                            <h2
                                class="text-sm leading-snug font-extrabold text-slate-900 dark:text-white"
                            >
                                {{ r.title }}
                            </h2>
                            <p
                                class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                            >
                                {{ r.classroom }} &bull;
                                {{ r.penanggung_jawab }}
                            </p>
                        </div>
                    </div>

                    <span
                        class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold"
                        :class="
                            r.is_available
                                ? 'bg-emerald-50 text-[#007a38] dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400'
                        "
                    >
                        {{ r.status_label }}
                    </span>
                </div>

                <p
                    class="text-xs leading-relaxed text-slate-600 dark:text-zinc-300"
                >
                    {{ r.description }}
                </p>

                <button
                    type="button"
                    :disabled="!r.is_available"
                    @click="openConfirm(r)"
                    class="flex h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-2xl text-xs font-extrabold transition disabled:cursor-not-allowed disabled:opacity-50"
                    :class="
                        r.is_available
                            ? 'bg-[#009846] text-white shadow-sm'
                            : 'bg-slate-100 text-slate-400 dark:bg-zinc-800'
                    "
                >
                    <ArrowDownToLine class="h-4 w-4" />
                    <span>
                        {{
                            !r.is_available
                                ? 'Belum Diterbitkan Sekolah'
                                : r.is_confirmed
                                  ? `Unduh ${r.file_format || 'PDF'}`
                                  : `Konfirmasi & Unduh ${r.file_format || 'PDF'}`
                        }}
                    </span>
                </button>

                <div
                    v-if="r.is_confirmed"
                    class="flex items-center justify-center gap-1 text-[10.5px] font-bold text-[#009846] dark:text-emerald-400"
                >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    <span>Sudah dikonfirmasi wali murid</span>
                </div>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div
            v-if="showConfirmModal && activeReport"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="showConfirmModal = false"
        >
            <div
                class="w-full max-w-xl animate-in space-y-4 rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-zinc-800"
                >
                    <div class="flex items-center gap-2">
                        <UserCheck class="h-4 w-4 text-[#009846]" />
                        <h3 class="text-sm font-extrabold">
                            Konfirmasi Penerimaan Rapor
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="showConfirmModal = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div
                    class="space-y-1.5 rounded-2xl border border-slate-100 bg-slate-50 p-3.5 text-xs dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="flex justify-between">
                        <span class="text-slate-500">Siswa</span
                        ><strong>{{ activeStudent?.name }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Dokumen</span
                        ><strong class="text-[#009846]">{{
                            activeReport.title
                        }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Periode</span
                        ><strong
                            >{{ semesterLabel }} ({{ academicYear }})</strong
                        >
                    </div>
                </div>

                <label
                    class="flex cursor-pointer items-start gap-2.5 rounded-2xl bg-emerald-50/70 p-3 text-xs font-medium dark:bg-emerald-950/35"
                >
                    <input
                        v-model="isAgreed"
                        type="checkbox"
                        class="mt-0.5 h-4 w-4 accent-[#009846]"
                    />
                    <span
                        >Saya mengonfirmasi telah menerima dan memeriksa dokumen
                        rapor resmi ananda.</span
                    >
                </label>

                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="showConfirmModal = false"
                        class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="!isAgreed || isSubmitting"
                        @click="handleConfirmDownload"
                        class="h-10 flex-1 rounded-2xl bg-[#009846] text-xs font-extrabold text-white disabled:opacity-60"
                    >
                        {{
                            isSubmitting ? 'Memproses...' : 'Konfirmasi & Unduh'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
