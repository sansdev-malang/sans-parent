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
    if (confirm('Apakah Anda yakin ingin menghapus pengumuman ini?')) {
        router.delete(`/admin/announcements/${id}`, { preserveScroll: true });
    }
};

const filterByUnit = (unit: string) => {
    router.get('/admin/announcements', { unit }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Broadcast Pengumuman" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                        <Megaphone class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Broadcast Pengumuman Wali Murid
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Siarkan informasi resmi, agenda kegiatan, atau edaran sekolah langsung ke aplikasi wali murid.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <Button
                    @click="openCreateModal"
                    class="h-9 px-4 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <Plus class="size-4" />
                    <span>Buat Pengumuman Baru</span>
                </Button>
            </div>
        </div>

        <!-- Filter Tab (Super Admin) -->
        <div v-if="isSuperAdmin" class="flex items-center gap-2 border-b border-border/60 pb-3 overflow-x-auto">
            <span class="text-xs font-bold text-muted-foreground shrink-0 mr-1">Filter Unit:</span>
            <button
                type="button"
                @click="filterByUnit('all')"
                :class="[
                    'px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer shrink-0',
                    filters.unit === 'all' ? 'bg-primary text-primary-foreground shadow-xs' : 'bg-muted/50 hover:bg-muted text-muted-foreground'
                ]"
            >
                Semua Unit (Yayasan)
            </button>
            <button
                type="button"
                @click="filterByUnit('sd')"
                :class="[
                    'px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer shrink-0',
                    filters.unit === 'sd' ? 'bg-blue-600 text-white shadow-xs' : 'bg-muted/50 hover:bg-muted text-muted-foreground'
                ]"
            >
                Khusus SD
            </button>
            <button
                type="button"
                @click="filterByUnit('smp')"
                :class="[
                    'px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer shrink-0',
                    filters.unit === 'smp' ? 'bg-purple-600 text-white shadow-xs' : 'bg-muted/50 hover:bg-muted text-muted-foreground'
                ]"
            >
                Khusus SMP
            </button>
            <button
                type="button"
                @click="filterByUnit('paud')"
                :class="[
                    'px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer shrink-0',
                    filters.unit === 'paud' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-muted/50 hover:bg-muted text-muted-foreground'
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
                class="rounded-2xl border border-border/80 bg-card p-4 sm:p-5 shadow-2xs hover:border-border transition-all space-y-2.5"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span
                                :class="[
                                    'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider',
                                    item.unit === 'all' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20' :
                                    item.unit === 'paud' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20' :
                                    item.unit === 'smp' ? 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20' :
                                    'bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20'
                                ]"
                            >
                                {{ item.unit === 'all' ? 'Semua Unit (Yayasan)' : item.unit.toUpperCase() }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-muted text-[10px] font-semibold text-muted-foreground">
                                {{ item.category }}
                            </span>
                            <span v-if="item.is_pinned" class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600">
                                <Pin class="size-3" />
                                Disematkan di Atas
                            </span>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-foreground">
                            {{ item.title }}
                        </h2>
                    </div>

                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="deleteAnnouncement(item.id)"
                        class="text-red-500 hover:text-red-600 hover:bg-red-500/10 rounded-xl h-8 w-8 p-0 shrink-0 cursor-pointer"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>

                <p class="text-xs text-muted-foreground line-clamp-3 whitespace-pre-line leading-relaxed">
                    {{ item.content }}
                </p>

                <div class="flex items-center gap-4 text-[11px] text-muted-foreground pt-1 border-t border-border/40">
                    <span class="flex items-center gap-1">
                        <Calendar class="size-3" />
                        {{ new Date(item.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                    </span>
                    <span v-if="item.creator" class="flex items-center gap-1">
                        <User class="size-3" />
                        Oleh: {{ item.creator.name }}
                    </span>
                </div>
            </div>

            <div v-if="announcements.data.length === 0" class="rounded-2xl border border-dashed border-border/80 p-8 text-center space-y-2">
                <Megaphone class="size-8 text-muted-foreground mx-auto opacity-40" />
                <p class="text-xs font-semibold text-muted-foreground">Belum ada pengumuman broadcast yang dibuat.</p>
            </div>
        </div>

        <!-- Modal Tambah Pengumuman -->
        <Teleport to="body">
            <div v-if="isModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 overscroll-contain" @click.self="isModalOpen = false">
            <div class="bg-card border-t sm:border border-border rounded-t-3xl sm:rounded-2xl max-w-lg w-full p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 shadow-xl space-y-4 max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200">
                <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
                <div class="flex items-center justify-between border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <Megaphone class="size-4 text-primary" />
                        Buat Pengumuman Baru
                    </h2>
                    <button type="button" @click="isModalOpen = false" class="text-muted-foreground hover:text-foreground text-sm font-bold">✕</button>
                </div>

                <form @submit.prevent="submitAnnouncement" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Sasaran Unit</label>
                        <select
                            v-if="isSuperAdmin"
                            v-model="form.unit"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                        >
                            <option value="all">Semua Unit (Tingkat Yayasan)</option>
                            <option value="sd">Khusus SD Anak Saleh</option>
                            <option value="smp">Khusus SMP Anak Saleh</option>
                            <option value="paud">Khusus PAUD Anak Saleh</option>
                        </select>
                        <div v-else class="h-10 px-3 rounded-xl border border-border/60 bg-muted/40 flex items-center text-xs font-bold text-foreground">
                            Unit {{ (userUnit || '').toUpperCase() }} Anak Saleh (Terkunci Sesuai Akun Anda)
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Judul Pengumuman</label>
                        <input
                            type="text"
                            v-model="form.title"
                            placeholder="Contoh: Pemberitahuan Libur Ramadhan & Ujian Bilqolam"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Kategori</label>
                        <select
                            v-model="form.category"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none cursor-pointer"
                        >
                            <option value="Akademik">Akademik</option>
                            <option value="Kegiatan">Kegiatan & Lomba</option>
                            <option value="Keuangan">Keuangan & SPP</option>
                            <option value="Penting">Penting & Mendesak</option>
                            <option value="Umum">Umum</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Isi Pengumuman</label>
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
                            class="size-4 rounded text-primary focus:ring-primary/20 cursor-pointer"
                        />
                        <label for="pinned" class="text-xs font-semibold text-foreground cursor-pointer">
                            Sematkan di posisi teratas (Pinned)
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-border/60">
                        <Button type="button" variant="ghost" @click="isModalOpen = false" class="h-9 px-4 rounded-xl text-xs">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-9 px-4 rounded-xl bg-primary text-primary-foreground text-xs font-bold">
                            {{ form.processing ? 'Menyimpan...' : 'Publikasikan' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
