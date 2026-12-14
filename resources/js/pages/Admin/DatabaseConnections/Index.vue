<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Activity,
    AlertCircle,
    CheckCircle2,
    Database,
    ExternalLink,
    HardDrive,
    Layers,
    Lock,
    Pencil,
    Plus,
    RefreshCw,
    Server,
    ShieldCheck,
    Trash2,
    Users,
    X,
    Zap,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface DatabaseConnectionItem {
    id: number;
    unit_key: string;
    name: string;
    app_url?: string | null;
    category: 'unit' | 'academic' | 'service';
    driver: string;
    host: string;
    port: number;
    database: string;
    username: string;
    has_password: boolean;
    is_active: boolean;
    status: 'connected' | 'disconnected' | 'error' | 'unknown';
    latency_ms?: number | null;
    table_count: number;
    records_count: number;
    last_connected_at: string;
    last_connected_at_formatted?: string;
    last_error?: string | null;
}

interface Props {
    connections: DatabaseConnectionItem[];
    summary: {
        total_databases: number;
        connected_count: number;
        total_students: number;
        all_online: boolean;
    };
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Koneksi Database Unit', href: '/admin/database-connections' },
        ],
    },
});

const isTestingAll = ref(false);
const testingId = ref<number | null>(null);
const isEditModalOpen = ref(false);
const isAddModalOpen = ref(false);
const editingConnection = ref<DatabaseConnectionItem | null>(null);

const form = useForm({
    name: '',
    app_url: '',
    host: '127.0.0.1',
    port: 3306,
    database: '',
    username: 'root',
    password: '',
    is_active: true,
});

const addForm = useForm({
    unit_key: '',
    name: '',
    app_url: '',
    category: 'unit' as 'unit' | 'academic' | 'service',
    driver: 'mysql',
    host: '127.0.0.1',
    port: 3306,
    database: '',
    username: 'root',
    password: '',
    is_active: true,
});

const testSingle = (conn: DatabaseConnectionItem) => {
    testingId.value = conn.id;
    router.post(
        `/admin/database-connections/${conn.id}/test`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                testingId.value = null;
            },
        },
    );
};

const testAll = () => {
    isTestingAll.value = true;
    router.post(
        '/admin/database-connections/test-all',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                isTestingAll.value = false;
            },
        },
    );
};

const openEditModal = (conn: DatabaseConnectionItem) => {
    editingConnection.value = conn;
    form.name = conn.name;
    form.app_url = conn.app_url || '';
    form.host = conn.host;
    form.port = conn.port;
    form.database = conn.database;
    form.username = conn.username;
    form.password = ''; // Kosongkan, hanya isi jika ingin ubah
    form.is_active = conn.is_active;
    isEditModalOpen.value = true;
};

const closeEditModal = () => {
    isEditModalOpen.value = false;
    editingConnection.value = null;
    form.reset();
};

const submitEdit = () => {
    if (!editingConnection.value) return;
    form.put(`/admin/database-connections/${editingConnection.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            closeEditModal();
        },
    });
};

const submitAdd = () => {
    addForm.post('/admin/database-connections', {
        preserveScroll: true,
        onSuccess: () => {
            isAddModalOpen.value = false;
            addForm.reset();
        },
    });
};

const getCategoryBadge = (category: string) => {
    switch (category) {
        case 'unit':
            return { label: 'Unit Sekolah', color: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/20' };
        case 'academic':
            return { label: 'Sistem Akademik', color: 'bg-purple-500/10 text-purple-700 dark:text-purple-300 border-purple-500/20' };
        case 'service':
            return { label: 'Layanan Siswa', color: 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/20' };
        default:
            return { label: 'Database', color: 'bg-slate-500/10 text-slate-700 dark:text-slate-300 border-slate-500/20' };
    }
};
</script>

<template>
    <Head title="Koneksi Database Unit" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-cyan-500/10 flex items-center justify-center text-cyan-600">
                        <Database class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Integrasi & Koneksi Multi-Database Yayasan
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Pantau status real-time, latensi ping, dan kelola kredensial koneksi ke database SIM Unit Sekolah (PAUD, SD, dan SMP Anak Saleh).
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <Button
                    type="button"
                    variant="outline"
                    @click="testAll"
                    :disabled="isTestingAll"
                    class="h-9 rounded-xl text-xs font-bold flex items-center gap-2 cursor-pointer shadow-2xs"
                >
                    <RefreshCw :class="['size-3.5 text-cyan-600', isTestingAll ? 'animate-spin' : '']" />
                    <span>{{ isTestingAll ? 'Memeriksa...' : 'Uji Semua Koneksi' }}</span>
                </Button>

                <Button
                    type="button"
                    @click="isAddModalOpen = true"
                    class="h-9 rounded-xl text-xs font-bold flex items-center gap-2 cursor-pointer shadow-2xs"
                >
                    <Plus class="size-3.5" />
                    <span>Tambah Database</span>
                </Button>
            </div>
        </div>

        <!-- 4 Kotak Ringkasan Status Kesehatan Database -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- 1. Status Kesehatan -->
            <div class="p-4 rounded-2xl border border-border/80 bg-card shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground">Status Jaringan</span>
                    <span class="relative flex size-2.5">
                        <span v-if="summary.all_online" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span :class="['relative inline-flex rounded-full size-2.5', summary.all_online ? 'bg-emerald-500' : 'bg-amber-500']"></span>
                    </span>
                </div>
                <div class="text-xl sm:text-2xl font-black text-foreground">
                    {{ summary.connected_count }} / {{ summary.total_databases }} Online
                </div>
                <div class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                    <CheckCircle2 class="size-3" />
                    <span>{{ summary.all_online ? 'Seluruh database terhubung normal' : 'Beberapa database perlu dicek' }}</span>
                </div>
            </div>

            <!-- 2. Siswa Riil Terintegrasi -->
            <div class="p-4 rounded-2xl border border-border/80 bg-card shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground">Siswa Riil Terdata</span>
                    <Users class="size-4 text-primary" />
                </div>
                <div class="text-xl sm:text-2xl font-black text-foreground">
                    {{ summary.total_students.toLocaleString('id-ID') }}
                </div>
                <div class="text-[11px] text-muted-foreground">
                    Dari database SIM SD, SMP & PAUD
                </div>
            </div>

            <!-- 3. Total Database Ekosistem -->
            <div class="p-4 rounded-2xl border border-border/80 bg-card shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground">Database Ekosistem</span>
                    <Server class="size-4 text-purple-600" />
                </div>
                <div class="text-xl sm:text-2xl font-black text-foreground">
                    {{ summary.total_databases }} Unit
                </div>
                <div class="text-[11px] text-muted-foreground">
                    SIM Unit, Rapor, CBT, SalehMart
                </div>
            </div>

            <!-- 4. Tipe Arsitektur -->
            <div class="p-4 rounded-2xl border border-border/80 bg-card shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-muted-foreground">Arsitektur Data</span>
                    <Layers class="size-4 text-amber-600" />
                </div>
                <div class="text-base sm:text-lg font-black text-foreground">
                    Multi-Tenant DB
                </div>
                <div class="text-[11px] text-muted-foreground">
                    Koneksi runtime dinamis via PDO
                </div>
            </div>
        </div>

        <!-- Daftar Kartu Database Terdaftar -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-foreground flex items-center gap-2">
                    <HardDrive class="size-4 text-primary" />
                    <span>Daftar Database Ekosistem Sekolah</span>
                </h2>
                <span class="text-xs text-muted-foreground">Klik 'Uji Koneksi' untuk memeriksa latensi seketika</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <div
                    v-for="conn in connections"
                    :key="conn.id"
                    class="rounded-2xl border border-border/80 bg-card p-4 sm:p-5 shadow-2xs space-y-4 flex flex-col justify-between transition-all hover:border-primary/40 hover:shadow-xs"
                >
                    <!-- Header Kartu -->
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-foreground truncate flex items-center gap-1.5">
                                    <span>{{ conn.name }}</span>
                                </h3>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded-md bg-muted text-muted-foreground font-semibold">
                                        key: {{ conn.unit_key }}
                                    </span>
                                    <span :class="['text-[10px] font-bold px-2 py-0.5 rounded-md border', getCategoryBadge(conn.category).color]">
                                        {{ getCategoryBadge(conn.category).label }}
                                    </span>
                                </div>
                            </div>

                            <!-- Badge Status Jaringan -->
                            <div class="shrink-0">
                                <span
                                    v-if="conn.status === 'connected'"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-bold text-[11px] border border-emerald-500/20"
                                >
                                    <span class="size-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>Online ({{ conn.latency_ms ?? 0 }} ms)</span>
                                </span>
                                <span
                                    v-else-if="conn.status === 'error'"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-500/10 text-rose-700 dark:text-rose-400 font-bold text-[11px] border border-rose-500/20"
                                >
                                    <span class="size-1.5 rounded-full bg-rose-500"></span>
                                    <span>Error / Putus</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-500/10 text-slate-700 dark:text-slate-400 font-bold text-[11px] border border-slate-500/20"
                                >
                                    <span>Belum Dicek</span>
                                </span>
                            </div>
                        </div>

                        <!-- Info Parameter Koneksi -->
                        <div class="p-3 rounded-xl bg-muted/30 border border-border/60 text-xs space-y-1.5 font-mono">
                            <div class="flex items-center justify-between">
                                <span class="text-muted-foreground font-sans text-[11px]">Database:</span>
                                <span class="font-bold text-foreground">{{ conn.database }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-muted-foreground font-sans text-[11px]">Host / Port:</span>
                                <span class="text-foreground">{{ conn.host }}:{{ conn.port }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-muted-foreground font-sans text-[11px]">User / Sandi:</span>
                                <span class="text-foreground">{{ conn.username }} / {{ conn.has_password ? '••••••••' : '(Tanpa Sandi)' }}</span>
                            </div>
                            <div v-if="conn.app_url" class="flex items-center justify-between gap-2 pt-1 border-t border-border/50">
                                <span class="text-muted-foreground font-sans text-[11px] shrink-0">URL Aplikasi:</span>
                                <a
                                    :href="conn.app_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-primary hover:underline font-medium truncate max-w-[200px]"
                                    :title="conn.app_url"
                                >
                                    <span class="truncate">{{ conn.app_url }}</span>
                                    <ExternalLink class="size-3 shrink-0" />
                                </a>
                            </div>
                        </div>

                        <!-- Statistik Tabel & Data -->
                        <div class="grid grid-cols-2 gap-2 pt-1 text-xs">
                            <div class="p-2 rounded-xl bg-background border border-border/70 text-center">
                                <div class="text-[10px] text-muted-foreground font-medium">Tabel MySQL</div>
                                <div class="text-sm font-bold text-foreground mt-0.5">{{ conn.table_count }} Tabel</div>
                            </div>
                            <div class="p-2 rounded-xl bg-background border border-border/70 text-center">
                                <div class="text-[10px] text-muted-foreground font-medium">Data Siswa/Entri</div>
                                <div class="text-sm font-bold text-foreground mt-0.5">{{ conn.records_count.toLocaleString('id-ID') }} Data</div>
                            </div>
                        </div>

                        <!-- Pesan Kesalahan Jika Error -->
                        <div v-if="conn.last_error" class="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-[11px] text-rose-700 dark:text-rose-300 leading-relaxed flex items-start gap-2">
                            <AlertCircle class="size-3.5 shrink-0 mt-0.5" />
                            <div class="line-clamp-2">{{ conn.last_error }}</div>
                        </div>
                    </div>

                    <!-- Footer Kartu: Waktu Cek & Aksi -->
                    <div class="pt-3 border-t border-border/60 flex items-center justify-between gap-2">
                        <div class="text-[10px] text-muted-foreground truncate" :title="conn.last_connected_at_formatted">
                            Dicek: {{ conn.last_connected_at }}
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="openEditModal(conn)"
                                class="h-8 px-2.5 rounded-xl text-[11px] font-bold cursor-pointer"
                                title="Ubah Kredensial Database"
                            >
                                <Pencil class="size-3" />
                                <span class="hidden sm:inline">Ubah</span>
                            </Button>

                            <Button
                                type="button"
                                size="sm"
                                @click="testSingle(conn)"
                                :disabled="testingId === conn.id"
                                class="h-8 px-2.5 rounded-xl text-[11px] font-bold flex items-center gap-1.5 cursor-pointer"
                            >
                                <RefreshCw :class="['size-3', testingId === conn.id ? 'animate-spin' : '']" />
                                <span>{{ testingId === conn.id ? 'Menguji...' : 'Uji Ping' }}</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL 1: UBAH KREDENSIAL KONEKSI DATABASE -->
        <Teleport to="body">
            <div
                v-if="isEditModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-0 sm:p-4 animate-in fade-in duration-200 overscroll-contain"
                @click.self="closeEditModal"
            >
            <div class="bg-card border-t sm:border border-border rounded-t-3xl sm:rounded-3xl shadow-2xl p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 w-full max-w-lg space-y-4 max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between pb-3 border-b border-border/60">
                    <div>
                        <h3 class="text-base font-bold text-foreground">
                            Ubah Parameter Koneksi: {{ editingConnection?.name }}
                        </h3>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Konfigurasi Host, Port, Nama Database, dan Kredensial Akses.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="p-1.5 rounded-xl hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                        @click="closeEditModal"
                    >
                        <X class="size-5" />
                    </button>
                </div>

                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Label Sistem</label>
                        <input
                            type="text"
                            v-model="form.name"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">URL Aplikasi (Opsional)</label>
                        <input
                            type="url"
                            v-model="form.app_url"
                            :placeholder="editingConnection?.unit_key === 'rapor' || editingConnection?.unit_key === 'erapor' ? 'https://erapor.sans.sch.id' : 'https://subdomain.sans.sch.id'"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <p class="text-[11px] text-muted-foreground">
                            Dipakai untuk integrasi API / unduh PDF rapor langsung (contoh: <span class="font-mono">https://erapor.sans.sch.id</span>).
                        </p>
                        <p v-if="form.errors.app_url" class="text-[11px] text-rose-500 font-medium">{{ form.errors.app_url }}</p>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2 space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Host Server MySQL</label>
                            <input
                                type="text"
                                v-model="form.host"
                                placeholder="127.0.0.1"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Port</label>
                            <input
                                type="number"
                                v-model="form.port"
                                placeholder="3306"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Database MySQL</label>
                        <input
                            type="text"
                            v-model="form.database"
                            placeholder="Contoh: sans-sd"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Username Database</label>
                            <input
                                type="text"
                                v-model="form.username"
                                placeholder="root"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Password Baru</label>
                            <input
                                type="password"
                                v-model="form.password"
                                placeholder="Kosongkan jika tidak diubah"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input
                            type="checkbox"
                            id="edit_is_active"
                            v-model="form.is_active"
                            class="size-4 rounded text-primary focus:ring-primary"
                        />
                        <label for="edit_is_active" class="text-xs font-medium text-foreground cursor-pointer">
                            Aktifkan integrasi koneksi database ini
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-border/60">
                        <Button type="button" variant="outline" @click="closeEditModal" class="h-9 rounded-xl text-xs font-bold">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-9 rounded-xl text-xs font-bold">
                            {{ form.processing ? 'Menyimpan & Menguji...' : 'Simpan & Uji Koneksi' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>

        <!-- MODAL 2: TAMBAH KONEKSI DATABASE BARU -->
        <Teleport to="body">
            <div
                v-if="isAddModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-0 sm:p-4 animate-in fade-in duration-200 overscroll-contain"
                @click.self="isAddModalOpen = false"
            >
            <div class="bg-card border-t sm:border border-border rounded-t-3xl sm:rounded-3xl shadow-2xl p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 w-full max-w-lg space-y-4 max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between pb-3 border-b border-border/60">
                    <div>
                        <h3 class="text-base font-bold text-foreground">
                            Tambah Koneksi Database Ekosistem
                        </h3>
                        <p class="text-xs text-muted-foreground mt-0.5">
                            Hubungkan sistem eksternal baru seperti unit SMA, Keuangan, atau SIM lainnya.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="p-1.5 rounded-xl hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                        @click="isAddModalOpen = false"
                    >
                        <X class="size-5" />
                    </button>
                </div>

                <form @submit.prevent="submitAdd" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Kunci Unit (Unique Key)</label>
                            <input
                                type="text"
                                v-model="addForm.unit_key"
                                placeholder="Contoh: sma"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Kategori Sistem</label>
                            <select
                                v-model="addForm.category"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            >
                                <option value="unit">Unit Sekolah (SIM)</option>
                                <option value="academic">Sistem Akademik (Rapor/CBT)</option>
                                <option value="service">Layanan (Kantin/Keuangan)</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Label Sistem</label>
                        <input
                            type="text"
                            v-model="addForm.name"
                            placeholder="Contoh: SIM SMA Anak Saleh"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">URL Aplikasi (Opsional)</label>
                        <input
                            type="url"
                            v-model="addForm.app_url"
                            placeholder="Contoh: https://erapor.sans.sch.id"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <p v-if="addForm.errors.app_url" class="text-[11px] text-rose-500 font-medium">{{ addForm.errors.app_url }}</p>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2 space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Host Server MySQL</label>
                            <input
                                type="text"
                                v-model="addForm.host"
                                placeholder="127.0.0.1"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Port</label>
                            <input
                                type="number"
                                v-model="addForm.port"
                                placeholder="3306"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Database MySQL</label>
                        <input
                            type="text"
                            v-model="addForm.database"
                            placeholder="Contoh: sans-sma"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Username Database</label>
                            <input
                                type="text"
                                v-model="addForm.username"
                                placeholder="root"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground">Password Database</label>
                            <input
                                type="password"
                                v-model="addForm.password"
                                placeholder="Password MySQL"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium font-mono focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-border/60">
                        <Button type="button" variant="outline" @click="isAddModalOpen = false" class="h-9 rounded-xl text-xs font-bold">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="addForm.processing" class="h-9 rounded-xl text-xs font-bold">
                            {{ addForm.processing ? 'Menyimpan & Menguji...' : 'Tambah & Hubungkan' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
