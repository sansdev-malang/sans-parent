<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    Users,
    Search,
    X,
    Eye,
    ShieldCheck,
    Lock,
    Building2,
    GraduationCap,
    School,
    CheckCircle2,
    AlertCircle,
    RefreshCw,
    UserPlus,
    KeyRound,
    Phone,
    Calendar,
    Filter,
    Sparkles,
    Layers,
} from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';
import { Button } from '@/components/ui/button';

interface StudentRow {
    id: number;
    nis: string;
    nisn: string;
    name: string;
    nickname?: string | null;
    gender: string;
    classroom: string;
    classrooms?: string[];
    unit: string;
    sub_unit?: string | null;
    unit_label: string;
    status?: string;
    status_label?: string;
    graduation_year?: string | null;
    continued_school?: string | null;
    birth_date: string;
    birth_date_raw: string;
    parent_name: string;
    parent_phone: string;
    has_account: boolean;
    parent_user?: {
        id: number;
        name: string;
        email: string;
        phone?: string | null;
    } | null;
}

interface UnitOption {
    value: string;
    label: string;
}

interface Props {
    isSuperAdmin: boolean;
    userUnit?: string | null;
    selectedUnit: string;
    availableUnits: UnitOption[];
    classroomsByUnit: Record<string, string[]>;
    students: StudentRow[];
    stats: {
        total: number;
        with_account: number;
        without_account: number;
    };
    pagination?: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    } | null;
    filters: {
        search?: string | null;
        unit?: string | null;
        classroom?: string | null;
        account_status?: string | null;
        student_status?: string | null;
        per_page?: number | null;
    };
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Data Siswa & Akun Wali', href: '/admin/students' },
        ],
    },
});

const search = ref(props.filters.search || '');
const currentUnit = ref(props.filters.unit || props.selectedUnit || 'all');
const currentClassroom = ref(props.filters.classroom || 'all');
const accountStatus = ref(props.filters.account_status || 'all');
const studentStatus = ref(props.filters.student_status || 'all');
const perPage = ref(props.filters.per_page || 20);

const isTableLoading = ref(false);
const processingId = ref<number | null>(null);
const isBulkProcessing = ref(false);
const isSyncModalOpen = ref(false);
const isSyncing = ref(false);

const startUnitSync = () => {
    isSyncing.value = true;
    router.post(
        '/admin/users/sync-parents',
        {},
        {
            onSuccess: () => {
                isSyncModalOpen.value = false;
            },
            onFinish: () => {
                isSyncing.value = false;
            },
        },
    );
};

// Daftar pilihan rombel bertingkat sesuai unit yang dipilih
const availableClassrooms = computed(() => {
    if (currentUnit.value === 'all') {
        const allSet = new Set<string>();
        Object.values(props.classroomsByUnit || {}).forEach((arr) => {
            arr.forEach((c) => allSet.add(c));
        });
        return Array.from(allSet);
    }
    return props.classroomsByUnit?.[currentUnit.value] || [];
});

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
        if (path.includes('/admin/students')) {
            isTableLoading.value = true;
        }
    });

    unregisterFinish = router.on('finish', () => {
        isTableLoading.value = false;
        processingId.value = null;
        isBulkProcessing.value = false;
    });
});

onUnmounted(() => {
    if (unregisterStart) unregisterStart();
    if (unregisterFinish) unregisterFinish();
});

const applyFilters = () => {
    isTableLoading.value = true;
    router.get(
        '/admin/students',
        {
            unit: currentUnit.value,
            classroom: currentClassroom.value !== 'all' ? currentClassroom.value : undefined,
            search: search.value ? search.value : undefined,
            account_status: accountStatus.value !== 'all' ? accountStatus.value : undefined,
            student_status: studentStatus.value !== 'all' ? studentStatus.value : undefined,
            per_page: perPage.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Reset pilihan rombel saat unit berubah
const onUnitChange = () => {
    currentClassroom.value = 'all';
    applyFilters();
};

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
const onSearchInput = () => {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        applyFilters();
    }, 350);
};

const clearSearch = () => {
    search.value = '';
    applyFilters();
};

// Buat akun wali murid per siswa
const createAccount = (st: StudentRow) => {
    processingId.value = st.id;
    router.post(
        `/admin/students/${st.id}/create-account`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(`Akun wali untuk ananda ${st.name} berhasil dibuat! Kredensial masuk: NIS ${st.nis} dan kata sandi tanggal lahir (${st.birth_date_raw}).`);
            },
            onError: (err) => {
                const msg = Object.values(err)[0] as string;
                toast.error(msg || 'Gagal membuat akun wali murid.');
            },
        },
    );
};

// Reset password wali murid ke tanggal lahir
const resetPassword = (st: StudentRow) => {
    if (confirm(`Reset kata sandi akun wali untuk ${st.name} ke tanggal lahir (${st.birth_date_raw})?`)) {
        processingId.value = st.id;
        router.post(
            `/admin/students/${st.id}/reset-password`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(`Kata sandi akun wali ananda ${st.name} berhasil direset ke tanggal lahir (${st.birth_date_raw}).`);
                },
                onError: (err) => {
                    const msg = Object.values(err)[0] as string;
                    toast.error(msg || 'Gagal mereset kata sandi.');
                },
            },
        );
    }
};

// Buat akun wali massal
const createBulkAccounts = () => {
    const scopeName = currentUnit.value === 'all' ? 'seluruh unit' : `unit ${currentUnit.value.toUpperCase()}`;
    const classInfo = currentClassroom.value !== 'all' ? ` rombel ${currentClassroom.value}` : '';
    if (confirm(`Buat akun wali murid secara massal untuk semua siswa yang belum memiliki akun pada ${scopeName}${classInfo}?`)) {
        isBulkProcessing.value = true;
        router.post(
            '/admin/students/bulk-create-accounts',
            {
                unit: currentUnit.value,
                classroom: currentClassroom.value !== 'all' ? currentClassroom.value : undefined,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success('Pembuatan akun wali massal berhasil diproses.');
                },
                onError: (err) => {
                    const msg = Object.values(err)[0] as string;
                    toast.error(msg || 'Gagal memproses pembuatan akun massal.');
                },
            },
        );
    }
};

const previewAsStudent = (st: StudentRow) => {
    router.post(`/admin/students/${st.unit}/${st.nis}/preview`, {
        name: st.name,
        classroom: st.classroom,
    });
};
</script>

<template>
    <Head title="Data Siswa & Akun Wali" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header & Stats Cards -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                        <Users class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Data Siswa & Manajemen Akun Wali
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Sinkronisasi data siswa lintas unit, buat & reset akun wali murid (login NIS & tanggal lahir), serta Impersonate Portal.
                </p>
            </div>

            <!-- Header Quick Stats & Action -->
            <div class="flex items-center gap-2.5 flex-wrap">
                <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-card border border-border/80 shadow-2xs text-xs">
                    <span class="text-muted-foreground">Total Siswa:</span>
                    <strong class="font-bold text-foreground">{{ stats.total }}</strong>
                    <span class="text-border">|</span>
                    <span class="inline-flex items-center gap-1 text-emerald-600 font-bold">
                        <CheckCircle2 class="size-3" />
                        {{ stats.with_account }} Akun
                    </span>
                    <span class="text-border">|</span>
                    <span class="inline-flex items-center gap-1 text-amber-600 font-bold">
                        <AlertCircle class="size-3" />
                        {{ stats.without_account }} Belum
                    </span>
                </div>

                <Button
                    v-if="isSuperAdmin"
                    type="button"
                    variant="outline"
                    @click="isSyncModalOpen = true"
                    class="h-9 px-3.5 rounded-xl border-blue-500/30 bg-blue-500/10 hover:bg-blue-500/20 text-blue-700 dark:text-blue-300 font-bold text-xs flex items-center gap-1.5 shadow-xs cursor-pointer"
                >
                    <RefreshCw class="size-3.5" :class="{ 'animate-spin': isSyncing }" />
                    <span>Sinkronkan Data Unit</span>
                </Button>

                <Button
                    type="button"
                    @click="createBulkAccounts"
                    :disabled="isBulkProcessing || stats.without_account === 0"
                    class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-xs cursor-pointer"
                >
                    <UserPlus class="size-3.5" />
                    <span>{{ isBulkProcessing ? 'Memproses...' : 'Buat Akun Massal' }}</span>
                </Button>
            </div>
        </div>

        <!-- Filter Bar Terintegrasi (1 Baris Modern Sesuai Permintaan) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 bg-card p-3 rounded-2xl border border-border/80 shadow-2xs items-center">
            <!-- 1. Live Search dengan Ikon X -->
            <div class="lg:col-span-3 relative">
                <Search class="size-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
                <input
                    type="text"
                    v-model="search"
                    @input="onSearchInput"
                    placeholder="Cari nama siswa, NIS, atau nama orang tua..."
                    class="w-full h-9 rounded-xl border border-border/80 bg-background pl-8 pr-8 text-xs focus:ring-1 focus:ring-ring focus:outline-none placeholder:text-muted-foreground/70"
                />
                <button
                    v-if="search"
                    type="button"
                    @click="clearSearch"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground text-xs p-0.5 cursor-pointer"
                >
                    <X class="size-3.5" />
                </button>
            </div>

            <!-- 2. Filter Unit Sekolah -->
            <div class="lg:col-span-2">
                <ModernSelect
                    v-model="currentUnit"
                    :options="availableUnits"
                    :disabled="!isSuperAdmin"
                    trigger-class="bg-background border-border/80"
                    @change="onUnitChange"
                />
            </div>

            <!-- 3. Filter Rombel / Kelas Bertingkat -->
            <div class="lg:col-span-2">
                <ModernSelect
                    v-model="currentClassroom"
                    :options="[
                        { value: 'all', label: 'Semua Rombel' },
                        ...availableClassrooms.map((cls) => ({ value: cls, label: cls })),
                    ]"
                    placeholder="Semua Rombel"
                    trigger-class="bg-background border-border/80"
                    @change="applyFilters"
                />
            </div>

            <!-- 4. Filter Status Siswa (Aktif / Lulus / Mutasi) -->
            <div class="lg:col-span-2">
                <ModernSelect
                    v-model="studentStatus"
                    :options="[
                        { value: 'all', label: 'Semua Status Siswa' },
                        { value: 'active', label: 'Siswa Aktif' },
                        { value: 'graduated', label: 'Lulus / Alumni' },
                        { value: 'moved', label: 'Mutasi / Pindah' },
                    ]"
                    trigger-class="bg-background border-border/80"
                    @change="applyFilters"
                />
            </div>

            <!-- 5. Filter Status Akun Wali -->
            <div class="lg:col-span-2">
                <ModernSelect
                    v-model="accountStatus"
                    :options="[
                        { value: 'all', label: 'Semua Akun' },
                        { value: 'registered', label: 'Sudah Punya Akun' },
                        { value: 'unregistered', label: 'Belum Punya Akun' },
                    ]"
                    trigger-class="bg-background border-border/80"
                    @change="applyFilters"
                />
            </div>

            <!-- 6. Jumlah Baris per Halaman -->
            <div class="lg:col-span-1 flex items-center justify-end gap-1.5">
                <ModernSelect
                    v-model="perPage"
                    :options="[
                        { value: 10, label: '10' },
                        { value: 20, label: '20' },
                        { value: 50, label: '50' },
                        { value: 100, label: '100' },
                    ]"
                    title="Baris per halaman"
                    trigger-class="bg-background border-border/80 px-2"
                    @change="applyFilters"
                />
            </div>
        </div>

        <!-- Tabel Data Siswa & Akun Wali -->
        <div class="relative rounded-2xl border border-border/80 bg-card overflow-hidden shadow-2xs">
            <!-- Indikator Animasi Halus Saat Filter / Loading di Dalam Tabel Saja -->
            <div
                v-if="isTableLoading"
                class="absolute top-0 inset-x-0 h-0.5 z-20 bg-primary/20 overflow-hidden"
            >
                <div class="h-full bg-primary animate-pulse w-full"></div>
            </div>

            <Transition
                enter-active-class="transition-opacity duration-150 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-100 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="isTableLoading"
                    class="absolute inset-0 z-10 bg-background/30 backdrop-blur-[0.5px] flex items-center justify-center pointer-events-none"
                >
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-card border border-border shadow-md text-xs font-semibold text-foreground">
                        <RefreshCw class="size-3 text-primary animate-spin" />
                        <span>Memperbarui data...</span>
                    </div>
                </div>
            </Transition>

            <div class="hidden md:block overflow-x-auto">
                <table
                    class="w-full text-left text-xs transition-opacity duration-150"
                    :class="{ 'opacity-40 select-none': isTableLoading }"
                >
                    <thead class="bg-muted/50 border-b border-border/60 text-[11px] font-bold text-muted-foreground uppercase tracking-wider">
                        <tr>
                            <th class="p-3.5 pl-4 text-center w-12">No</th>
                            <th class="p-3.5">Identitas Siswa & Tgl Lahir</th>
                            <th class="p-3.5">Unit & Rombel</th>
                            <th class="p-3.5">Data Orang Tua</th>
                            <th class="p-3.5">Status Akun Wali</th>
                            <th class="p-3.5 pr-4 text-right">Aksi Akun & Portal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="(st, index) in students"
                            :key="st.id"
                            class="hover:bg-muted/30 transition-colors animate-in fade-in duration-150"
                        >
                            <!-- No. Urut -->
                            <td class="p-3.5 pl-4 text-center font-bold text-muted-foreground">
                                {{ (pagination ? (pagination.current_page - 1) * pagination.per_page : 0) + index + 1 }}
                            </td>

                            <!-- Identitas Siswa -->
                            <td class="p-3.5">
                                <div class="font-bold text-foreground text-sm flex flex-wrap items-center gap-1.5">
                                    <span>{{ st.name }}</span>
                                    <span
                                        :class="[
                                            'text-[9px] px-1.5 py-0.2 rounded font-extrabold',
                                            st.gender === 'P' ? 'bg-pink-500/10 text-pink-600' : 'bg-blue-500/10 text-blue-600'
                                        ]"
                                    >
                                        {{ st.gender }}
                                    </span>
                                    <span
                                        v-if="st.status === 'graduated'"
                                        class="text-[9px] px-1.5 py-0.2 rounded font-extrabold bg-amber-500/15 text-amber-700 dark:text-amber-300"
                                    >
                                        Lulus / Alumni
                                    </span>
                                    <span
                                        v-else-if="st.status === 'moved'"
                                        class="text-[9px] px-1.5 py-0.2 rounded font-extrabold bg-rose-500/15 text-rose-700 dark:text-rose-300"
                                    >
                                        Mutasi / Pindah
                                    </span>
                                </div>
                                <div v-if="st.continued_school" class="text-[10px] text-amber-700 dark:text-amber-300 font-medium mt-0.5">
                                    Lanjut ke: {{ st.continued_school }}
                                </div>
                                <div class="text-[11px] text-muted-foreground flex items-center gap-2 mt-0.5">
                                    <span>NIS: <strong class="text-foreground">{{ st.nis }}</strong></span>
                                    <span v-if="st.nisn && st.nisn !== '-'">NISN: <strong>{{ st.nisn }}</strong></span>
                                </div>
                                <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1 mt-0.5">
                                    <Calendar class="size-3 shrink-0" />
                                    <span>Tgl Lahir: <strong>{{ st.birth_date }}</strong> (Sandi: <code class="px-1 py-0.2 rounded bg-muted font-mono font-bold">{{ st.birth_date_raw }}</code>)</span>
                                </div>
                            </td>

                            <!-- Unit & Rombel -->
                            <td class="p-3.5">
                                <div
                                    v-if="(st.classrooms?.length || 0) > 1"
                                    class="flex flex-wrap items-center gap-1"
                                >
                                    <span
                                        v-for="cls in st.classrooms"
                                        :key="cls"
                                        :class="[
                                            'inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-bold border',
                                            cls.toUpperCase().includes('TPA') || cls.toUpperCase().includes('DAYCARE')
                                                ? 'bg-orange-500/10 text-orange-700 dark:text-orange-300 border-orange-500/25'
                                                : cls.toUpperCase().includes('TPQ')
                                                  ? 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/25'
                                                  : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
                                        ]"
                                    >
                                        {{ cls }}
                                    </span>
                                </div>
                                <div v-else class="font-semibold text-foreground">{{ st.classroom }}</div>
                                <span
                                    :class="[
                                        'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold mt-1',
                                        st.unit === 'paud' ? 'bg-amber-500/10 text-amber-700 dark:text-amber-400' :
                                        st.unit === 'smp' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-400' :
                                        'bg-blue-500/10 text-blue-700 dark:text-blue-400'
                                    ]"
                                >
                                    {{ st.unit_label }}
                                </span>
                            </td>

                            <!-- Data Orang Tua -->
                            <td class="p-3.5">
                                <div class="font-medium text-foreground">{{ st.parent_name }}</div>
                                <div class="text-[11px] text-muted-foreground flex items-center gap-1 mt-0.5">
                                    <Phone class="size-3 shrink-0" />
                                    <span>{{ st.parent_phone }}</span>
                                </div>
                            </td>

                            <!-- Status Akun Wali -->
                            <td class="p-3.5">
                                <div v-if="st.has_account" class="space-y-1">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                                        <CheckCircle2 class="size-3" />
                                        Akun Aktif
                                    </span>
                                    <div class="text-[10px] text-muted-foreground truncate max-w-[170px]" :title="st.parent_user?.name">
                                        {{ st.parent_user?.name }}
                                    </div>
                                    <div class="text-[9px] text-muted-foreground/80 font-mono truncate max-w-[170px]">
                                        Login: {{ st.nis }}{{ st.parent_user?.email ? ' / ' + st.parent_user.email : (st.parent_user?.phone ? ' / ' + st.parent_user.phone : '') }}
                                    </div>
                                </div>
                                <div v-else>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
                                        <AlertCircle class="size-3" />
                                        Belum Ada Akun
                                    </span>
                                    <p class="text-[10px] text-muted-foreground mt-0.5">Klik tombol buat akun di samping</p>
                                </div>
                            </td>

                            <!-- Aksi Akun & Portal -->
                            <td class="p-3.5 pr-4 text-right">
                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                    <!-- Tombol Buat Akun jika belum ada -->
                                    <Button
                                        v-if="!st.has_account"
                                        type="button"
                                        size="sm"
                                        @click="createAccount(st)"
                                        :disabled="processingId === st.id"
                                        class="h-8 rounded-xl text-[11px] font-bold bg-primary hover:bg-primary/90 text-primary-foreground flex items-center gap-1 shadow-2xs cursor-pointer"
                                    >
                                        <UserPlus class="size-3" />
                                        <span>{{ processingId === st.id ? 'Membuat...' : 'Buat Akun Wali' }}</span>
                                    </Button>

                                    <!-- Tombol Reset Password jika sudah ada -->
                                    <Button
                                        v-else
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        @click="resetPassword(st)"
                                        :disabled="processingId === st.id"
                                        title="Kembalikan kata sandi ke tanggal lahir anak"
                                        class="h-8 rounded-xl text-[11px] font-semibold text-muted-foreground hover:text-foreground cursor-pointer"
                                    >
                                        <KeyRound class="size-3" />
                                        <span>Reset Sandi</span>
                                    </Button>

                                    <!-- Tombol Impersonate Portal -->
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="secondary"
                                        @click="previewAsStudent(st)"
                                        title="Masuk ke Portal Wali Murid (Impersonate) sebagai siswa ini"
                                        class="h-8 rounded-xl text-[11px] font-bold flex items-center gap-1 cursor-pointer"
                                    >
                                        <Eye class="size-3" />
                                        <span>Impersonate</span>
                                    </Button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="students.length === 0">
                            <td colspan="6" class="p-10 text-center text-muted-foreground space-y-2">
                                <p class="text-sm font-bold">Tidak ada data siswa ditemukan</p>
                                <p class="text-xs">Coba sesuaikan kata kunci pencarian atau ganti filter unit dan rombel.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View (md:hidden) -->
            <div class="md:hidden divide-y divide-border/60" :class="{ 'opacity-40 select-none': isTableLoading }">
                <div
                    v-for="st in students"
                    :key="`mob-st-${st.id}`"
                    class="p-4 space-y-3 hover:bg-muted/20 transition-colors"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-sm text-foreground">{{ st.name }}</span>
                                <span
                                    :class="[
                                        'text-[9px] px-1.5 py-0.2 rounded font-extrabold',
                                        st.gender === 'P' ? 'bg-pink-500/10 text-pink-600' : 'bg-blue-500/10 text-blue-600'
                                    ]"
                                >
                                    {{ st.gender }}
                                </span>
                                <span
                                    v-if="st.status === 'graduated'"
                                    class="text-[9px] px-1.5 py-0.2 rounded font-extrabold bg-amber-500/15 text-amber-700 dark:text-amber-300"
                                >
                                    Lulus / Alumni
                                </span>
                                <span
                                    v-else-if="st.status === 'moved'"
                                    class="text-[9px] px-1.5 py-0.2 rounded font-extrabold bg-rose-500/15 text-rose-700 dark:text-rose-300"
                                >
                                    Mutasi / Pindah
                                </span>
                            </div>
                            <p class="text-[11px] text-muted-foreground font-mono">
                                NIS <strong class="text-foreground">{{ st.nis }}</strong>
                                <span v-if="st.nisn && st.nisn !== '-'"> &bull; NISN {{ st.nisn }}</span>
                            </p>
                        </div>
                        <span
                            :class="[
                                'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0',
                                st.unit === 'paud' ? 'bg-amber-500/10 text-amber-700 dark:text-amber-400' :
                                st.unit === 'smp' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-400' :
                                'bg-blue-500/10 text-blue-700 dark:text-blue-400'
                            ]"
                        >
                            {{ st.unit_label }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[11px] rounded-xl bg-muted/30 border border-border/50 p-2.5">
                        <div class="min-w-0">
                            <span class="block text-[10px] text-muted-foreground">Rombel / Kelas</span>
                            <span class="font-semibold text-foreground truncate block">
                                {{ st.classrooms && st.classrooms.length > 0 ? st.classrooms.join(' • ') : st.classroom }}
                            </span>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[10px] text-muted-foreground">Orang Tua</span>
                            <span class="font-semibold text-foreground truncate block">{{ st.parent_name }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span
                            v-if="st.has_account"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"
                        >
                            <CheckCircle2 class="size-3" />
                            Akun Aktif
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20"
                        >
                            <AlertCircle class="size-3" />
                            Belum Ada Akun
                        </span>
                        <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium">
                            Sandi default: <code class="px-1 rounded bg-muted font-mono font-bold">{{ st.birth_date_raw }}</code>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <Button
                            v-if="!st.has_account"
                            type="button"
                            size="sm"
                            @click="createAccount(st)"
                            :disabled="processingId === st.id"
                            class="flex-1 h-8 rounded-xl text-[11px] font-bold bg-primary hover:bg-primary/90 text-primary-foreground flex items-center justify-center gap-1 cursor-pointer"
                        >
                            <UserPlus class="size-3" />
                            <span>{{ processingId === st.id ? 'Membuat...' : 'Buat Akun Wali' }}</span>
                        </Button>
                        <Button
                            v-else
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="resetPassword(st)"
                            :disabled="processingId === st.id"
                            class="flex-1 h-8 rounded-xl text-[11px] font-semibold flex items-center justify-center gap-1 cursor-pointer"
                        >
                            <KeyRound class="size-3" />
                            <span>Reset Sandi</span>
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            @click="previewAsStudent(st)"
                            class="flex-1 h-8 rounded-xl text-[11px] font-bold flex items-center justify-center gap-1 cursor-pointer"
                        >
                            <Eye class="size-3" />
                            <span>Impersonate</span>
                        </Button>
                    </div>
                </div>

                <div v-if="students.length === 0" class="p-8 text-center text-muted-foreground space-y-2">
                    <Users class="size-8 mx-auto opacity-30" />
                    <p class="text-sm font-bold">Tidak ada data siswa ditemukan</p>
                    <p class="text-xs">Coba sesuaikan kata kunci pencarian atau ganti filter unit dan rombel.</p>
                </div>
            </div>

            <!-- Footer Pagination -->
            <div class="p-3.5 bg-muted/20 border-t border-border/60 text-[11px] text-muted-foreground flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span v-if="pagination?.from" class="text-foreground font-semibold">
                        Menampilkan {{ pagination.from }} - {{ pagination.to }} dari total {{ pagination.total }} siswa
                    </span>
                    <span v-else>Total: {{ stats.total }} Siswa</span>
                </div>

                <!-- Pagination Links -->
                <div v-if="pagination && pagination.last_page > 1" class="flex items-center gap-1 flex-wrap">
                    <template v-for="(lnk, idx) in pagination.links" :key="idx">
                        <Link
                            v-if="lnk.url"
                            :href="lnk.url"
                            :class="[
                                'px-2.5 py-1 rounded-lg text-xs font-bold transition-colors',
                                lnk.active
                                    ? 'bg-primary text-primary-foreground shadow-2xs'
                                    : 'bg-card hover:bg-muted text-muted-foreground border border-border/60'
                            ]"
                            v-html="lnk.label"
                        />
                        <span
                            v-else
                            class="px-2.5 py-1 text-xs text-muted-foreground/50 select-none"
                            v-html="lnk.label"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Sinkronisasi Data Unit -->
        <Teleport to="body">
            <div v-if="isSyncModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 overscroll-contain" @click.self="!isSyncing && (isSyncModalOpen = false)">
            <div class="bg-card border-t sm:border border-border rounded-t-3xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 shadow-2xl space-y-5 max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:fade-in sm:zoom-in-95 duration-150">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-blue-500/15 text-blue-600 flex items-center justify-center shrink-0">
                        <Sparkles class="size-5" />
                    </div>
                    <div class="space-y-1">
                        <h2 class="text-base font-bold text-foreground">Sinkronisasi Data Siswa & Wali Unit</h2>
                        <p class="text-xs text-muted-foreground leading-relaxed">
                            Tarik data siswa aktif terbaru dari database unit PAUD, SD, dan SMP sekaligus menautkan akun wali murid secara otomatis.
                        </p>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-muted/40 border border-border/70 space-y-2 text-xs text-muted-foreground">
                    <div class="flex items-center gap-2 text-foreground font-semibold">
                        <Layers class="size-3.5 text-primary" />
                        <span>Proses Sinkronisasi:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-1 text-[11px]">
                        <li>Memindai seluruh siswa aktif pada koneksi database unit PAUD, SD, dan SMP.</li>
                        <li>Mengelompokkan keluarga berdasarkan <strong>Nomor Kartu Keluarga (KK)</strong> dan nomor WhatsApp orang tua.</li>
                        <li>Menautkan saudara kandung lintas jenjang (Multi-Child) ke dalam satu akun wali murid.</li>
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
                        @click="startUnitSync"
                        class="h-9 px-4 text-xs font-bold rounded-xl bg-blue-600 hover:bg-blue-700 text-white flex items-center gap-2 cursor-pointer shadow-md"
                    >
                        <RefreshCw class="size-3.5" :class="{ 'animate-spin': isSyncing }" />
                        <span>{{ isSyncing ? 'Sedang Menyinkronkan...' : 'Mulai Sinkronisasi' }}</span>
                    </Button>
                </div>
            </div>
        </div>
        </Teleport>
    </div>
</template>
