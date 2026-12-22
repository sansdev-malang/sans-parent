<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Megaphone,
    Plus,
    Trash2,
    Pin,
    ShieldCheck,
    Lock,
    Building2,
    Calendar,
    Tag,
    User,
    CheckCircle2,
    AlertCircle,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface AnnouncementItem {
    id: number;
    unit: string;
    title: string;
    content: string;
    category: string;
    is_pinned: boolean;
    published_at: string;
    created_at: string;
    creator?: {
        id: number;
        name: string;
    } | null;
}

interface Props {
    isSuperAdmin: boolean;
    userUnit?: string | null;
    announcements: {
        data: AnnouncementItem[];
        links: any[];
        total: number;
    };
    filters: {
        unit: string;
    };
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Broadcast Pengumuman', href: '/admin/announcements' },
        ],
    },
});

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
    if (confirm('Apakah Anda yakin ingin menghapus pengumuman ini?')) {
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

    <div class="w-full flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div
            class="flex flex-col justify-between gap-4 border-b border-border/60 pb-4 sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600"
                    >
                        <Megaphone class="size-5" />
                    </div>
                    <h1
                        class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                    >
                        Broadcast Pengumuman Wali Murid
                    </h1>
                </div>
                <p class="text-xs text-muted-foreground sm:text-sm">
                    Siarkan informasi resmi, agenda kegiatan, atau edaran
                    sekolah langsung ke aplikasi wali murid.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <Button
                    @click="openCreateModal"
                    class="flex h-9 cursor-pointer items-center gap-2 rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-xs"
                >
                    <Plus class="size-4" />
                    <span>Buat Pengumuman Baru</span>
                </Button>
            </div>
        </div>

        <!-- Filter Tab (Super Admin) -->
        <div
            v-if="isSuperAdmin"
            class="flex items-center gap-2 overflow-x-auto border-b border-border/60 pb-3"
        >
            <span class="mr-1 shrink-0 text-xs font-bold text-muted-foreground"
                >Filter Unit:</span
            >
            <button
                type="button"
                @click="filterByUnit('all')"
                :class="[
                    'shrink-0 cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition-colors',
                    filters.unit === 'all'
                        ? 'bg-primary text-primary-foreground shadow-xs'
                        : 'bg-muted/50 text-muted-foreground hover:bg-muted',
                ]"
            >
                Semua Unit (Yayasan)
            </button>
            <button
                type="button"
                @click="filterByUnit('sd')"
                :class="[
                    'shrink-0 cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition-colors',
                    filters.unit === 'sd'
                        ? 'bg-blue-600 text-white shadow-xs'
                        : 'bg-muted/50 text-muted-foreground hover:bg-muted',
                ]"
            >
                Khusus SD
            </button>
            <button
                type="button"
                @click="filterByUnit('smp')"
                :class="[
                    'shrink-0 cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition-colors',
                    filters.unit === 'smp'
                        ? 'bg-purple-600 text-white shadow-xs'
                        : 'bg-muted/50 text-muted-foreground hover:bg-muted',
                ]"
            >
                Khusus SMP
            </button>
            <button
                type="button"
                @click="filterByUnit('paud')"
                :class="[
                    'shrink-0 cursor-pointer rounded-xl px-3 py-1.5 text-xs font-bold transition-colors',
                    filters.unit === 'paud'
                        ? 'bg-emerald-600 text-white shadow-xs'
                        : 'bg-muted/50 text-muted-foreground hover:bg-muted',
                ]"
            >
                Khusus PAUD
            </button>
        </div>

        <!-- Daftar Pengumuman -->
        <div class="space-y-3">
            <div
                v-for="item in announcements.data"
                :key="item.id"
                class="space-y-2.5 rounded-2xl border border-border/80 bg-card p-4 shadow-2xs transition-all hover:border-border sm:p-5"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold tracking-wider uppercase',
                                    item.unit === 'all'
                                        ? 'border border-purple-500/20 bg-purple-500/10 text-purple-700 dark:text-purple-300'
                                        : item.unit === 'paud'
                                          ? 'border border-emerald-500/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                          : item.unit === 'smp'
                                            ? 'border border-indigo-500/20 bg-indigo-500/10 text-indigo-700 dark:text-indigo-300'
                                            : 'border border-blue-500/20 bg-blue-500/10 text-blue-700 dark:text-blue-300',
                                ]"
                            >
                                {{
                                    item.unit === 'all'
                                        ? 'Semua Unit (Yayasan)'
                                        : item.unit.toUpperCase()
                                }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-md bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground"
                            >
                                {{ item.category }}
                            </span>
                            <span
                                v-if="item.is_pinned"
                                class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600"
                            >
                                <Pin class="size-3" />
                                Disematkan di Atas
                            </span>
                        </div>
                        <h2
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            {{ item.title }}
                        </h2>
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="deleteAnnouncement(item.id)"
                        class="h-8 w-8 shrink-0 cursor-pointer rounded-xl p-0 text-red-500 hover:bg-red-500/10 hover:text-red-600"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>

                <p
                    class="line-clamp-3 text-xs leading-relaxed whitespace-pre-line text-muted-foreground"
                >
                    {{ item.content }}
                </p>

                <div
                    class="flex items-center gap-4 border-t border-border/40 pt-1 text-[11px] text-muted-foreground"
                >
                    <span class="flex items-center gap-1">
                        <Calendar class="size-3" />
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
                    <span v-if="item.creator" class="flex items-center gap-1">
                        <User class="size-3" />
                        Oleh: {{ item.creator.name }}
                    </span>
                </div>
            </div>

            <div
                v-if="announcements.data.length === 0"
                class="space-y-2 rounded-2xl border border-dashed border-border/80 p-8 text-center"
            >
                <Megaphone
                    class="mx-auto size-8 text-muted-foreground opacity-40"
                />
                <p class="text-xs font-semibold text-muted-foreground">
                    Belum ada pengumuman broadcast yang dibuat.
                </p>
            </div>
        </div>

        <!-- Modal Tambah Pengumuman -->
        <Teleport to="body">
            <div
                v-if="isModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/50 p-0 backdrop-blur-xs sm:items-center sm:p-4"
                @click.self="isModalOpen = false"
            >
                <div
                    class="max-h-[90dvh] w-full max-w-lg animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-border bg-card p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:p-6 sm:pb-6 sm:zoom-in-95"
                >
                    <div
                        class="mx-auto -mt-1 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                    ></div>
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-bold text-foreground"
                        >
                            <Megaphone class="size-4 text-primary" />
                            Buat Pengumuman Baru
                        </h2>
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="text-sm font-bold text-muted-foreground hover:text-foreground"
                        >
                            ✕
                        </button>
                    </div>

                    <form
                        @submit.prevent="submitAnnouncement"
                        class="space-y-4"
                    >
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground"
                                >Sasaran Unit</label
                            >
                            <select
                                v-if="isSuperAdmin"
                                v-model="form.unit"
                                class="h-10 w-full cursor-pointer rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            >
                                <option value="all">
                                    Semua Unit (Tingkat Yayasan)
                                </option>
                                <option value="sd">Khusus SD Anak Saleh</option>
                                <option value="smp">
                                    Khusus SMP Anak Saleh
                                </option>
                                <option value="paud">
                                    Khusus PAUD Anak Saleh
                                </option>
                            </select>
                            <div
                                v-else
                                class="flex h-10 items-center rounded-xl border border-border/60 bg-muted/40 px-3 text-xs font-bold text-foreground"
                            >
                                Unit {{ (userUnit || '').toUpperCase() }} Anak
                                Saleh (Terkunci Sesuai Akun Anda)
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground"
                                >Judul Pengumuman</label
                            >
                            <input
                                type="text"
                                v-model="form.title"
                                placeholder="Contoh: Pemberitahuan Libur Ramadhan & Ujian Bilqolam"
                                class="h-10 w-full rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground"
                                >Kategori</label
                            >
                            <select
                                v-model="form.category"
                                class="h-10 w-full cursor-pointer rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            >
                                <option value="Akademik">Akademik</option>
                                <option value="Kegiatan">
                                    Kegiatan & Lomba
                                </option>
                                <option value="Keuangan">Keuangan & SPP</option>
                                <option value="Penting">
                                    Penting & Mendesak
                                </option>
                                <option value="Umum">Umum</option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-foreground"
                                >Isi Pengumuman</label
                            >
                            <textarea
                                v-model="form.content"
                                rows="4"
                                placeholder="Tuliskan isi pengumuman secara rinci untuk orang tua..."
                                class="w-full rounded-xl border border-border/80 bg-background p-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                                required
                            ></textarea>
                        </div>

                        <div class="flex items-center gap-2">
                            <input
                                type="checkbox"
                                id="pinned"
                                v-model="form.is_pinned"
                                class="size-4 cursor-pointer rounded text-primary focus:ring-primary/20"
                            />
                            <label
                                for="pinned"
                                class="cursor-pointer text-xs font-semibold text-foreground"
                            >
                                Sematkan di posisi teratas (Pinned)
                            </label>
                        </div>

                        <div
                            class="flex items-center justify-end gap-3 border-t border-border/60 pt-3"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                @click="isModalOpen = false"
                                class="h-9 rounded-xl px-4 text-xs"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                :disabled="form.processing"
                                class="h-9 rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground"
                            >
                                {{
                                    form.processing
                                        ? 'Menyimpan...'
                                        : 'Publikasikan'
                                }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
