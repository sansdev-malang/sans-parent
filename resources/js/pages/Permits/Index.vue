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
    const diff = Math.ceil((end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24)) + 1;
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

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Surat Izin Digital Siswa
                </h1>
                <p class="text-xs sm:text-sm text-muted-foreground mt-0.5">
                    Pengajuan izin sakit, keperluan keluarga, atau dispensasi tugas terintegrasi langsung ke walikelas dan presensi sekolah.
                </p>
            </div>

            <Button
                size="sm"
                class="h-9 px-4 text-xs font-medium self-start sm:self-auto cursor-pointer"
                @click="isCreateModalOpen = true"
            >
                <Plus class="w-3.5 h-3.5 mr-1.5" />
                Ajukan Surat Izin Baru
            </Button>
        </div>

        <!-- Flash Alert -->
        <div
            v-if="page.props.flash && (page.props.flash as any).success"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300 flex items-center gap-2.5"
        >
            <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
            <span>{{ (page.props.flash as any).success }}</span>
        </div>

        <!-- Metric KPI Cards (Kompak & Bersih Tanpa Badge Berlebih) -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="text-xs text-muted-foreground mb-1">
                    Total Pengajuan Izin
                </div>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.summary.total_permits }}
                </div>
                <p class="text-[11px] text-muted-foreground mt-1">
                    {{ (props.summary as any).active_period || 'Tahun Ajaran Aktif' }}
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="flex items-center justify-between text-xs text-muted-foreground mb-1">
                    <span>Disetujui Walikelas</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.summary.approved_count }}
                </div>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-1 font-medium">
                    Tercatat di presensi resmi
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="flex items-center justify-between text-xs text-muted-foreground mb-1">
                    <span>Menunggu Verifikasi</span>
                    <span class="w-2 h-2 rounded-full" :class="props.summary.pending_count > 0 ? 'bg-amber-500 animate-pulse' : 'bg-muted-foreground/40'"></span>
                </div>
                <div class="text-2xl font-bold text-foreground">
                    {{ props.summary.pending_count }}
                </div>
                <p class="text-[11px] text-muted-foreground mt-1">
                    Dalam proses telaah guru
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="text-xs text-muted-foreground mb-1">
                    Walikelas Penanggung Jawab
                </div>
                <div class="text-xs sm:text-sm font-bold text-foreground truncate mt-1">
                    {{ props.summary.homeroom_teacher }}
                </div>
                <p class="text-[11px] text-muted-foreground mt-1">
                    {{ props.student.classroom }}
                </p>
            </div>
        </div>

        <!-- Daftar Riwayat Pengajuan Izin -->
        <div class="rounded-xl border border-border/80 bg-card overflow-hidden">
            <div class="p-4 sm:px-5 py-3.5 border-b border-border/80 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Riwayat Surat Izin Siswa
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Daftar izin yang pernah diajukan beserta catatan verifikasi guru kelas.
                    </p>
                </div>
                <FileText class="w-4 h-4 text-muted-foreground" />
            </div>

            <div v-if="props.permits.length === 0" class="p-8 text-center text-xs text-muted-foreground">
                Belum ada riwayat surat izin yang diajukan.
            </div>

            <div v-else class="divide-y divide-border/60">
                <div
                    v-for="permit in props.permits"
                    :key="permit.id"
                    class="p-4 sm:px-5 hover:bg-muted/30 transition-colors space-y-3"
                >
                    <!-- Row Top: Type, Date Range, Status Dot -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-2 h-2 rounded-full shrink-0"
                                :class="permit.status === 'approved' ? 'bg-emerald-500' : 'bg-amber-500 animate-pulse'"
                            ></span>
                            <span class="text-xs sm:text-sm font-bold text-foreground">
                                {{ permit.type_label }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                &bull; {{ permit.duration }} ({{ permit.start_date }} s/d {{ permit.end_date }})
                            </span>
                        </div>

                        <div class="text-[11px] font-medium" :class="permit.status === 'approved' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'">
                            {{ permit.status_label }}
                        </div>
                    </div>

                    <!-- Row Middle: Reason & Attachment Info -->
                    <div class="rounded-lg bg-muted/40 p-3 text-xs space-y-1.5 border border-border/40">
                        <p class="text-foreground leading-relaxed">
                            <strong class="font-medium text-muted-foreground">Alasan Izin: </strong>
                            {{ permit.reason }}
                        </p>
                        <div class="flex items-center gap-2 text-[11px] text-muted-foreground pt-1 border-t border-border/40">
                            <Paperclip class="w-3.5 h-3.5 text-primary shrink-0" />
                            <span>{{ permit.doctor_note }}</span>
                        </div>
                    </div>

                    <!-- Row Bottom: Teacher's Response & Approval Timestamp -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between text-xs text-muted-foreground gap-1.5 pt-1">
                        <div class="flex items-center gap-1.5 text-foreground italic text-[11px]">
                            <span>"{{ permit.teacher_note }}"</span>
                        </div>
                        <div class="text-[10px] text-muted-foreground">
                            {{ permit.approved_by }} &bull; {{ permit.approved_at }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panduan Perizinan -->
        <div class="rounded-xl border border-border/80 bg-muted/20 p-4 text-xs text-muted-foreground flex items-start gap-3">
            <Info class="w-4 h-4 text-primary shrink-0 mt-0.5" />
            <div class="space-y-1">
                <p class="font-medium text-foreground">
                    Ketentuan Perizinan Sekolah Islam Terpadu Anak Saleh
                </p>
                <p class="leading-relaxed">
                    Surat izin yang diajukan sebelum pukul 07.00 WIB akan langsung tercatat pada rekap kehadiran apel pagi dan jurnal kelas. Untuk izin sakit lebih dari 2 hari berturut-turut, mohon lampirkan foto surat keterangan istirahat dari dokter atau puskesmas demi tertib administrasi Dapodik dinas.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Buat Surat Izin Baru (Bottom-Sheet on Mobile) -->
    <Teleport to="body">
        <div
            v-if="isCreateModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200 overscroll-contain"
            @click.self="isCreateModalOpen = false"
        >
        <div class="bg-card border-t sm:border border-border w-full max-w-lg rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200 max-h-[92vh] flex flex-col">
            <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mt-2.5"></div>
            <div class="p-4 sm:px-5 py-3.5 border-b border-border flex items-center justify-between bg-muted/30">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-foreground">
                        Formulir Surat Izin Digital
                    </h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        {{ props.student.name }} ({{ props.student.classroom }})
                    </p>
                </div>
                <button
                    class="p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                    @click="isCreateModalOpen = false"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <form @submit.prevent="submitPermit" class="p-4 sm:p-5 space-y-4 text-xs">
                <!-- Jenis Izin Tabs -->
                <div class="space-y-1.5">
                    <Label class="text-xs font-semibold">Jenis Izin *</Label>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            class="p-2.5 rounded-lg border text-left transition-all cursor-pointer flex flex-col justify-between h-14"
                            :class="[
                                form.type === 'sakit'
                                    ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                    : 'border-border/80 hover:bg-muted/40 text-muted-foreground'
                            ]"
                            @click="form.type = 'sakit'"
                        >
                            <span class="font-bold text-xs flex items-center gap-1.5">
                                <HeartPulse class="w-3.5 h-3.5 text-rose-500" />
                                Sakit
                            </span>
                            <span class="text-[10px] text-muted-foreground">Demam/Rawat</span>
                        </button>

                        <button
                            type="button"
                            class="p-2.5 rounded-lg border text-left transition-all cursor-pointer flex flex-col justify-between h-14"
                            :class="[
                                form.type === 'izin'
                                    ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                    : 'border-border/80 hover:bg-muted/40 text-muted-foreground'
                            ]"
                            @click="form.type = 'izin'"
                        >
                            <span class="font-bold text-xs flex items-center gap-1.5">
                                <Building class="w-3.5 h-3.5 text-amber-500" />
                                Izin Keluarga
                            </span>
                            <span class="text-[10px] text-muted-foreground">Acara Penting</span>
                        </button>

                        <button
                            type="button"
                            class="p-2.5 rounded-lg border text-left transition-all cursor-pointer flex flex-col justify-between h-14"
                            :class="[
                                form.type === 'lomba'
                                    ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                    : 'border-border/80 hover:bg-muted/40 text-muted-foreground'
                            ]"
                            @click="form.type = 'lomba'"
                        >
                            <span class="font-bold text-xs flex items-center gap-1.5">
                                <Award class="w-3.5 h-3.5 text-emerald-500" />
                                Lomba / OSN
                            </span>
                            <span class="text-[10px] text-muted-foreground">Dispensasi</span>
                        </button>
                    </div>
                </div>

                <!-- Rentang Tanggal -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label for="start_date" class="text-xs font-semibold">Mulai Tanggal *</Label>
                        <Input
                            id="start_date"
                            type="date"
                            v-model="form.start_date"
                            class="h-8.5 text-xs"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="end_date" class="text-xs font-semibold">Sampai Tanggal *</Label>
                        <Input
                            id="end_date"
                            type="date"
                            v-model="form.end_date"
                            class="h-8.5 text-xs"
                            required
                        />
                    </div>
                </div>

                <div class="text-[11px] text-muted-foreground flex items-center gap-1">
                    <Clock class="w-3.5 h-3.5 text-primary" />
                    <span>Durasi izin: <strong class="text-foreground">{{ calculateDays }} Hari Belajar</strong></span>
                </div>

                <!-- Alasan Izin -->
                <div class="space-y-1.5">
                    <Label for="reason" class="text-xs font-semibold">Keterangan / Alasan Rinci *</Label>
                    <textarea
                        id="reason"
                        v-model="form.reason"
                        rows="3"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-xs shadow-xs placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
                        placeholder="Tuliskan gejala sakit anak atau keperluan izin secara jelas untuk walikelas..."
                        required
                    ></textarea>
                </div>

                <!-- Upload Surat Dokter / Lampiran -->
                <div class="space-y-1.5">
                    <Label class="text-xs font-semibold">
                        Lampiran Dokumen {{ form.type === 'sakit' ? '(Foto Surat Dokter)' : '(Surat Undangan/Tugas)' }}
                    </Label>
                    <div
                        class="border border-dashed border-border rounded-xl p-3 text-center hover:bg-muted/40 transition-colors cursor-pointer"
                        @click="fileInputRef?.click()"
                    >
                        <UploadCloud class="w-6 h-6 text-muted-foreground mx-auto mb-1" />
                        <div v-if="selectedFileName" class="text-xs font-semibold text-foreground">
                            {{ selectedFileName }}
                        </div>
                        <div v-else>
                            <span class="text-xs font-medium text-primary">Pilih foto/file</span>
                            <span class="text-xs text-muted-foreground"> dari HP atau laptop</span>
                            <p class="text-[10px] text-muted-foreground mt-0.5">Format JPG, PNG, atau PDF (Maks. 5 MB)</p>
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
                <div class="pt-2 flex items-center justify-end gap-2 border-t border-border">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 px-3 text-xs cursor-pointer"
                        @click="isCreateModalOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        size="sm"
                        class="h-8 px-4 text-xs cursor-pointer"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Kirim Surat Izin' }}
                    </Button>
                </div>
            </form>
        </div>
        </div>
    </Teleport>
</template>

