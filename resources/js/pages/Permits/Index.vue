<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    FileText,
    Calendar,
    UploadCloud,
    CheckCircle2,
    Clock,
    Plus,
    X,
    UserCheck,
    Paperclip,
    AlertCircle,
    Info,
    HeartPulse,
    Award,
    Building,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Surat Izin Digital',
                href: '/permits',
            },
        ],
    },
});

type Permit = {
    id: number;
    type: 'sakit' | 'izin' | 'lomba' | 'lainnya';
    type_label: string;
    start_date: string;
    end_date: string;
    duration: string;
    reason: string;
    doctor_note: string;
    attachment_url?: string | null;
    status: 'approved' | 'pending' | 'rejected';
    status_label: string;
    teacher_note: string;
    approved_at: string;
    approved_by: string;
};

type Summary = {
    total_permits: number;
    approved_count: number;
    pending_count: number;
    homeroom_teacher: string;
};

type Student = {
    id: number;
    name: string;
    classroom: string;
    unit: string;
    nis: string;
};

type Props = {
    permits: Permit[];
    summary: Summary;
    student: Student;
};

const props = defineProps<Props>();
const page = usePage();

// Form modal
const isCreateModalOpen = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);
const selectedFileName = ref('');

const form = useForm({
    type: 'sakit' as 'sakit' | 'izin' | 'lomba',
    start_date: new Date().toISOString().split('T')[0],
    end_date: new Date().toISOString().split('T')[0],
    reason: '',
    attachment: null as File | null,
});

const calculateDays = computed(() => {
    if (!form.start_date || !form.end_date) return 1;
    const start = new Date(form.start_date);
    const end = new Date(form.end_date);
    const diff =
        Math.ceil((end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24)) +
        1;
    return diff > 0 ? diff : 1;
});

const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        form.attachment = target.files[0];
        selectedFileName.value = target.files[0].name;
    }
};

const submitPermit = () => {
    form.post('/permits', {
        preserveScroll: true,
        onSuccess: () => {
            isCreateModalOpen.value = false;
            form.reset();
            selectedFileName.value = '';
        },
    });
};
</script>

<template>
    <Head title="Surat Izin Digital" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Surat Izin Digital Siswa
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground sm:text-sm">
                    Pengajuan izin sakit, keperluan keluarga, atau dispensasi
                    tugas terintegrasi langsung ke walikelas dan presensi
                    sekolah.
                </p>
            </div>

            <Button
                size="sm"
                class="h-9 cursor-pointer self-start px-4 text-xs font-medium sm:self-auto"
                @click="isCreateModalOpen = true"
            >
                <Plus class="mr-1.5 h-3.5 w-3.5" />
                Ajukan Surat Izin Baru
            </Button>
        </div>

        <!-- Flash Alert -->
        <div
            v-if="page.props.flash && (page.props.flash as any).success"
            class="flex items-center gap-2.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300"
        >
            <CheckCircle2
                class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400"
            />
            <span>{{ (page.props.flash as any).success }}</span>
        </div>

        <!-- Metric KPI Cards (Kompak & Bersih Tanpa Badge Berlebih) -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4 sm:gap-4">
            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="mb-1 text-xs text-muted-foreground">
                    Total Pengajuan Izin
                </div>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.summary.total_permits }}
                </div>
                <p class="mt-1 text-[11px] text-muted-foreground">
                    {{
                        (props.summary as any).active_period ||
                        'Tahun Ajaran Aktif'
                    }}
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div
                    class="mb-1 flex items-center justify-between text-xs text-muted-foreground"
                >
                    <span>Disetujui Walikelas</span>
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.summary.approved_count }}
                </div>
                <p
                    class="mt-1 text-[11px] font-medium text-emerald-600 dark:text-emerald-400"
                >
                    Tercatat di presensi resmi
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div
                    class="mb-1 flex items-center justify-between text-xs text-muted-foreground"
                >
                    <span>Menunggu Verifikasi</span>
                    <span
                        class="h-2 w-2 rounded-full"
                        :class="
                            props.summary.pending_count > 0
                                ? 'animate-pulse bg-amber-500'
                                : 'bg-muted-foreground/40'
                        "
                    ></span>
                </div>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.summary.pending_count }}
                </div>
                <p class="mt-1 text-[11px] text-muted-foreground">
                    Dalam proses telaah guru
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="mb-1 text-xs text-muted-foreground">
                    Walikelas Penanggung Jawab
                </div>
                <div
                    class="mt-1 truncate text-xs font-bold text-foreground sm:text-sm"
                >
                    {{ props.summary.homeroom_teacher }}
                </div>
                <p class="mt-1 text-[11px] text-muted-foreground">
                    {{ props.student.classroom }}
                </p>
            </div>
        </div>

        <!-- Daftar Riwayat Pengajuan Izin -->
        <div class="overflow-hidden rounded-xl border border-border/80 bg-card">
            <div
                class="flex items-center justify-between border-b border-border/80 p-4 py-3.5 sm:px-5"
            >
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Riwayat Surat Izin Siswa
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Daftar izin yang pernah diajukan beserta catatan
                        verifikasi guru kelas.
                    </p>
                </div>
                <FileText class="h-4 w-4 text-muted-foreground" />
            </div>

            <div
                v-if="props.permits.length === 0"
                class="p-8 text-center text-xs text-muted-foreground"
            >
                Belum ada riwayat surat izin yang diajukan.
            </div>

            <div v-else class="divide-y divide-border/60">
                <div
                    v-for="permit in props.permits"
                    :key="permit.id"
                    class="space-y-3 p-4 transition-colors hover:bg-muted/30 sm:px-5"
                >
                    <!-- Row Top: Type, Date Range, Status Dot -->
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="h-2 w-2 shrink-0 rounded-full"
                                :class="
                                    permit.status === 'approved'
                                        ? 'bg-emerald-500'
                                        : 'animate-pulse bg-amber-500'
                                "
                            ></span>
                            <span
                                class="text-xs font-bold text-foreground sm:text-sm"
                            >
                                {{ permit.type_label }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                &bull; {{ permit.duration }} ({{
                                    permit.start_date
                                }}
                                s/d {{ permit.end_date }})
                            </span>
                        </div>

                        <div
                            class="text-[11px] font-medium"
                            :class="
                                permit.status === 'approved'
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-amber-600 dark:text-amber-400'
                            "
                        >
                            {{ permit.status_label }}
                        </div>
                    </div>

                    <!-- Row Middle: Reason & Attachment Info -->
                    <div
                        class="space-y-1.5 rounded-lg border border-border/40 bg-muted/40 p-3 text-xs"
                    >
                        <p class="leading-relaxed text-foreground">
                            <strong class="font-medium text-muted-foreground"
                                >Alasan Izin:
                            </strong>
                            {{ permit.reason }}
                        </p>
                        <div
                            class="flex items-center gap-2 border-t border-border/40 pt-1 text-[11px] text-muted-foreground"
                        >
                            <Paperclip
                                class="h-3.5 w-3.5 shrink-0 text-primary"
                            />
                            <span>{{ permit.doctor_note }}</span>
                        </div>
                    </div>

                    <!-- Row Bottom: Teacher's Response & Approval Timestamp -->
                    <div
                        class="flex flex-col justify-between gap-1.5 pt-1 text-xs text-muted-foreground sm:flex-row sm:items-center"
                    >
                        <div
                            class="flex items-center gap-1.5 text-[11px] text-foreground italic"
                        >
                            <span>"{{ permit.teacher_note }}"</span>
                        </div>
                        <div class="text-[10px] text-muted-foreground">
                            {{ permit.approved_by }} &bull;
                            {{ permit.approved_at }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panduan Perizinan -->
        <div
            class="flex items-start gap-3 rounded-xl border border-border/80 bg-muted/20 p-4 text-xs text-muted-foreground"
        >
            <Info class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
            <div class="space-y-1">
                <p class="font-medium text-foreground">
                    Ketentuan Perizinan Sekolah Islam Terpadu Anak Saleh
                </p>
                <p class="leading-relaxed">
                    Surat izin yang diajukan sebelum pukul 07.00 WIB akan
                    langsung tercatat pada rekap kehadiran apel pagi dan jurnal
                    kelas. Untuk izin sakit lebih dari 2 hari berturut-turut,
                    mohon lampirkan foto surat keterangan istirahat dari dokter
                    atau puskesmas demi tertib administrasi Dapodik dinas.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Buat Surat Izin Baru (Bottom-Sheet on Mobile) -->
    <Teleport to="body">
        <div
            v-if="isCreateModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex animate-in items-end justify-center overscroll-contain bg-black/60 p-0 backdrop-blur-xs duration-200 fade-in sm:items-center sm:p-4"
            @click.self="isCreateModalOpen = false"
        >
            <div
                class="flex max-h-[92vh] w-full max-w-lg animate-in flex-col overflow-hidden rounded-t-3xl border-t border-border bg-card shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:zoom-in-95"
            >
                <div
                    class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-border bg-muted/30 p-4 py-3.5 sm:px-5"
                >
                    <div>
                        <h3
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Formulir Surat Izin Digital
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ props.student.name }} ({{
                                props.student.classroom
                            }})
                        </p>
                    </div>
                    <button
                        class="cursor-pointer rounded-lg p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="isCreateModalOpen = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <form
                    @submit.prevent="submitPermit"
                    class="space-y-4 p-4 text-xs sm:p-5"
                >
                    <!-- Jenis Izin Tabs -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold"
                            >Jenis Izin *</Label
                        >
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                class="flex h-14 cursor-pointer flex-col justify-between rounded-lg border p-2.5 text-left transition-all"
                                :class="[
                                    form.type === 'sakit'
                                        ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                        : 'border-border/80 text-muted-foreground hover:bg-muted/40',
                                ]"
                                @click="form.type = 'sakit'"
                            >
                                <span
                                    class="flex items-center gap-1.5 text-xs font-bold"
                                >
                                    <HeartPulse
                                        class="h-3.5 w-3.5 text-rose-500"
                                    />
                                    Sakit
                                </span>
                                <span class="text-[10px] text-muted-foreground"
                                    >Demam/Rawat</span
                                >
                            </button>

                            <button
                                type="button"
                                class="flex h-14 cursor-pointer flex-col justify-between rounded-lg border p-2.5 text-left transition-all"
                                :class="[
                                    form.type === 'izin'
                                        ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                        : 'border-border/80 text-muted-foreground hover:bg-muted/40',
                                ]"
                                @click="form.type = 'izin'"
                            >
                                <span
                                    class="flex items-center gap-1.5 text-xs font-bold"
                                >
                                    <Building
                                        class="h-3.5 w-3.5 text-amber-500"
                                    />
                                    Izin Keluarga
                                </span>
                                <span class="text-[10px] text-muted-foreground"
                                    >Acara Penting</span
                                >
                            </button>

                            <button
                                type="button"
                                class="flex h-14 cursor-pointer flex-col justify-between rounded-lg border p-2.5 text-left transition-all"
                                :class="[
                                    form.type === 'lomba'
                                        ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                        : 'border-border/80 text-muted-foreground hover:bg-muted/40',
                                ]"
                                @click="form.type = 'lomba'"
                            >
                                <span
                                    class="flex items-center gap-1.5 text-xs font-bold"
                                >
                                    <Award
                                        class="h-3.5 w-3.5 text-emerald-500"
                                    />
                                    Lomba / OSN
                                </span>
                                <span class="text-[10px] text-muted-foreground"
                                    >Dispensasi</span
                                >
                            </button>
                        </div>
                    </div>

                    <!-- Rentang Tanggal -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label
                                for="start_date"
                                class="text-xs font-semibold"
                                >Mulai Tanggal *</Label
                            >
                            <Input
                                id="start_date"
                                type="date"
                                v-model="form.start_date"
                                class="h-8.5 text-xs"
                                required
                            />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="end_date" class="text-xs font-semibold"
                                >Sampai Tanggal *</Label
                            >
                            <Input
                                id="end_date"
                                type="date"
                                v-model="form.end_date"
                                class="h-8.5 text-xs"
                                required
                            />
                        </div>
                    </div>

                    <div
                        class="flex items-center gap-1 text-[11px] text-muted-foreground"
                    >
                        <Clock class="h-3.5 w-3.5 text-primary" />
                        <span
                            >Durasi izin:
                            <strong class="text-foreground"
                                >{{ calculateDays }} Hari Belajar</strong
                            ></span
                        >
                    </div>

                    <!-- Alasan Izin -->
                    <div class="space-y-1.5">
                        <Label for="reason" class="text-xs font-semibold"
                            >Keterangan / Alasan Rinci *</Label
                        >
                        <textarea
                            id="reason"
                            v-model="form.reason"
                            rows="3"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-xs shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            placeholder="Tuliskan gejala sakit anak atau keperluan izin secara jelas untuk walikelas..."
                            required
                        ></textarea>
                    </div>

                    <!-- Upload Surat Dokter / Lampiran -->
                    <div class="space-y-1.5">
                        <Label class="text-xs font-semibold">
                            Lampiran Dokumen
                            {{
                                form.type === 'sakit'
                                    ? '(Foto Surat Dokter)'
                                    : '(Surat Undangan/Tugas)'
                            }}
                        </Label>
                        <div
                            class="cursor-pointer rounded-xl border border-dashed border-border p-3 text-center transition-colors hover:bg-muted/40"
                            @click="fileInputRef?.click()"
                        >
                            <UploadCloud
                                class="mx-auto mb-1 h-6 w-6 text-muted-foreground"
                            />
                            <div
                                v-if="selectedFileName"
                                class="text-xs font-semibold text-foreground"
                            >
                                {{ selectedFileName }}
                            </div>
                            <div v-else>
                                <span class="text-xs font-medium text-primary"
                                    >Pilih foto/file</span
                                >
                                <span class="text-xs text-muted-foreground">
                                    dari HP atau laptop</span
                                >
                                <p
                                    class="mt-0.5 text-[10px] text-muted-foreground"
                                >
                                    Format JPG, PNG, atau PDF (Maks. 5 MB)
                                </p>
                            </div>
                            <input
                                ref="fileInputRef"
                                type="file"
                                accept="image/*,.pdf"
                                class="hidden"
                                @change="handleFileChange"
                            />
                        </div>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div
                        class="flex items-center justify-end gap-2 border-t border-border pt-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 cursor-pointer px-3 text-xs"
                            @click="isCreateModalOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            class="h-8 cursor-pointer px-4 text-xs"
                            :disabled="form.processing"
                        >
                            {{
                                form.processing
                                    ? 'Mengirim...'
                                    : 'Kirim Surat Izin'
                            }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
