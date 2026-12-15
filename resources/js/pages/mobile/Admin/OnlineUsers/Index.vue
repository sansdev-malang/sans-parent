<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    AlertTriangle,
    Bot,
    Laptop,
    LogOut,
    RefreshCw,
    Search,
    ShieldAlert,
    Smartphone,
    Tablet,
    Users,
    X,
} from '@lucide/vue';

interface StudentPreview {
    name: string;
    unit: string;
    classroom?: string | null;
}

interface SessionAnomaly {
    code: string;
    label: string;
    severity: 'critical' | 'warning';
    reason: string;
}

interface OnlineSessionItem {
    session_id: string;
    user_id: number;
    name: string;
    email: string | null;
    phone: string | null;
    role: string;
    role_label: string;
    unit: string | null;
    students_count: number;
    students_preview: StudentPreview[];
    ip_address: string;
    device_type: 'desktop' | 'mobile' | 'tablet' | 'bot' | 'unknown';
    device_label: string;
    os_label: string;
    browser_label: string;
    last_activity_human: string;
    last_activity_clock: string;
    is_current_session: boolean;
    anomalies: SessionAnomaly[];
    is_suspicious: boolean;
    highest_severity: 'critical' | 'warning' | null;
}

const props = defineProps<{
    sessions: OnlineSessionItem[];
    counts: {
        all: number;
        parent: number;
        admin: number;
        super_admin: number;
        anomalies: number;
    };
    filters: {
        window: number;
        role: string;
        search: string;
    };
    refreshedAt: string;
}>();

const sessionsList = ref<OnlineSessionItem[]>(props.sessions);
const counts = ref(props.counts);
const refreshedAt = ref(props.refreshedAt);

const activeWindow = ref<number>(props.filters.window || 15);
const activeRole = ref<string>(props.filters.role || 'all');
const search = ref<string>(props.filters.search || '');
const isLoading = ref<boolean>(false);

const confirmTarget = ref<OnlineSessionItem | null>(null);
const isKicking = ref<boolean>(false);

watch(
    () => props.sessions,
    (val) => {
        sessionsList.value = val;
        counts.value = props.counts;
        refreshedAt.value = props.refreshedAt;
    },
);

const windowOptions = [
    { value: 5, label: '5 Mnt' },
    { value: 15, label: '15 Mnt' },
    { value: 30, label: '30 Mnt' },
    { value: 60, label: '1 Jam' },
    { value: 1440, label: '24 Jam' },
];

const roleTabs = computed(() => [
    { key: 'all', label: 'Semua', count: counts.value.all },
    { key: 'parent', label: 'Wali', count: counts.value.parent },
    { key: 'admin', label: 'Admin', count: counts.value.admin },
    { key: 'super_admin', label: 'Super Admin', count: counts.value.super_admin },
    { key: 'anomalies', label: 'Anomali', count: counts.value.anomalies, danger: true },
]);

const fetchSessions = async (silent = false) => {
    if (!silent) {
        isLoading.value = true;
    }
    try {
        const params = new URLSearchParams({
            ajax: '1',
            window: String(activeWindow.value),
            role: activeRole.value,
            search: search.value.trim(),
        });
        const response = await fetch(`/admin/online-users?${params.toString()}`, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!response.ok) throw new Error('Request failed');
        const data = await response.json();
        sessionsList.value = data.sessions || [];
        counts.value = data.counts || counts.value;
        refreshedAt.value = data.refreshedAt || refreshedAt.value;
    } catch {
        if (!silent) {
            toast.error('Gagal memperbarui data pengguna online.');
        }
    } finally {
        isLoading.value = false;
    }
};

const selectWindow = (val: number) => {
    activeWindow.value = val;
    void fetchSessions();
};

const selectRole = (val: string) => {
    activeRole.value = val;
    void fetchSessions();
};

let searchTimer: ReturnType<typeof setTimeout> | null = null;
const onSearchInput = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        void fetchSessions();
    }, 300);
};

const kickSession = () => {
    const target = confirmTarget.value;
    if (!target || isKicking.value) return;

    isKicking.value = true;
    router.post(
        '/admin/online-users/force-logout',
        { session_id: target.session_id },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(`Sesi ${target.name} berhasil dikeluarkan.`);
                confirmTarget.value = null;
                void fetchSessions(true);
            },
            onError: (errors) => {
                toast.error((errors as any)?.session_id || 'Gagal mengeluarkan sesi pengguna.');
            },
            onFinish: () => {
                isKicking.value = false;
            },
        },
    );
};

let pollInterval: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
    pollInterval = setInterval(() => {
        if (!document.hidden) {
            void fetchSessions(true);
        }
    }, 15000);
});

onUnmounted(() => {
    if (pollInterval) clearInterval(pollInterval);
    if (searchTimer) clearTimeout(searchTimer);
});
</script>

<template>
    <Head title="Pengguna Online" />

    <div class="p-4 space-y-3.5">
        <!-- Header Bar -->
        <div class="flex items-center justify-between gap-2">
            <div>
                <h1 class="text-base font-extrabold text-slate-900 dark:text-white">Pengguna Online</h1>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Khusus sans-parent • Update {{ refreshedAt }}
                </p>
            </div>
            <button
                type="button"
                @click="fetchSessions()"
                :disabled="isLoading"
                class="inline-flex items-center gap-1.5 px-3 h-9 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shadow-xs active:scale-95 transition-transform cursor-pointer disabled:opacity-60"
            >
                <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isLoading }" />
                <span>Refresh</span>
            </button>
        </div>

        <!-- Alert Anomali Mobile -->
        <div
            v-if="counts.anomalies > 0"
            @click="selectRole('anomalies')"
            class="flex items-center justify-between gap-2.5 p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-rose-800 dark:text-rose-200 cursor-pointer"
        >
            <div class="flex items-center gap-2 min-w-0">
                <ShieldAlert class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0" />
                <span class="text-xs font-extrabold truncate">{{ counts.anomalies }} Sesi Mencurigakan Terdeteksi</span>
            </div>
            <span class="text-[10px] font-extrabold px-2 py-1 rounded-xl bg-rose-600 text-white shrink-0">Cek</span>
        </div>

        <!-- Search + Filter -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 space-y-2.5 shadow-2xs">
            <div class="relative">
                <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari nama, anak, email, IP, perangkat..."
                    @input="onSearchInput"
                    class="w-full h-10 pl-9 pr-8 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#009846]/30"
                />
                <button
                    v-if="search"
                    type="button"
                    @click="
                        search = '';
                        fetchSessions();
                    "
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>

            <!-- Filter Role (horizontal scroll rapi) -->
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    v-for="tab in roleTabs"
                    :key="tab.key"
                    type="button"
                    @click="selectRole(tab.key)"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-[11px] font-bold whitespace-nowrap shrink-0 cursor-pointer border"
                    :class="
                        activeRole === tab.key
                            ? tab.danger
                                ? 'bg-rose-600 text-white border-rose-600'
                                : 'bg-[#009846] text-white border-[#009846]'
                            : tab.danger && tab.count > 0
                              ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                              : 'bg-slate-50 dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200/70 dark:border-zinc-800'
                    "
                >
                    <span>{{ tab.label }}</span>
                    <span class="opacity-85">({{ tab.count }})</span>
                </button>
            </div>

            <!-- Filter Rentang Waktu -->
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                <button
                    v-for="opt in windowOptions"
                    :key="opt.value"
                    type="button"
                    @click="selectWindow(opt.value)"
                    class="px-2.5 py-1 rounded-xl text-[10.5px] font-bold whitespace-nowrap shrink-0 cursor-pointer"
                    :class="
                        activeWindow === opt.value
                            ? 'bg-indigo-600 text-white'
                            : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'
                    "
                >
                    {{ opt.label }}
                </button>
            </div>
        </section>

        <!-- Daftar Kartu Sesi -->
        <div v-if="sessionsList.length === 0" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-10 px-4 text-center space-y-1.5">
            <Users class="w-8 h-8 text-slate-400 mx-auto" />
            <div class="text-xs font-extrabold text-slate-800 dark:text-white">Tidak ada sesi aktif</div>
            <p class="text-[11px] text-slate-500 dark:text-zinc-400">Belum ada pengguna yang aktif di rentang waktu ini.</p>
        </div>

        <div v-else class="space-y-2.5">
            <article
                v-for="item in sessionsList"
                :key="item.session_id"
                class="bg-white dark:bg-zinc-900 rounded-3xl p-4 space-y-2.5 shadow-2xs border"
                :class="
                    item.highest_severity === 'critical'
                        ? 'border-rose-300 dark:border-rose-700/80 bg-rose-50/40 dark:bg-rose-950/20'
                        : item.is_suspicious
                          ? 'border-amber-300 dark:border-amber-700/70'
                          : 'border-slate-200/80 dark:border-zinc-800'
                "
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="w-2 h-2 rounded-full shrink-0"
                                :class="item.is_suspicious ? 'bg-rose-500 animate-pulse' : 'bg-[#009846]'"
                            ></span>
                            <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ item.name }}</h3>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">
                            {{ item.email || item.phone || `User #${item.user_id}` }}
                        </p>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-700 dark:text-zinc-200 shrink-0">
                        {{ item.role_label }}
                    </span>
                </div>

                <!-- Anak terkait -->
                <div v-if="item.students_preview.length > 0" class="flex flex-wrap gap-1">
                    <span
                        v-for="(stu, idx) in item.students_preview"
                        :key="idx"
                        class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-[#007a38] dark:text-emerald-300 text-[10px] font-semibold"
                    >
                        {{ stu.name }} ({{ stu.unit }})
                    </span>
                </div>

                <!-- Badge Anomali -->
                <div v-if="item.is_suspicious" class="p-2.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200/70 dark:border-rose-800/60 space-y-1">
                    <div class="flex flex-wrap gap-1">
                        <span
                            v-for="anom in item.anomalies"
                            :key="anom.code"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-600 text-white text-[9.5px] font-bold"
                        >
                            <AlertTriangle class="w-2.5 h-2.5" />
                            <span>{{ anom.label }}</span>
                        </span>
                    </div>
                    <p v-for="anom in item.anomalies" :key="`m-${anom.code}`" class="text-[10.5px] text-rose-700 dark:text-rose-200">
                        {{ anom.reason }}
                    </p>
                </div>

                <!-- Info Perangkat & IP -->
                <div class="grid grid-cols-2 gap-2 p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800/80 text-[11px]">
                    <div class="min-w-0">
                        <div class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-400">Perangkat</div>
                        <div class="font-bold text-slate-800 dark:text-zinc-100 truncate flex items-center gap-1 mt-0.5">
                            <Bot v-if="item.device_type === 'bot'" class="w-3.5 h-3.5 text-rose-500 shrink-0" />
                            <Smartphone v-else-if="item.device_type === 'mobile'" class="w-3.5 h-3.5 shrink-0" />
                            <Tablet v-else-if="item.device_type === 'tablet'" class="w-3.5 h-3.5 shrink-0" />
                            <Laptop v-else class="w-3.5 h-3.5 shrink-0" />
                            <span class="truncate">{{ item.os_label }}</span>
                        </div>
                        <div class="text-[10px] text-slate-500 dark:text-zinc-400 truncate">{{ item.browser_label }}</div>
                    </div>

                    <div class="text-right min-w-0">
                        <div class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-400">IP &amp; Aktif</div>
                        <div class="font-mono font-bold text-slate-800 dark:text-zinc-100 truncate mt-0.5">{{ item.ip_address }}</div>
                        <div class="text-[10px] font-bold text-[#009846] dark:text-emerald-400">{{ item.last_activity_human }}</div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <span class="text-[10px] text-slate-400">{{ item.last_activity_clock }}</span>
                    <span v-if="item.is_current_session" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                        Sesi Anda Saat Ini
                    </span>
                    <button
                        v-else
                        type="button"
                        @click="confirmTarget = item"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-rose-600 text-white text-[11px] font-extrabold cursor-pointer active:scale-95 transition-transform"
                    >
                        <LogOut class="w-3 h-3" />
                        <span>Force Logout</span>
                    </button>
                </div>
            </article>
        </div>
    </div>

    <!-- Bottom Sheet Konfirmasi Force Logout Mobile -->
    <div
        v-if="confirmTarget"
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 backdrop-blur-xs"
        @click.self="confirmTarget = null"
    >
        <div class="w-full max-w-xl rounded-t-3xl bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 p-5 space-y-4">
            <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Keluarkan Sesi Pengguna?</h3>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">
                    <strong class="text-slate-800 dark:text-white">{{ confirmTarget.name }}</strong> akan otomatis ter-logout dari
                    perangkat ({{ confirmTarget.ip_address }}).
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <button
                    type="button"
                    @click="confirmTarget = null"
                    :disabled="isKicking"
                    class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold text-slate-700 dark:text-zinc-200 cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="kickSession"
                    :disabled="isKicking"
                    class="h-10 rounded-2xl bg-rose-600 text-white text-xs font-extrabold cursor-pointer disabled:opacity-60"
                >
                    {{ isKicking ? 'Memproses...' : 'Ya, Force Logout' }}
                </button>
            </div>
        </div>
    </div>
</template>
