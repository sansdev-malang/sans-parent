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
                toast.success(`Unit ${form.short_name || form.name} berhasil diperbarui.`);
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
            onSuccess: () => toast.success(`Unit ${unit.short_name || unit.name} berhasil dihapus.`),
            onError: () => toast.error('Gagal menghapus unit sekolah.'),
        });
    }
};
</script>

<template>
    <Head title="Kelola Unit Sekolah" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-blue-500/10 flex items-center justify-center text-blue-600">
                        <School class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Kelola Master Unit Sekolah
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Atur lembaga sekolah yang bernaung di bawah Yayasan (PAUD, SD, SMP, atau jenjang baru).
                </p>
            </div>

            <Button
                @click="openCreateModal"
                class="h-9 px-4 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer shrink-0"
            >
                <Plus class="size-4" />
                <span>Tambah Unit Baru</span>
            </Button>
        </div>

        <!-- Daftar Unit Sekolah -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="u in units"
                :key="u.id"
                class="rounded-2xl border border-border/80 bg-card p-5 shadow-2xs hover:border-primary/40 transition-all flex flex-col justify-between space-y-4"
            >
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <img
                                v-if="u.logo_url"
                                :src="u.logo_url"
                                :alt="`Logo ${u.short_name}`"
                                class="w-11 h-11 rounded-xl object-contain bg-muted/40 border border-border/60 p-1 shrink-0"
                            />
                            <div class="space-y-0.5 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-primary/10 text-primary border border-primary/20">
                                        {{ u.slug }}
                                    </span>
                                    <span v-if="u.is_active" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600">
                                        <CheckCircle2 class="size-3" />
                                        Aktif
                                    </span>
                                    <span v-else class="text-[10px] font-bold text-muted-foreground">Nonaktif</span>
                                </div>
                                <h2 class="text-base font-bold text-foreground">{{ u.name }}</h2>
                                <p class="text-xs text-muted-foreground font-medium">{{ u.short_name }} &bull; {{ u.level || 'Semua Jenjang' }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="openEditModal(u)"
                                class="h-8 w-8 p-0 rounded-lg text-muted-foreground hover:text-foreground cursor-pointer"
                            >
                                <Edit2 class="size-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="deleteUnit(u)"
                                class="h-8 w-8 p-0 rounded-lg text-red-500 hover:text-red-600 hover:bg-red-500/10 cursor-pointer"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-xs text-muted-foreground pt-2 border-t border-border/50">
                        <div v-if="u.headmaster" class="flex items-center gap-2">
                            <UserCheck class="size-3.5 text-primary shrink-0" />
                            <span>Kepala Sekolah: <strong class="text-foreground">{{ u.headmaster }}</strong></span>
                        </div>
                        <div class="flex items-center gap-4 text-[11px]">
                            <span>NPSN: <strong class="text-foreground">{{ u.npsn || '-' }}</strong></span>
                            <span>NSS: <strong class="text-foreground">{{ u.nss || '-' }}</strong></span>
                        </div>
                        <div v-if="u.address" class="flex items-center gap-2 pt-0.5">
                            <MapPin class="size-3.5 shrink-0 text-muted-foreground" />
                            <span class="truncate">{{ u.address }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-border/40 text-[11px] text-muted-foreground">
                    <span v-if="u.phone" class="flex items-center gap-1">
                        <Phone class="size-3" />
                        {{ u.phone }}
                    </span>
                    <span v-if="u.email" class="flex items-center gap-1 truncate">
                        <Mail class="size-3" />
                        {{ u.email }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Unit -->
        <Teleport to="body">
            <div v-if="isModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 overscroll-contain" @click.self="isModalOpen = false">
            <div class="bg-card border-t sm:border border-border rounded-t-3xl sm:rounded-2xl max-w-lg w-full p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 shadow-xl space-y-4 max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <School class="size-4 text-primary" />
                        {{ editingUnit ? 'Edit Data Unit Sekolah' : 'Tambah Unit Sekolah Baru' }}
                    </h2>
                    <button type="button" @click="isModalOpen = false" class="text-muted-foreground hover:text-foreground text-sm font-bold">✕</button>
                </div>

                <!-- Pratinjau Tampilan Kartu di Halaman Login -->
                <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 space-y-2">
                    <div class="flex items-center justify-between text-[11px] font-bold text-emerald-400">
                        <span class="flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Pratinjau Kartu Jenjang di Halaman Login:
                        </span>
                        <span class="text-[10px] text-slate-400 font-normal">Sesuai tampilan hero login</span>
                    </div>
                    <div class="p-3 rounded-xl bg-white/10 border border-white/15 backdrop-blur-md max-w-xs shadow-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 block mb-1.5"></span>
                        <p class="font-bold text-white text-sm truncate">{{ form.short_name || form.name || 'Nama Unit' }}</p>
                        <p class="text-[11px] text-slate-300 truncate">{{ form.level || form.name || 'Jenjang Pendidikan' }}</p>
                    </div>
                    <p class="text-[10px] text-slate-400 leading-relaxed">
                        Judul kartu diambil dari <strong>Nama Singkat / Label</strong>, dan sub-judul diambil dari <strong>Jenjang</strong>.
                    </p>
                </div>

                <form @submit.prevent="submitUnit" class="space-y-3.5 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">Slug / Kode Unit *</label>
                            <input
                                type="text"
                                v-model="form.slug"
                                :disabled="!!editingUnit"
                                placeholder="Contoh: sd, smp, paud"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold focus:ring-1 focus:ring-ring focus:outline-none disabled:opacity-50"
                                required
                            />
                            <p v-if="form.errors.slug" class="text-[10px] text-red-500 font-medium">{{ form.errors.slug }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">Jenjang (Sub-label Kartu Login) *</label>
                            <input
                                type="text"
                                list="level-options"
                                v-model="form.level"
                                placeholder="Pilih atau ketik jenjang..."
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                            <datalist id="level-options">
                                <option value="PAUD / TK" />
                                <option value="SD / MI" />
                                <option value="SMP / MTs" />
                                <option value="SMA / MA" />
                                <option value="TPQ / Pesantren" />
                            </datalist>
                            <p class="text-[10px] text-muted-foreground">Tampil di baris bawah kartu login</p>
                            <p v-if="form.errors.level" class="text-[10px] text-red-500 font-medium">{{ form.errors.level }}</p>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">Nama Singkat (Judul Kartu Login) *</label>
                        <input
                            type="text"
                            v-model="form.short_name"
                            placeholder="Contoh: PAUD Anak Saleh, SD Anak Saleh, SMP Anak Saleh"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                        <p class="text-[10px] text-muted-foreground">Tampil tebal sebagai judul utama kartu jenjang di halaman login</p>
                        <p v-if="form.errors.short_name" class="text-[10px] text-red-500 font-medium">{{ form.errors.short_name }}</p>
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">Nama Resmi Lembaga *</label>
                        <input
                            type="text"
                            v-model="form.name"
                            placeholder="Contoh: PAUD Terpadu Anak Saleh, Sekolah Dasar Anak Saleh"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                        <p class="text-[10px] text-muted-foreground">Nama formal instansi untuk kop surat, administrasi, dan dokumen resmi</p>
                        <p v-if="form.errors.name" class="text-[10px] text-red-500 font-medium">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">NPSN</label>
                            <input
                                type="text"
                                v-model="form.npsn"
                                placeholder="20539410"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">NSS</label>
                            <input
                                type="text"
                                v-model="form.nss"
                                placeholder="102056104008"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">Nama Kepala Sekolah</label>
                        <input
                            type="text"
                            v-model="form.headmaster"
                            placeholder="Nama Lengkap Beserta Gelar"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">Alamat Unit</label>
                        <input
                            type="text"
                            v-model="form.address"
                            placeholder="Jl. Arumba No. 31 Malang"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">Telepon / WhatsApp</label>
                            <input
                                type="text"
                                v-model="form.phone"
                                placeholder="(0341) 487088"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">Email Unit</label>
                            <input
                                type="email"
                                v-model="form.email"
                                placeholder="unit@sekolahanaksaleh.sch.id"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="font-bold text-foreground">Logo Sekolah / Unit (Sinkron 2-Arah dengan SIM Unit)</label>
                        <div class="flex items-center gap-3 p-2.5 rounded-xl border border-dashed border-border/80 bg-muted/20">
                            <img
                                v-if="logoPreview"
                                :src="logoPreview"
                                alt="Preview Logo Unit"
                                class="w-12 h-12 rounded-xl object-contain bg-white border border-border/60 p-1 shrink-0"
                            />
                            <div v-else class="w-12 h-12 rounded-xl bg-muted/60 flex items-center justify-center text-[10px] text-muted-foreground shrink-0">
                                Logo
                            </div>
                            <div class="flex-1 min-w-0 space-y-1">
                                <input
                                    type="file"
                                    accept="image/*"
                                    @change="handleLogoChange"
                                    class="block w-full text-[11px] text-muted-foreground file:mr-2.5 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                                />
                                <p class="text-[10px] text-muted-foreground">PNG/JPG maks 2MB. Otomatis dipakai di Kop Buku Induk & SIM Unit.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input
                            type="checkbox"
                            id="unit-active"
                            v-model="form.is_active"
                            class="size-4 rounded text-primary focus:ring-primary/20 cursor-pointer"
                        />
                        <label for="unit-active" class="font-semibold text-foreground cursor-pointer">
                            Unit aktif di sistem dan portal wali murid
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-border/60">
                        <Button type="button" variant="ghost" @click="isModalOpen = false" class="h-9 px-4 rounded-xl text-xs">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-9 px-5 rounded-xl bg-primary text-primary-foreground font-bold text-xs">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Data Unit' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
