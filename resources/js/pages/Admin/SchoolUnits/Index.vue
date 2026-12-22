<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    Building2,
    Plus,
    Edit2,
    Trash2,
    ShieldCheck,
    School,
    Phone,
    Mail,
    MapPin,
    UserCheck,
    CheckCircle2,
    AlertCircle,
    Eye,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface SchoolUnitItem {
    id: number;
    slug: string;
    name: string;
    short_name: string;
    level?: string | null;
    npsn?: string | null;
    nss?: string | null;
    headmaster?: string | null;
    address?: string | null;
    phone?: string | null;
    email?: string | null;
    logo_url?: string | null;
    is_active: boolean;
    order: number;
}

interface Props {
    units: SchoolUnitItem[];
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Unit Sekolah', href: '/admin/school-units' },
        ],
    },
});

const isModalOpen = ref(false);
const editingUnit = ref<SchoolUnitItem | null>(null);
const logoPreview = ref<string | null>(null);

const form = useForm({
    slug: '',
    name: '',
    short_name: '',
    level: 'SD / MI',
    npsn: '',
    nss: '',
    headmaster: '',
    address: '',
    phone: '',
    email: '',
    logo: null as File | null,
    is_active: true,
    order: 0,
});

const openCreateModal = () => {
    editingUnit.value = null;
    form.reset();
    form.logo = null;
    logoPreview.value = null;
    form.is_active = true;
    form.order = props.units.length + 1;
    isModalOpen.value = true;
};

const openEditModal = (unit: SchoolUnitItem) => {
    editingUnit.value = unit;
    form.slug = unit.slug;
    form.name = unit.name;
    form.short_name = unit.short_name;
    form.level = unit.level || 'SD / MI';
    form.npsn = unit.npsn || '';
    form.nss = unit.nss || '';
    form.headmaster = unit.headmaster || '';
    form.address = unit.address || '';
    form.phone = unit.phone || '';
    form.email = unit.email || '';
    form.logo = null;
    logoPreview.value = unit.logo_url || null;
    form.is_active = unit.is_active;
    form.order = unit.order;
    isModalOpen.value = true;
};

const handleLogoChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        form.logo = target.files[0];
        logoPreview.value = URL.createObjectURL(target.files[0]);
    }
};

const submitUnit = () => {
    if (editingUnit.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(`/admin/school-units/${editingUnit.value.id}`, {
            forceFormData: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.logo = null;
                toast.success(
                    `Unit ${form.short_name || form.name} berhasil diperbarui.`,
                );
            },
            onError: (err) => {
                const msg = Object.values(err)[0] as string;
                toast.error(msg || 'Gagal memperbarui data unit sekolah.');
            },
        });
    } else {
        form.transform((data) => data).post('/admin/school-units', {
            forceFormData: true,
            onSuccess: () => {
                isModalOpen.value = false;
                const name = form.short_name || form.name;
                form.reset();
                logoPreview.value = null;
                toast.success(`Unit ${name} baru berhasil ditambahkan.`);
            },
            onError: (err) => {
                const msg = Object.values(err)[0] as string;
                toast.error(msg || 'Gagal menambahkan unit sekolah.');
            },
        });
    }
};

const deleteUnit = (unit: SchoolUnitItem) => {
    if (confirm(`Apakah Anda yakin ingin menghapus unit ${unit.name}?`)) {
        router.delete(`/admin/school-units/${unit.id}`, {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(
                    `Unit ${unit.short_name || unit.name} berhasil dihapus.`,
                ),
            onError: () => toast.error('Gagal menghapus unit sekolah.'),
        });
    }
};
</script>

<template>
    <Head title="Kelola Unit Sekolah" />

    <div class="w-full flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div
            class="flex flex-col justify-between gap-4 border-b border-border/60 pb-4 sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600"
                    >
                        <School class="size-5" />
                    </div>
                    <h1
                        class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                    >
                        Kelola Master Unit Sekolah
                    </h1>
                </div>
                <p class="text-xs text-muted-foreground sm:text-sm">
                    Atur lembaga sekolah yang bernaung di bawah Yayasan (PAUD,
                    SD, SMP, atau jenjang baru).
                </p>
            </div>

            <Button
                @click="openCreateModal"
                class="flex h-9 shrink-0 cursor-pointer items-center gap-2 rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-xs"
            >
                <Plus class="size-4" />
                <span>Tambah Unit Baru</span>
            </Button>
        </div>

        <!-- Daftar Unit Sekolah -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div
                v-for="u in units"
                :key="u.id"
                class="flex flex-col justify-between space-y-4 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs transition-all hover:border-primary/40"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <img
                                v-if="u.logo_url"
                                :src="u.logo_url"
                                :alt="`Logo ${u.short_name}`"
                                class="h-11 w-11 shrink-0 rounded-xl border border-border/60 bg-muted/40 object-contain p-1"
                            />
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="rounded-full border border-primary/20 bg-primary/10 px-2 py-0.5 text-[10px] font-extrabold tracking-wider text-primary uppercase"
                                    >
                                        {{ u.slug }}
                                    </span>
                                    <span
                                        v-if="u.is_active"
                                        class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600"
                                    >
                                        <CheckCircle2 class="size-3" />
                                        Aktif
                                    </span>
                                    <span
                                        v-else
                                        class="text-[10px] font-bold text-muted-foreground"
                                        >Nonaktif</span
                                    >
                                </div>
                                <h2 class="text-base font-bold text-foreground">
                                    {{ u.name }}
                                </h2>
                                <p
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    {{ u.short_name }} &bull;
                                    {{ u.level || 'Semua Jenjang' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="openEditModal(u)"
                                class="h-8 w-8 cursor-pointer rounded-lg p-0 text-muted-foreground hover:text-foreground"
                            >
                                <Edit2 class="size-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="deleteUnit(u)"
                                class="h-8 w-8 cursor-pointer rounded-lg p-0 text-red-500 hover:bg-red-500/10 hover:text-red-600"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </div>

                    <div
                        class="space-y-1.5 border-t border-border/50 pt-2 text-xs text-muted-foreground"
                    >
                        <div
                            v-if="u.headmaster"
                            class="flex items-center gap-2"
                        >
                            <UserCheck class="size-3.5 shrink-0 text-primary" />
                            <span
                                >Kepala Sekolah:
                                <strong class="text-foreground">{{
                                    u.headmaster
                                }}</strong></span
                            >
                        </div>
                        <div class="flex items-center gap-4 text-[11px]">
                            <span
                                >NPSN:
                                <strong class="text-foreground">{{
                                    u.npsn || '-'
                                }}</strong></span
                            >
                            <span
                                >NSS:
                                <strong class="text-foreground">{{
                                    u.nss || '-'
                                }}</strong></span
                            >
                        </div>
                        <div
                            v-if="u.address"
                            class="flex items-center gap-2 pt-0.5"
                        >
                            <MapPin
                                class="size-3.5 shrink-0 text-muted-foreground"
                            />
                            <span class="truncate">{{ u.address }}</span>
                        </div>
                    </div>
                </div>

                <div
                    class="flex items-center justify-between border-t border-border/40 pt-2 text-[11px] text-muted-foreground"
                >
                    <span v-if="u.phone" class="flex items-center gap-1">
                        <Phone class="size-3" />
                        {{ u.phone }}
                    </span>
                    <span
                        v-if="u.email"
                        class="flex items-center gap-1 truncate"
                    >
                        <Mail class="size-3" />
                        {{ u.email }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Unit -->
        <Teleport to="body">
            <div
                v-if="isModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/50 p-0 backdrop-blur-xs sm:items-center sm:p-4"
                @click.self="isModalOpen = false"
            >
                <div
                    class="max-h-[90dvh] w-full max-w-lg animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-border bg-card p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:p-6 sm:pb-6 sm:zoom-in-95"
                >
                    <div
                        class="mx-auto -mt-1 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                    ></div>
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-bold text-foreground"
                        >
                            <School class="size-4 text-primary" />
                            {{
                                editingUnit
                                    ? 'Edit Data Unit Sekolah'
                                    : 'Tambah Unit Sekolah Baru'
                            }}
                        </h2>
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="text-sm font-bold text-muted-foreground hover:text-foreground"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Pratinjau Tampilan Kartu di Halaman Login -->
                    <div
                        class="space-y-2 rounded-xl border border-slate-800 bg-slate-950 p-3.5"
                    >
                        <div
                            class="flex items-center justify-between text-[11px] font-bold text-emerald-400"
                        >
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="h-2 w-2 animate-pulse rounded-full bg-emerald-400"
                                ></span>
                                Pratinjau Kartu Jenjang di Halaman Login:
                            </span>
                            <span class="text-[10px] font-normal text-slate-400"
                                >Sesuai tampilan hero login</span
                            >
                        </div>
                        <div
                            class="max-w-xs rounded-xl border border-white/15 bg-white/10 p-3 shadow-xs backdrop-blur-md"
                        >
                            <span
                                class="mb-1.5 block h-1.5 w-1.5 rounded-full bg-emerald-400"
                            ></span>
                            <p class="truncate text-sm font-bold text-white">
                                {{
                                    form.short_name || form.name || 'Nama Unit'
                                }}
                            </p>
                            <p class="truncate text-[11px] text-slate-300">
                                {{
                                    form.level ||
                                    form.name ||
                                    'Jenjang Pendidikan'
                                }}
                            </p>
                        </div>
                        <p class="text-[10px] leading-relaxed text-slate-400">
                            Judul kartu diambil dari
                            <strong>Nama Singkat / Label</strong>, dan sub-judul
                            diambil dari <strong>Jenjang</strong>.
                        </p>
                    </div>

                    <form
                        @submit.prevent="submitUnit"
                        class="space-y-3.5 text-xs"
                    >
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="font-bold text-foreground"
                                    >Slug / Kode Unit *</label
                                >
                                <input
                                    type="text"
                                    v-model="form.slug"
                                    :disabled="!!editingUnit"
                                    placeholder="Contoh: sd, smp, paud"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold focus:ring-1 focus:ring-ring focus:outline-none disabled:opacity-50"
                                    required
                                />
                                <p
                                    v-if="form.errors.slug"
                                    class="text-[10px] font-medium text-red-500"
                                >
                                    {{ form.errors.slug }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <label class="font-bold text-foreground"
                                    >Jenjang (Sub-label Kartu Login) *</label
                                >
                                <input
                                    type="text"
                                    list="level-options"
                                    v-model="form.level"
                                    placeholder="Pilih atau ketik jenjang..."
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold focus:ring-1 focus:ring-ring focus:outline-none"
                                    required
                                />
                                <datalist id="level-options">
                                    <option value="PAUD / TK" />
                                    <option value="SD / MI" />
                                    <option value="SMP / MTs" />
                                    <option value="SMA / MA" />
                                    <option value="TPQ / Pesantren" />
                                </datalist>
                                <p class="text-[10px] text-muted-foreground">
                                    Tampil di baris bawah kartu login
                                </p>
                                <p
                                    v-if="form.errors.level"
                                    class="text-[10px] font-medium text-red-500"
                                >
                                    {{ form.errors.level }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-foreground"
                                >Nama Singkat (Judul Kartu Login) *</label
                            >
                            <input
                                type="text"
                                v-model="form.short_name"
                                placeholder="Contoh: PAUD Anak Saleh, SD Anak Saleh, SMP Anak Saleh"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                            <p class="text-[10px] text-muted-foreground">
                                Tampil tebal sebagai judul utama kartu jenjang
                                di halaman login
                            </p>
                            <p
                                v-if="form.errors.short_name"
                                class="text-[10px] font-medium text-red-500"
                            >
                                {{ form.errors.short_name }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-foreground"
                                >Nama Resmi Lembaga *</label
                            >
                            <input
                                type="text"
                                v-model="form.name"
                                placeholder="Contoh: PAUD Terpadu Anak Saleh, Sekolah Dasar Anak Saleh"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                            <p class="text-[10px] text-muted-foreground">
                                Nama formal instansi untuk kop surat,
                                administrasi, dan dokumen resmi
                            </p>
                            <p
                                v-if="form.errors.name"
                                class="text-[10px] font-medium text-red-500"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="font-bold text-foreground"
                                    >NPSN</label
                                >
                                <input
                                    type="text"
                                    v-model="form.npsn"
                                    placeholder="20539410"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                />
                            </div>
                            <div class="space-y-1">
                                <label class="font-bold text-foreground"
                                    >NSS</label
                                >
                                <input
                                    type="text"
                                    v-model="form.nss"
                                    placeholder="102056104008"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-foreground"
                                >Nama Kepala Sekolah</label
                            >
                            <input
                                type="text"
                                v-model="form.headmaster"
                                placeholder="Nama Lengkap Beserta Gelar"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-foreground"
                                >Alamat Unit</label
                            >
                            <input
                                type="text"
                                v-model="form.address"
                                placeholder="Jl. Arumba No. 31 Malang"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="font-bold text-foreground"
                                    >Telepon / WhatsApp</label
                                >
                                <input
                                    type="text"
                                    v-model="form.phone"
                                    placeholder="(0341) 487088"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                />
                            </div>
                            <div class="space-y-1">
                                <label class="font-bold text-foreground"
                                    >Email Unit</label
                                >
                                <input
                                    type="email"
                                    v-model="form.email"
                                    placeholder="unit@sekolahanaksaleh.sch.id"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="font-bold text-foreground"
                                >Logo Sekolah / Unit (Sinkron 2-Arah dengan SIM
                                Unit)</label
                            >
                            <div
                                class="flex items-center gap-3 rounded-xl border border-dashed border-border/80 bg-muted/20 p-2.5"
                            >
                                <img
                                    v-if="logoPreview"
                                    :src="logoPreview"
                                    alt="Preview Logo Unit"
                                    class="h-12 w-12 shrink-0 rounded-xl border border-border/60 bg-white object-contain p-1"
                                />
                                <div
                                    v-else
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-muted/60 text-[10px] text-muted-foreground"
                                >
                                    Logo
                                </div>
                                <div class="min-w-0 flex-1 space-y-1">
                                    <input
                                        type="file"
                                        accept="image/*"
                                        @change="handleLogoChange"
                                        class="block w-full cursor-pointer text-[11px] text-muted-foreground file:mr-2.5 file:rounded-lg file:border-0 file:bg-primary/10 file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-primary hover:file:bg-primary/20"
                                    />
                                    <p
                                        class="text-[10px] text-muted-foreground"
                                    >
                                        PNG/JPG maks 2MB. Otomatis dipakai di
                                        Kop Buku Induk & SIM Unit.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <input
                                type="checkbox"
                                id="unit-active"
                                v-model="form.is_active"
                                class="size-4 cursor-pointer rounded text-primary focus:ring-primary/20"
                            />
                            <label
                                for="unit-active"
                                class="cursor-pointer font-semibold text-foreground"
                            >
                                Unit aktif di sistem dan portal wali murid
                            </label>
                        </div>

                        <div
                            class="flex items-center justify-end gap-3 border-t border-border/60 pt-3"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                @click="isModalOpen = false"
                                class="h-9 rounded-xl px-4 text-xs"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                :disabled="form.processing"
                                class="h-9 rounded-xl bg-primary px-5 text-xs font-bold text-primary-foreground"
                            >
                                {{
                                    form.processing
                                        ? 'Menyimpan...'
                                        : 'Simpan Data Unit'
                                }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
