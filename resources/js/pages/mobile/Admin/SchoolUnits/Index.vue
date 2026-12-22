<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    Building2,
    Edit2,
    MapPin,
    Phone,
    Plus,
    Trash2,
    UserCheck,
    X,
} from '@lucide/vue';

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
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            `/admin/school-units/${editingUnit.value.id}`,
            {
                forceFormData: true,
                onSuccess: () => {
                    isModalOpen.value = false;
                    form.logo = null;
                    toast.success(
                        `Unit ${form.short_name || form.name} diperbarui.`,
                    );
                },
                onError: (err) =>
                    toast.error(
                        (Object.values(err)[0] as string) ||
                            'Gagal memperbarui unit.',
                    ),
            },
        );
    } else {
        form.transform((data) => data).post('/admin/school-units', {
            forceFormData: true,
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
                logoPreview.value = null;
                toast.success('Unit sekolah baru berhasil ditambahkan.');
            },
            onError: (err) =>
                toast.error(
                    (Object.values(err)[0] as string) || 'Gagal menambah unit.',
                ),
        });
    }
};

const deleteUnit = (unit: SchoolUnitItem) => {
    if (confirm(`Hapus unit ${unit.name}?`)) {
        router.delete(`/admin/school-units/${unit.id}`, {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(`Unit ${unit.short_name || unit.name} dihapus.`),
        });
    }
};
</script>

<template>
    <Head title="Kelola Unit Sekolah" />

    <div class="space-y-3.5 p-4">
        <div class="flex items-center justify-between gap-2">
            <span
                class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                {{ units.length }} Unit Terdaftar
            </span>
            <button
                type="button"
                @click="openCreateModal"
                class="flex h-9 cursor-pointer items-center gap-1.5 rounded-2xl bg-[#009846] px-3.5 text-xs font-extrabold text-white shadow-sm"
            >
                <Plus class="h-4 w-4" />
                <span>Tambah Unit</span>
            </button>
        </div>

        <section class="space-y-2.5">
            <div
                v-for="u in units"
                :key="u.id"
                class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-1 dark:border-zinc-800 dark:bg-zinc-950"
                        >
                            <img
                                v-if="u.logo_url"
                                :src="u.logo_url"
                                :alt="u.name"
                                class="h-full w-full object-contain"
                            />
                            <Building2 v-else class="h-5 w-5 text-[#009846]" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="rounded-full bg-[#009846]/12 px-2 py-0.5 text-[9.5px] font-extrabold text-[#007a38] uppercase dark:text-emerald-300"
                                >
                                    {{ u.short_name }}
                                </span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[9.5px] font-bold"
                                    :class="
                                        u.is_active
                                            ? 'bg-emerald-50 text-[#007a38] dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'bg-slate-100 text-slate-500 dark:bg-zinc-800'
                                    "
                                >
                                    {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <h3
                                class="mt-0.5 truncate text-sm font-extrabold text-slate-900 dark:text-white"
                            >
                                {{ u.name }}
                            </h3>
                            <p
                                class="text-[11px] text-slate-500 dark:text-zinc-400"
                            >
                                {{ u.level || 'Unit Sekolah' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <button
                            type="button"
                            @click="openEditModal(u)"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-slate-100 text-slate-700 dark:bg-zinc-800 dark:text-zinc-200"
                        >
                            <Edit2 class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="deleteUnit(u)"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div
                    class="grid grid-cols-1 gap-1.5 border-t border-slate-100 pt-2 text-[11px] text-slate-600 dark:border-zinc-800 dark:text-zinc-300"
                >
                    <div
                        v-if="u.headmaster"
                        class="flex items-center gap-1.5 truncate"
                    >
                        <UserCheck
                            class="h-3.5 w-3.5 shrink-0 text-[#009846]"
                        />
                        <span
                            >Kepala: <strong>{{ u.headmaster }}</strong></span
                        >
                    </div>
                    <div
                        v-if="u.phone"
                        class="flex items-center gap-1.5 truncate"
                    >
                        <Phone class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                        <span class="font-mono">{{ u.phone }}</span>
                    </div>
                    <div v-if="u.address" class="flex items-start gap-1.5">
                        <MapPin
                            class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-400"
                        />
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
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isModalOpen = false"
        >
            <div
                class="max-h-[90dvh] w-full max-w-xl animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-zinc-800"
                >
                    <h2 class="text-sm font-extrabold">
                        {{
                            editingUnit
                                ? 'Edit Unit Sekolah'
                                : 'Tambah Unit Sekolah'
                        }}
                    </h2>
                    <button
                        type="button"
                        @click="isModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitUnit" class="space-y-3">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[11px] font-bold"
                                >Kode Slug</label
                            >
                            <input
                                v-model="form.slug"
                                :disabled="Boolean(editingUnit)"
                                type="text"
                                required
                                placeholder="sd / paud"
                                class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs disabled:opacity-60 dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold"
                                >Nama Singkat</label
                            >
                            <input
                                v-model="form.short_name"
                                type="text"
                                required
                                placeholder="SD"
                                class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold"
                            >Nama Lengkap Unit</label
                        >
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[11px] font-bold">Jenjang</label>
                            <input
                                v-model="form.level"
                                type="text"
                                class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold"
                                >Kepala Sekolah</label
                            >
                            <input
                                v-model="form.headmaster"
                                type="text"
                                class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="text-[11px] font-bold">Telepon</label>
                            <input
                                v-model="form.phone"
                                type="text"
                                class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                            />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold"
                                >Logo Unit</label
                            >
                            <input
                                type="file"
                                accept="image/*"
                                @change="handleLogoChange"
                                class="mt-1 w-full text-[11px]"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Alamat Unit</label>
                        <textarea
                            v-model="form.address"
                            rows="2"
                            class="mt-1 w-full rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        ></textarea>
                    </div>
                    <label
                        class="flex items-center gap-2 text-xs font-semibold"
                    >
                        <input
                            type="checkbox"
                            v-model="form.is_active"
                            class="h-4 w-4 accent-[#009846]"
                        />
                        <span>Unit Aktif</span>
                    </label>
                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="h-10 flex-1 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
