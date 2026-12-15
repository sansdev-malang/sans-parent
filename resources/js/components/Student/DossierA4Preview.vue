<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Camera, Maximize2, User, ZoomIn, ZoomOut } from '@lucide/vue';

const props = defineProps<{
    schoolInfo: Record<string, any> | null;
    dossier: Record<string, any> | null;
    isAlumni?: boolean;
    uploadingPhoto?: boolean;
}>();

const emit = defineEmits<{
    (e: 'upload-photo'): void;
}>();

const A4_WIDTH_PX = 794;
const a4ViewportRef = ref<HTMLElement | null>(null);
const a4PaperRef = ref<HTMLElement | null>(null);
const fitScale = ref<number>(1);
const manualZoom = ref<number | null>(null);
const paperNaturalHeight = ref<number>(1123);

let viewportObserver: ResizeObserver | null = null;
let paperObserver: ResizeObserver | null = null;

const effectiveScale = computed(() => {
    const base = manualZoom.value ?? fitScale.value;
    return Math.max(0.35, Math.min(1.35, Number(base.toFixed(3))));
});

const updateMeasurements = () => {
    if (a4ViewportRef.value) {
        const style = window.getComputedStyle(a4ViewportRef.value);
        const horizontalPadding = parseFloat(style.paddingLeft || '0') + parseFloat(style.paddingRight || '0');
        const availableWidth = Math.max(260, a4ViewportRef.value.clientWidth - horizontalPadding);
        fitScale.value = Math.min(1, availableWidth / A4_WIDTH_PX);
    }
    if (a4PaperRef.value) {
        paperNaturalHeight.value = Math.max(900, a4PaperRef.value.scrollHeight);
    }
};

onMounted(() => {
    updateMeasurements();
    if (typeof ResizeObserver !== 'undefined') {
        viewportObserver = new ResizeObserver(() => updateMeasurements());
        paperObserver = new ResizeObserver(() => updateMeasurements());
        if (a4ViewportRef.value) viewportObserver.observe(a4ViewportRef.value);
        if (a4PaperRef.value) paperObserver.observe(a4PaperRef.value);
    }
});

onUnmounted(() => {
    viewportObserver?.disconnect();
    paperObserver?.disconnect();
});

const zoomIn = () => {
    manualZoom.value = Math.min(1.35, Number((effectiveScale.value + 0.15).toFixed(2)));
};

const zoomOut = () => {
    manualZoom.value = Math.max(0.35, Number((effectiveScale.value - 0.15).toFixed(2)));
};

const resetZoomFit = () => {
    manualZoom.value = null;
    updateMeasurements();
};

defineExpose({ updateMeasurements });
</script>

<template>
    <div class="space-y-2.5">
        <!-- PDF-Viewer Style Toolbar -->
        <div class="no-print flex items-center justify-between gap-2 px-3.5 py-2 rounded-2xl bg-card dark:bg-zinc-900 border border-border/70 dark:border-zinc-800 text-xs shadow-2xs">
            <span class="font-bold text-foreground truncate">Pratinjau Dokumen A4 (210 × 297 mm)</span>
            <div class="flex items-center gap-1 shrink-0">
                <button
                    type="button"
                    @click="zoomOut"
                    title="Perkecil"
                    class="w-7 h-7 rounded-lg border border-border/70 dark:border-zinc-700 bg-background dark:bg-zinc-950 hover:bg-muted flex items-center justify-center cursor-pointer"
                >
                    <ZoomOut class="w-3.5 h-3.5" />
                </button>
                <button
                    type="button"
                    @click="resetZoomFit"
                    class="px-2 h-7 rounded-lg border border-border/70 dark:border-zinc-700 bg-background dark:bg-zinc-950 hover:bg-muted text-[11px] font-bold cursor-pointer"
                    title="Sesuaikan Lebar Layar"
                >
                    {{ manualZoom === null ? `Fit (${Math.round(effectiveScale * 100)}%)` : `${Math.round(effectiveScale * 100)}%` }}
                </button>
                <button
                    type="button"
                    @click="zoomIn"
                    title="Perbesar"
                    class="w-7 h-7 rounded-lg border border-border/70 dark:border-zinc-700 bg-background dark:bg-zinc-950 hover:bg-muted flex items-center justify-center cursor-pointer"
                >
                    <ZoomIn class="w-3.5 h-3.5" />
                </button>
                <button
                    type="button"
                    @click="resetZoomFit"
                    title="Reset Fit"
                    class="hidden sm:flex w-7 h-7 rounded-lg border border-border/70 dark:border-zinc-700 bg-background dark:bg-zinc-950 hover:bg-muted items-center justify-center cursor-pointer"
                >
                    <Maximize2 class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <!-- PDF Paper Canvas Backdrop -->
        <div
            ref="a4ViewportRef"
            class="a4-preview-viewport w-full overflow-x-auto rounded-2xl bg-slate-200/80 dark:bg-zinc-900/90 border border-border/70 dark:border-zinc-800 p-2.5 sm:p-5 print:p-0 print:bg-transparent print:border-none print:overflow-visible"
        >
            <div
                class="a4-scale-box mx-auto print:w-full! print:h-auto!"
                :style="{
                    width: `${Math.round(A4_WIDTH_PX * effectiveScale)}px`,
                    height: `${Math.round(paperNaturalHeight * effectiveScale)}px`,
                }"
            >
                <div
                    ref="a4PaperRef"
                    class="print-paper bg-white text-slate-900 border border-slate-300 shadow-2xl rounded-sm p-10 font-sans print:p-0 print:border-none print:shadow-none print:rounded-none"
                    :style="{
                        width: `${A4_WIDTH_PX}px`,
                        transform: `scale(${effectiveScale})`,
                        transformOrigin: 'top left',
                    }"
                >
                    <!-- KOP SURAT RESMI YAYASAN -->
                    <div class="pb-3 border-b-2 border-slate-900 flex flex-row items-center gap-5 text-center">
                        <img
                            :src="props.schoolInfo?.foundation_logo_url || props.schoolInfo?.logo_url"
                            alt="Logo Yayasan"
                            class="h-20 w-20 object-contain shrink-0"
                        />

                        <div class="flex-1 text-center">
                            <div class="text-xs font-bold text-slate-600 uppercase tracking-widest leading-tight">
                                {{ props.schoolInfo?.foundation }}
                            </div>
                            <h2 class="text-xl font-black text-slate-950 uppercase tracking-tight leading-tight mt-0.5">
                                {{ props.schoolInfo?.school_name }}
                            </h2>
                            <p class="text-[11px] text-slate-600 mt-1 leading-snug max-w-xl mx-auto">
                                {{ props.schoolInfo?.address }}<br>
                                Telp: {{ props.schoolInfo?.phone }} &bull; Website: {{ props.schoolInfo?.website }} &bull; Email: {{ props.schoolInfo?.email }}
                            </p>
                        </div>

                        <img
                            v-if="props.schoolInfo?.unit_logo_url && props.schoolInfo.unit_logo_url !== props.schoolInfo?.foundation_logo_url"
                            :src="props.schoolInfo.unit_logo_url"
                            :alt="`Logo ${props.schoolInfo?.school_name}`"
                            class="h-16 w-16 object-contain shrink-0"
                        />
                        <div v-else class="w-20 shrink-0"></div>
                    </div>
                    <div class="border-t border-slate-900 mt-0.5 mb-5"></div>

                    <!-- TITLE & META BUKU INDUK -->
                    <div class="text-center mb-6">
                        <h3 class="text-base font-black text-slate-900 uppercase tracking-wide underline underline-offset-4 decoration-1">
                            LEMBAR BUKU INDUK & DATA POKOK MURID (DAPODIK)
                        </h3>
                        <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs text-slate-600 mt-1.5 font-medium">
                            <span>Tahun Ajaran: <strong>{{ props.dossier?.academic_year }}</strong></span>
                            <span>•</span>
                            <span>Rombel / Kelas: <strong class="text-slate-900">{{ props.dossier?.classroom }}</strong></span>
                            <span>•</span>
                            <span>Nomor Induk Siswa (NIS): <strong class="font-mono text-slate-900">{{ props.dossier?.nis }}</strong></span>
                        </div>
                    </div>

                    <!-- SEKSI 1: IDENTITAS MURID (DENGAN PAS FOTO 3X4 DI KANAN) -->
                    <div class="mb-6 print-avoid-break">
                        <div class="bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-emerald-700 font-extrabold text-xs uppercase tracking-wider text-slate-900 mb-3 flex items-center justify-between">
                            <span>I. IDENTITAS MURID</span>
                            <span class="text-[10px] font-normal lowercase text-slate-500">dokumen resmi kependudukan</span>
                        </div>

                        <div class="flex flex-row gap-5 items-start">
                            <div class="flex-1 w-full overflow-hidden">
                                <table class="w-full text-xs text-slate-800 border-collapse table-fixed">
                                    <tbody>
                                        <tr class="border-b border-slate-100">
                                            <td class="w-48 py-1.5 font-semibold text-slate-600">1. Nama Lengkap Murid</td>
                                            <td class="w-3 py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-black text-slate-950 uppercase tracking-wide break-words">{{ props.dossier?.full_name }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">2. Nama Panggilan</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-bold text-slate-900 break-words">{{ props.dossier?.nickname }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">3. Jenis Kelamin</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-medium">{{ props.dossier?.gender_label }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">4. Nomor Induk Kependudukan (NIK)</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-mono font-bold text-slate-900 break-words">{{ props.dossier?.nik }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">5. Nomor Kartu Keluarga (KK)</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-mono font-bold text-slate-900 break-words">{{ props.dossier?.no_kk }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">6. No. Registrasi Akta Kelahiran</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-medium break-words">{{ props.dossier?.birth_certificate_no }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">7. NISN</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-mono font-semibold text-slate-900">{{ props.dossier?.nisn }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">8. Tempat, Tanggal Lahir</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-bold text-slate-900 break-words">
                                                {{ props.dossier?.birth_place }}, {{ props.dossier?.birth_date_formatted }}
                                            </td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">9. Agama & Kewarganegaraan</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-medium">{{ props.dossier?.religion }} / {{ props.dossier?.citizenship }}</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">10. Anak Ke- / Dari Bersaudara</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-medium">Anak ke-<strong>{{ props.dossier?.child_number }}</strong> dari <strong>{{ props.dossier?.siblings_count }}</strong> bersaudara</td>
                                        </tr>
                                        <tr class="border-b border-slate-100">
                                            <td class="py-1.5 font-semibold text-slate-600">11. Bahasa Sehari-hari / Suku</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-medium">{{ props.dossier?.home_language }} / {{ props.dossier?.ethnic_group }}</td>
                                        </tr>
                                        <tr>
                                            <td class="py-1.5 font-semibold text-slate-600">12. Kebutuhan Khusus (PDBK)</td>
                                            <td class="py-1.5 font-bold">:</td>
                                            <td class="py-1.5 font-medium">{{ props.dossier?.special_needs_type }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- PAS FOTO 3X4 CONTAINER -->
                            <div class="w-32 flex flex-col items-center shrink-0 self-start mt-0">
                                <div class="w-28 h-36 rounded-md border-2 border-slate-300 bg-slate-50 flex flex-col items-center justify-center text-center shadow-xs overflow-hidden p-0.5">
                                    <img
                                        v-if="props.dossier?.photo_url"
                                        :src="props.dossier.photo_url"
                                        :alt="props.dossier.full_name"
                                        class="w-full h-full object-cover rounded-xs"
                                    />
                                    <div v-else class="flex flex-col items-center justify-center text-slate-400 p-2">
                                        <User class="w-8 h-8 text-slate-300 mb-1" />
                                        <span class="text-[10px] font-bold leading-tight">PAS FOTO<br>3 x 4</span>
                                    </div>
                                </div>
                                <span class="text-[9px] text-slate-400 mt-1">Foto Resmi Siswa</span>
                                <button
                                    v-if="!isAlumni"
                                    type="button"
                                    @click="emit('upload-photo')"
                                    :disabled="uploadingPhoto"
                                    class="no-print mt-1.5 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold shadow-xs cursor-pointer disabled:opacity-60"
                                >
                                    <Camera class="w-3 h-3" />
                                    <span>{{ uploadingPhoto ? 'Mengunggah...' : props.dossier?.photo_url ? 'Ganti Foto' : 'Upload Foto' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- SEKSI 2: DOMISILI & KESEHATAN FISIK -->
                    <div class="mb-6 print-avoid-break">
                        <div class="bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-emerald-700 font-extrabold text-xs uppercase tracking-wider text-slate-900 mb-3 flex items-center justify-between">
                            <span>II. TEMPAT TINGGAL & DATA KESEHATAN FISIK</span>
                            <span class="text-[10px] font-normal lowercase text-slate-500">rekam fisik & domisili</span>
                        </div>

                        <table class="w-full text-xs text-slate-800 border-collapse table-fixed">
                            <tbody>
                                <tr class="border-b border-slate-100">
                                    <td class="w-48 py-1.5 font-semibold text-slate-600">1. Alamat Tempat Tinggal</td>
                                    <td class="w-3 py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-semibold text-slate-950 break-words">{{ props.dossier?.address }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">2. RT / RW / Dusun</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">RT {{ props.dossier?.rt }} / RW {{ props.dossier?.rw }} {{ props.dossier?.dusun !== '-' ? ' - ' + props.dossier?.dusun : '' }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">3. Kelurahan / Desa</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.village }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">4. Kecamatan / Kota / Kode Pos</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.district }}, {{ props.dossier?.city }} ({{ props.dossier?.postal_code }})</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">5. Tinggal Bersama / Transportasi</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.living_with }} / {{ props.dossier?.transportation }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">6. Golongan Darah / Berat / Tinggi</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-bold text-slate-900">
                                        Gol: {{ props.dossier?.blood_type }} &bull; Berat: {{ props.dossier?.weight }} &bull; Tinggi: {{ props.dossier?.height }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1.5 font-semibold text-slate-600">7. Riwayat Alergi / Penyakit Sering</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium italic text-slate-700">{{ props.dossier?.frequent_disease }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- SEKSI 3: DATA ORANG TUA (AYAH & IBU KANDUNG) -->
                    <div class="mb-6 print-avoid-break">
                        <div class="bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-emerald-700 font-extrabold text-xs uppercase tracking-wider text-slate-900 mb-3 flex items-center justify-between">
                            <span>III. DATA ORANG TUA (AYAH & IBU KANDUNG)</span>
                            <span class="text-[10px] font-normal lowercase text-slate-500">wali murid resmi</span>
                        </div>

                        <table class="w-full text-xs text-slate-800 border-collapse table-fixed">
                            <tbody>
                                <tr class="border-b border-slate-100 bg-slate-50/50">
                                    <td colspan="3" class="py-1 font-bold text-emerald-800 text-[11px] uppercase tracking-wider">
                                        A. DATA AYAH KANDUNG
                                    </td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="w-48 py-1.5 font-semibold text-slate-600">1. Nama Lengkap Ayah</td>
                                    <td class="w-3 py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-bold text-slate-950 uppercase">{{ props.dossier?.father_name }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">2. NIK Ayah</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-mono font-medium">{{ props.dossier?.father_nik }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">3. Tempat, Tgl Lahir Ayah</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.father_birth_place }}, {{ props.dossier?.father_birth_formatted }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">4. Pendidikan / Pekerjaan</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.father_education }} / {{ props.dossier?.father_job }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">5. Penghasilan / No. Telepon</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.father_income }} &bull; Telp: {{ props.dossier?.father_phone }}</td>
                                </tr>

                                <tr class="border-b border-slate-100 bg-slate-50/50">
                                    <td colspan="3" class="py-1 font-bold text-emerald-800 text-[11px] uppercase tracking-wider pt-2">
                                        B. DATA IBU KANDUNG
                                    </td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">1. Nama Lengkap Ibu</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-bold text-slate-950 uppercase">{{ props.dossier?.mother_name }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">2. NIK Ibu</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-mono font-medium">{{ props.dossier?.mother_nik }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">3. Tempat, Tgl Lahir Ibu</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.mother_birth_place }}, {{ props.dossier?.mother_birth_formatted }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">4. Pendidikan / Pekerjaan</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.mother_education }} / {{ props.dossier?.mother_job }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">5. Penghasilan / No. Telepon</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.mother_income }} &bull; Telp: {{ props.dossier?.mother_phone }}</td>
                                </tr>

                                <tr class="border-b border-slate-100 bg-slate-50/50">
                                    <td colspan="3" class="py-1 font-bold text-emerald-800 text-[11px] uppercase tracking-wider pt-2">
                                        C. KONTAK DARURAT (EMERGENCY CONTACT)
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-1.5 font-semibold text-slate-600">1. Nama & Nomor Telepon</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-bold text-slate-900">
                                        {{ props.dossier?.emergency_contact_name }} ({{ props.dossier?.emergency_contact_relation }}) &bull; Telp: {{ props.dossier?.emergency_contact_phone }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- SEKSI 4: PENDIDIKAN SEBELUMNYA & MINAT -->
                    <div class="mb-8 print-avoid-break">
                        <div class="bg-slate-100 px-3 py-1.5 rounded-lg border-l-4 border-emerald-700 font-extrabold text-xs uppercase tracking-wider text-slate-900 mb-3 flex items-center justify-between">
                            <span>IV. PENDIDIKAN SEBELUMNYA & MINAT SISWA</span>
                        </div>

                        <table class="w-full text-xs text-slate-800 border-collapse table-fixed">
                            <tbody>
                                <tr class="border-b border-slate-100">
                                    <td class="w-48 py-1.5 font-semibold text-slate-600">1. Sekolah Asal Sebelumnya</td>
                                    <td class="w-3 py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-semibold text-slate-900">{{ props.dossier?.previous_school }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">2. Alamat Sekolah Asal</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.previous_school_address }}</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-1.5 font-semibold text-slate-600">3. Tanggal Terdaftar Resmi</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-medium">{{ props.dossier?.enrolled_date }}</td>
                                </tr>
                                <tr>
                                    <td class="py-1.5 font-semibold text-slate-600">4. Hobi & Cita-cita Siswa</td>
                                    <td class="py-1.5 font-bold">:</td>
                                    <td class="py-1.5 font-bold text-slate-900">Hobi: {{ props.dossier?.student_hobby }} &bull; Cita-cita: {{ props.dossier?.student_aspiration }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- TANDA TANGAN RESMI PENGESAHAN (PRINT FOOTER) -->
                    <div class="pt-6 border-t border-slate-300 flex justify-between items-start text-xs text-slate-800 print-avoid-break">
                        <div class="text-center w-56">
                            <div>Mengetahui,</div>
                            <div class="font-bold text-slate-900">Kepala {{ props.schoolInfo?.school_name }}</div>
                            <div class="h-20"></div>
                            <div class="font-black text-slate-950 underline underline-offset-2 uppercase tracking-wide">
                                ( .................................................... )
                            </div>
                            <div class="text-[10px] text-slate-500 mt-0.5">NIP / NIK Yayasan</div>
                        </div>

                        <div class="text-center w-56">
                            <div>Malang, {{ new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) }}</div>
                            <div class="font-bold text-slate-900">Orang Tua / Wali Murid</div>
                            <div class="h-20"></div>
                            <div class="font-black text-slate-950 underline underline-offset-2 uppercase tracking-wide">
                                ( {{ props.dossier?.father_name !== '-' ? props.dossier?.father_name : (props.dossier?.mother_name !== '-' ? props.dossier?.mother_name : 'Wali Murid') }} )
                            </div>
                            <div class="text-[10px] text-slate-500 mt-0.5">Tanda Tangan & Nama Terang</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    .no-print,
    nav,
    aside,
    header,
    footer,
    #sidebar,
    .mobile-bottom-nav,
    .saans-bottom-nav,
    button {
        display: none !important;
    }

    body, html {
        background: #ffffff !important;
        color: #0f172a !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .print-paper-container {
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .a4-preview-viewport,
    .a4-scale-box {
        width: 100% !important;
        height: auto !important;
        overflow: visible !important;
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
    }

    .print-paper {
        border: none !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        padding: 10mm 15mm !important;
        width: 100% !important;
        transform: none !important;
    }

    .print-avoid-break {
        page-break-inside: avoid;
        break-inside: avoid;
    }

    @page {
        size: A4 portrait;
        margin: 8mm 10mm;
    }
}
</style>
