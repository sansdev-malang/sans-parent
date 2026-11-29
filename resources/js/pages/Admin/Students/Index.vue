<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Users,
    Search,
    Eye,
    ShieldCheck,
    Lock,
    Building2,
    GraduationCap,
    School,
    CheckCircle2,
    AlertCircle,
    RefreshCw,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface StudentRow {
    id: number;
    nis: string;
    nisn: string;
    name: string;
    gender: string;
    classroom: string;
    unit: string;
    unit_label: string;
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
    students: StudentRow[];
    totalStudents: number;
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
    };
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Monitoring Siswa & Wali', href: '/admin/students' },
        ],
    },
});

const search = ref(props.filters.search || '');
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
        if (path.includes('/admin/students')) {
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

const onSearch = () => {
    isTableLoading.value = true;
    router.get(
        '/admin/students',
        { unit: props.selectedUnit, search: search.value },
        { preserveState: true, preserveScroll: true },
    );
};

const selectUnit = (unit: string) => {
    if (!props.isSuperAdmin && props.userUnit !== unit) return;
    isTableLoading.value = true;
    router.get('/admin/students', { unit, search: search.value }, { preserveState: false, preserveScroll: true });
};

const previewAsStudent = (st: StudentRow) => {
    router.post(`/admin/students/${st.unit}/${st.nis}/preview`, {
        name: st.name,
        classroom: st.classroom,
    });
};
</script>

<template>
    <Head title="Monitoring Siswa & Wali Murid - Panel Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                        <Users class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Monitoring Siswa & Akses Portal Wali
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Lihat data siswa riil dari masing-masing unit dan lakukan pratinjau langsung ke tampilan portal orang tua.
                </p>
            </div>

            <!-- Role Badge -->
            <div class="shrink-0">
                <div
                    v-if="isSuperAdmin"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-700 dark:text-purple-300 text-xs font-bold"
                >
                    <ShieldCheck class="size-4" />
                    Super Admin: Akses Semua Unit
                </div>
                <div
                    v-else
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-700 dark:text-blue-300 text-xs font-bold"
                >
                    <Lock class="size-3.5" />
                    Admin Unit: {{ (userUnit || '').toUpperCase() }}
                </div>
            </div>
        </div>

        <!-- Pemilih Unit (Khusus Super Admin) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-muted-foreground mr-1">Unit:</span>
                <button
                    v-for="u in availableUnits"
                    :key="u.value"
                    type="button"
                    @click="selectUnit(u.value)"
                    :class="[
                        'px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer',
                        selectedUnit === u.value
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-muted/60 hover:bg-muted text-muted-foreground'
                    ]"
                >
                    {{ u.label }}
                </button>
            </div>

            <!-- Pencarian Siswa -->
            <form @submit.prevent="onSearch" class="flex items-center gap-2 w-full sm:w-72">
                <div class="relative w-full">
                    <Search class="size-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
                    <input
                        type="text"
                        v-model="search"
                        placeholder="Cari nama atau NIS siswa..."
                        class="w-full h-9 rounded-xl border border-border/80 bg-background pl-8 pr-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                    />
                </div>
                <Button type="submit" variant="secondary" size="sm" class="h-9 rounded-xl px-3 text-xs font-bold">
                    Cari
                </Button>
            </form>
        </div>

        <!-- Tabel Siswa -->
        <div class="relative rounded-2xl border border-border/80 bg-card overflow-hidden shadow-2xs">
            <!-- Indikator Animasi Loading Bar di Bagian Atas Tabel -->
            <div
                v-if="isTableLoading"
                class="absolute top-0 inset-x-0 h-0.5 z-20 bg-primary/20 overflow-hidden"
            >
                <div class="h-full bg-primary animate-pulse w-full"></div>
            </div>

            <!-- Loading Overlay Elegan saat Memfilter/Mencari Data -->
            <Transition
                enter-active-class="transition-opacity duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition-opacity duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="isTableLoading"
                    class="absolute inset-0 z-10 bg-background/35 backdrop-blur-[0.5px] flex items-center justify-center pointer-events-none"
                >
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-card/95 border border-border/80 shadow-md text-xs font-semibold text-foreground">
                        <RefreshCw class="size-3.5 text-primary animate-spin" />
                        <span>Memperbarui data tabel...</span>
                    </div>
                </div>
            </Transition>

            <div class="overflow-x-auto">
                <table
                    class="w-full text-left text-xs transition-opacity duration-200"
                    :class="{ 'opacity-40 select-none': isTableLoading }"
                >
                    <thead class="bg-muted/50 border-b border-border/60 text-[11px] font-bold text-muted-foreground uppercase tracking-wider">
                        <tr>
                            <th class="p-3.5 pl-4">NIS / NISN</th>
                            <th class="p-3.5">Nama Siswa</th>
                            <th class="p-3.5">Rombel / Kelas</th>
                            <th class="p-3.5">Unit Lembaga</th>
                            <th class="p-3.5 pr-4 text-right">Aksi Pratinjau</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="st in students"
                            :key="st.id"
                            class="hover:bg-muted/30 transition-colors animate-in fade-in duration-200"
                        >
                            <td class="p-3.5 pl-4">
                                <div class="font-bold text-foreground">{{ st.nis }}</div>
                                <div class="text-[10px] text-muted-foreground">{{ st.nisn || '-' }}</div>
                            </td>
                            <td class="p-3.5">
                                <div class="font-semibold text-foreground flex items-center gap-1.5">
                                    <span>{{ st.name }}</span>
                                    <span :class="['text-[9px] px-1.5 py-0.2 rounded font-bold', st.gender === 'P' ? 'bg-pink-500/10 text-pink-600' : 'bg-blue-500/10 text-blue-600']">
                                        {{ st.gender }}
                                    </span>
                                </div>
                            </td>
                            <td class="p-3.5 font-medium text-foreground">
                                {{ st.classroom }}
                            </td>
                            <td class="p-3.5">
                                <span
                                    :class="[
                                        'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold',
                                        st.unit === 'paud' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400' :
                                        st.unit === 'smp' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-400' :
                                        'bg-blue-500/10 text-blue-700 dark:text-blue-400'
                                    ]"
                                >
                                    {{ st.unit_label }}
                                </span>
                            </td>
                            <td class="p-3.5 pr-4 text-right">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    @click="previewAsStudent(st)"
                                    class="h-8 rounded-xl text-[11px] font-bold flex items-center gap-1.5 ml-auto border-primary/30 text-primary hover:bg-primary/10 cursor-pointer"
                                >
                                    <Eye class="size-3" />
                                    <span>Pratinjau Portal Wali</span>
                                </Button>
                            </td>
                        </tr>

                        <tr v-if="students.length === 0">
                            <td colspan="5" class="p-8 text-center text-muted-foreground font-semibold">
                                Tidak ada data siswa ditemukan untuk unit {{ selectedUnit.toUpperCase() }}.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="p-3.5 bg-muted/20 border-t border-border/60 text-[11px] text-muted-foreground flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span>Menampilkan data siswa riil dari koneksi database <strong>{{ selectedUnit.toUpperCase() }}</strong></span>
                    <span v-if="pagination?.from" class="text-foreground font-semibold">({{ pagination.from }} - {{ pagination.to }} dari {{ totalStudents }})</span>
                    <span v-else>Total: {{ totalStudents }} Siswa</span>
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
    </div>
</template>
