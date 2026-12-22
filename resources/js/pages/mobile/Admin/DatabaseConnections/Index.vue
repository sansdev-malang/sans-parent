<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Database,
    Edit2,
    Plus,
    RefreshCw,
    X,
    XCircle,
} from '@lucide/vue';

interface DatabaseConnectionItem {
    id: number;
    unit_key: string;
    name: string;
    app_url?: string | null;
    category: 'unit' | 'academic' | 'service' | string;
    driver: string;
    host: string;
    port: number;
    database: string;
    username: string;
    is_active: boolean;
    status: 'connected' | 'disconnected' | 'untested' | string;
    latency_ms?: number | null;
    records_count: number;
    last_connected_at: string;
    last_error?: string | null;
}

defineProps<{
    connections: DatabaseConnectionItem[];
    summary: {
        total_databases: number;
        connected_count: number;
        total_students: number;
        all_online: boolean;
    };
}>();

const testingId = ref<number | null>(null);
const isTestingAll = ref(false);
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
    form.password = '';
    form.is_active = conn.is_active;
    isEditModalOpen.value = true;
};

const submitEdit = () => {
    if (!editingConnection.value) return;
    form.put(`/admin/database-connections/${editingConnection.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            isEditModalOpen.value = false;
            editingConnection.value = null;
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
</script>

<template>
    <Head title="Koneksi Database Unit" />

    <div class="space-y-3.5 p-4">
        <section class="grid grid-cols-2 gap-2.5 text-center">
            <div
                class="rounded-2xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="text-[10px] font-bold text-slate-400 uppercase">
                    Terhubung
                </div>
                <div
                    class="font-mono text-lg font-black text-[#009846] dark:text-emerald-400"
                >
                    {{ summary.connected_count }} /
                    {{ summary.total_databases }}
                </div>
            </div>
            <div
                class="rounded-2xl border border-slate-200/80 bg-white p-3 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="text-[10px] font-bold text-slate-400 uppercase">
                    Total Rekaman
                </div>
                <div
                    class="font-mono text-lg font-black text-slate-900 dark:text-white"
                >
                    {{ summary.total_students }}
                </div>
            </div>
        </section>

        <section class="flex items-center gap-2">
            <button
                type="button"
                :disabled="isTestingAll"
                @click="testAll"
                class="flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] px-3 text-xs font-extrabold text-white shadow-sm disabled:opacity-60"
            >
                <RefreshCw
                    class="h-3.5 w-3.5"
                    :class="{ 'animate-spin': isTestingAll }"
                />
                <span>{{
                    isTestingAll ? 'Menguji...' : 'Tes Semua Koneksi'
                }}</span>
            </button>
            <button
                type="button"
                @click="isAddModalOpen = true"
                class="flex h-10 shrink-0 cursor-pointer items-center gap-1 rounded-2xl border border-slate-200 bg-white px-3.5 text-xs font-bold dark:border-zinc-800 dark:bg-zinc-900"
            >
                <Plus class="h-4 w-4 text-[#009846]" />
                <span>Tambah</span>
            </button>
        </section>

        <section class="space-y-2.5">
            <div
                v-for="conn in connections"
                :key="conn.id"
                class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[9.5px] font-extrabold text-slate-700 uppercase dark:bg-zinc-800 dark:text-zinc-200"
                            >
                                {{ conn.unit_key }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9.5px] font-extrabold"
                                :class="
                                    conn.status === 'connected'
                                        ? 'bg-emerald-50 text-[#007a38] dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400'
                                "
                            >
                                <CheckCircle2
                                    v-if="conn.status === 'connected'"
                                    class="h-3 w-3"
                                />
                                <XCircle v-else class="h-3 w-3" />
                                <span>{{
                                    conn.status === 'connected'
                                        ? 'Terhubung'
                                        : 'Terputus'
                                }}</span>
                            </span>
                        </div>
                        <h3
                            class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ conn.name }}
                        </h3>
                        <p
                            class="truncate font-mono text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ conn.host }}:{{ conn.port }} /
                            {{ conn.database }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <button
                            type="button"
                            :disabled="testingId === conn.id"
                            @click="testSingle(conn)"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-emerald-50 text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400"
                            title="Tes koneksi"
                        >
                            <RefreshCw
                                class="h-3.5 w-3.5"
                                :class="{
                                    'animate-spin': testingId === conn.id,
                                }"
                            />
                        </button>
                        <button
                            type="button"
                            @click="openEditModal(conn)"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-slate-100 text-slate-700 dark:bg-zinc-800 dark:text-zinc-200"
                        >
                            <Edit2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div
                    v-if="conn.last_error"
                    class="line-clamp-2 rounded-xl bg-rose-50 p-2.5 text-[10.5px] text-rose-700 dark:bg-rose-950/40 dark:text-rose-300"
                >
                    {{ conn.last_error }}
                </div>

                <div
                    class="flex items-center justify-between border-t border-slate-100 pt-1 text-[10.5px] text-slate-500 dark:border-zinc-800 dark:text-zinc-400"
                >
                    <span
                        >Data:
                        <strong
                            class="font-mono text-slate-900 dark:text-white"
                            >{{ conn.records_count }}</strong
                        ></span
                    >
                    <span v-if="conn.latency_ms != null" class="font-mono"
                        >{{ conn.latency_ms }} ms</span
                    >
                    <span>{{ conn.last_connected_at }}</span>
                </div>
            </div>
        </section>
    </div>

    <!-- Bottom Sheet Edit -->
    <Teleport to="body">
        <div
            v-if="isEditModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isEditModalOpen = false"
        >
            <div
                class="max-h-[90dvh] w-full max-w-xl animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-zinc-800"
                >
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <Database class="h-4 w-4 text-[#009846]" /><span
                            >Edit Koneksi DB</span
                        >
                    </h2>
                    <button
                        type="button"
                        @click="isEditModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitEdit" class="space-y-3">
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        placeholder="Nama Koneksi"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <input
                        v-model="form.app_url"
                        type="url"
                        placeholder="URL Aplikasi (https://...)"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <div class="grid grid-cols-3 gap-2">
                        <input
                            v-model="form.host"
                            type="text"
                            required
                            placeholder="Host"
                            class="col-span-2 h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.port"
                            type="number"
                            required
                            placeholder="Port"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input
                            v-model="form.database"
                            type="text"
                            required
                            placeholder="Database"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="form.username"
                            type="text"
                            required
                            placeholder="Username"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <input
                        v-model="form.password"
                        type="password"
                        placeholder="Password baru (kosongkan jika tetap)"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isEditModalOpen = false"
                            class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="h-10 flex-1 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="isAddModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isAddModalOpen = false"
        >
            <div
                class="max-h-[90dvh] w-full max-w-xl animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-zinc-800"
                >
                    <h2 class="text-sm font-extrabold">Tambah Koneksi DB</h2>
                    <button
                        type="button"
                        @click="isAddModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitAdd" class="space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <input
                            v-model="addForm.unit_key"
                            type="text"
                            required
                            placeholder="Key (cth: smp)"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <select
                            v-model="addForm.category"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option value="unit">Unit Sekolah</option>
                            <option value="academic">Akademik</option>
                            <option value="service">Layanan</option>
                        </select>
                    </div>
                    <input
                        v-model="addForm.name"
                        type="text"
                        required
                        placeholder="Nama Koneksi"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <div class="grid grid-cols-3 gap-2">
                        <input
                            v-model="addForm.host"
                            type="text"
                            required
                            placeholder="Host"
                            class="col-span-2 h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="addForm.port"
                            type="number"
                            required
                            placeholder="Port"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input
                            v-model="addForm.database"
                            type="text"
                            required
                            placeholder="Database"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                        <input
                            v-model="addForm.username"
                            type="text"
                            required
                            placeholder="Username"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <input
                        v-model="addForm.password"
                        type="password"
                        placeholder="Password DB"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isAddModalOpen = false"
                            class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="addForm.processing"
                            class="h-10 flex-1 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                        >
                            Tambah
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
