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
    unit: props.isSuperAdmin ? 'all' : (props.userUnit || 'sd'),
    is_pinned: false,
});

const openCreateModal = () => {
    form.reset();
    form.unit = props.isSuperAdmin ? 'all' : (props.userUnit || 'sd');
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
    router.get('/admin/announcements', { unit }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Broadcast Pengumuman" />

    <div class="p-4 space-y-3.5">
        <!-- Action + Filter Strip -->
        <section class="flex items-center justify-between gap-2">
            <div v-if="isSuperAdmin" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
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
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold shrink-0 transition cursor-pointer"
                    :class="filters.unit === u.key ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
                >
                    {{ u.label }}
                </button>
            </div>
            <div v-else class="text-xs font-bold text-slate-500 dark:text-zinc-400">
                Unit {{ (userUnit || '').toUpperCase() }}
            </div>

            <button
                type="button"
                @click="openCreateModal"
                class="h-9 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shrink-0 shadow-sm active:scale-95 transition cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>Buat Info</span>
            </button>
        </section>

        <!-- Feed Pengumuman -->
        <section class="space-y-2.5">
            <div
                v-for="item in announcements.data"
                :key="item.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase bg-[#009846]/12 text-[#007a38] dark:text-emerald-300">
                                {{ item.unit === 'all' ? 'Semua Unit' : item.unit.toUpperCase() }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-[10px] font-semibold text-slate-600 dark:text-zinc-300">
                                {{ item.category }}
                            </span>
                            <span v-if="item.is_pinned" class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                <Pin class="w-3 h-3" />
                                Pin
                            </span>
                        </div>
                        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug">
                            {{ item.title }}
                        </h2>
                    </div>

                    <button
                        type="button"
                        @click="deleteAnnouncement(item.id)"
                        class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 cursor-pointer"
                        aria-label="Hapus"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>

                <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed whitespace-pre-line line-clamp-3">
                    {{ item.content }}
                </p>

                <div class="flex items-center gap-3 text-[10.5px] text-slate-400 dark:text-zinc-500 pt-1.5 border-t border-slate-100 dark:border-zinc-800">
                    <span class="flex items-center gap-1">
                        <Calendar class="w-3 h-3" />
                        {{ new Date(item.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                    </span>
                    <span v-if="item.creator" class="flex items-center gap-1 truncate">
                        <User class="w-3 h-3" />
                        {{ item.creator.name }}
                    </span>
                </div>
            </div>

            <div
                v-if="announcements.data.length === 0"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-2"
            >
                <Megaphone class="w-8 h-8 text-slate-300 dark:text-zinc-600 mx-auto" />
                <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Belum ada pengumuman broadcast.</p>
            </div>
        </section>
    </div>

    <!-- Bottom Sheet Tambah Pengumuman -->
    <Teleport to="body">
        <div
            v-if="isModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain"
            @click.self="isModalOpen = false"
        >
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-3">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <Megaphone class="w-4 h-4 text-[#009846]" />
                        <span>Buat Broadcast Pengumuman</span>
                    </h2>
                    <button type="button" @click="isModalOpen = false" class="p-1 text-slate-400 cursor-pointer"><X class="w-5 h-5" /></button>
                </div>

                <form @submit.prevent="submitAnnouncement" class="space-y-3.5">
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 dark:text-zinc-200">Sasaran Unit</label>
                        <select
                            v-if="isSuperAdmin"
                            v-model="form.unit"
                            class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-semibold"
                        >
                            <option value="all">Semua Unit (Yayasan)</option>
                            <option value="paud">PAUD Anak Saleh</option>
                            <option value="sd">SD Anak Saleh</option>
                            <option value="smp">SMP Anak Saleh</option>
                        </select>
                        <div v-else class="h-10 px-3 rounded-2xl bg-slate-100 dark:bg-zinc-800 flex items-center text-xs font-bold">
                            Unit {{ (userUnit || '').toUpperCase() }}
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 dark:text-zinc-200">Judul Pengumuman</label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            placeholder="Contoh: Info Libur & Agenda Kegiatan"
                            class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-medium"
                        />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 dark:text-zinc-200">Kategori</label>
                        <select
                            v-model="form.category"
                            class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-semibold"
                        >
                            <option value="Akademik">Akademik</option>
                            <option value="Kegiatan">Kegiatan &amp; Lomba</option>
                            <option value="Keuangan">Keuangan &amp; SPP</option>
                            <option value="Penting">Penting &amp; Mendesak</option>
                            <option value="Umum">Umum</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-700 dark:text-zinc-200">Isi Pengumuman</label>
                        <textarea
                            v-model="form.content"
                            rows="4"
                            required
                            placeholder="Tuliskan detail informasi untuk wali murid..."
                            class="w-full rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 p-3 text-xs font-medium"
                        ></textarea>
                    </div>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.is_pinned" class="w-4 h-4 rounded accent-[#009846]" />
                        <span class="text-xs font-semibold">Sematkan di posisi teratas</span>
                    </label>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="button" @click="isModalOpen = false" class="flex-1 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold">
                            Batal
                        </button>
                        <button type="submit" :disabled="form.processing" class="flex-1 h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold disabled:opacity-60">
                            {{ form.processing ? 'Mengirim...' : 'Publikasikan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
