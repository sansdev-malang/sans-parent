<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ShieldCheck,
    UserPlus,
    Search,
    Edit2,
    Trash2,
    Lock,
    RefreshCw,
    Users,
    ArrowRight,
    X,
} from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';
import { Button } from '@/components/ui/button';
import type { Auth } from '@/types';

interface AdminUserItem {
    id: number;
    name: string;
    email?: string | null;
    role: 'super_admin' | 'admin' | string;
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
        data: AdminUserItem[];
        links: any[];
        total: number;
        current_page: number;
        last_page: number;
        per_page: number;
        from: number | null;
        to: number | null;
    };
    schoolUnits: SchoolUnitOption[];
    filters: {
        search?: string;
        role?: string;
        unit?: string;
        per_page?: number;
    };
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/dashboard' },
            { title: 'Admin & Hak Akses', href: '/admin/users' },
        ],
    },
});

const page = usePage<{ auth: Auth }>();
const currentUserId = page.props.auth?.user?.id;

const isModalOpen = ref(false);
const editingUser = ref<AdminUserItem | null>(null);

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || 'all');
const unitFilter = ref(props.filters.unit || 'all');
const perPageFilter = ref(Number(props.filters.per_page) || 15);
const isTableLoading = ref(false);

let unregisterStart: (() => void) | null = null;
let unregisterFinish: (() => void) | null = null;

onMounted(() => {
    unregisterStart = router.on('start', (event) => {
        const rawUrl = event.detail.visit.url;
        let path = '';
        if (typeof rawUrl === 'string') {
            path = rawUrl;
        } else if (rawUrl && typeof rawUrl === 'object' && 'pathname' in rawUrl) {
            path = (rawUrl as any).pathname || '';
        } else if (rawUrl) {
            path = String(rawUrl);
        }
        if (path.includes('/admin/users')) {
            isTableLoading.value = true;
        }
    });

    unregisterFinish = router.on('finish', () => {
        isTableLoading.value = false;
    });
});

onUnmounted(() => {
    if (unregisterStart) unregisterStart();
    if (unregisterFinish) unregisterFinish();
});

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
const onSearchInput = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
};

const clearSearch = () => {
    search.value = '';
    applyFilters();
};

const applyFilters = () => {
    isTableLoading.value = true;
    router.get(
        '/admin/users',
        {
            search: search.value,
            role: roleFilter.value,
            unit: unitFilter.value,
            per_page: perPageFilter.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['users', 'filters'],
            onFinish: () => {
                isTableLoading.value = false;
            },
        },
    );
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

const openEditModal = (user: AdminUserItem) => {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email || '';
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

const deleteUser = (user: AdminUserItem) => {
    if (user.id === currentUserId) {
        alert('Anda tidak dapat menghapus akun Anda sendiri.');
        return;
    }

    if (confirm(`Apakah Anda yakin ingin menghapus akun admin ${user.name}?`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Admin & Hak Akses" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                        <ShieldCheck class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Admin & Hak Akses
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Kelola akun pengelola portal: <strong>Super Admin Yayasan</strong> dan <strong>Admin Unit</strong> (PAUD, SD, SMP).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <Link
                    href="/admin/students"
                    class="h-9 px-3.5 rounded-xl border border-border/80 bg-card hover:bg-muted text-foreground font-semibold text-xs flex items-center gap-2 transition-colors"
                >
                    <Users class="size-3.5 text-teal-600" />
                    <span>Kelola Akun Wali Murid</span>
                    <ArrowRight class="size-3 text-muted-foreground" />
                </Link>

                <Button
                    @click="openCreateModal"
                    class="h-9 px-4 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <UserPlus class="size-4" />
                    <span>Tambah Admin Baru</span>
                </Button>
            </div>
        </div>

        <!-- Toolbar Filter -->
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center gap-2.5 bg-card p-3 rounded-2xl border border-border/80 shadow-2xs">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="size-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none" />
                <input
                    type="text"
                    v-model="search"
                    @input="onSearchInput"
                    placeholder="Cari nama admin, email, atau nomor HP..."
                    class="w-full h-9 pl-9 pr-8 rounded-xl border border-border/80 bg-background text-xs text-foreground placeholder:text-muted-foreground focus:ring-1 focus:ring-ring focus:outline-none transition-all"
                />
                <button
                    v-if="search"
                    type="button"
                    @click="clearSearch"
                    title="Hapus pencarian"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground cursor-pointer p-0.5 rounded-full hover:bg-muted transition-colors"
                >
                    <X class="size-3.5" />
                </button>
            </div>

            <ModernSelect
                v-model="roleFilter"
                :options="[
                    { value: 'all', label: 'Semua Peran Admin' },
                    { value: 'super_admin', label: 'Super Admin Yayasan' },
                    { value: 'admin', label: 'Admin Unit' },
                ]"
                trigger-class="w-auto min-w-[160px] bg-background border-border/80 shrink-0"
                @change="applyFilters"
            />

            <ModernSelect
                v-model="unitFilter"
                :options="[
                    { value: 'all', label: 'Semua Unit' },
                    ...schoolUnits.map((u) => ({ value: u.slug, label: u.short_name })),
                ]"
                trigger-class="w-auto min-w-[140px] bg-background border-border/80 shrink-0"
                @change="applyFilters"
            />

            <ModernSelect
                v-model="perPageFilter"
                :options="[
                    { value: 10, label: '10 Baris' },
                    { value: 15, label: '15 Baris' },
                    { value: 25, label: '25 Baris' },
                    { value: 50, label: '50 Baris' },
                ]"
                trigger-class="w-auto min-w-[110px] bg-background border-border/80 shrink-0"
                @change="applyFilters"
            />
        </div>

        <!-- Tabel Admin -->
        <div class="relative rounded-2xl border border-border/80 bg-card overflow-hidden shadow-2xs">
            <div
                v-if="isTableLoading"
                class="absolute top-0 inset-x-0 h-0.5 z-20 bg-primary/20 overflow-hidden"
            >
                <div class="h-full bg-primary animate-pulse w-full"></div>
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table
                    class="w-full text-left text-xs transition-opacity duration-200"
                    :class="{ 'opacity-40 select-none': isTableLoading }"
                >
                    <thead class="bg-muted/50 border-b border-border/60 text-[11px] font-bold text-muted-foreground uppercase tracking-wider">
                        <tr>
                            <th class="p-3.5 pl-4 w-12 text-center">#</th>
                            <th class="p-3.5">Nama & Email Admin</th>
                            <th class="p-3.5">Kontak</th>
                            <th class="p-3.5">Peran</th>
                            <th class="p-3.5">Unit Tugas</th>
                            <th class="p-3.5 pr-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="(u, index) in users.data"
                            :key="u.id"
                            class="hover:bg-muted/30 transition-colors"
                        >
                            <td class="p-3.5 pl-4 text-center">
                                <span class="font-mono text-xs font-bold text-muted-foreground">
                                    {{ ((users.current_page || 1) - 1) * (users.per_page || 15) + index + 1 }}
                                </span>
                            </td>

                            <td class="p-3.5">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="font-bold text-foreground text-xs">{{ u.name }}</div>
                                    <div class="text-[11px] text-muted-foreground truncate max-w-[260px]">
                                        {{ u.email || '-' }}
                                    </div>
                                </div>
                            </td>

                            <td class="p-3.5 text-muted-foreground font-mono text-[11px]">
                                {{ u.phone || '-' }}
                            </td>

                            <td class="p-3.5">
                                <span
                                    v-if="u.role === 'super_admin'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20"
                                >
                                    <ShieldCheck class="size-3" />
                                    Super Admin
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20"
                                >
                                    <Lock class="size-3" />
                                    Admin Unit
                                </span>
                            </td>

                            <td class="p-3.5">
                                <span v-if="u.role === 'super_admin'" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20">
                                    Semua Unit
                                </span>
                                <span v-else-if="u.unit" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20 uppercase">
                                    {{ u.unit }}
                                </span>
                                <span v-else class="text-[11px] text-muted-foreground">-</span>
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
                            <td colspan="6" class="p-8 text-center text-muted-foreground font-semibold">
                                Tidak ada data admin yang sesuai dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View (md:hidden) -->
            <div class="md:hidden divide-y divide-border/60" :class="{ 'opacity-40 select-none': isTableLoading }">
                <div
                    v-for="u in users.data"
                    :key="`mob-u-${u.id}`"
                    class="p-4 space-y-2.5 hover:bg-muted/20 transition-colors"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-0.5">
                            <div class="font-bold text-sm text-foreground truncate">{{ u.name }}</div>
                            <div class="text-[11px] text-muted-foreground truncate">{{ u.email || '-' }}</div>
                            <div v-if="u.phone" class="text-[11px] text-muted-foreground font-mono">{{ u.phone }}</div>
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
                                v-if="u.id !== currentUserId"
                                variant="ghost"
                                size="sm"
                                @click="deleteUser(u)"
                                class="h-8 w-8 p-0 rounded-lg text-red-500 hover:text-red-600 hover:bg-red-500/10 cursor-pointer"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span
                            v-if="u.role === 'super_admin'"
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20"
                        >
                            <ShieldCheck class="size-3" />
                            Super Admin
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20"
                        >
                            <Lock class="size-3" />
                            Admin Unit
                        </span>
                        <span v-if="u.role === 'super_admin'" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20">
                            Semua Unit
                        </span>
                        <span v-else-if="u.unit" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20 uppercase">
                            {{ u.unit }}
                        </span>
                    </div>
                </div>
                <div v-if="users.data.length === 0" class="p-8 text-center text-muted-foreground text-xs font-semibold">
                    Tidak ada data admin yang sesuai dengan filter.
                </div>
            </div>

            <!-- Pagination -->
            <div class="p-3.5 bg-muted/20 border-t border-border/60 text-[11px] text-muted-foreground flex flex-col sm:flex-row items-center justify-between gap-3">
                <div>
                    Menampilkan
                    <strong class="text-foreground">{{ users.from || 0 }} - {{ users.to || 0 }}</strong>
                    dari
                    <strong class="text-foreground">{{ users.total }}</strong>
                    akun admin
                </div>

                <div v-if="users.last_page > 1" class="flex items-center gap-1 flex-wrap">
                    <template v-for="(lnk, idx) in users.links" :key="idx">
                        <Link
                            v-if="lnk.url"
                            :href="lnk.url"
                            preserve-state
                            preserve-scroll
                            :only="['users', 'filters']"
                            :class="[
                                'px-2.5 py-1 rounded-lg text-xs font-bold transition-colors cursor-pointer',
                                lnk.active
                                    ? 'bg-primary text-primary-foreground shadow-2xs'
                                    : 'bg-card hover:bg-muted text-muted-foreground border border-border/60'
                            ]"
                            v-html="lnk.label"
                        />
                        <span
                            v-else
                            class="px-2.5 py-1 rounded-lg text-xs font-semibold text-muted-foreground/40 border border-transparent select-none"
                            v-html="lnk.label"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Admin -->
        <Teleport to="body">
            <div v-if="isModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 overscroll-contain" @click.self="isModalOpen = false">
            <div class="bg-card border-t sm:border border-border rounded-t-3xl sm:rounded-2xl max-w-md w-full p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 shadow-xl space-y-4 max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <UserPlus v-if="!editingUser" class="size-4 text-primary" />
                        <Edit2 v-else class="size-4 text-primary" />
                        <span>{{ editingUser ? 'Edit Akun Admin' : 'Tambah Admin Baru' }}</span>
                    </h2>
                    <button @click="isModalOpen = false" class="text-muted-foreground hover:text-foreground text-sm cursor-pointer">&times;</button>
                </div>

                <form @submit.prevent="submitUser" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground">Nama Lengkap</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="cth: Admin Unit SD"
                            class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <div v-if="form.errors.name" class="text-[11px] text-red-500">{{ form.errors.name }}</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground">Email (Login ID)</label>
                            <input
                                v-model="form.email"
                                type="email"
                                required
                                placeholder="cth: admin-sd@sans.dev"
                                class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <div v-if="form.errors.email" class="text-[11px] text-red-500">{{ form.errors.email }}</div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground">Nomor WhatsApp / HP</label>
                            <input
                                v-model="form.phone"
                                type="text"
                                placeholder="cth: 081234567890"
                                class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <div v-if="form.errors.phone" class="text-[11px] text-red-500">{{ form.errors.phone }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground">Peran (Role)</label>
                            <select
                                v-model="form.role"
                                required
                                class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                            >
                                <option value="admin">Admin Unit</option>
                                <option value="super_admin">Super Admin Yayasan</option>
                            </select>
                            <div v-if="form.errors.role" class="text-[11px] text-red-500">{{ form.errors.role }}</div>
                        </div>

                        <div v-if="form.role === 'admin'" class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground">Pilih Unit Sekolah</label>
                            <select
                                v-model="form.unit"
                                required
                                class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                            >
                                <option value="" disabled>Pilih Unit</option>
                                <option v-for="u in schoolUnits" :key="u.slug" :value="u.slug">
                                    {{ u.name }}
                                </option>
                            </select>
                            <div v-if="form.errors.unit" class="text-[11px] text-red-500">{{ form.errors.unit }}</div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground">
                            Password
                            <span v-if="editingUser" class="text-[10px] font-normal text-muted-foreground">(Kosongkan jika tidak diubah)</span>
                        </label>
                        <input
                            v-model="form.password"
                            type="password"
                            :required="!editingUser"
                            placeholder="Minimal 6 karakter"
                            class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <div v-if="form.errors.password" class="text-[11px] text-red-500">{{ form.errors.password }}</div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-border/60">
                        <Button type="button" variant="outline" size="sm" @click="isModalOpen = false" class="h-9 px-4 text-xs font-semibold">
                            Batal
                        </Button>
                        <Button type="submit" size="sm" :disabled="form.processing" class="h-9 px-4 text-xs font-bold">
                            {{ form.processing ? 'Menyimpan...' : (editingUser ? 'Simpan Perubahan' : 'Tambah Admin') }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
