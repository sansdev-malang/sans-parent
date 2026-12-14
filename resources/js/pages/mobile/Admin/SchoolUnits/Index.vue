<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Building2, Edit2, MapPin, Phone, Plus, Trash2, UserCheck, X } from '@lucide/vue';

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

const props = defineProps<{
    units: SchoolUnitItem[];
}>();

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
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

const submitUnit = () => {
    if (editingUnit.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/school-units/${editingUnit.value.id}`, {
            forceFormData: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.logo = null;
                toast.success(`Unit ${form.short_name || form.name} diperbarui.`);
            },
            onError: (err) => toast.error((Object.values(err)[0] as string) || 'Gagal memperbarui unit.'),
        });
    } else {
        form.transform((data) => data).post('/admin/school-units', {
            forceFormData: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                logoPreview.value = null;
                toast.success('Unit sekolah baru berhasil ditambahkan.');
            },
            onError: (err) => toast.error((Object.values(err)[0] as string) || 'Gagal menambah unit.'),
        });
    }
};

const deleteUnit = (unit: SchoolUnitItem) => {
    if (confirm(`Hapus unit ${unit.name}?`)) {
        router.delete(`/admin/school-units/${unit.id}`, {
            preserveScroll: true,
            onSuccess: () => toast.success(`Unit ${unit.short_name || unit.name} dihapus.`),
        });
    }
};
</script>

<template>
    <Head title="Kelola Unit Sekolah" />

    <div class="p-4 space-y-3.5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                {{ units.length }} Unit Terdaftar
            </span>
            <button
                type="button"
                @click="openCreateModal"
                class="h-9 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-sm cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>Tambah Unit</span>
            </button>
        </div>

        <section class="space-y-2.5">
            <div
                v-for="u in units"
                :key="u.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-1 flex items-center justify-center shrink-0">
                            <img v-if="u.logo_url" :src="u.logo_url" :alt="u.name" class="w-full h-full object-contain" />
                            <Building2 v-else class="w-5 h-5 text-[#009846]" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase bg-[#009846]/12 text-[#007a38] dark:text-emerald-300">
                                    {{ u.short_name }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[9.5px] font-bold"
                                    :class="u.is_active ? 'bg-emerald-50 dark:bg-emerald-950/60 text-[#007a38] dark:text-emerald-300' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500'"
                                >
                                    {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate mt-0.5">{{ u.name }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ u.level || 'Unit Sekolah' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            type="button"
                            @click="openEditModal(u)"
                            class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 flex items-center justify-center cursor-pointer"
                        >
                            <Edit2 class="w-3.5 h-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="deleteUnit(u)"
                            class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center cursor-pointer"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-1.5 text-[11px] text-slate-600 dark:text-zinc-300 pt-2 border-t border-slate-100 dark:border-zinc-800">
                    <div v-if="u.headmaster" class="flex items-center gap-1.5 truncate">
                        <UserCheck class="w-3.5 h-3.5 text-[#009846] shrink-0" />
                        <span>Kepala: <strong>{{ u.headmaster }}</strong></span>
                    </div>
                    <div v-if="u.phone" class="flex items-center gap-1.5 truncate">
                        <Phone class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                        <span class="font-mono">{{ u.phone }}</span>
                    </div>
                    <div v-if="u.address" class="flex items-start gap-1.5">
                        <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" />
                        <span class="line-clamp-2">{{ u.address }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div
            v-if="isModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain"
            @click.self="isModalOpen = false"
        >
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-3">
                    <h2 class="text-sm font-extrabold">{{ editingUnit ? 'Edit Unit Sekolah' : 'Tambah Unit Sekolah' }}</h2>
                    <button type="button" @click="isModalOpen = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>

                <form @submit.prevent="submitUnit" class="space-y-3">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[11px] font-bold">Kode Slug</label>
                            <input v-model="form.slug" :disabled="Boolean(editingUnit)" type="text" required placeholder="sd / paud" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono disabled:opacity-60" />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold">Nama Singkat</label>
                            <input v-model="form.short_name" type="text" required placeholder="SD" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Nama Lengkap Unit</label>
                        <input v-model="form.name" type="text" required class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[11px] font-bold">Jenjang</label>
                            <input v-model="form.level" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold">Kepala Sekolah</label>
                            <input v-model="form.headmaster" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[11px] font-bold">Telepon</label>
                            <input v-model="form.phone" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono" />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold">Logo Unit</label>
                            <input type="file" accept="image/*" @change="handleLogoChange" class="mt-1 w-full text-[11px]" />
                        </div>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Alamat Unit</label>
                        <textarea v-model="form.address" rows="2" class="mt-1 w-full rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 p-3 text-xs"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" v-model="form.is_active" class="w-4 h-4 accent-[#009846]" />
                        <span>Unit Aktif</span>
                    </label>
                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="isModalOpen = false" class="flex-1 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold">Batal</button>
                        <button type="submit" :disabled="form.processing" class="flex-1 h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
