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
        Object.values(props.classroomsByUnit || {}).forEach((arr) =>
            arr.forEach((c) => set.add(c)),
        );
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
            classroom:
                currentClassroom.value !== 'all'
                    ? currentClassroom.value
                    : undefined,
            search: search.value || undefined,
            account_status:
                accountStatus.value !== 'all' ? accountStatus.value : undefined,
            student_status:
                studentStatus.value !== 'all' ? studentStatus.value : undefined,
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
            onSuccess: () =>
                toast.success(`Akun wali ${st.name} dibuat (NIS ${st.nis}).`),
            onError: (e) =>
                toast.error(
                    (Object.values(e)[0] as string) || 'Gagal membuat akun.',
                ),
        },
    );
};

const resetPassword = (st: StudentRow) => {
    if (!confirm(`Reset sandi akun wali ${st.name} ke ${st.birth_date_raw}?`))
        return;
    processingId.value = st.id;
    router.post(
        `/admin/students/${st.id}/reset-password`,
        {},
        {
            preserveScroll: true,
            onSuccess: () =>
                toast.success(
                    `Sandi ${st.name} direset ke ${st.birth_date_raw}.`,
                ),
            onError: (e) =>
                toast.error(
                    (Object.values(e)[0] as string) || 'Gagal mereset sandi.',
                ),
        },
    );
};

const createBulkAccounts = () => {
    if (
        !confirm(
            'Buat akun wali massal untuk semua siswa yang belum punya akun pada filter ini?',
        )
    )
        return;
    isBulkProcessing.value = true;
    router.post(
        '/admin/students/bulk-create-accounts',
        {
            unit: currentUnit.value,
            classroom:
                currentClassroom.value !== 'all'
                    ? currentClassroom.value
                    : undefined,
        },
        {
            preserveScroll: true,
            onSuccess: () =>
                toast.success('Akun wali massal berhasil diproses.'),
            onError: (e) =>
                toast.error(
                    (Object.values(e)[0] as string) ||
                        'Gagal memproses massal.',
                ),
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

    <div class="space-y-3.5 p-4">
        <!-- Ringkasan Statistik 3 Kolom -->
        <section class="grid grid-cols-3 gap-2 text-center">
            <div
                class="rounded-2xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="text-[10px] font-bold text-slate-400 uppercase dark:text-zinc-400"
                >
                    Siswa
                </div>
                <div
                    class="mt-0.5 font-mono text-lg font-black text-slate-900 dark:text-white"
                >
                    {{ stats.total }}
                </div>
            </div>
            <div
                class="rounded-2xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="text-[10px] font-bold text-slate-400 uppercase dark:text-zinc-400"
                >
                    Ada Akun
                </div>
                <div
                    class="mt-0.5 font-mono text-lg font-black text-[#009846] dark:text-emerald-400"
                >
                    {{ stats.with_account }}
                </div>
            </div>
            <div
                class="rounded-2xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="text-[10px] font-bold text-slate-400 uppercase dark:text-zinc-400"
                >
                    Belum
                </div>
                <div
                    class="mt-0.5 font-mono text-lg font-black text-amber-600 dark:text-amber-400"
                >
                    {{ stats.without_account }}
                </div>
            </div>
        </section>

        <!-- Aksi Cepat Sinkronisasi & Buat Massal -->
        <section class="flex items-center gap-2">
            <button
                v-if="isSuperAdmin"
                type="button"
                @click="isSyncModalOpen = true"
                class="flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] px-3 text-xs font-extrabold text-white shadow-sm transition hover:bg-[#007a38] active:scale-95"
            >
                <RefreshCw class="h-3.5 w-3.5" />
                <span>Sinkron Data Unit</span>
            </button>
            <button
                v-if="stats.without_account > 0"
                type="button"
                :disabled="isBulkProcessing"
                @click="createBulkAccounts"
                class="flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-800 transition active:scale-95 disabled:opacity-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-slate-100"
            >
                <UserPlus class="h-3.5 w-3.5 text-[#009846]" />
                <span>{{
                    isBulkProcessing ? 'Proses...' : 'Buat Akun Massal'
                }}</span>
            </button>
        </section>

        <!-- Pencarian & Filter Sticky Card -->
        <section
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    v-model="search"
                    type="text"
                    @input="onSearchInput"
                    placeholder="Cari nama, NIS, NISN, atau wali..."
                    class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 pr-9 pl-9 text-xs font-medium text-slate-900 focus:border-[#009846] focus:outline-none dark:border-zinc-800 dark:bg-zinc-950 dark:text-white"
                />
                <button
                    v-if="search"
                    type="button"
                    @click="
                        search = '';
                        applyFilters();
                    "
                    class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-slate-400 hover:text-slate-600"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Filter Unit Pills -->
            <div
                v-if="isSuperAdmin"
                class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5"
            >
                <button
                    v-for="u in availableUnits"
                    :key="u.value"
                    type="button"
                    @click="selectUnit(u.value)"
                    class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-[11px] font-bold transition"
                    :class="
                        currentUnit === u.value
                            ? 'bg-[#009846] text-white shadow-2xs'
                            : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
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
                        ...availableClassrooms.map((cls) => ({
                            value: cls,
                            label: cls,
                        })),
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
        <section
            class="space-y-2.5 transition-opacity"
            :class="{ 'opacity-50': isLoading }"
        >
            <div
                v-for="st in students"
                :key="st.id"
                class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-full bg-[#009846]/12 px-2 py-0.5 text-[9.5px] font-extrabold text-[#007a38] uppercase dark:text-emerald-300"
                            >
                                {{ st.unit.toUpperCase() }}
                            </span>
                            <template
                                v-if="st.classrooms && st.classrooms.length > 1"
                            >
                                <span
                                    v-for="cls in st.classrooms"
                                    :key="cls"
                                    class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-zinc-800 dark:text-zinc-200"
                                >
                                    {{ cls }}
                                </span>
                            </template>
                            <span
                                v-else
                                class="text-[11px] font-semibold text-slate-500 dark:text-zinc-400"
                            >
                                {{ st.classroom }}
                            </span>
                        </div>
                        <h3
                            class="text-sm leading-snug font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ st.name }}
                        </h3>
                        <p
                            class="font-mono text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            NIS: {{ st.nis }} &bull; Sandi:
                            {{ st.birth_date_raw }}
                        </p>
                    </div>

                    <span
                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-extrabold"
                        :class="
                            st.has_account
                                ? 'bg-emerald-50 text-[#007a38] dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                        "
                    >
                        <CheckCircle2 v-if="st.has_account" class="h-3 w-3" />
                        <span>{{ st.has_account ? 'Aktif' : 'Belum' }}</span>
                    </span>
                </div>

                <div
                    class="flex items-center justify-between gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-2.5 text-[11px] dark:border-zinc-800/80 dark:bg-zinc-950"
                >
                    <span class="truncate text-slate-500 dark:text-zinc-400">
                        Wali:
                        <strong class="text-slate-800 dark:text-slate-200">{{
                            st.parent_name
                        }}</strong>
                    </span>
                    <span
                        v-if="st.parent_phone && st.parent_phone !== '-'"
                        class="shrink-0 font-mono text-slate-600 dark:text-zinc-300"
                    >
                        {{ st.parent_phone }}
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="previewAsStudent(st)"
                        class="flex h-9 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-bold text-white transition hover:bg-[#007a38] active:scale-95"
                    >
                        <Eye class="h-3.5 w-3.5" />
                        <span>Lihat Portal</span>
                    </button>

                    <button
                        v-if="!st.has_account"
                        type="button"
                        :disabled="processingId === st.id"
                        @click="createAccount(st)"
                        class="flex h-9 cursor-pointer items-center gap-1.5 rounded-2xl bg-slate-100 px-3.5 text-xs font-bold text-slate-800 transition active:scale-95 dark:bg-zinc-800 dark:text-slate-100"
                    >
                        <UserPlus class="h-3.5 w-3.5 text-[#009846]" />
                        <span>Buat Akun</span>
                    </button>

                    <button
                        v-else
                        type="button"
                        :disabled="processingId === st.id"
                        @click="resetPassword(st)"
                        class="flex h-9 cursor-pointer items-center gap-1.5 rounded-2xl bg-slate-100 px-3.5 text-xs font-bold text-slate-700 transition active:scale-95 dark:bg-zinc-800 dark:text-slate-200"
                    >
                        <KeyRound class="h-3.5 w-3.5 text-amber-500" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>

            <div
                v-if="students.length === 0"
                class="rounded-3xl border border-slate-200/80 bg-white p-8 text-center text-xs text-slate-500 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400"
            >
                Tidak ada data siswa yang cocok dengan filter ini.
            </div>
        </section>

        <!-- Paginasi Ringkas Mobile -->
        <section
            v-if="pagination && pagination.last_page > 1"
            class="flex items-center justify-between gap-2 pt-1"
        >
            <Link
                v-if="prevLink"
                :href="prevLink"
                class="flex h-9 items-center gap-1 rounded-2xl border border-slate-200 bg-white px-3.5 text-xs font-bold dark:border-zinc-800 dark:bg-zinc-900"
            >
                <ChevronLeft class="h-4 w-4" />
                <span>Sebelumnya</span>
            </Link>
            <span v-else></span>

            <span
                class="text-[11px] font-bold text-slate-500 dark:text-zinc-400"
            >
                Hal {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>

            <Link
                v-if="nextLink"
                :href="nextLink"
                class="flex h-9 items-center gap-1 rounded-2xl border border-slate-200 bg-white px-3.5 text-xs font-bold dark:border-zinc-800 dark:bg-zinc-900"
            >
                <span>Berikutnya</span>
                <ChevronRight class="h-4 w-4" />
            </Link>
            <span v-else></span>
        </section>
    </div>

    <!-- Bottom Sheet Konfirmasi Sinkronisasi -->
    <Teleport to="body">
        <div
            v-if="isSyncModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="!isSyncing && (isSyncModalOpen = false)"
        >
            <div
                class="w-full max-w-xl animate-in space-y-4 rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400"
                    >
                        <Sparkles class="h-5 w-5" />
                    </div>
                    <div>
                        <h2
                            class="text-sm font-extrabold text-slate-900 dark:text-white"
                        >
                            Sinkronisasi Data Siswa Unit
                        </h2>
                        <p
                            class="text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            Tarik siswa aktif terbaru &amp; kelompokkan keluarga
                            berdasarkan No. KK.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button
                        type="button"
                        :disabled="isSyncing"
                        @click="isSyncModalOpen = false"
                        class="h-10 flex-1 cursor-pointer rounded-2xl bg-slate-100 text-xs font-bold text-slate-700 dark:bg-zinc-800 dark:text-slate-200"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isSyncing"
                        @click="startUnitSync"
                        class="flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-extrabold text-white disabled:opacity-60"
                    >
                        <RefreshCw
                            class="h-3.5 w-3.5"
                            :class="{ 'animate-spin': isSyncing }"
                        />
                        <span>{{
                            isSyncing ? 'Menyinkronkan...' : 'Mulai Sinkron'
                        }}</span>
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
