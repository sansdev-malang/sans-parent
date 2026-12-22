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
    schoolUnits: Array<{
        id: number;
        slug: string;
        name: string;
        short_name: string;
    }>;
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
    router.get(
        '/admin/users',
        {
            search: search.value,
            role: roleFilter.value,
            unit: unitFilter.value,
            per_page: 20,
        },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['users', 'filters'],
        },
    );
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
        form.put(`/admin/users/${editingUser.value.id}`, {
            onSuccess: () => (isModalOpen.value = false),
        });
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

    <div class="space-y-3.5 p-4">
        <section class="flex items-center gap-2">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    v-model="search"
                    type="text"
                    @input="onSearch"
                    placeholder="Cari nama atau email admin..."
                    class="h-10 w-full rounded-2xl border border-slate-200 bg-white pr-3 pl-9 text-xs dark:border-zinc-800 dark:bg-zinc-900"
                />
            </div>
            <button
                type="button"
                @click="openCreateModal"
                class="flex h-10 shrink-0 cursor-pointer items-center gap-1 rounded-2xl bg-[#009846] px-3.5 text-xs font-extrabold text-white"
            >
                <UserPlus class="h-4 w-4" />
                <span>Tambah</span>
            </button>
        </section>

        <section class="no-scrollbar flex items-center gap-1.5 overflow-x-auto">
            <button
                v-for="r in [
                    { key: 'all', label: 'Semua Role' },
                    { key: 'super_admin', label: 'Super Admin' },
                    { key: 'admin', label: 'Admin Unit' },
                ]"
                :key="r.key"
                type="button"
                @click="
                    roleFilter = r.key;
                    applyFilters();
                "
                class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-[11px] font-bold"
                :class="
                    roleFilter === r.key
                        ? 'bg-[#009846] text-white'
                        : 'border border-slate-200 bg-white text-slate-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300'
                "
            >
                {{ r.label }}
            </button>
        </section>

        <section class="space-y-2.5">
            <div
                v-for="u in users.data"
                :key="u.id"
                class="flex items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded-full px-2 py-0.5 text-[9.5px] font-extrabold uppercase"
                            :class="
                                u.role === 'super_admin'
                                    ? 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300'
                                    : 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300'
                            "
                        >
                            {{
                                u.role === 'super_admin'
                                    ? 'Super Admin'
                                    : `Admin ${(u.unit || '').toUpperCase()}`
                            }}
                        </span>
                    </div>
                    <h3
                        class="mt-1 truncate text-sm font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ u.name }}
                    </h3>
                    <p
                        class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                    >
                        {{ u.email }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-1">
                    <button
                        type="button"
                        @click="openEditModal(u)"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-slate-100 dark:bg-zinc-800"
                    >
                        <Edit2 class="h-3.5 w-3.5" />
                    </button>
                    <button
                        v-if="u.id !== currentUserId"
                        type="button"
                        @click="deleteUser(u)"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                    </button>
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
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <ShieldCheck class="h-4 w-4 text-[#009846]" />
                        <span>{{
                            editingUser ? 'Edit Admin' : 'Tambah Admin Baru'
                        }}</span>
                    </h2>
                    <button
                        type="button"
                        @click="isModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitUser" class="space-y-3">
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        placeholder="Nama Lengkap"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <input
                        v-model="form.email"
                        type="email"
                        required
                        placeholder="Email Login"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <input
                        v-model="form.password"
                        :required="!editingUser"
                        type="password"
                        :placeholder="
                            editingUser
                                ? 'Password baru (opsional)'
                                : 'Password minimal 6 karakter'
                        "
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <div class="grid grid-cols-2 gap-2">
                        <select
                            v-model="form.role"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option value="admin">Admin Unit</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                        <select
                            v-if="form.role === 'admin'"
                            v-model="form.unit"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option
                                v-for="u in schoolUnits"
                                :key="u.slug"
                                :value="u.slug"
                            >
                                {{ u.short_name || u.name }}
                            </option>
                        </select>
                    </div>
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
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
