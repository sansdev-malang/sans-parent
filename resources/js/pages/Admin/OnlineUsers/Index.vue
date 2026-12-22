<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    Activity,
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
import { Button } from '@/components/ui/button';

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
    user_agent: string;
    device_type: 'desktop' | 'mobile' | 'tablet' | 'bot' | 'unknown';
    device_label: string;
    os_label: string;
    browser_label: string;
    last_activity_ts: number;
    last_activity_human: string;
    last_activity_clock: string;
    is_current_session: boolean;
    anomalies: SessionAnomaly[];
    is_suspicious: boolean;
    highest_severity: 'critical' | 'warning' | null;
}

interface Props {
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
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/dashboard' },
            { title: 'Pengguna Online', href: '/admin/online-users' },
        ],
    },
});

const sessionsList = ref<OnlineSessionItem[]>(props.sessions);
const counts = ref(props.counts);
const refreshedAt = ref(props.refreshedAt);

const activeWindow = ref<number>(props.filters.window || 15);
const activeRole = ref<string>(props.filters.role || 'all');
const search = ref<string>(props.filters.search || '');
const autoRefresh = ref<boolean>(true);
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
    { value: 5, label: '5 Menit (Live)' },
    { value: 15, label: '15 Menit' },
    { value: 30, label: '30 Menit' },
    { value: 60, label: '1 Jam' },
    { value: 1440, label: '24 Jam' },
];

const roleTabs = computed(() => [
    { key: 'all', label: 'Semua', count: counts.value.all },
    { key: 'parent', label: 'Wali Murid', count: counts.value.parent },
    { key: 'admin', label: 'Admin Unit', count: counts.value.admin },
    {
        key: 'super_admin',
        label: 'Super Admin',
        count: counts.value.super_admin,
    },
    {
        key: 'anomalies',
        label: 'Mencurigakan',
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
        if (!response.ok) {
            throw new Error('Gagal memuat data sesi online');
        }
        const data = await response.json();
        sessionsList.value = data.sessions || [];
        counts.value = data.counts || counts.value;
        refreshedAt.value = data.refreshedAt || refreshedAt.value;
    } catch {
        if (!silent) {
            toast.error('Gagal memperbarui daftar pengguna online.');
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

const clearSearch = () => {
    search.value = '';
    void fetchSessions();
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
const startPolling = () => {
    if (pollInterval) clearInterval(pollInterval);
    pollInterval = setInterval(() => {
        if (autoRefresh.value && !document.hidden) {
            void fetchSessions(true);
        }
    }, 15000);
};

onMounted(() => {
    startPolling();
});

onUnmounted(() => {
    if (pollInterval) clearInterval(pollInterval);
    if (searchTimer) clearTimeout(searchTimer);
});

const roleBadgeClass = (role: string) => {
    if (role === 'super_admin')
        return 'bg-purple-500/15 text-purple-700 dark:text-purple-300 border-purple-500/25';
    if (role === 'admin')
        return 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/25';
    if (role === 'parent')
        return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25';
    return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/25';
};
</script>

<template>
    <Head title="Pengguna Online" />

    <div class="space-y-4 p-4 sm:p-6">
        <!-- Header Bersih -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-xl font-extrabold tracking-tight text-foreground sm:text-2xl"
                >
                    Pengguna Sedang Online
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground sm:text-sm">
                    Pantau sesi aktif portal sans-parent, perangkat, IP address,
                    anomali login, dan kontrol Force Logout.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <label
                    class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-xl border border-border/80 bg-card px-3 text-xs font-semibold text-foreground select-none"
                >
                    <input
                        v-model="autoRefresh"
                        type="checkbox"
                        class="rounded border-border text-emerald-600 focus:ring-emerald-500"
                    />
                    <span>Auto-refresh (15 dtk)</span>
                </label>

                <Button
                    variant="default"
                    size="sm"
                    class="h-9 cursor-pointer gap-1.5 rounded-xl"
                    :disabled="isLoading"
                    @click="fetchSessions()"
                >
                    <RefreshCw
                        class="h-3.5 w-3.5"
                        :class="{ 'animate-spin': isLoading }"
                    />
                    <span>Segarkan</span>
                </Button>
            </div>
        </div>

        <!-- Banner Peringatan Anomali -->
        <div
            v-if="counts.anomalies > 0"
            class="flex flex-col gap-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 p-3.5 text-rose-800 sm:flex-row sm:items-center sm:justify-between dark:text-rose-200"
        >
            <div class="flex items-start gap-2.5 sm:items-center">
                <ShieldAlert
                    class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 sm:mt-0 dark:text-rose-400"
                />
                <div class="text-xs">
                    <span class="font-extrabold"
                        >Terdeteksi {{ counts.anomalies }} sesi mencurigakan /
                        anomali</span
                    >
                    <span
                        class="block text-rose-700/90 sm:ml-1 sm:inline dark:text-rose-200/80"
                    >
                        (akun tanpa data anak, user-agent bot, multi-IP
                        bersamaan, atau akun tidak dikenal).
                    </span>
                </div>
            </div>
            <button
                type="button"
                @click="selectRole('anomalies')"
                class="shrink-0 cursor-pointer rounded-xl bg-rose-600 px-3 py-1.5 text-xs font-bold text-white transition-colors hover:bg-rose-700"
            >
                Lihat Sesi Anomali ({{ counts.anomalies }})
            </button>
        </div>

        <!-- Toolbar Rapi: Tab Role + Rentang Aktif + Pencarian -->
        <div
            class="space-y-3 rounded-2xl border border-border/80 bg-card p-3.5 shadow-2xs"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <!-- Filter Role Pills -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="tab in roleTabs"
                        :key="tab.key"
                        type="button"
                        @click="selectRole(tab.key)"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-bold transition-all"
                        :class="
                            activeRole === tab.key
                                ? tab.danger
                                    ? 'border-rose-600 bg-rose-600 text-white shadow-xs'
                                    : 'border-emerald-600 bg-emerald-600 text-white shadow-xs'
                                : tab.danger && tab.count > 0
                                  ? 'border-rose-500/30 bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-300'
                                  : 'border-border/70 bg-muted/40 text-muted-foreground hover:bg-muted hover:text-foreground'
                        "
                    >
                        <AlertTriangle v-if="tab.danger" class="h-3.5 w-3.5" />
                        <span>{{ tab.label }}</span>
                        <span
                            class="rounded-md px-1.5 py-0.5 text-[10px] leading-none font-extrabold"
                            :class="
                                activeRole === tab.key
                                    ? 'bg-white/20 text-white'
                                    : 'bg-background/80 text-foreground'
                            "
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>

                <span class="text-[11px] font-medium text-muted-foreground">
                    Diperbarui:
                    <strong class="text-foreground">{{ refreshedAt }}</strong>
                </span>
            </div>

            <!-- Baris 2: Rentang Aktif (1 Baris) + Input Pencarian -->
            <div
                class="flex flex-col justify-between gap-2.5 border-t border-border/60 pt-2 lg:flex-row lg:items-center"
            >
                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        class="mr-1 text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                        >Rentang:</span
                    >
                    <button
                        v-for="opt in windowOptions"
                        :key="opt.value"
                        type="button"
                        @click="selectWindow(opt.value)"
                        class="cursor-pointer rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition-colors"
                        :class="
                            activeWindow === opt.value
                                ? 'bg-indigo-600 text-white shadow-xs'
                                : 'bg-muted/50 text-muted-foreground hover:bg-muted hover:text-foreground'
                        "
                    >
                        {{ opt.label }}
                    </button>
                </div>

                <div class="relative w-full lg:w-80">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama, email, nama anak, IP, perangkat..."
                        @input="onSearchInput"
                        class="h-9 w-full rounded-xl border border-border/80 bg-background pr-8 pl-9 text-xs font-medium text-foreground placeholder:text-muted-foreground focus:ring-2 focus:ring-emerald-500/40 focus:outline-none"
                    />
                    <button
                        v-if="search"
                        type="button"
                        @click="clearSearch"
                        class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-muted-foreground hover:text-foreground"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Sesi Online -->
        <div
            class="overflow-hidden rounded-2xl border border-border/80 bg-card shadow-2xs"
        >
            <div
                v-if="sessionsList.length === 0"
                class="space-y-2 px-6 py-14 text-center"
            >
                <div
                    class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
                >
                    <Users class="h-6 w-6" />
                </div>
                <p class="text-sm font-bold text-foreground">
                    Tidak ada pengguna aktif pada filter ini
                </p>
                <p class="text-xs text-muted-foreground">
                    Coba perbesar rentang waktu aktif atau ubah kata kunci
                    pencarian.
                </p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr
                            class="border-b border-border/70 bg-muted/35 text-[11px] font-extrabold tracking-wider text-muted-foreground uppercase"
                        >
                            <th class="px-4 py-3">
                                Pengguna &amp; Keterkaitan Anak
                            </th>
                            <th class="px-4 py-3">Role / Status</th>
                            <th class="px-4 py-3">Perangkat &amp; Browser</th>
                            <th class="px-4 py-3">IP &amp; Terakhir Aktif</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60 text-xs">
                        <tr
                            v-for="item in sessionsList"
                            :key="item.session_id"
                            class="transition-colors hover:bg-muted/25"
                            :class="
                                item.highest_severity === 'critical'
                                    ? 'bg-rose-500/[0.06] dark:bg-rose-950/20'
                                    : item.is_suspicious
                                      ? 'bg-amber-500/[0.05] dark:bg-amber-950/15'
                                      : ''
                            "
                        >
                            <td class="px-4 py-3.5 align-top">
                                <div class="flex items-start gap-2.5">
                                    <span
                                        class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                                        :class="
                                            item.is_suspicious
                                                ? 'animate-pulse bg-rose-500'
                                                : 'bg-emerald-500'
                                        "
                                    ></span>
                                    <div class="min-w-0 space-y-1">
                                        <div
                                            class="flex flex-wrap items-center gap-2 text-[13px] font-extrabold text-foreground"
                                        >
                                            <span>{{ item.name }}</span>
                                            <span
                                                v-if="item.is_current_session"
                                                class="rounded-md bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                                            >
                                                Sesi Anda
                                            </span>
                                        </div>
                                        <div
                                            class="text-[11px] text-muted-foreground"
                                        >
                                            {{
                                                item.email ||
                                                item.phone ||
                                                `ID #${item.user_id}`
                                            }}
                                        </div>

                                        <!-- Preview Anak terhubung (untuk Wali Murid) -->
                                        <div
                                            v-if="
                                                item.students_preview.length > 0
                                            "
                                            class="flex flex-wrap gap-1 pt-0.5"
                                        >
                                            <span
                                                v-for="(
                                                    stu, idx
                                                ) in item.students_preview"
                                                :key="idx"
                                                class="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground"
                                            >
                                                {{ stu.name }} ({{ stu.unit
                                                }}{{
                                                    stu.classroom
                                                        ? ` • ${stu.classroom}`
                                                        : ''
                                                }})
                                            </span>
                                            <span
                                                v-if="
                                                    item.students_count >
                                                    item.students_preview.length
                                                "
                                                class="text-[10px] font-semibold text-muted-foreground"
                                            >
                                                +{{
                                                    item.students_count -
                                                    item.students_preview.length
                                                }}
                                                lainnya
                                            </span>
                                        </div>

                                        <!-- Anomali Badges & Detail -->
                                        <div
                                            v-if="item.is_suspicious"
                                            class="space-y-1 pt-1"
                                        >
                                            <div class="flex flex-wrap gap-1">
                                                <span
                                                    v-for="anom in item.anomalies"
                                                    :key="anom.code"
                                                    class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-bold"
                                                    :class="
                                                        anom.severity ===
                                                        'critical'
                                                            ? 'bg-rose-600 text-white'
                                                            : 'border border-amber-500/30 bg-amber-500/20 text-amber-800 dark:text-amber-300'
                                                    "
                                                >
                                                    <AlertTriangle
                                                        class="h-3 w-3"
                                                    />
                                                    <span>{{
                                                        anom.label
                                                    }}</span>
                                                </span>
                                            </div>
                                            <p
                                                v-for="anom in item.anomalies"
                                                :key="`reason-${anom.code}`"
                                                class="text-[11px] text-rose-700 dark:text-rose-300"
                                            >
                                                {{ anom.reason }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-bold"
                                    :class="roleBadgeClass(item.role)"
                                >
                                    {{ item.role_label }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <div class="flex items-start gap-2">
                                    <span
                                        class="mt-0.5 shrink-0 rounded-lg bg-muted/60 p-1.5 text-muted-foreground"
                                    >
                                        <Bot
                                            v-if="item.device_type === 'bot'"
                                            class="h-4 w-4 text-rose-500"
                                        />
                                        <Smartphone
                                            v-else-if="
                                                item.device_type === 'mobile'
                                            "
                                            class="h-4 w-4"
                                        />
                                        <Tablet
                                            v-else-if="
                                                item.device_type === 'tablet'
                                            "
                                            class="h-4 w-4"
                                        />
                                        <Laptop v-else class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-foreground">
                                            {{ item.device_label }} •
                                            {{ item.os_label }}
                                        </div>
                                        <div
                                            class="text-[11px] text-muted-foreground"
                                        >
                                            {{ item.browser_label }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <div
                                    class="font-mono font-bold text-foreground"
                                >
                                    {{ item.ip_address }}
                                </div>
                                <div
                                    class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400"
                                >
                                    {{ item.last_activity_human }}
                                    <span
                                        class="font-normal text-muted-foreground"
                                        >({{ item.last_activity_clock }})</span
                                    >
                                </div>
                            </td>

                            <td
                                class="px-4 py-3.5 text-right align-top whitespace-nowrap"
                            >
                                <span
                                    v-if="item.is_current_session"
                                    class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400"
                                >
                                    Sesi Aktif Ini
                                </span>
                                <Button
                                    v-else
                                    variant="destructive"
                                    size="sm"
                                    class="h-8 cursor-pointer gap-1.5 rounded-xl text-xs font-bold"
                                    @click="confirmTarget = item"
                                >
                                    <LogOut class="h-3.5 w-3.5" />
                                    <span>Force Logout</span>
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Force Logout -->
    <div
        v-if="confirmTarget"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        @click.self="confirmTarget = null"
    >
        <div
            class="w-full max-w-md space-y-4 rounded-2xl border border-border bg-card p-5 shadow-2xl"
        >
            <div class="flex items-start gap-3">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-400"
                >
                    <Activity class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-foreground">
                        Keluarkan Sesi Pengguna?
                    </h3>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Pengguna
                        <strong class="text-foreground">{{
                            confirmTarget.name
                        }}</strong>
                        (IP
                        <span class="font-mono">{{
                            confirmTarget.ip_address
                        }}</span
                        >) akan langsung keluar dari portal dan harus login
                        ulang.
                    </p>
                </div>
            </div>

            <div
                class="flex items-center justify-end gap-2 border-t border-border/60 pt-2"
            >
                <Button
                    variant="outline"
                    size="sm"
                    class="cursor-pointer rounded-xl"
                    :disabled="isKicking"
                    @click="confirmTarget = null"
                >
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    size="sm"
                    class="cursor-pointer gap-1.5 rounded-xl"
                    :disabled="isKicking"
                    @click="kickSession"
                >
                    <LogOut class="h-3.5 w-3.5" />
                    <span>{{
                        isKicking ? 'Memproses...' : 'Ya, Keluarkan Sesi'
                    }}</span>
                </Button>
            </div>
        </div>
    </div>
</template>
