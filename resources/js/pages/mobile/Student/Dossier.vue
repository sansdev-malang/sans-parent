<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import DossierA4Preview from '@/components/Student/DossierA4Preview.vue';
import {
    Camera,
    Edit3,
    HeartPulse,
    Printer,
    Save,
    Sparkles,
    User,
    Users,
    X,
} from '@lucide/vue';

const props = defineProps<{
    unit: string;
    schoolInfo?: Record<string, any> | null;
    dossier: Record<string, any>;
}>();

const page = usePage();
const isAlumni = computed(() => Boolean((page.props.auth as any)?.isAlumni));
const isEditModalOpen = ref(false);
const mobileViewMode = ref<'cards' | 'a4'>('cards');
const activeTab = ref<
    'identity' | 'physical' | 'address' | 'parents' | 'photo'
>('identity');

const valOrEmpty = (v: any) => (v && v !== '-' ? v : '');

const form = useForm({
    nickname: valOrEmpty(props.dossier?.nickname),
    nisn: valOrEmpty(props.dossier?.nisn),
    nik: valOrEmpty(props.dossier?.nik),
    no_kk: valOrEmpty(props.dossier?.no_kk),
    birth_certificate_no: valOrEmpty(props.dossier?.birth_certificate_no),
    birth_place: valOrEmpty(props.dossier?.birth_place),
    birth_date: props.dossier?.birth_date || '',
    blood_type: valOrEmpty(props.dossier?.blood_type),
    height: props.dossier?.height_num || '',
    weight: props.dossier?.weight_num || '',
    address: valOrEmpty(props.dossier?.address),
    rt: valOrEmpty(props.dossier?.rt),
    rw: valOrEmpty(props.dossier?.rw),
    village: valOrEmpty(props.dossier?.village),
    district: valOrEmpty(props.dossier?.district),
    city: props.dossier?.city !== '-' ? props.dossier?.city : 'Malang',
    father_name: valOrEmpty(props.dossier?.father_name),
    father_phone: valOrEmpty(props.dossier?.father_phone),
    father_job: valOrEmpty(props.dossier?.father_job),
    mother_name: valOrEmpty(props.dossier?.mother_name),
    mother_phone: valOrEmpty(props.dossier?.mother_phone),
    mother_job: valOrEmpty(props.dossier?.mother_job),
    emergency_contact_name: valOrEmpty(props.dossier?.emergency_contact_name),
    emergency_contact_phone: valOrEmpty(props.dossier?.emergency_contact_phone),
    student_hobby: valOrEmpty(props.dossier?.student_hobby),
    student_aspiration: valOrEmpty(props.dossier?.student_aspiration),
    photo: null as File | null,
});

const photoPreview = ref<string | null>(props.dossier?.photo_url || null);
const onPhoto = (e: Event) => {
    const f = (e.target as HTMLInputElement).files?.[0];
    if (f) {
        form.photo = f;
        photoPreview.value = URL.createObjectURL(f);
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
            toast.error(
                'Gagal menyimpan data. Periksa kembali isian atau ukuran foto.',
            );
        },
    });
};

const quickPhotoInputRef = ref<HTMLInputElement | null>(null);
const quickPhotoForm = useForm({
    photo: null as File | null,
});

const triggerQuickPhoto = () => {
    if (isAlumni.value || quickPhotoForm.processing) return;
    quickPhotoInputRef.value?.click();
};

const handleQuickPhoto = (e: Event) => {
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
            toast.error(
                (errs as any)?.photo ||
                    'Gagal mengunggah foto siswa (maks. 3 MB JPG/PNG/WEBP).',
            );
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

    <div class="space-y-3.5 p-4">
        <!-- Profile Header Card -->
        <section
            class="flex items-center gap-3.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <input
                ref="quickPhotoInputRef"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                class="hidden"
                @change="handleQuickPhoto"
            />
            <div class="relative shrink-0">
                <div
                    class="flex h-20 w-16 items-center justify-center overflow-hidden rounded-2xl border border-slate-200/70 bg-slate-100 dark:border-zinc-700 dark:bg-zinc-800"
                >
                    <img
                        v-if="dossier?.photo_url"
                        :src="dossier.photo_url"
                        :alt="dossier?.full_name"
                        class="h-full w-full object-cover"
                    />
                    <User v-else class="h-7 w-7 text-slate-400" />
                </div>
                <button
                    v-if="!isAlumni"
                    type="button"
                    @click="triggerQuickPhoto"
                    :disabled="quickPhotoForm.processing"
                    title="Upload / Ganti Foto Anak"
                    class="absolute -right-1.5 -bottom-1.5 flex h-6 w-6 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-[#009846] text-white shadow-md active:scale-90 dark:border-zinc-900"
                >
                    <Camera class="h-3 w-3" />
                </button>
            </div>
            <div class="min-w-0 flex-1 space-y-1">
                <h2
                    class="text-sm leading-snug font-extrabold text-slate-900 dark:text-white"
                >
                    {{ dossier?.full_name }}
                </h2>
                <div class="flex flex-wrap gap-1.5 text-[10px]">
                    <span
                        class="rounded-full bg-[#009846]/12 px-2 py-0.5 font-bold text-[#007a38] dark:text-emerald-300"
                        >{{ dossier?.classroom }}</span
                    >
                    <span
                        class="rounded-full bg-slate-100 px-2 py-0.5 font-mono font-semibold dark:bg-zinc-800"
                        >NIS {{ dossier?.nis }}</span
                    >
                </div>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    {{ dossier?.birth_place }},
                    {{ dossier?.birth_date_formatted }}
                </p>
            </div>
        </section>

        <!-- Aksi -->
        <section class="no-print flex gap-2">
            <button
                v-if="!isAlumni"
                type="button"
                @click="isEditModalOpen = true"
                class="flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-extrabold text-white shadow-sm"
            >
                <Edit3 class="h-4 w-4" />
                <span>Lengkapi / Ubah Data</span>
            </button>
            <button
                v-if="mobileViewMode === 'a4'"
                type="button"
                @click="printDocument"
                class="flex h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-2xl bg-slate-900 px-3.5 text-xs font-bold text-white dark:bg-zinc-800"
            >
                <Printer class="h-3.5 w-3.5 text-amber-300" />
                <span>Cetak PDF</span>
            </button>
        </section>

        <!-- Segmented Toggle: Ringkasan HP vs Pratinjau A4 (Tetap di Mode Mobile!) -->
        <section
            class="no-print grid grid-cols-2 gap-1 rounded-2xl border border-slate-200/80 bg-white p-1 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <button
                type="button"
                @click="mobileViewMode = 'cards'"
                class="cursor-pointer rounded-xl py-2 text-xs font-extrabold transition-colors"
                :class="
                    mobileViewMode === 'cards'
                        ? 'bg-[#009846] text-white'
                        : 'text-slate-600 dark:text-zinc-300'
                "
            >
                Ringkasan HP
            </button>
            <button
                type="button"
                @click="mobileViewMode = 'a4'"
                class="cursor-pointer rounded-xl py-2 text-xs font-extrabold transition-colors"
                :class="
                    mobileViewMode === 'a4'
                        ? 'bg-[#009846] text-white'
                        : 'text-slate-600 dark:text-zinc-300'
                "
            >
                Pratinjau Kertas A4
            </button>
        </section>

        <!-- Mode Pratinjau A4 (Skala PDF-Like di Mobile Mode) -->
        <section v-if="mobileViewMode === 'a4'" class="print-paper-container">
            <DossierA4Preview
                :school-info="schoolInfo || null"
                :dossier="dossier"
                :is-alumni="isAlumni"
                :uploading-photo="quickPhotoForm.processing"
                @upload-photo="triggerQuickPhoto"
            />
        </section>

        <template v-else>
            <!-- Identitas -->
            <section
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-4 text-xs shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="flex items-center gap-2 border-b border-slate-100 pb-1 text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:border-zinc-800"
                >
                    <User class="h-4 w-4 text-[#009846]" /><span
                        >I. Identitas Murid</span
                    >
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Panggilan</span
                    ><strong>{{ dossier?.nickname }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jenis Kelamin</span
                    ><strong>{{ dossier?.gender_label }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">NISN</span
                    ><strong class="font-mono">{{ dossier?.nisn }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">NIK Siswa</span
                    ><strong class="font-mono">{{ dossier?.nik }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">No. KK</span
                    ><strong class="font-mono">{{ dossier?.no_kk }}</strong>
                </div>
            </section>

            <!-- Fisik & Domisili -->
            <section
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-4 text-xs shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="flex items-center gap-2 border-b border-slate-100 pb-1 text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:border-zinc-800"
                >
                    <HeartPulse class="h-4 w-4 text-rose-500" /><span
                        >II. Fisik &amp; Alamat</span
                    >
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">TB / BB / Darah</span
                    ><strong
                        >{{ dossier?.height }} / {{ dossier?.weight }} /
                        {{ dossier?.blood_type }}</strong
                    >
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Alamat</span
                    ><strong class="text-right"
                        >{{ dossier?.address }} RT {{ dossier?.rt }}/RW
                        {{ dossier?.rw }}</strong
                    >
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500">Wilayah</span
                    ><strong class="text-right"
                        >{{ dossier?.village }}, {{ dossier?.district }},
                        {{ dossier?.city }}</strong
                    >
                </div>
            </section>

            <!-- Orang Tua -->
            <section
                class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 text-xs shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="flex items-center gap-2 border-b border-slate-100 pb-1 text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:border-zinc-800"
                >
                    <Users class="h-4 w-4 text-sky-500" /><span
                        >III. Orang Tua &amp; Darurat</span
                    >
                </div>
                <div
                    class="space-y-0.5 rounded-2xl bg-slate-50 p-3 dark:bg-zinc-950"
                >
                    <div class="text-[10px] font-bold text-slate-400 uppercase">
                        Ayah
                    </div>
                    <div class="font-extrabold">{{ dossier?.father_name }}</div>
                    <div class="text-[11px] text-slate-500">
                        {{ dossier?.father_job }} &bull;
                        {{ dossier?.father_phone }}
                    </div>
                </div>
                <div
                    class="space-y-0.5 rounded-2xl bg-slate-50 p-3 dark:bg-zinc-950"
                >
                    <div class="text-[10px] font-bold text-slate-400 uppercase">
                        Ibu
                    </div>
                    <div class="font-extrabold">{{ dossier?.mother_name }}</div>
                    <div class="text-[11px] text-slate-500">
                        {{ dossier?.mother_job }} &bull;
                        {{ dossier?.mother_phone }}
                    </div>
                </div>
                <div
                    class="space-y-0.5 rounded-2xl bg-amber-50 p-3 dark:bg-amber-950/35"
                >
                    <div
                        class="text-[10px] font-bold text-amber-700 uppercase dark:text-amber-300"
                    >
                        Kontak Darurat
                    </div>
                    <div class="font-extrabold">
                        {{ dossier?.emergency_contact_name }} ({{
                            dossier?.emergency_contact_relation
                        }})
                    </div>
                    <div class="font-mono text-[11px]">
                        {{ dossier?.emergency_contact_phone }}
                    </div>
                </div>
            </section>

            <section
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-4 text-xs shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="flex items-center gap-2 border-b border-slate-100 pb-1 text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:border-zinc-800"
                >
                    <Sparkles class="h-4 w-4 text-purple-500" /><span
                        >IV. Sekolah Asal &amp; Minat</span
                    >
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Sekolah Asal</span
                    ><strong>{{ dossier?.previous_school }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Hobi</span
                    ><strong>{{ dossier?.student_hobby }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Cita-cita</span
                    ><strong>{{ dossier?.student_aspiration }}</strong>
                </div>
            </section>
        </template>
    </div>

    <Teleport to="body">
        <div
            v-if="isEditModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isEditModalOpen = false"
        >
            <div
                class="flex max-h-[92dvh] w-full max-w-xl animate-in flex-col space-y-3.5 rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 shrink-0 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex shrink-0 items-center justify-between border-b border-slate-100 pb-2.5 dark:border-zinc-800"
                >
                    <h2 class="text-sm font-extrabold">Ubah Data Buku Induk</h2>
                    <button
                        type="button"
                        @click="isEditModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="no-scrollbar flex shrink-0 gap-1.5 overflow-x-auto">
                    <button
                        v-for="t in [
                            { k: 'identity', l: 'Identitas' },
                            { k: 'physical', l: 'Fisik' },
                            { k: 'address', l: 'Alamat' },
                            { k: 'parents', l: 'Orang Tua' },
                            { k: 'photo', l: 'Foto' },
                        ]"
                        :key="t.k"
                        type="button"
                        @click="activeTab = t.k as any"
                        class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-xs font-bold"
                        :class="
                            activeTab === t.k
                                ? 'bg-[#009846] text-white'
                                : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
                        "
                    >
                        {{ t.l }}
                    </button>
                </div>

                <form
                    @submit.prevent="submitUpdate"
                    class="flex-1 space-y-3 overflow-y-auto pr-0.5"
                >
                    <template v-if="activeTab === 'identity'">
                        <input
                            v-model="form.nickname"
                            type="text"
                            placeholder="Nama Panggilan"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.nisn"
                            type="text"
                            placeholder="NISN"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.nik"
                            type="text"
                            placeholder="NIK Siswa"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.no_kk"
                            type="text"
                            placeholder="Nomor KK"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </template>
                    <template v-else-if="activeTab === 'physical'">
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="form.height"
                                type="number"
                                placeholder="Tinggi (cm)"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                            <input
                                v-model="form.weight"
                                type="number"
                                placeholder="Berat (kg)"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                            <input
                                v-model="form.blood_type"
                                type="text"
                                placeholder="Gol. Darah"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                        <input
                            v-model="form.student_hobby"
                            type="text"
                            placeholder="Hobi / Minat Anak"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.student_aspiration"
                            type="text"
                            placeholder="Cita-cita"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </template>
                    <template v-else-if="activeTab === 'address'">
                        <textarea
                            v-model="form.address"
                            rows="2"
                            placeholder="Alamat Jalan / Perumahan"
                            class="w-full rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        ></textarea>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model="form.rt"
                                type="text"
                                placeholder="RT"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                            <input
                                v-model="form.rw"
                                type="text"
                                placeholder="RW"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                v-model="form.village"
                                type="text"
                                placeholder="Kelurahan / Desa"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                            <input
                                v-model="form.district"
                                type="text"
                                placeholder="Kecamatan"
                                class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                    </template>
                    <template v-else-if="activeTab === 'parents'">
                        <input
                            v-model="form.father_name"
                            type="text"
                            placeholder="Nama Ayah"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.father_phone"
                            type="text"
                            placeholder="HP Ayah"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.mother_name"
                            type="text"
                            placeholder="Nama Ibu"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.mother_phone"
                            type="text"
                            placeholder="HP Ibu"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.emergency_contact_phone"
                            type="text"
                            placeholder="HP Kontak Darurat"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </template>
                    <template v-else>
                        <img
                            v-if="photoPreview"
                            :src="photoPreview"
                            alt="Pas Foto"
                            class="mx-auto h-36 w-28 rounded-2xl border object-cover"
                        />
                        <input
                            type="file"
                            accept="image/*"
                            @change="onPhoto"
                            class="w-full text-xs"
                        />
                    </template>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isEditModalOpen = false"
                            class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex h-10 flex-1 items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                        >
                            <Save class="h-4 w-4" />
                            <span>{{
                                form.processing ? 'Menyimpan...' : 'Simpan Data'
                            }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
