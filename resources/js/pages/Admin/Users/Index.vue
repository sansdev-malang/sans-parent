<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Users,
    UserPlus,
    Search,
    Edit2,
    Trash2,
    ShieldCheck,
    Lock,
    KeyRound,
    Building2,
    Mail,
    Phone,
    CheckCircle2,
    AlertCircle,
    UserCheck,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Auth, User } from '@/types';

interface UserItem {
    id: number;
    name: string;
    email: string;
    role: string;
    unit?: string | null;
    phone?: string | null;
    created_at: string;
}

interface SchoolUnitOption {
    id: number;
    slug: string;
    name: string;
    short_name: string;
}

interface Props {
    users: {
        data: UserItem[];
        links: any[];
        total: number;
    };
    schoolUnits: SchoolUnitOption[];
    filters: {
        search?: string;
        role?: string;
        unit?: string;
    };
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Manajemen Pengguna', href: '/admin/users' },
        ],
    },
});

const page = usePage<{ auth: Auth }>();
const currentUserId = page.props.auth?.user?.id;

const isModalOpen = ref(false);
const editingUser = ref<UserItem | null>(null);

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || 'all');
const unitFilter = ref(props.filters.unit || 'all');

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'parent',
    unit: '',
    phone: '',
});

const onSearchOrFilter = () => {
    router.get(
        '/admin/users',
        {
            search: search.value,
            role: roleFilter.value,
            unit: unitFilter.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    form.role = 'parent';
    form.unit = '';
    isModalOpen.value = true;
};

const openEditModal = (user: UserItem) => {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.role;
    form.unit = user.unit || '';
    form.phone = user.phone || '';
    isModalOpen.value = true;
};

const submitUser = () => {
    if (editingUser.value) {
        form.put(`/admin/users/${editingUser.value.id}`, {
            onSuccess: () => {
                isModalOpen.value = false;
            },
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

const deleteUser = (user: UserItem) => {
    if (user.id === currentUserId) {
        alert('Anda tidak dapat menghapus akun Anda sendiri.');
        return;
    }

    if (confirm(`Apakah Anda yakin ingin menghapus akun pengguna ${user.name}?`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Manajemen Pengguna & Hak Akses - Super Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                        <Users class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Manajemen Pengguna & Hak Akses
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Kelola akun Super Admin Yayasan, Admin Unit Sekolah, serta akun Wali Murid di seluruh unit.
                </p>
            </div>

            <Button
                @click="openCreateModal"
                class="h-9 px-4 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer shrink-0"
            >
                <UserPlus class="size-4" />
                <span>Tambah Pengguna Baru</span>
            </Button>
        </div>

        <!-- Filter & Search Bar -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-card p-3 rounded-2xl border border-border/80 shadow-2xs">
            <div class="relative flex-1">
                <Search class="size-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="onSearchOrFilter"
                    placeholder="Cari nama, email, atau no HP..."
                    class="w-full h-9 rounded-xl border border-border/80 bg-background pl-8 pr-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                />
            </div>

            <div class="flex items-center gap-2">
                <!-- Filter Role -->
                <select
                    v-model="roleFilter"
                    @change="onSearchOrFilter"
                    class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                >
                    <option value="all">Semua Peran / Role</option>
                    <option value="super_admin">Super Admin Yayasan</option>
                    <option value="admin">Admin Unit Sekolah</option>
                    <option value="parent">Wali Murid</option>
                </select>

                <!-- Filter Unit -->
                <select
                    v-model="unitFilter"
                    @change="onSearchOrFilter"
                    class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                >
                    <option value="all">Semua Unit</option>
                    <option v-for="u in schoolUnits" :key="u.slug" :value="u.slug">
                        {{ u.short_name }}
                    </option>
                </select>

                <Button type="button" variant="secondary" size="sm" @click="onSearchOrFilter" class="h-9 px-3 text-xs font-bold">
                    Filter
                </Button>
            </div>
        </div>

        <!-- Tabel Pengguna -->
        <div class="rounded-2xl border border-border/80 bg-card overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-muted/50 border-b border-border/60 text-[11px] font-bold text-muted-foreground uppercase tracking-wider">
                        <tr>
                            <th class="p-3.5 pl-4">Pengguna</th>
                            <th class="p-3.5">Kontak</th>
                            <th class="p-3.5">Peran (Role)</th>
                            <th class="p-3.5">Cakupan Unit</th>
                            <th class="p-3.5 pr-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-muted/30 transition-colors">
                            <td class="p-3.5 pl-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center shrink-0 text-xs">
                                        {{ u.name.charAt(0) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-foreground">{{ u.name }}</div>
                                        <div class="text-[11px] text-muted-foreground">{{ u.email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3.5 text-muted-foreground">
                                {{ u.phone || '-' }}
                            </td>
                            <td class="p-3.5">
                                <span
                                    v-if="u.role === 'super_admin'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20"
                                >
                                    <ShieldCheck class="size-3" />
                                    Super Admin Yayasan
                                </span>
                                <span
                                    v-else-if="u.role === 'admin'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20"
                                >
                                    <Lock class="size-3" />
                                    Admin Unit
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20"
                                >
                                    <UserCheck class="size-3" />
                                    Wali Murid
                                </span>
                            </td>
                            <td class="p-3.5">
                                <span v-if="u.role === 'super_admin'" class="text-[11px] font-bold text-purple-600">
                                    Semua Unit
                                </span>
                                <span v-else-if="u.unit" class="text-[11px] font-bold text-foreground uppercase">
                                    Unit {{ u.unit }}
                                </span>
                                <span v-else class="text-[11px] text-muted-foreground">
                                    Lintas Unit (Orang Tua)
                                </span>
                            </td>
                            <td class="p-3.5 pr-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        @click="openEditModal(u)"
                                        class="h-8 w-8 p-0 rounded-lg text-muted-foreground hover:text-foreground cursor-pointer"
                                    >
                                        <Edit2 class="size-3.5" />
                                    </Button>
                                    <Button
                                        v-if="u.id !== currentUserId"
                                        variant="ghost"
                                        size="sm"
                                        @click="deleteUser(u)"
                                        class="h-8 w-8 p-0 rounded-lg text-red-500 hover:text-red-600 hover:bg-red-500/10 cursor-pointer"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="users.data.length === 0">
                            <td colspan="5" class="p-8 text-center text-muted-foreground font-semibold">
                                Tidak ada data pengguna yang sesuai dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="p-3.5 bg-muted/20 border-t border-border/60 text-[11px] text-muted-foreground flex items-center justify-between">
                <span>Total: {{ users.total }} Pengguna Terdaftar</span>
            </div>
        </div>

        <!-- Modal Tambah / Edit Pengguna -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-card border border-border rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <UserPlus class="size-4 text-primary" />
                        {{ editingUser ? 'Edit Data Pengguna' : 'Tambah Akun Pengguna Baru' }}
                    </h2>
                    <button type="button" @click="isModalOpen = false" class="text-muted-foreground hover:text-foreground text-sm font-bold">✕</button>
                </div>

                <form @submit.prevent="submitUser" class="space-y-3.5 text-xs">
                    <div class="space-y-1">
                        <label class="font-bold text-foreground">Nama Lengkap</label>
                        <input
                            type="text"
                            v-model="form.name"
                            placeholder="Contoh: Budi Santoso, S.Pd."
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">Alamat Email</label>
                        <input
                            type="email"
                            v-model="form.email"
                            placeholder="budi@sekolahanaksaleh.sch.id"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">No. Telepon / WhatsApp</label>
                        <input
                            type="text"
                            v-model="form.phone"
                            placeholder="081234567890"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="font-bold text-foreground">Hak Akses / Peran</label>
                            <select
                                v-model="form.role"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                            >
                                <option value="parent">Wali Murid</option>
                                <option value="admin">Admin Unit Sekolah</option>
                                <option value="super_admin">Super Admin Yayasan</option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-foreground">Cakupan Unit</label>
                            <select
                                v-model="form.unit"
                                :disabled="form.role !== 'admin'"
                                class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer disabled:opacity-40"
                            >
                                <option value="">-- Bukan Admin Unit --</option>
                                <option v-for="u in schoolUnits" :key="u.slug" :value="u.slug">
                                    {{ u.short_name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="font-bold text-foreground">
                            {{ editingUser ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password Masuk' }}
                        </label>
                        <input
                            type="password"
                            v-model="form.password"
                            :required="!editingUser"
                            placeholder="Minimal 6 karakter"
                            class="w-full h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-border/60">
                        <Button type="button" variant="ghost" @click="isModalOpen = false" class="h-9 px-4 rounded-xl text-xs">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-9 px-5 rounded-xl bg-primary text-primary-foreground font-bold text-xs">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Data Pengguna' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
