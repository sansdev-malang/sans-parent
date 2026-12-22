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
    {
        key: 'super_admin',
        label: 'Super Admin',
        count: counts.value.super_admin,
    },
    {
        key: 'anomalies',
        label: 'Anomali',
        count: counts.value.anomalies,
        danger: true,
    },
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
        const response = await fetch(
            `/admin/online-users?${params.toString()}`,
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );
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
                toast.error(
                    (errors as any)?.session_id ||
                        'Gagal mengeluarkan sesi pengguna.',
                );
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

    <div class="space-y-3.5 p-4">
        <!-- Header Bar -->
        <div class="flex items-center justify-between gap-2">
            <div>
                <h1
                    class="text-base font-extrabold text-slate-900 dark:text-white"
                >
                    Pengguna Online
                </h1>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Khusus sans-parent • Update {{ refreshedAt }}
                </p>
            </div>
            <button
                type="button"
                @click="fetchSessions()"
                :disabled="isLoading"
                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-2xl bg-[#009846] px-3 text-xs font-extrabold text-white shadow-xs transition-transform active:scale-95 disabled:opacity-60"
            >
                <RefreshCw
                    class="h-3.5 w-3.5"
                    :class="{ 'animate-spin': isLoading }"
                />
                <span>Refresh</span>
            </button>
        </div>

        <!-- Alert Anomali Mobile -->
        <div
            v-if="counts.anomalies > 0"
            @click="selectRole('anomalies')"
            class="flex cursor-pointer items-center justify-between gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-rose-800 dark:border-rose-800/70 dark:bg-rose-950/40 dark:text-rose-200"
        >
            <div class="flex min-w-0 items-center gap-2">
                <ShieldAlert
                    class="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400"
                />
                <span class="truncate text-xs font-extrabold"
                    >{{ counts.anomalies }} Sesi Mencurigakan Terdeteksi</span
                >
            </div>
            <span
                class="shrink-0 rounded-xl bg-rose-600 px-2 py-1 text-[10px] font-extrabold text-white"
                >Cek</span
            >
        </div>

        <!-- Search + Filter -->
        <section
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari nama, anak, email, IP, perangkat..."
                    @input="onSearchInput"
                    class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 pr-8 pl-9 text-xs text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-[#009846]/30 focus:outline-none dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"
                />
                <button
                    v-if="search"
                    type="button"
                    @click="
                        search = '';
                        fetchSessions();
                    "
                    class="absolute top-1/2 right-3 -translate-y-1/2 text-slate-400"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>

            <!-- Filter Role (horizontal scroll rapi) -->
            <div
                class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5"
            >
                <button
                    v-for="tab in roleTabs"
                    :key="tab.key"
                    type="button"
                    @click="selectRole(tab.key)"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-xl border px-2.5 py-1.5 text-[11px] font-bold whitespace-nowrap"
                    :class="
                        activeRole === tab.key
                            ? tab.danger
                                ? 'border-rose-600 bg-rose-600 text-white'
                                : 'border-[#009846] bg-[#009846] text-white'
                            : tab.danger && tab.count > 0
                              ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
                              : 'border-slate-200/70 bg-slate-50 text-slate-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300'
                    "
                >
                    <span>{{ tab.label }}</span>
                    <span class="opacity-85">({{ tab.count }})</span>
                </button>
            </div>

            <!-- Filter Rentang Waktu -->
            <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto">
                <button
                    v-for="opt in windowOptions"
                    :key="opt.value"
                    type="button"
                    @click="selectWindow(opt.value)"
                    class="shrink-0 cursor-pointer rounded-xl px-2.5 py-1 text-[10.5px] font-bold whitespace-nowrap"
                    :class="
                        activeWindow === opt.value
                            ? 'bg-indigo-600 text-white'
                            : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
                    "
                >
                    {{ opt.label }}
                </button>
            </div>
        </section>

        <!-- Daftar Kartu Sesi -->
        <div
            v-if="sessionsList.length === 0"
            class="space-y-1.5 rounded-3xl border border-slate-200/80 bg-white px-4 py-10 text-center dark:border-zinc-800 dark:bg-zinc-900"
        >
            <Users class="mx-auto h-8 w-8 text-slate-400" />
            <div class="text-xs font-extrabold text-slate-800 dark:text-white">
                Tidak ada sesi aktif
            </div>
            <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                Belum ada pengguna yang aktif di rentang waktu ini.
            </p>
        </div>

        <div v-else class="space-y-2.5">
            <article
                v-for="item in sessionsList"
                :key="item.session_id"
                class="space-y-2.5 rounded-3xl border bg-white p-4 shadow-2xs dark:bg-zinc-900"
                :class="
                    item.highest_severity === 'critical'
                        ? 'border-rose-300 bg-rose-50/40 dark:border-rose-700/80 dark:bg-rose-950/20'
                        : item.is_suspicious
                          ? 'border-amber-300 dark:border-amber-700/70'
                          : 'border-slate-200/80 dark:border-zinc-800'
                "
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="h-2 w-2 shrink-0 rounded-full"
                                :class="
                                    item.is_suspicious
                                        ? 'animate-pulse bg-rose-500'
                                        : 'bg-[#009846]'
                                "
                            ></span>
                            <h3
                                class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                            >
                                {{ item.name }}
                            </h3>
                        </div>
                        <p
                            class="mt-0.5 truncate text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{
                                item.email ||
                                item.phone ||
                                `User #${item.user_id}`
                            }}
                        </p>
                    </div>
                    <span
                        class="shrink-0 rounded-lg bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-zinc-800 dark:text-zinc-200"
                    >
                        {{ item.role_label }}
                    </span>
                </div>

                <!-- Anak terkait -->
                <div
                    v-if="item.students_preview.length > 0"
                    class="flex flex-wrap gap-1"
                >
                    <span
                        v-for="(stu, idx) in item.students_preview"
                        :key="idx"
                        class="rounded-lg bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-[#007a38] dark:bg-emerald-950/50 dark:text-emerald-300"
                    >
                        {{ stu.name }} ({{ stu.unit }})
                    </span>
                </div>

                <!-- Badge Anomali -->
                <div
                    v-if="item.is_suspicious"
                    class="space-y-1 rounded-2xl border border-rose-200/70 bg-rose-50 p-2.5 dark:border-rose-800/60 dark:bg-rose-950/40"
                >
                    <div class="flex flex-wrap gap-1">
                        <span
                            v-for="anom in item.anomalies"
                            :key="anom.code"
                            class="inline-flex items-center gap-1 rounded-md bg-rose-600 px-2 py-0.5 text-[9.5px] font-bold text-white"
                        >
                            <AlertTriangle class="h-2.5 w-2.5" />
                            <span>{{ anom.label }}</span>
                        </span>
                    </div>
                    <p
                        v-for="anom in item.anomalies"
                        :key="`m-${anom.code}`"
                        class="text-[10.5px] text-rose-700 dark:text-rose-200"
                    >
                        {{ anom.reason }}
                    </p>
                </div>

                <!-- Info Perangkat & IP -->
                <div
                    class="grid grid-cols-2 gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-2.5 text-[11px] dark:border-zinc-800/80 dark:bg-zinc-950"
                >
                    <div class="min-w-0">
                        <div
                            class="text-[9.5px] font-extrabold tracking-wider text-slate-400 uppercase"
                        >
                            Perangkat
                        </div>
                        <div
                            class="mt-0.5 flex items-center gap-1 truncate font-bold text-slate-800 dark:text-zinc-100"
                        >
                            <Bot
                                v-if="item.device_type === 'bot'"
                                class="h-3.5 w-3.5 shrink-0 text-rose-500"
                            />
                            <Smartphone
                                v-else-if="item.device_type === 'mobile'"
                                class="h-3.5 w-3.5 shrink-0"
                            />
                            <Tablet
                                v-else-if="item.device_type === 'tablet'"
                                class="h-3.5 w-3.5 shrink-0"
                            />
                            <Laptop v-else class="h-3.5 w-3.5 shrink-0" />
                            <span class="truncate">{{ item.os_label }}</span>
                        </div>
                        <div
                            class="truncate text-[10px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ item.browser_label }}
                        </div>
                    </div>

                    <div class="min-w-0 text-right">
                        <div
                            class="text-[9.5px] font-extrabold tracking-wider text-slate-400 uppercase"
                        >
                            IP &amp; Aktif
                        </div>
                        <div
                            class="mt-0.5 truncate font-mono font-bold text-slate-800 dark:text-zinc-100"
                        >
                            {{ item.ip_address }}
                        </div>
                        <div
                            class="text-[10px] font-bold text-[#009846] dark:text-emerald-400"
                        >
                            {{ item.last_activity_human }}
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <span class="text-[10px] text-slate-400">{{
                        item.last_activity_clock
                    }}</span>
                    <span
                        v-if="item.is_current_session"
                        class="text-[11px] font-bold text-[#009846] dark:text-emerald-400"
                    >
                        Sesi Anda Saat Ini
                    </span>
                    <button
                        v-else
                        type="button"
                        @click="confirmTarget = item"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-xl bg-rose-600 px-3 py-1.5 text-[11px] font-extrabold text-white transition-transform active:scale-95"
                    >
                        <LogOut class="h-3 w-3" />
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
        <div
            class="w-full max-w-xl space-y-4 rounded-t-3xl border-t border-slate-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div
                class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
            ></div>
            <div>
                <h3
                    class="text-sm font-extrabold text-slate-900 dark:text-white"
                >
                    Keluarkan Sesi Pengguna?
                </h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">
                    <strong class="text-slate-800 dark:text-white">{{
                        confirmTarget.name
                    }}</strong>
                    akan otomatis ter-logout dari perangkat ({{
                        confirmTarget.ip_address
                    }}).
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <button
                    type="button"
                    @click="confirmTarget = null"
                    :disabled="isKicking"
                    class="h-10 cursor-pointer rounded-2xl border border-slate-200 text-xs font-bold text-slate-700 dark:border-zinc-700 dark:text-zinc-200"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="kickSession"
                    :disabled="isKicking"
                    class="h-10 cursor-pointer rounded-2xl bg-rose-600 text-xs font-extrabold text-white disabled:opacity-60"
                >
                    {{ isKicking ? 'Memproses...' : 'Ya, Force Logout' }}
                </button>
            </div>
        </div>
    </div>
</template>
