<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Calendar, Megaphone, Pin, Plus, Trash2, User, X } from '@lucide/vue';

interface AnnouncementItem {
    id: number;
    unit: string;
    title: string;
    content: string;
    category: string;
    is_pinned: boolean;
    created_at: string;
    creator?: { id: number; name: string } | null;
}

const props = defineProps<{
    isSuperAdmin: boolean;
    userUnit?: string | null;
    announcements: {
        data: AnnouncementItem[];
        total: number;
    };
    filters: { unit: string };
}>();

const isModalOpen = ref(false);
const form = useForm({
    title: '',
    content: '',
    category: 'Akademik',
    unit: props.isSuperAdmin ? 'all' : props.userUnit || 'sd',
    is_pinned: false,
});

const openCreateModal = () => {
    form.reset();
    form.unit = props.isSuperAdmin ? 'all' : props.userUnit || 'sd';
    isModalOpen.value = true;
};

const submitAnnouncement = () => {
    form.post('/admin/announcements', {
        onSuccess: () => {
            isModalOpen.value = false;
            form.reset();
        },
    });
};

const deleteAnnouncement = (id: number) => {
    if (confirm('Hapus pengumuman broadcast ini?')) {
        router.delete(`/admin/announcements/${id}`, { preserveScroll: true });
    }
};

const filterByUnit = (unit: string) => {
    router.get(
        '/admin/announcements',
        { unit },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Broadcast Pengumuman" />

    <div class="space-y-3.5 p-4">
        <!-- Action + Filter Strip -->
        <section class="flex items-center justify-between gap-2">
            <div
                v-if="isSuperAdmin"
                class="no-scrollbar flex items-center gap-1.5 overflow-x-auto"
            >
                <button
                    v-for="u in [
                        { key: 'all', label: 'Semua' },
                        { key: 'paud', label: 'PAUD' },
                        { key: 'sd', label: 'SD' },
                        { key: 'smp', label: 'SMP' },
                    ]"
                    :key="u.key"
                    type="button"
                    @click="filterByUnit(u.key)"
                    class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-[11px] font-bold transition"
                    :class="
                        filters.unit === u.key
                            ? 'bg-[#009846] text-white'
                            : 'border border-slate-200 bg-white text-slate-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300'
                    "
                >
                    {{ u.label }}
                </button>
            </div>
            <div
                v-else
                class="text-xs font-bold text-slate-500 dark:text-zinc-400"
            >
                Unit {{ (userUnit || '').toUpperCase() }}
            </div>

            <button
                type="button"
                @click="openCreateModal"
                class="flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-2xl bg-[#009846] px-3.5 text-xs font-extrabold text-white shadow-sm transition active:scale-95"
            >
                <Plus class="h-4 w-4" />
                <span>Buat Info</span>
            </button>
        </section>

        <!-- Feed Pengumuman -->
        <section class="space-y-2.5">
            <div
                v-for="item in announcements.data"
                :key="item.id"
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded-full bg-[#009846]/12 px-2 py-0.5 text-[9.5px] font-extrabold text-[#007a38] uppercase dark:text-emerald-300"
                            >
                                {{
                                    item.unit === 'all'
                                        ? 'Semua Unit'
                                        : item.unit.toUpperCase()
                                }}
                            </span>
                            <span
                                class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-zinc-800 dark:text-zinc-300"
                            >
                                {{ item.category }}
                            </span>
                            <span
                                v-if="item.is_pinned"
                                class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-600 dark:text-amber-400"
                            >
                                <Pin class="h-3 w-3" />
                                Pin
                            </span>
                        </div>
                        <h2
                            class="text-sm leading-snug font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ item.title }}
                        </h2>
                    </div>

                    <button
                        type="button"
                        @click="deleteAnnouncement(item.id)"
                        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400"
                        aria-label="Hapus"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>

                <p
                    class="line-clamp-3 text-xs leading-relaxed whitespace-pre-line text-slate-600 dark:text-zinc-300"
                >
                    {{ item.content }}
                </p>

                <div
                    class="flex items-center gap-3 border-t border-slate-100 pt-1.5 text-[10.5px] text-slate-400 dark:border-zinc-800 dark:text-zinc-500"
                >
                    <span class="flex items-center gap-1">
                        <Calendar class="h-3 w-3" />
                        {{
                            new Date(item.created_at).toLocaleDateString(
                                'id-ID',
                                {
                                    day: 'numeric',
                                    month: 'short',
                                    year: 'numeric',
                                },
                            )
                        }}
                    </span>
                    <span
                        v-if="item.creator"
                        class="flex items-center gap-1 truncate"
                    >
                        <User class="h-3 w-3" />
                        {{ item.creator.name }}
                    </span>
                </div>
            </div>

            <div
                v-if="announcements.data.length === 0"
                class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-8 text-center dark:border-zinc-800 dark:bg-zinc-900"
            >
                <Megaphone
                    class="mx-auto h-8 w-8 text-slate-300 dark:text-zinc-600"
                />
                <p
                    class="text-xs font-semibold text-slate-500 dark:text-zinc-400"
                >
                    Belum ada pengumuman broadcast.
                </p>
            </div>
        </section>
    </div>

    <!-- Bottom Sheet Tambah Pengumuman -->
    <Teleport to="body">
        <div
            v-if="isModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isModalOpen = false"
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
                    <h2
                        class="flex items-center gap-2 text-sm font-extrabold text-slate-900 dark:text-white"
                    >
                        <Megaphone class="h-4 w-4 text-[#009846]" />
                        <span>Buat Broadcast Pengumuman</span>
                    </h2>
                    <button
                        type="button"
                        @click="isModalOpen = false"
                        class="cursor-pointer p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitAnnouncement" class="space-y-3.5">
                    <div class="space-y-1">
                        <label
                            class="text-xs font-bold text-slate-700 dark:text-zinc-200"
                            >Sasaran Unit</label
                        >
                        <select
                            v-if="isSuperAdmin"
                            v-model="form.unit"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option value="all">Semua Unit (Yayasan)</option>
                            <option value="paud">PAUD Anak Saleh</option>
                            <option value="sd">SD Anak Saleh</option>
                            <option value="smp">SMP Anak Saleh</option>
                        </select>
                        <div
                            v-else
                            class="flex h-10 items-center rounded-2xl bg-slate-100 px-3 text-xs font-bold dark:bg-zinc-800"
                        >
                            Unit {{ (userUnit || '').toUpperCase() }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label
                            class="text-xs font-bold text-slate-700 dark:text-zinc-200"
                            >Judul Pengumuman</label
                        >
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            placeholder="Contoh: Info Libur & Agenda Kegiatan"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs font-medium dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>

                    <div class="space-y-1">
                        <label
                            class="text-xs font-bold text-slate-700 dark:text-zinc-200"
                            >Kategori</label
                        >
                        <select
                            v-model="form.category"
                            class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option value="Akademik">Akademik</option>
                            <option value="Kegiatan">
                                Kegiatan &amp; Lomba
                            </option>
                            <option value="Keuangan">Keuangan &amp; SPP</option>
                            <option value="Penting">
                                Penting &amp; Mendesak
                            </option>
                            <option value="Umum">Umum</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label
                            class="text-xs font-bold text-slate-700 dark:text-zinc-200"
                            >Isi Pengumuman</label
                        >
                        <textarea
                            v-model="form.content"
                            rows="4"
                            required
                            placeholder="Tuliskan detail informasi untuk wali murid..."
                            class="w-full rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs font-medium dark:border-zinc-700 dark:bg-zinc-950"
                        ></textarea>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2">
                        <input
                            type="checkbox"
                            v-model="form.is_pinned"
                            class="h-4 w-4 rounded accent-[#009846]"
                        />
                        <span class="text-xs font-semibold"
                            >Sematkan di posisi teratas</span
                        >
                    </label>

                    <div class="flex items-center gap-2 pt-2">
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="h-10 flex-1 rounded-2xl bg-[#009846] text-xs font-extrabold text-white disabled:opacity-60"
                        >
                            {{
                                form.processing ? 'Mengirim...' : 'Publikasikan'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
