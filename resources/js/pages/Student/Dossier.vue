<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import DossierA4Preview from '@/components/Student/DossierA4Preview.vue';
import {
    Printer,
    Edit3,
    FileText,
    CheckCircle2,
    AlertCircle,
    Camera,
    User,
    Home,
    HeartPulse,
    Users,
    Sparkles,
    Upload,
    X,
    Save,
    Download,
    ShieldAlert,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Buku Induk Siswa',
                href: '/student/dossier',
            },
        ],
    },
});

type SchoolInfo = {
    foundation: string;
    school_name: string;
    unit_code: string;
    address: string;
    phone: string;
    website: string;
    email: string;
    logo_url: string;
    foundation_logo_url?: string | null;
    unit_logo_url?: string | null;
};

type DossierData = {
    full_name: string;
    nickname: string;
    gender: string;
    gender_label: string;
    nis: string;
    nisn: string;
    nik: string;
    no_kk: string;
    birth_certificate_no: string;
    birth_place: string;
    birth_date: string | null;
    birth_date_formatted: string;
    religion: string;
    citizenship: string;
    student_type: string;
    special_needs_type: string;
    special_needs_notes: string;
    child_number: number;
    siblings_count: number;
    home_language: string;
    ethnic_group: string;
    photo_url: string | null;

    classroom: string;
    academic_year: string;
    enrolled_date: string;
    previous_school: string;
    previous_school_address: string;

    blood_type: string;
    weight: string;
    weight_num: number | string;
    height: string;
    height_num: number | string;
    skin_color: string;
    hair_type: string;
    frequent_disease: string;
    severe_disease_history: string;

    address: string;
    rt: string;
    rw: string;
    dusun: string;
    village: string;
    district: string;
    city: string;
    province: string;
    postal_code: string;
    living_with: string;
    residence_status: string;
    transportation: string;

    father_name: string;
    father_nik: string;
    father_birth_place: string;
    father_birth_date: string | null;
    father_birth_formatted: string;
    father_education: string;
    father_job: string;
    father_income: string;
    father_phone: string;

    mother_name: string;
    mother_nik: string;
    mother_birth_place: string;
    mother_birth_date: string | null;
    mother_birth_formatted: string;
    mother_education: string;
    mother_job: string;
    mother_income: string;
    mother_phone: string;

    guardian_name: string;
    guardian_relation: string;
    guardian_phone: string;
    emergency_contact_name: string;
    emergency_contact_phone: string;
    emergency_contact_relation: string;

    student_hobby: string;
    student_aspiration: string;
};

type Props = {
    hasStudent: boolean;
    unit: string;
    schoolInfo: SchoolInfo;
    dossier: DossierData;
};

const props = defineProps<Props>();
const page = usePage();
const isAlumni = computed(() => Boolean((page.props.auth as any)?.isAlumni));

// State Modal Edit & Mode Tampilan Mobile
const isEditModalOpen = ref(false);
const activeTab = ref<'identity' | 'physical' | 'address' | 'parents' | 'photo'>('identity');
const mobileViewMode = ref<'cards' | 'a4'>('cards');

// Form Edit Data
const form = useForm({
    nickname: props.dossier?.nickname !== '-' ? props.dossier?.nickname : '',
    birth_certificate_no: props.dossier?.birth_certificate_no !== '-' ? props.dossier?.birth_certificate_no : '',
    nik: props.dossier?.nik !== '-' ? props.dossier?.nik : '',
    no_kk: props.dossier?.no_kk !== '-' ? props.dossier?.no_kk : '',
    nisn: props.dossier?.nisn !== '-' ? props.dossier?.nisn : '',
    gender: props.dossier?.gender || 'L',
    birth_place: props.dossier?.birth_place !== '-' ? props.dossier?.birth_place : '',
    birth_date: props.dossier?.birth_date || '',
    religion: props.dossier?.religion || 'Islam',
    citizenship: props.dossier?.citizenship || 'Indonesia (WNI)',
    child_number: props.dossier?.child_number || 1,
    siblings_count: props.dossier?.siblings_count || 1,
    home_language: props.dossier?.home_language || 'Bahasa Indonesia',
    special_needs_type: props.dossier?.special_needs_type || 'Tidak Ada (Reguler)',

    blood_type: props.dossier?.blood_type !== '-' ? props.dossier?.blood_type : '',
    height: props.dossier?.height_num || '',
    weight: props.dossier?.weight_num || '',
    frequent_disease: props.dossier?.frequent_disease !== 'Tidak ada riwayat penyakit berat' ? props.dossier?.frequent_disease : '',
    severe_disease_history: props.dossier?.severe_disease_history !== '-' ? props.dossier?.severe_disease_history : '',

    address: props.dossier?.address !== '-' ? props.dossier?.address : '',
    rt: props.dossier?.rt !== '-' ? props.dossier?.rt : '',
    rw: props.dossier?.rw !== '-' ? props.dossier?.rw : '',
    dusun: props.dossier?.dusun !== '-' ? props.dossier?.dusun : '',
    village: props.dossier?.village !== '-' ? props.dossier?.village : '',
    district: props.dossier?.district !== '-' ? props.dossier?.district : '',
    city: props.dossier?.city !== '-' ? props.dossier?.city : 'Malang',
    postal_code: props.dossier?.postal_code !== '-' ? props.dossier?.postal_code : '',
    living_with: props.dossier?.living_with || 'Bersama Orang Tua Kandung',
    transportation: props.dossier?.transportation || 'Kendaraan Pribadi',

    father_name: props.dossier?.father_name !== '-' ? props.dossier?.father_name : '',
    father_nik: props.dossier?.father_nik !== '-' ? props.dossier?.father_nik : '',
    father_birth_place: props.dossier?.father_birth_place !== '-' ? props.dossier?.father_birth_place : '',
    father_birth_date: props.dossier?.father_birth_date || '',
    father_education: props.dossier?.father_education !== '-' ? props.dossier?.father_education : '',
    father_job: props.dossier?.father_job !== '-' ? props.dossier?.father_job : '',
    father_income: props.dossier?.father_income !== '-' ? props.dossier?.father_income : '',
    father_phone: props.dossier?.father_phone !== '-' ? props.dossier?.father_phone : '',

    mother_name: props.dossier?.mother_name !== '-' ? props.dossier?.mother_name : '',
    mother_nik: props.dossier?.mother_nik !== '-' ? props.dossier?.mother_nik : '',
    mother_birth_place: props.dossier?.mother_birth_place !== '-' ? props.dossier?.mother_birth_place : '',
    mother_birth_date: props.dossier?.mother_birth_date || '',
    mother_education: props.dossier?.mother_education !== '-' ? props.dossier?.mother_education : '',
    mother_job: props.dossier?.mother_job !== '-' ? props.dossier?.mother_job : '',
    mother_income: props.dossier?.mother_income !== '-' ? props.dossier?.mother_income : '',
    mother_phone: props.dossier?.mother_phone !== '-' ? props.dossier?.mother_phone : '',

    emergency_contact_name: props.dossier?.emergency_contact_name !== '-' ? props.dossier?.emergency_contact_name : '',
    emergency_contact_phone: props.dossier?.emergency_contact_phone !== '-' ? props.dossier?.emergency_contact_phone : '',
    emergency_contact_relation: props.dossier?.emergency_contact_relation || 'Orang Tua',
    student_hobby: props.dossier?.student_hobby !== '-' ? props.dossier?.student_hobby : '',
    student_aspiration: props.dossier?.student_aspiration !== '-' ? props.dossier?.student_aspiration : '',

    photo: null as File | null,
});

const photoPreview = ref<string | null>(props.dossier?.photo_url || null);

watch(
    () => props.dossier?.photo_url,
    (newUrl) => {
        if (!form.photo) {
            photoPreview.value = newUrl || null;
        }
    }
);

const handlePhotoUpload = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        form.photo = file;
        photoPreview.value = URL.createObjectURL(file);
    }
};

const submitUpdate = () => {
    form.post('/student/dossier', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.photo = null;
            isEditModalOpen.value = false;
        },
        onError: () => {
            toast.error('Periksa kembali isian formulir atau ukuran foto.');
        },
    });
};

// Quick 1-Tap Upload Foto Anak langsung dari Buku Induk
const quickPhotoInputRef = ref<HTMLInputElement | null>(null);
const quickPhotoForm = useForm({
    photo: null as File | null,
});

const triggerQuickPhotoUpload = () => {
    if (isAlumni.value || quickPhotoForm.processing) return;
    quickPhotoInputRef.value?.click();
};

const handleQuickPhotoUpload = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;

    quickPhotoForm.photo = file;
    quickPhotoForm.post('/student/dossier/photo', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            photoPreview.value = props.dossier?.photo_url || photoPreview.value;
            quickPhotoForm.reset();
        },
        onError: (errs) => {
            toast.error((errs as any)?.photo || 'Gagal mengunggah foto siswa (maks. 3 MB JPG/PNG/WEBP).');
        },
        onFinish: () => {
            if (quickPhotoInputRef.value) quickPhotoInputRef.value.value = '';
        },
    });
};

const printDocument = () => {
    window.print();
};
</script>

<template>
    <Head title="Buku Induk Siswa" />

    <div class="flex-1 p-3.5 sm:p-6 lg:p-8 w-full font-sans space-y-5">
        <!-- TOOLBAR ATAS: Tombol Aksi (Cetak & Ubah Data) -->
        <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-card border border-border/70 p-4 rounded-2xl shadow-xs">
            <div class="space-y-0.5">
                <h1 class="text-base sm:text-lg font-black text-foreground tracking-tight">
                    Buku Induk & Lembar Pokok Murid
                </h1>
                <p class="text-xs text-muted-foreground">
                    Format cetak lembaran buku induk A4 standar sekolah. Wali murid dapat melengkapi atau memperbarui data ananda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input ref="quickPhotoInputRef" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="handleQuickPhotoUpload" />
                <Button
                    v-if="!isAlumni"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-9 px-3 text-xs font-bold gap-1.5 cursor-pointer rounded-xl flex-1 sm:flex-none"
                    @click="isEditModalOpen = true"
                >
                    <Edit3 class="w-3.5 h-3.5 text-primary" />
                    <span>Ubah / Lengkapi Data</span>
                </Button>
                <span
                    v-else
                    class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30"
                >
                    Mode Arsip (Read-Only)
                </span>

                <Button
                    type="button"
                    size="sm"
                    class="h-9 px-4 text-xs font-bold gap-1.5 cursor-pointer rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs flex-1 sm:flex-none"
                    @click="printDocument"
                >
                    <Printer class="w-3.5 h-3.5 text-amber-300" />
                    <span>Cetak / Unduh PDF</span>
                </Button>
            </div>
        </div>

        <!-- Flash Alert Success -->
        <div
            v-if="page.props.flash && (page.props.flash as any).success"
            class="no-print rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300 flex items-center gap-2.5 shadow-xs"
        >
            <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
            <span class="font-medium">{{ (page.props.flash as any).success }}</span>
        </div>

        <!-- Mobile Segmented View Toggle (Cards HP vs Pratinjau A4) -->
        <div class="sm:hidden no-print flex items-center gap-1 p-1 rounded-2xl bg-muted/60 border border-border/70">
            <button
                type="button"
                class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition-all cursor-pointer"
                :class="mobileViewMode === 'cards' ? 'bg-card text-foreground shadow-xs border border-border/60' : 'text-muted-foreground'"
                @click="mobileViewMode = 'cards'"
            >
                Ringkasan HP
            </button>
            <button
                type="button"
                class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition-all cursor-pointer"
                :class="mobileViewMode === 'a4' ? 'bg-card text-foreground shadow-xs border border-border/60' : 'text-muted-foreground'"
                @click="mobileViewMode = 'a4'"
            >
                Pratinjau Kertas A4
            </button>
        </div>

        <!-- Mobile Native Cards View (Nyaman dibaca di HP & Dark Mode) -->
        <div v-if="mobileViewMode === 'cards'" class="sm:hidden no-print space-y-3.5">
            <!-- Header Foto & Identitas Utama -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-xs flex items-center gap-3.5">
                <div class="relative shrink-0">
                    <div class="w-16 h-20 rounded-xl overflow-hidden bg-muted border border-border/70 flex items-center justify-center">
                        <img
                            v-if="props.dossier?.photo_url"
                            :src="props.dossier.photo_url"
                            :alt="props.dossier?.full_name"
                            class="w-full h-full object-cover"
                        />
                        <User v-else class="w-7 h-7 text-muted-foreground" />
                    </div>
                    <button
                        v-if="!isAlumni"
                        type="button"
                        @click="triggerQuickPhotoUpload"
                        :disabled="quickPhotoForm.processing"
                        title="Upload / Ganti Foto Anak"
                        class="absolute -bottom-1.5 -right-1.5 w-6 h-6 rounded-full bg-emerald-600 text-white shadow-md flex items-center justify-center border-2 border-card cursor-pointer active:scale-90"
                    >
                        <Camera class="w-3 h-3" />
                    </button>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <h2 class="text-sm font-extrabold text-foreground leading-snug">{{ props.dossier?.full_name }}</h2>
                    <div class="flex flex-wrap gap-1.5 text-[10.5px]">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold">
                            {{ props.dossier?.classroom }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-muted text-muted-foreground font-mono font-semibold">
                            NIS {{ props.dossier?.nis }}
                        </span>
                    </div>
                    <p class="text-[11px] text-muted-foreground">
                        {{ props.dossier?.birth_place }}, {{ props.dossier?.birth_date_formatted }}
                    </p>
                </div>
            </div>

            <!-- Kartu I: Identitas Murid -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-xs space-y-2.5">
                <div class="flex items-center gap-2 pb-2 border-b border-border/60">
                    <User class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">I. Identitas Murid</h3>
                </div>
                <div class="grid grid-cols-1 gap-2 text-xs">
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Nama Panggilan</span><span class="font-semibold text-right">{{ props.dossier?.nickname }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Jenis Kelamin</span><span class="font-semibold text-right">{{ props.dossier?.gender_label }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">NISN</span><span class="font-mono font-semibold text-right">{{ props.dossier?.nisn }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">NIK Siswa</span><span class="font-mono font-semibold text-right">{{ props.dossier?.nik }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">No. Kartu Keluarga</span><span class="font-mono font-semibold text-right">{{ props.dossier?.no_kk }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">No. Akta Lahir</span><span class="font-mono font-semibold text-right">{{ props.dossier?.birth_certificate_no }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Anak ke / Jml Saudara</span><span class="font-semibold text-right">{{ props.dossier?.child_number }} / {{ props.dossier?.siblings_count }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Kebutuhan Khusus</span><span class="font-semibold text-right">{{ props.dossier?.special_needs_type }}</span></div>
                </div>
            </div>

            <!-- Kartu II: Fisik & Tempat Tinggal -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-xs space-y-2.5">
                <div class="flex items-center gap-2 pb-2 border-b border-border/60">
                    <HeartPulse class="w-4 h-4 text-rose-600 dark:text-rose-400" />
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">II. Fisik &amp; Domisili</h3>
                </div>
                <div class="grid grid-cols-1 gap-2 text-xs">
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Tinggi / Berat / Gol. Darah</span><span class="font-semibold text-right">{{ props.dossier?.height }} / {{ props.dossier?.weight }} / {{ props.dossier?.blood_type }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Alamat</span><span class="font-semibold text-right">{{ props.dossier?.address }} RT {{ props.dossier?.rt }} / RW {{ props.dossier?.rw }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Wilayah</span><span class="font-semibold text-right">{{ props.dossier?.village }}, {{ props.dossier?.district }}, {{ props.dossier?.city }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Tinggal Bersama</span><span class="font-semibold text-right">{{ props.dossier?.living_with }} ({{ props.dossier?.residence_status }})</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Transportasi</span><span class="font-semibold text-right">{{ props.dossier?.transportation }}</span></div>
                </div>
            </div>

            <!-- Kartu III: Data Orang Tua / Wali -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-xs space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-border/60">
                    <Users class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">III. Orang Tua &amp; Kontak Darurat</h3>
                </div>
                <div class="space-y-2 text-xs">
                    <div class="p-2.5 rounded-xl bg-muted/35 border border-border/60 space-y-1">
                        <div class="text-[10.5px] font-bold uppercase text-muted-foreground">Ayah Kandung</div>
                        <div class="font-bold text-foreground">{{ props.dossier?.father_name }}</div>
                        <div class="text-[11px] text-muted-foreground">{{ props.dossier?.father_job }} &bull; {{ props.dossier?.father_phone }}</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-muted/35 border border-border/60 space-y-1">
                        <div class="text-[10.5px] font-bold uppercase text-muted-foreground">Ibu Kandung</div>
                        <div class="font-bold text-foreground">{{ props.dossier?.mother_name }}</div>
                        <div class="text-[11px] text-muted-foreground">{{ props.dossier?.mother_job }} &bull; {{ props.dossier?.mother_phone }}</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-500/8 border border-amber-500/25 space-y-1">
                        <div class="text-[10.5px] font-bold uppercase text-amber-700 dark:text-amber-300">Kontak Darurat</div>
                        <div class="font-bold text-foreground">{{ props.dossier?.emergency_contact_name }} ({{ props.dossier?.emergency_contact_relation }})</div>
                        <div class="text-[11px] text-muted-foreground font-mono">{{ props.dossier?.emergency_contact_phone }}</div>
                    </div>
                </div>
            </div>

            <!-- Kartu IV: Pendidikan & Minat -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-xs space-y-2.5">
                <div class="flex items-center gap-2 pb-2 border-b border-border/60">
                    <Sparkles class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-foreground">IV. Sekolah Asal &amp; Minat</h3>
                </div>
                <div class="grid grid-cols-1 gap-2 text-xs">
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Sekolah Asal</span><span class="font-semibold text-right">{{ props.dossier?.previous_school }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Hobi / Minat</span><span class="font-semibold text-right">{{ props.dossier?.student_hobby }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-muted-foreground">Cita-cita</span><span class="font-semibold text-right">{{ props.dossier?.student_aspiration }}</span></div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- REALISTIC PAPER SHEET (SCALED TRUE A4 PDF-LIKE VIEWER)         -->
        <!-- ============================================================== -->
        <div
            class="print-paper-container max-w-4xl mx-auto"
            :class="[mobileViewMode === 'a4' ? 'block' : 'hidden sm:block print:block']"
        >
            <DossierA4Preview
                :school-info="props.schoolInfo"
                :dossier="props.dossier"
                :is-alumni="isAlumni"
                :uploading-photo="quickPhotoForm.processing"
                @upload-photo="triggerQuickPhotoUpload"
            />
        </div>

        <!-- ============================================================== -->
        <!-- MODAL FORM: UBAH / LENGKAPI DATA BUKU INDUK                     -->
        <!-- ============================================================== -->
        <Teleport to="body">
            <div
                v-if="isEditModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-5 bg-slate-950/70 backdrop-blur-xs overflow-y-auto overscroll-contain"
                @click.self="isEditModalOpen = false"
            >
            <div class="bg-card text-card-foreground border-t sm:border border-border rounded-t-3xl sm:rounded-3xl max-w-3xl w-full p-5 sm:p-7 pb-[max(1rem,env(safe-area-inset-bottom))] sm:pb-7 shadow-2xl relative animate-in slide-in-from-bottom-8 sm:fade-in sm:zoom-in-95 duration-200 sm:my-auto max-h-[92dvh] sm:max-h-[90vh] flex flex-col">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mb-2.5 shrink-0"></div>
                <!-- Header Modal -->
                <div class="flex items-center justify-between pb-4 border-b border-border/70 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <Edit3 class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-foreground">
                                Ubah & Lengkapi Data Buku Induk
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                Siswa: <strong>{{ props.dossier?.full_name }}</strong> (NIS: {{ props.dossier?.nis }})
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="isEditModalOpen = false"
                        class="p-2 rounded-full text-muted-foreground hover:text-foreground hover:bg-muted transition cursor-pointer"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Tabs Navigasi Form -->
                <div class="flex items-center gap-1.5 py-3 border-b border-border/60 overflow-x-auto shrink-0 text-xs font-semibold">
                    <button
                        type="button"
                        @click="activeTab = 'identity'"
                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer shrink-0"
                        :class="activeTab === 'identity' ? 'bg-primary text-primary-foreground shadow-xs' : 'text-muted-foreground hover:bg-muted hover:text-foreground'"
                    >
                        Identitas Murid
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'physical'"
                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer shrink-0"
                        :class="activeTab === 'physical' ? 'bg-primary text-primary-foreground shadow-xs' : 'text-muted-foreground hover:bg-muted hover:text-foreground'"
                    >
                        Fisik & Kesehatan
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'address'"
                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer shrink-0"
                        :class="activeTab === 'address' ? 'bg-primary text-primary-foreground shadow-xs' : 'text-muted-foreground hover:bg-muted hover:text-foreground'"
                    >
                        Tempat Tinggal
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'parents'"
                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer shrink-0"
                        :class="activeTab === 'parents' ? 'bg-primary text-primary-foreground shadow-xs' : 'text-muted-foreground hover:bg-muted hover:text-foreground'"
                    >
                        Data Orang Tua
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'photo'"
                        class="px-3 py-1.5 rounded-lg transition-all cursor-pointer shrink-0"
                        :class="activeTab === 'photo' ? 'bg-primary text-primary-foreground shadow-xs' : 'text-muted-foreground hover:bg-muted hover:text-foreground'"
                    >
                        Pas Foto Siswa
                    </button>
                </div>

                <!-- Body Form Scrollable -->
                <form @submit.prevent="submitUpdate" class="flex-1 overflow-y-auto py-4 pr-1 space-y-4">
                    <!-- TAB 1: IDENTITAS MURID -->
                    <div v-show="activeTab === 'identity'" class="space-y-3.5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <Label class="text-xs font-semibold">Nama Panggilan</Label>
                                <Input v-model="form.nickname" placeholder="Nama panggilan santai..." class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Jenis Kelamin</Label>
                                <select v-model="form.gender" class="w-full h-9 rounded-md border border-input bg-background px-3 text-xs mt-1">
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">NIK (Nomor Induk Kependudukan)</Label>
                                <Input v-model="form.nik" placeholder="16 digit NIK..." class="h-9 text-xs mt-1 font-mono" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Nomor Kartu Keluarga (KK)</Label>
                                <Input v-model="form.no_kk" placeholder="16 digit No. KK..." class="h-9 text-xs mt-1 font-mono" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">No. Registrasi Akta Lahir</Label>
                                <Input v-model="form.birth_certificate_no" placeholder="Contoh: 3276-LT-0102..." class="h-9 text-xs mt-1 font-mono" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">NISN (Bila Ada)</Label>
                                <Input v-model="form.nisn" placeholder="Nomor NISN siswa..." class="h-9 text-xs mt-1 font-mono" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Tempat Lahir</Label>
                                <Input v-model="form.birth_place" placeholder="Kota lahir..." class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Tanggal Lahir</Label>
                                <Input type="date" v-model="form.birth_date" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Anak Ke-</Label>
                                <Input type="number" v-model="form.child_number" min="1" max="20" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Jumlah Bersaudara</Label>
                                <Input type="number" v-model="form.siblings_count" min="0" max="20" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Bahasa Sehari-hari di Rumah</Label>
                                <Input v-model="form.home_language" placeholder="Bahasa Indonesia, Jawa, dll" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Kategori Khusus (PDBK)</Label>
                                <Input v-model="form.special_needs_type" placeholder="Reguler / Nama PDBK bila ada" class="h-9 text-xs mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: FISIK & KESEHATAN -->
                    <div v-show="activeTab === 'physical'" class="space-y-3.5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div>
                                <Label class="text-xs font-semibold">Golongan Darah</Label>
                                <select v-model="form.blood_type" class="w-full h-9 rounded-md border border-input bg-background px-3 text-xs mt-1">
                                    <option value="">Pilih Golongan Darah</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="AB">AB</option>
                                    <option value="O">O</option>
                                </select>
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Tinggi Badan (cm)</Label>
                                <Input type="number" v-model="form.height" placeholder="Contoh: 120" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Berat Badan (kg)</Label>
                                <Input type="number" v-model="form.weight" placeholder="Contoh: 22" class="h-9 text-xs mt-1" />
                            </div>
                        </div>
                        <div>
                            <Label class="text-xs font-semibold">Riwayat Alergi / Penyakit yang Sering Diderita</Label>
                            <Input v-model="form.frequent_disease" placeholder="Contoh: Alergi udang, asma dingin, batuk pilek..." class="h-9 text-xs mt-1" />
                        </div>
                        <div>
                            <Label class="text-xs font-semibold">Riwayat Penyakit Berat / Pernah Operasi</Label>
                            <Input v-model="form.severe_disease_history" placeholder="Contoh: Tidak ada / pernah operasi amandel 2024..." class="h-9 text-xs mt-1" />
                        </div>
                    </div>

                    <!-- TAB 3: DOMISILI & TEMPAT TINGGAL -->
                    <div v-show="activeTab === 'address'" class="space-y-3.5">
                        <div>
                            <Label class="text-xs font-semibold">Alamat Lengkap</Label>
                            <Input v-model="form.address" placeholder="Jalan, nomor rumah, perumahan..." class="h-9 text-xs mt-1" />
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                            <div>
                                <Label class="text-xs font-semibold">RT</Label>
                                <Input v-model="form.rt" placeholder="01" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">RW</Label>
                                <Input v-model="form.rw" placeholder="02" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Dusun / Lingkungan</Label>
                                <Input v-model="form.dusun" placeholder="Dusun / blok..." class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Kode Pos</Label>
                                <Input v-model="form.postal_code" placeholder="65143" class="h-9 text-xs mt-1 font-mono" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div>
                                <Label class="text-xs font-semibold">Kelurahan / Desa</Label>
                                <Input v-model="form.village" placeholder="Kelurahan..." class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Kecamatan</Label>
                                <Input v-model="form.district" placeholder="Kecamatan..." class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Kota / Kabupaten</Label>
                                <Input v-model="form.city" placeholder="Kota Malang, dll" class="h-9 text-xs mt-1" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <Label class="text-xs font-semibold">Tinggal Bersama</Label>
                                <Input v-model="form.living_with" placeholder="Bersama Orang Tua Kandung, dll" class="h-9 text-xs mt-1" />
                            </div>
                            <div>
                                <Label class="text-xs font-semibold">Moda Transportasi ke Sekolah</Label>
                                <Input v-model="form.transportation" placeholder="Kendaraan Pribadi / Antar Jemput" class="h-9 text-xs mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: DATA ORANG TUA & KONTAK -->
                    <div v-show="activeTab === 'parents'" class="space-y-4">
                        <div class="rounded-xl border border-border/80 p-3.5 space-y-3 bg-muted/20">
                            <h4 class="text-xs font-bold text-primary uppercase tracking-wider">A. Data Ayah</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <Label class="text-xs font-semibold">Nama Lengkap Ayah</Label>
                                    <Input v-model="form.father_name" class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">NIK Ayah</Label>
                                    <Input v-model="form.father_nik" class="h-9 text-xs mt-1 font-mono" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Pendidikan Terakhir Ayah</Label>
                                    <Input v-model="form.father_education" placeholder="S1 / S2 / SMA..." class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Pekerjaan Ayah</Label>
                                    <Input v-model="form.father_job" placeholder="PNS, Karyawan Swasta, Wiraswasta..." class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Penghasilan Bulanan</Label>
                                    <Input v-model="form.father_income" placeholder="Contoh: > 10 Juta" class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">No. HP / WhatsApp Ayah</Label>
                                    <Input v-model="form.father_phone" placeholder="0812..." class="h-9 text-xs mt-1 font-mono" />
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-border/80 p-3.5 space-y-3 bg-muted/20">
                            <h4 class="text-xs font-bold text-primary uppercase tracking-wider">B. Data Ibu</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <Label class="text-xs font-semibold">Nama Lengkap Ibu</Label>
                                    <Input v-model="form.mother_name" class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">NIK Ibu</Label>
                                    <Input v-model="form.mother_nik" class="h-9 text-xs mt-1 font-mono" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Pendidikan Terakhir Ibu</Label>
                                    <Input v-model="form.mother_education" placeholder="S1 / S2 / SMA..." class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Pekerjaan Ibu</Label>
                                    <Input v-model="form.mother_job" placeholder="Ibu Rumah Tangga, Dokter, dll" class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Penghasilan Bulanan</Label>
                                    <Input v-model="form.mother_income" placeholder="Contoh: 5 - 10 Juta" class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">No. HP / WhatsApp Ibu</Label>
                                    <Input v-model="form.mother_phone" placeholder="0812..." class="h-9 text-xs mt-1 font-mono" />
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-border/80 p-3.5 space-y-3 bg-muted/20">
                            <h4 class="text-xs font-bold text-primary uppercase tracking-wider">C. Kontak Darurat & Minat</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <Label class="text-xs font-semibold">Nama Kontak Darurat</Label>
                                    <Input v-model="form.emergency_contact_name" placeholder="Nama..." class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">No. HP Darurat</Label>
                                    <Input v-model="form.emergency_contact_phone" placeholder="08..." class="h-9 text-xs mt-1 font-mono" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Hubungan</Label>
                                    <Input v-model="form.emergency_contact_relation" placeholder="Ayah / Ibu / Kakek" class="h-9 text-xs mt-1" />
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <Label class="text-xs font-semibold">Hobi Siswa</Label>
                                    <Input v-model="form.student_hobby" placeholder="Contoh: Menggambar, Berenang, Membaca" class="h-9 text-xs mt-1" />
                                </div>
                                <div>
                                    <Label class="text-xs font-semibold">Cita-cita Siswa</Label>
                                    <Input v-model="form.student_aspiration" placeholder="Contoh: Arsitek, Dokter, Hafidz" class="h-9 text-xs mt-1" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 5: PAS FOTO SISWA -->
                    <div v-show="activeTab === 'photo'" class="space-y-4">
                        <div class="flex flex-col items-center justify-center p-6 border-2 border-dashed border-border rounded-2xl bg-muted/20 text-center space-y-3">
                            <div class="w-32 h-40 rounded-lg border-2 border-border overflow-hidden bg-card shadow-xs flex items-center justify-center">
                                <img
                                    v-if="photoPreview"
                                    :src="photoPreview"
                                    alt="Preview Foto Siswa"
                                    class="w-full h-full object-cover"
                                />
                                <div v-else class="text-muted-foreground flex flex-col items-center text-xs">
                                    <User class="w-10 h-10 mb-1 opacity-50" />
                                    <span>Belum Ada Foto</span>
                                </div>
                            </div>

                            <div>
                                <Label for="photo-file" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-primary-foreground text-xs font-bold cursor-pointer hover:bg-primary/90 transition shadow-xs">
                                    <Upload class="w-4 h-4" />
                                    <span>Unggah Pas Foto Resmi (3x4)</span>
                                </Label>
                                <input
                                    id="photo-file"
                                    type="file"
                                    accept="image/*"
                                    @change="handlePhotoUpload"
                                    class="hidden"
                                />
                                <p class="text-[11px] text-muted-foreground mt-2">
                                    Format: JPG/PNG, ukuran proporsional 3x4 (maksimal 3 MB).
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Modal -->
                    <div class="pt-4 border-t border-border flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 sm:gap-2.5 shrink-0">
                        <Button
                            type="button"
                            variant="outline"
                            class="rounded-xl h-10 sm:h-9 text-xs font-semibold cursor-pointer w-full sm:w-auto"
                            @click="isEditModalOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-xl h-10 sm:h-9 text-xs font-bold gap-1.5 cursor-pointer bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs w-full sm:w-auto"
                        >
                            <Save class="w-4 h-4" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Data Buku Induk' }}</span>
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
