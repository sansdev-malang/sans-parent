<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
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
    RefreshCw,
    GraduationCap,
    Check,
    Layers,
    Sparkles,
    RotateCcw,
    SlidersHorizontal,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Auth, User } from '@/types';

interface StudentSummary {
    id: number;
    name: string;
    unit: string;
    classroom: string;
    nis: string;
}

interface UserItem {
    id: number;
    name: string;
    email: string;
    role: string;
    unit?: string | null;
    phone?: string | null;
    created_at: string;
    students?: StudentSummary[];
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
        current_page: number;
        last_page: number;
        per_page: number;
        from: number | null;
        to: number | null;
    };
    schoolUnits: SchoolUnitOption[];
    availableStudents?: StudentSummary[];
    filters: {
        search?: string;
        role?: string;
        unit?: string;
        level?: string;
        classroom?: string;
        per_page?: number;
    };
}

const props = withDefaults(defineProps<Props>(), {
    availableStudents: () => [],
});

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

// Modals state
const isModalOpen = ref(false);
const isSyncModalOpen = ref(false);
const isSyncing = ref(false);
const editingUser = ref<UserItem | null>(null);

// Filter states
const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || 'all');
const unitFilter = ref(props.filters.unit || 'all');
const levelFilter = ref(props.filters.level || 'all');
const classroomFilter = ref(props.filters.classroom || 'all');
const perPageFilter = ref(Number(props.filters.per_page) || 15);

// Struktur data bertingkat: Unit -> Tingkat Kelas -> Rombel
interface LevelDefinition {
    label: string;
    value: string;
    rombels: string[];
}

const unitLevelMap: Record<string, LevelDefinition[]> = {
    sd: [
        { label: 'Kelas 1', value: '1', rombels: ['1A Berlian', '1B Mutiara', '1C Safir', '1D Ruby'] },
        { label: 'Kelas 2', value: '2', rombels: ['2A Giok', '2B Pirus', '2C Amethyst', '2D Opal'] },
        { label: 'Kelas 3', value: '3', rombels: ['3A Topaz', '3B Aquamarine', '3C Obsidian', '3D Zamrud'] },
        { label: 'Kelas 4', value: '4', rombels: ['4A Jasper', '4B Malasit', '4C Garnet', '4D Citrine', 'Kelas 4A Umar bin Khattab'] },
        { label: 'Kelas 5', value: '5', rombels: ['5A Bacan', '5B Tourmaline', '5C Permata', '5D Agate'] },
        { label: 'Kelas 6', value: '6', rombels: ['6A Emerald', '6B Alexandrite', '6C Oniks', '6D Kuarsa'] },
    ],
    paud: [
        { label: 'TPA', value: 'TPA', rombels: ['TPA 1'] },
        { label: 'KB', value: 'KB', rombels: ['KB A1', 'KB A2', 'KB B1', 'KB B2', 'KB B3'] },
        { label: 'TK A', value: 'TK A', rombels: ['TK A1', 'TK A2', 'TK A3', 'TK A4'] },
        { label: 'TK B', value: 'TK B', rombels: ['TK B1', 'TK B2', 'TK B2 Lebah Ceria', 'TK B3', 'TK B4'] },
    ],
    smp: [
        { label: 'Kelas 7', value: '7', rombels: ['7 Samudra Pasai', 'Kelas 7 Bilal bin Rabah'] },
        { label: 'Kelas 8', value: '8', rombels: ['8 Thoriq bin Ziyad'] },
        { label: 'Kelas 9', value: '9', rombels: ['9 Shalahuddin Al-Ayyubi'] },
    ],
};

// Cascading Level Options berdasarkan Unit
const availableLevels = computed<LevelDefinition[]>(() => {
    if (!unitFilter.value || unitFilter.value === 'all') {
        return [];
    }
    return unitLevelMap[unitFilter.value.toLowerCase()] || [];
});

// Cascading Rombel Options berdasarkan Unit & Tingkat
const availableRombels = computed<string[]>(() => {
    if (!unitFilter.value || unitFilter.value === 'all') {
        return [];
    }
    const levels = unitLevelMap[unitFilter.value.toLowerCase()] || [];
    if (!levelFilter.value || levelFilter.value === 'all') {
        return levels.flatMap((l) => l.rombels);
    }
    const found = levels.find((l) => l.value === levelFilter.value);
    return found ? found.rombels : [];
});

const onUnitChange = () => {
    levelFilter.value = 'all';
    classroomFilter.value = 'all';
    applyFilters();
};

const onLevelChange = () => {
    classroomFilter.value = 'all';
    applyFilters();
};

const onFilterChange = () => {
    applyFilters();
};

const resetAllFilters = () => {
    search.value = '';
    roleFilter.value = 'all';
    unitFilter.value = 'all';
    levelFilter.value = 'all';
    classroomFilter.value = 'all';
    perPageFilter.value = 15;
    applyFilters();
};

const isFiltered = computed(() => {
    return (
        search.value !== '' ||
        roleFilter.value !== 'all' ||
        unitFilter.value !== 'all' ||
        levelFilter.value !== 'all' ||
        classroomFilter.value !== 'all' ||
        perPageFilter.value !== 15
    );
});

const applyFilters = () => {
    router.get(
        '/admin/users',
        {
            search: search.value,
            role: roleFilter.value,
            unit: unitFilter.value,
            level: levelFilter.value,
            classroom: classroomFilter.value,
            per_page: perPageFilter.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Form create/edit user
const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'parent',
    unit: '',
    phone: '',
    student_ids: [] as number[],
});

// Search filter for student picker in modal
const studentSearchQuery = ref('');
const filteredAvailableStudents = computed(() => {
    const q = studentSearchQuery.value.toLowerCase().trim();
    if (!q) return props.availableStudents.slice(0, 30);
    return props.availableStudents
        .filter(
            (s) =>
                s.name.toLowerCase().includes(q) ||
                s.nis.toLowerCase().includes(q) ||
                s.unit.toLowerCase().includes(q) ||
                (s.classroom && s.classroom.toLowerCase().includes(q)),
        )
        .slice(0, 30);
});

const toggleStudentSelection = (studentId: number) => {
    const idx = form.student_ids.indexOf(studentId);
    if (idx > -1) {
        form.student_ids.splice(idx, 1);
    } else {
        form.student_ids.push(studentId);
    }
};

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    form.role = 'parent';
    form.unit = '';
    form.student_ids = [];
    studentSearchQuery.value = '';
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
    form.student_ids = user.students ? user.students.map((s) => s.id) : [];
    studentSearchQuery.value = '';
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

const startParentSync = () => {
    isSyncing.value = true;
    router.post(
        '/admin/users/sync-parents',
        {},
        {
            onFinish: () => {
                isSyncing.value = false;
                isSyncModalOpen.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Manajemen Pengguna & Hak Akses - Super Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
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
                    Kelola akun Super Admin Yayasan, Admin Unit Sekolah, serta akun Wali Murid terhubung lintas jenjang.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <!-- Tombol Sinkronisasi Massal -->
                <Button
                    variant="outline"
                    @click="isSyncModalOpen = true"
                    class="h-9 px-3.5 rounded-xl border-emerald-500/30 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <RefreshCw class="size-3.5" :class="{ 'animate-spin': isSyncing }" />
                    <span>Sinkronkan Wali Murid</span>
                </Button>

                <Button
                    @click="openCreateModal"
                    class="h-9 px-4 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <UserPlus class="size-4" />
                    <span>Tambah Pengguna Baru</span>
                </Button>
            </div>
        </div>

        <!-- Toolbar Filter Lengkap & Bertingkat -->
        <div class="space-y-3 bg-card p-4 rounded-2xl border border-border/80 shadow-2xs">
            <!-- Baris 1: Pencarian Utama, Peran, Jumlah Baris, dan Tombol Reset -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="relative flex-1">
                    <Search class="size-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
                    <input
                        type="text"
                        v-model="search"
                        @keyup.enter="applyFilters"
                        placeholder="Cari nama pengguna, email, nomor HP, atau nama siswa..."
                        class="w-full h-9 pl-9 pr-3 rounded-xl border border-border/80 bg-background text-xs text-foreground placeholder:text-muted-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                    />
                </div>

                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                    <!-- Filter Peran (Role) -->
                    <select
                        v-model="roleFilter"
                        @change="onFilterChange"
                        class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                    >
                        <option value="all">Semua Peran</option>
                        <option value="parent">Wali Murid</option>
                        <option value="admin">Admin Unit</option>
                        <option value="super_admin">Super Admin</option>
                    </select>

                    <!-- Jumlah Baris yang Ditampilkan (Per Page) -->
                    <select
                        v-model="perPageFilter"
                        @change="onFilterChange"
                        class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                    >
                        <option :value="10">10 Baris</option>
                        <option :value="15">15 Baris</option>
                        <option :value="25">25 Baris</option>
                        <option :value="50">50 Baris</option>
                        <option :value="100">100 Baris</option>
                    </select>

                    <Button type="button" variant="secondary" size="sm" @click="applyFilters" class="h-9 px-3.5 text-xs font-bold cursor-pointer">
                        Filter
                    </Button>

                    <Button
                        v-if="isFiltered"
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="resetAllFilters"
                        class="h-9 px-2.5 text-xs font-semibold text-muted-foreground hover:text-foreground cursor-pointer flex items-center gap-1.5"
                    >
                        <RotateCcw class="size-3" />
                        <span>Reset</span>
                    </Button>
                </div>
            </div>

            <!-- Baris 2: Filter Bertingkat (Unit -> Tingkat / Kelas -> Rombel) -->
            <div class="pt-3 border-t border-border/50 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 text-xs">
                <div class="flex items-center gap-1.5 text-muted-foreground font-semibold shrink-0">
                    <SlidersHorizontal class="size-3.5 text-primary" />
                    <span>Filter Bertingkat:</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 flex-1">
                    <!-- Dropdown 1: Unit Sekolah -->
                    <select
                        v-model="unitFilter"
                        @change="onUnitChange"
                        class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                    >
                        <option value="all">Semua Unit</option>
                        <option v-for="u in schoolUnits" :key="u.slug" :value="u.slug">
                            {{ u.short_name }}
                        </option>
                    </select>

                    <!-- Dropdown 2: Tingkat / Kelas (Bertingkat Tahap 1) -->
                    <select
                        v-model="levelFilter"
                        @change="onLevelChange"
                        :disabled="unitFilter === 'all'"
                        class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <option value="all">
                            {{ unitFilter === 'all' ? 'Pilih Unit Dahulu' : 'Semua Tingkat' }}
                        </option>
                        <option v-for="lvl in availableLevels" :key="lvl.value" :value="lvl.value">
                            {{ lvl.label }}
                        </option>
                    </select>

                    <!-- Dropdown 3: Rombel Spesifik (Bertingkat Tahap 2) -->
                    <select
                        v-model="classroomFilter"
                        @change="onFilterChange"
                        :disabled="unitFilter === 'all'"
                        class="h-9 rounded-xl border border-border/80 bg-background px-3 text-xs font-semibold text-foreground focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <option value="all">
                            {{ unitFilter === 'all' ? 'Pilih Unit Dahulu' : 'Semua Rombel' }}
                        </option>
                        <option v-for="rmb in availableRombels" :key="rmb" :value="rmb">
                            {{ rmb }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Tabel Pengguna -->
        <div class="rounded-2xl border border-border/80 bg-card overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-muted/50 border-b border-border/60 text-[11px] font-bold text-muted-foreground uppercase tracking-wider">
                        <tr>
                            <th class="p-3.5 pl-4 w-12 text-center">#</th>
                            <th class="p-3.5">Pengguna / Wali Murid</th>
                            <th class="p-3.5">Kontak</th>
                            <th class="p-3.5">Peran</th>
                            <th class="p-3.5">Nama Anak</th>
                            <th class="p-3.5">Kelas</th>
                            <th class="p-3.5">Unit</th>
                            <th class="p-3.5 pr-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr v-for="(u, index) in users.data" :key="u.id" class="hover:bg-muted/30 transition-colors">
                            <!-- Nomor Urut (Menggantikan Badge Inisial) -->
                            <td class="p-3.5 pl-4 text-center">
                                <span class="font-mono text-xs font-bold text-muted-foreground">
                                    {{ ((users.current_page || 1) - 1) * (users.per_page || 15) + index + 1 }}
                                </span>
                            </td>

                            <td class="p-3.5">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="font-bold text-foreground text-xs">{{ u.name }}</div>
                                    <div class="text-[11px] text-muted-foreground flex items-center gap-1.5">
                                        <span class="truncate max-w-[200px]">{{ u.email }}</span>
                                        <span v-if="u.email.endsWith('@sekolahanaksaleh.sch.id')" class="text-[9px] px-1 py-0.2 rounded bg-muted text-muted-foreground/80 font-normal shrink-0">
                                            ID Akun
                                        </span>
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

                            <!-- Nama Anak (Hanya Nama Bersih Tanpa Badge Unit) -->
                            <td class="p-3.5">
                                <template v-if="u.role === 'parent'">
                                    <div v-if="u.students && u.students.length > 0" class="space-y-1">
                                        <div
                                            v-for="st in u.students"
                                            :key="st.id"
                                            class="text-xs font-semibold text-foreground leading-tight"
                                        >
                                            {{ st.name }}
                                        </div>
                                    </div>
                                    <span v-else class="text-[11px] text-muted-foreground italic">
                                        -
                                    </span>
                                </template>
                                <span v-else class="text-[11px] text-muted-foreground/50">
                                    -
                                </span>
                            </td>

                            <!-- Kelas (Tingkat & Rombel) -->
                            <td class="p-3.5">
                                <template v-if="u.role === 'parent'">
                                    <div v-if="u.students && u.students.length > 0" class="space-y-1">
                                        <div
                                            v-for="st in u.students"
                                            :key="st.id"
                                            class="text-xs font-medium text-foreground/90 leading-tight"
                                        >
                                            {{ st.classroom || '-' }}
                                        </div>
                                    </div>
                                    <span v-else class="text-[11px] text-muted-foreground italic">
                                        -
                                    </span>
                                </template>
                                <span v-else class="text-[11px] text-muted-foreground/50">
                                    -
                                </span>
                            </td>

                            <!-- Unit -->
                            <td class="p-3.5">
                                <span v-if="u.role === 'super_admin'" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20">
                                    Semua
                                </span>
                                <span v-else-if="u.unit" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20 uppercase">
                                    {{ u.unit }}
                                </span>
                                <div v-else-if="u.role === 'parent' && u.students && u.students.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="unitName in Array.from(new Set(u.students.map((s) => s.unit)))"
                                        :key="unitName"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase"
                                        :class="unitName === 'sd' ? 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20' : (unitName === 'smp' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20' : 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20')"
                                    >
                                        {{ unitName }}
                                    </span>
                                </div>
                                <span v-else class="text-[11px] text-muted-foreground">
                                    -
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
                            <td colspan="8" class="p-8 text-center text-muted-foreground font-semibold">
                                Tidak ada data pengguna yang sesuai dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar Lengkap -->
            <div class="p-3.5 bg-muted/20 border-t border-border/60 text-[11px] text-muted-foreground flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span>
                        Menampilkan
                        <strong class="text-foreground">{{ users.from || 0 }} - {{ users.to || 0 }}</strong>
                        dari
                        <strong class="text-foreground">{{ users.total }}</strong>
                        pengguna
                    </span>
                    <span v-if="isFiltered" class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/10 text-amber-600 dark:text-amber-400 font-semibold border border-amber-500/20">
                        Difilter
                    </span>
                </div>

                <!-- Pagination Page Buttons -->
                <div v-if="users.last_page > 1" class="flex items-center gap-1 flex-wrap">
                    <template v-for="(lnk, idx) in users.links" :key="idx">
                        <Link
                            v-if="lnk.url"
                            :href="lnk.url"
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

        <!-- Modal Tambah / Edit Pengguna -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-card border border-border rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <UserPlus v-if="!editingUser" class="size-4 text-primary" />
                        <Edit2 v-else class="size-4 text-primary" />
                        <span>{{ editingUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}</span>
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
                            placeholder="cth: Ir. H. Ahmad Fauzi, M.T."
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
                                placeholder="cth: wali@example.com"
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
                                <option value="parent">Wali Murid</option>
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

                    <!-- Pemilihan Anak Asuh (Hanya untuk Role Wali Murid) -->
                    <div v-if="form.role === 'parent'" class="space-y-2 pt-2 border-t border-border/60">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-foreground flex items-center gap-1.5">
                                <GraduationCap class="size-3.5 text-primary" />
                                <span>Pilih Anak Asuh (Multi-Child)</span>
                            </label>
                            <span class="text-[10px] text-muted-foreground font-medium">
                                {{ form.student_ids.length }} anak terpilih
                            </span>
                        </div>

                        <div class="relative">
                            <Search class="size-3 absolute left-2.5 top-1/2 -translate-y-1/2 text-muted-foreground" />
                            <input
                                type="text"
                                v-model="studentSearchQuery"
                                placeholder="Cari nama, NIS, atau kelas siswa..."
                                class="w-full h-8 pl-8 pr-2.5 rounded-lg border border-border/80 bg-background text-[11px] text-foreground placeholder:text-muted-foreground focus:outline-none"
                            />
                        </div>

                        <div class="max-h-40 overflow-y-auto border border-border/70 rounded-xl divide-y divide-border/40 bg-muted/20 p-1">
                            <div
                                v-for="st in filteredAvailableStudents"
                                :key="st.id"
                                @click="toggleStudentSelection(st.id)"
                                class="flex items-center justify-between p-2 rounded-lg text-xs cursor-pointer transition-colors"
                                :class="form.student_ids.includes(st.id) ? 'bg-primary/10 text-primary font-medium' : 'hover:bg-muted/60 text-foreground'"
                            >
                                <div class="min-w-0 flex items-center gap-2">
                                    <span
                                        class="size-2 rounded-full shrink-0"
                                        :class="st.unit === 'sd' ? 'bg-blue-500' : (st.unit === 'smp' ? 'bg-purple-500' : 'bg-amber-500')"
                                    ></span>
                                    <div class="truncate">
                                        <span class="font-medium">{{ st.name }}</span>
                                        <span class="text-[10px] text-muted-foreground ml-1.5">({{ st.unit.toUpperCase() }} &bull; {{ st.classroom }})</span>
                                    </div>
                                </div>
                                <div
                                    class="size-4 rounded-md border flex items-center justify-center shrink-0"
                                    :class="form.student_ids.includes(st.id) ? 'bg-primary border-primary text-primary-foreground' : 'border-border/80'"
                                >
                                    <Check v-if="form.student_ids.includes(st.id)" class="size-3" />
                                </div>
                            </div>

                            <div v-if="filteredAvailableStudents.length === 0" class="p-3 text-center text-[11px] text-muted-foreground">
                                Tidak ada siswa yang sesuai pencarian.
                            </div>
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
                            {{ form.processing ? 'Menyimpan...' : (editingUser ? 'Simpan Perubahan' : 'Tambah Pengguna') }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Sinkronisasi Massal Wali Murid -->
        <div v-if="isSyncModalOpen" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-card border border-border rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-5 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-500/15 text-emerald-600 flex items-center justify-center shrink-0">
                        <Sparkles class="size-5" />
                    </div>
                    <div class="space-y-1">
                        <h2 class="text-base font-bold text-foreground">Sinkronisasi Massal Wali Murid</h2>
                        <p class="text-xs text-muted-foreground leading-relaxed">
                            Hubungkan database unit SD, SMP, dan PAUD untuk membuat akun wali murid dan menautkan anak secara otomatis.
                        </p>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-muted/40 border border-border/70 space-y-2 text-xs text-muted-foreground">
                    <div class="flex items-center gap-2 text-foreground font-semibold">
                        <Layers class="size-3.5 text-primary" />
                        <span>Alur Otomatisasi Sistem:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-1 text-[11px]">
                        <li>Memindai 671 siswa SD, 170 siswa PAUD, dan 14 siswa SMP.</li>
                        <li>Mengelompokkan keluarga berdasarkan <strong>Nomor Kartu Keluarga (KK)</strong> dan WhatsApp.</li>
                        <li>Menautkan anak bersaudara lintas jenjang (Multi-Child) ke dalam satu akun portal wali murid.</li>
                        <li>Password awal akun baru: <code class="px-1 py-0.5 rounded bg-muted font-bold text-foreground">anak-saleh-2026</code>.</li>
                    </ul>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="isSyncing"
                        @click="isSyncModalOpen = false"
                        class="h-9 px-4 text-xs font-semibold rounded-xl cursor-pointer"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        :disabled="isSyncing"
                        @click="startParentSync"
                        class="h-9 px-4 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white flex items-center gap-2 cursor-pointer shadow-md"
                    >
                        <RefreshCw class="size-3.5" :class="{ 'animate-spin': isSyncing }" />
                        <span>{{ isSyncing ? 'Sedang Memindai...' : 'Mulai Sinkronisasi Sekarang' }}</span>
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
