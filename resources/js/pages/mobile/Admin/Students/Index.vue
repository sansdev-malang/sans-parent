<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Eye,
    KeyRound,
    RefreshCw,
    Search,
    Sparkles,
    UserPlus,
    X,
} from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';

interface StudentRow {
    id: number;
    nis: string;
    nisn: string;
    name: string;
    classroom: string;
    classrooms?: string[];
    unit: string;
    sub_unit?: string | null;
    unit_label: string;
    status?: string;
    status_label?: string;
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

const props = defineProps<{
    isSuperAdmin: boolean;
    userUnit?: string | null;
    selectedUnit: string;
    availableUnits: Array<{ value: string; label: string }>;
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
}>();

const search = ref(props.filters.search || '');
const currentUnit = ref(props.filters.unit || props.selectedUnit || 'all');
const currentClassroom = ref(props.filters.classroom || 'all');
const accountStatus = ref(props.filters.account_status || 'all');
const studentStatus = ref(props.filters.student_status || 'all');

const isLoading = ref(false);
const processingId = ref<number | null>(null);
const isBulkProcessing = ref(false);
const isSyncModalOpen = ref(false);
const isSyncing = ref(false);

const availableClassrooms = computed(() => {
    if (currentUnit.value === 'all') {
        const set = new Set<string>();
        Object.values(props.classroomsByUnit || {}).forEach((arr) => arr.forEach((c) => set.add(c)));
        return Array.from(set);
    }
    return props.classroomsByUnit?.[currentUnit.value] || [];
});

let unregStart: (() => void) | null = null;
let unregFinish: (() => void) | null = null;

onMounted(() => {
    unregStart = router.on('start', (e) => {
        const u = String(e.detail.visit.url || '');
        if (u.includes('/admin/students')) isLoading.value = true;
    });
    unregFinish = router.on('finish', () => {
        isLoading.value = false;
        processingId.value = null;
        isBulkProcessing.value = false;
    });
});
onUnmounted(() => {
    unregStart?.();
    unregFinish?.();
});

const applyFilters = () => {
    isLoading.value = true;
    router.get(
        '/admin/students',
        {
            unit: currentUnit.value,
            classroom: currentClassroom.value !== 'all' ? currentClassroom.value : undefined,
            search: search.value || undefined,
            account_status: accountStatus.value !== 'all' ? accountStatus.value : undefined,
            student_status: studentStatus.value !== 'all' ? studentStatus.value : undefined,
            per_page: 20,
        },
        { preserveState: true, preserveScroll: true },
    );
};

const selectUnit = (unit: string) => {
    currentUnit.value = unit;
    currentClassroom.value = 'all';
    applyFilters();
};

let debounceTimer: ReturnType<typeof setTimeout> | null = null;
const onSearchInput = () => {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => applyFilters(), 350);
};

const createAccount = (st: StudentRow) => {
    processingId.value = st.id;
    router.post(
        `/admin/students/${st.id}/create-account`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success(`Akun wali ${st.name} dibuat (NIS ${st.nis}).`),
            onError: (e) => toast.error((Object.values(e)[0] as string) || 'Gagal membuat akun.'),
        },
    );
};

const resetPassword = (st: StudentRow) => {
    if (!confirm(`Reset sandi akun wali ${st.name} ke ${st.birth_date_raw}?`)) return;
    processingId.value = st.id;
    router.post(
        `/admin/students/${st.id}/reset-password`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success(`Sandi ${st.name} direset ke ${st.birth_date_raw}.`),
            onError: (e) => toast.error((Object.values(e)[0] as string) || 'Gagal mereset sandi.'),
        },
    );
};

const createBulkAccounts = () => {
    if (!confirm('Buat akun wali massal untuk semua siswa yang belum punya akun pada filter ini?')) return;
    isBulkProcessing.value = true;
    router.post(
        '/admin/students/bulk-create-accounts',
        {
            unit: currentUnit.value,
            classroom: currentClassroom.value !== 'all' ? currentClassroom.value : undefined,
        },
        {
            preserveScroll: true,
            onSuccess: () => toast.success('Akun wali massal berhasil diproses.'),
            onError: (e) => toast.error((Object.values(e)[0] as string) || 'Gagal memproses massal.'),
        },
    );
};

const previewAsStudent = (st: StudentRow) => {
    router.post(`/admin/students/${st.unit}/${st.nis}/preview`, {
        name: st.name,
        classroom: st.classroom,
    });
};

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

const prevLink = computed(() => props.pagination?.links?.[0]?.url || null);
const nextLink = computed(() => {
    const links = props.pagination?.links || [];
    return links.length > 0 ? links[links.length - 1]?.url || null : null;
});
</script>

<template>
    <Head title="Data Siswa & Akun Wali" />

    <div class="p-4 space-y-3.5">
        <!-- Ringkasan Statistik 3 Kolom -->
        <section class="grid grid-cols-3 gap-2 text-center">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                <div class="text-[10px] font-bold uppercase text-slate-400 dark:text-zinc-400">Siswa</div>
                <div class="text-lg font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.total }}</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                <div class="text-[10px] font-bold uppercase text-slate-400 dark:text-zinc-400">Ada Akun</div>
                <div class="text-lg font-black text-[#009846] dark:text-emerald-400 font-mono mt-0.5">{{ stats.with_account }}</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                <div class="text-[10px] font-bold uppercase text-slate-400 dark:text-zinc-400">Belum</div>
                <div class="text-lg font-black text-amber-600 dark:text-amber-400 font-mono mt-0.5">{{ stats.without_account }}</div>
            </div>
        </section>

        <!-- Aksi Cepat Sinkronisasi & Buat Massal -->
        <section class="flex items-center gap-2">
            <button
                v-if="isSuperAdmin"
                type="button"
                @click="isSyncModalOpen = true"
                class="flex-1 h-10 px-3 rounded-2xl bg-[#009846] hover:bg-[#007a38] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition cursor-pointer"
            >
                <RefreshCw class="w-3.5 h-3.5" />
                <span>Sinkron Data Unit</span>
            </button>
            <button
                v-if="stats.without_account > 0"
                type="button"
                :disabled="isBulkProcessing"
                @click="createBulkAccounts"
                class="flex-1 h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-slate-100 text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 transition cursor-pointer disabled:opacity-50"
            >
                <UserPlus class="w-3.5 h-3.5 text-[#009846]" />
                <span>{{ isBulkProcessing ? 'Proses...' : 'Buat Akun Massal' }}</span>
            </button>
        </section>

        <!-- Pencarian & Filter Sticky Card -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 shadow-2xs space-y-2.5">
            <div class="relative">
                <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    v-model="search"
                    type="text"
                    @input="onSearchInput"
                    placeholder="Cari nama, NIS, NISN, atau wali..."
                    class="w-full h-10 pl-9 pr-9 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]"
                />
                <button
                    v-if="search"
                    type="button"
                    @click="search = ''; applyFilters()"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Filter Unit Pills -->
            <div v-if="isSuperAdmin" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    v-for="u in availableUnits"
                    :key="u.value"
                    type="button"
                    @click="selectUnit(u.value)"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold shrink-0 transition cursor-pointer"
                    :class="
                        currentUnit === u.value
                            ? 'bg-[#009846] text-white shadow-2xs'
                            : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'
                    "
                >
                    {{ u.value === 'all' ? 'Semua' : u.value.toUpperCase() }}
                </button>
            </div>

            <!-- Select Rombel & Status Akun -->
            <div class="grid grid-cols-2 gap-2">
                <ModernSelect
                    v-model="currentClassroom"
                    :options="[
                        { value: 'all', label: 'Semua Rombel' },
                        ...availableClassrooms.map((cls) => ({ value: cls, label: cls })),
                    ]"
                    placeholder="Semua Rombel"
                    trigger-class="text-[11px]"
                    @change="applyFilters"
                />
                <ModernSelect
                    v-model="accountStatus"
                    :options="[
                        { value: 'all', label: 'Semua Status Akun' },
                        { value: 'registered', label: 'Sudah Ada Akun' },
                        { value: 'unregistered', label: 'Belum Ada Akun' },
                    ]"
                    placeholder="Semua Status Akun"
                    trigger-class="text-[11px]"
                    @change="applyFilters"
                />
            </div>
        </section>

        <!-- Daftar Kartu Siswa -->
        <section class="space-y-2.5 transition-opacity" :class="{ 'opacity-50': isLoading }">
            <div
                v-for="st in students"
                :key="st.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3"
            >
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase bg-[#009846]/12 text-[#007a38] dark:text-emerald-300">
                                {{ st.unit.toUpperCase() }}
                            </span>
                            <template v-if="st.classrooms && st.classrooms.length > 1">
                                <span
                                    v-for="cls in st.classrooms"
                                    :key="cls"
                                    class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200"
                                >
                                    {{ cls }}
                                </span>
                            </template>
                            <span v-else class="text-[11px] font-semibold text-slate-500 dark:text-zinc-400">
                                {{ st.classroom }}
                            </span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug">
                            {{ st.name }}
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 font-mono">
                            NIS: {{ st.nis }} &bull; Sandi: {{ st.birth_date_raw }}
                        </p>
                    </div>

                    <span
                        class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 inline-flex items-center gap-1"
                        :class="
                            st.has_account
                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-[#007a38] dark:text-emerald-300'
                                : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300'
                        "
                    >
                        <CheckCircle2 v-if="st.has_account" class="w-3 h-3" />
                        <span>{{ st.has_account ? 'Aktif' : 'Belum' }}</span>
                    </span>
                </div>

                <div class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800/80 text-[11px] flex items-center justify-between gap-2">
                    <span class="text-slate-500 dark:text-zinc-400 truncate">
                        Wali: <strong class="text-slate-800 dark:text-slate-200">{{ st.parent_name }}</strong>
                    </span>
                    <span v-if="st.parent_phone && st.parent_phone !== '-'" class="font-mono text-slate-600 dark:text-zinc-300 shrink-0">
                        {{ st.parent_phone }}
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="previewAsStudent(st)"
                        class="flex-1 h-9 rounded-2xl bg-[#009846] hover:bg-[#007a38] text-white text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 transition cursor-pointer"
                    >
                        <Eye class="w-3.5 h-3.5" />
                        <span>Lihat Portal</span>
                    </button>

                    <button
                        v-if="!st.has_account"
                        type="button"
                        :disabled="processingId === st.id"
                        @click="createAccount(st)"
                        class="h-9 px-3.5 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-slate-100 text-xs font-bold flex items-center gap-1.5 active:scale-95 transition cursor-pointer"
                    >
                        <UserPlus class="w-3.5 h-3.5 text-[#009846]" />
                        <span>Buat Akun</span>
                    </button>

                    <button
                        v-else
                        type="button"
                        :disabled="processingId === st.id"
                        @click="resetPassword(st)"
                        class="h-9 px-3.5 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center gap-1.5 active:scale-95 transition cursor-pointer"
                    >
                        <KeyRound class="w-3.5 h-3.5 text-amber-500" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>

            <div
                v-if="students.length === 0"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-xs text-slate-500 dark:text-zinc-400"
            >
                Tidak ada data siswa yang cocok dengan filter ini.
            </div>
        </section>

        <!-- Paginasi Ringkas Mobile -->
        <section v-if="pagination && pagination.last_page > 1" class="flex items-center justify-between gap-2 pt-1">
            <Link
                v-if="prevLink"
                :href="prevLink"
                class="h-9 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold flex items-center gap-1"
            >
                <ChevronLeft class="w-4 h-4" />
                <span>Sebelumnya</span>
            </Link>
            <span v-else></span>

            <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">
                Hal {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>

            <Link
                v-if="nextLink"
                :href="nextLink"
                class="h-9 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold flex items-center gap-1"
            >
                <span>Berikutnya</span>
                <ChevronRight class="w-4 h-4" />
            </Link>
            <span v-else></span>
        </section>
    </div>

    <!-- Bottom Sheet Konfirmasi Sinkronisasi -->
    <Teleport to="body">
        <div
            v-if="isSyncModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain"
            @click.self="!isSyncing && (isSyncModalOpen = false)"
        >
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <Sparkles class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Sinkronisasi Data Siswa Unit</h2>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">Tarik siswa aktif terbaru &amp; kelompokkan keluarga berdasarkan No. KK.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button
                        type="button"
                        :disabled="isSyncing"
                        @click="isSyncModalOpen = false"
                        class="flex-1 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-700 dark:text-slate-200 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isSyncing"
                        @click="startUnitSync"
                        class="flex-1 h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-60"
                    >
                        <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isSyncing }" />
                        <span>{{ isSyncing ? 'Menyinkronkan...' : 'Mulai Sinkron' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
