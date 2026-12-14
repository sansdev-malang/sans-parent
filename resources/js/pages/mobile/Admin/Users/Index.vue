<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Edit2, Search, ShieldCheck, Trash2, UserPlus, X } from '@lucide/vue';
import type { Auth } from '@/types';

interface AdminUserItem {
    id: number;
    name: string;
    email?: string | null;
    role: string;
    unit?: string | null;
    phone?: string | null;
}

const props = defineProps<{
    users: { data: AdminUserItem[]; total: number };
    schoolUnits: Array<{ id: number; slug: string; name: string; short_name: string }>;
    filters: { search?: string; role?: string; unit?: string };
}>();

const page = usePage<{ auth: Auth }>();
const currentUserId = page.props.auth?.user?.id;

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || 'all');
const unitFilter = ref(props.filters.unit || 'all');
const isModalOpen = ref(false);
const editingUser = ref<AdminUserItem | null>(null);

const applyFilters = () => {
    router.get('/admin/users', { search: search.value, role: roleFilter.value, unit: unitFilter.value, per_page: 20 }, {
        preserveState: true,
        preserveScroll: true,
        only: ['users', 'filters'],
    });
};

let t: ReturnType<typeof setTimeout> | null = null;
const onSearch = () => {
    if (t) clearTimeout(t);
    t = setTimeout(() => applyFilters(), 350);
};

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'admin',
    unit: '',
    phone: '',
});

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    form.role = 'admin';
    form.unit = props.schoolUnits[0]?.slug || '';
    isModalOpen.value = true;
};

const openEditModal = (u: AdminUserItem) => {
    editingUser.value = u;
    form.name = u.name;
    form.email = u.email || '';
    form.password = '';
    form.role = u.role;
    form.unit = u.unit || '';
    form.phone = u.phone || '';
    isModalOpen.value = true;
};

const submitUser = () => {
    if (editingUser.value) {
        form.put(`/admin/users/${editingUser.value.id}`, { onSuccess: () => (isModalOpen.value = false) });
    } else {
        form.post('/admin/users', {
            onSuccess: () => {
                isModalOpen.value = false;
                form.reset();
            },
        });
    }
};

const deleteUser = (u: AdminUserItem) => {
    if (u.id === currentUserId) {
        alert('Tidak dapat menghapus akun sendiri.');
        return;
    }
    if (confirm(`Hapus akun admin ${u.name}?`)) {
        router.delete(`/admin/users/${u.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Admin & Hak Akses" />

    <div class="p-4 space-y-3.5">
        <section class="flex items-center gap-2">
            <div class="relative flex-1">
                <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    v-model="search"
                    type="text"
                    @input="onSearch"
                    placeholder="Cari nama atau email admin..."
                    class="w-full h-10 pl-9 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs"
                />
            </div>
            <button
                type="button"
                @click="openCreateModal"
                class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1 shrink-0 cursor-pointer"
            >
                <UserPlus class="w-4 h-4" />
                <span>Tambah</span>
            </button>
        </section>

        <section class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button
                v-for="r in [
                    { key: 'all', label: 'Semua Role' },
                    { key: 'super_admin', label: 'Super Admin' },
                    { key: 'admin', label: 'Admin Unit' },
                ]"
                :key="r.key"
                type="button"
                @click="roleFilter = r.key; applyFilters()"
                class="px-3 py-1.5 rounded-full text-[11px] font-bold shrink-0 cursor-pointer"
                :class="roleFilter === r.key ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
            >
                {{ r.label }}
            </button>
        </section>

        <section class="space-y-2.5">
            <div
                v-for="u in users.data"
                :key="u.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs flex items-center justify-between gap-3"
            >
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span
                            class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase"
                            :class="u.role === 'super_admin' ? 'bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300' : 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300'"
                        >
                            {{ u.role === 'super_admin' ? 'Super Admin' : `Admin ${(u.unit || '').toUpperCase()}` }}
                        </span>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate mt-1">{{ u.name }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ u.email }}</p>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" @click="openEditModal(u)" class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center cursor-pointer">
                        <Edit2 class="w-3.5 h-3.5" />
                    </button>
                    <button
                        v-if="u.id !== currentUserId"
                        type="button"
                        @click="deleteUser(u)"
                        class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center cursor-pointer"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div v-if="isModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain" @click.self="isModalOpen = false">
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-3">
                    <h2 class="text-sm font-extrabold flex items-center gap-2">
                        <ShieldCheck class="w-4 h-4 text-[#009846]" />
                        <span>{{ editingUser ? 'Edit Admin' : 'Tambah Admin Baru' }}</span>
                    </h2>
                    <button type="button" @click="isModalOpen = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>
                <form @submit.prevent="submitUser" class="space-y-3">
                    <input v-model="form.name" type="text" required placeholder="Nama Lengkap" class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    <input v-model="form.email" type="email" required placeholder="Email Login" class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    <input v-model="form.password" :required="!editingUser" type="password" :placeholder="editingUser ? 'Password baru (opsional)' : 'Password minimal 6 karakter'" class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    <div class="grid grid-cols-2 gap-2">
                        <select v-model="form.role" class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs">
                            <option value="admin">Admin Unit</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                        <select v-if="form.role === 'admin'" v-model="form.unit" class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs">
                            <option v-for="u in schoolUnits" :key="u.slug" :value="u.slug">{{ u.short_name || u.name }}</option>
                        </select>
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="isModalOpen = false" class="flex-1 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold">Batal</button>
                        <button type="submit" :disabled="form.processing" class="flex-1 h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
