<script setup lang="ts">
import { computed } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    Calendar,
    Clock,
    FileText,
    MapPin,
    MessageCircle,
    Pin,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Auth, Student } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Pengumuman',
                href: '/announcements',
            },
        ],
    },
});

type AnnouncementItem = {
    id: number;
    title: string;
    category: string;
    category_slug: string;
    is_pinned: boolean;
    target_label: string;
    date_formatted: string;
    day: string;
    month: string;
    year: string;
    time: string;
    location: string;
    description: string;
    has_attachment: boolean;
    attachment_name?: string | null;
    attachment_url?: string | null;
};

type Summary = {
    upcoming_events: number;
    active_circulars: number;
    academic_period: string;
};

type Props = {
    announcements: AnnouncementItem[];
    summary: Summary;
    selectedCategory: string;
    schoolWaUrl?: string | null;
};

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

const categories = [
    { slug: 'all', label: 'Semua' },
    { slug: 'umum', label: 'Umum' },
    { slug: 'akademik', label: 'Akademik' },
    { slug: 'kegiatan', label: 'Kegiatan' },
    { slug: 'keuangan', label: 'Keuangan' },
    { slug: 'penting', label: 'Penting' },
];

const onCategoryChange = (category: string) => {
    router.get(
        '/announcements',
        { category: category === 'all' ? undefined : category },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Pengumuman - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Informasi & Surat Edaran Sekolah
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Pengumuman Resmi
                </h1>
                <p class="text-xs text-muted-foreground">
                    Informasi resmi unit sekolah untuk wali murid
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>
        </div>

        <!-- Filter Kategori -->
        <div class="flex items-center gap-1.5 flex-wrap">
            <button
                v-for="cat in categories"
                :key="cat.slug"
                type="button"
                @click="onCategoryChange(cat.slug)"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer"
                :class="selectedCategory === cat.slug
                    ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                    : 'bg-card text-muted-foreground border-border/70 hover:bg-muted/50 hover:text-foreground'"
            >
                {{ cat.label }}
            </button>
        </div>

        <!-- 3 Quick Metric Cards (Kompak) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Pengumuman Aktif</span>
                    <Calendar class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.upcoming_events }}</span>
                    <span class="text-xs text-muted-foreground ml-1">Informasi</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Unit {{ activeStudent?.unit?.toUpperCase() }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Lampiran Surat Edaran</span>
                    <FileText class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.active_circulars }}</span>
                    <span class="text-xs text-muted-foreground ml-1">Dokumen</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Tersedia untuk diunduh</p>
                </div>
            </div>

            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Periode Akademik</span>
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span class="text-sm sm:text-base font-bold tracking-tight text-foreground block truncate">{{ summary.academic_period }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Yayasan Anak Saleh</p>
                </div>
            </div>
        </div>

        <!-- Feed Pengumuman -->
        <div v-if="announcements.length === 0" class="rounded-2xl border border-border/70 bg-card p-10 sm:p-12 text-center space-y-3 shadow-xs">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                <FileText class="w-6 h-6" />
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-foreground">Belum Ada Pengumuman</h3>
                <p class="text-xs text-muted-foreground max-w-md mx-auto">
                    Saat ini belum ada pengumuman khusus wali murid yang diterbitkan oleh unit {{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }}.
                </p>
            </div>
        </div>

        <div v-else class="space-y-3.5">
            <div
                v-for="item in announcements"
                :key="item.id"
                class="rounded-2xl border bg-card p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row gap-4"
                :class="item.is_pinned ? 'border-amber-500/40 bg-amber-500/5' : 'border-border/70'"
            >
                <!-- Blok Tanggal di Kiri -->
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-muted/60 border border-border/60 flex flex-col items-center justify-center shrink-0 self-start text-center">
                    <span class="text-[10px] uppercase tracking-wider text-muted-foreground font-semibold leading-none">{{ item.month }}</span>
                    <span class="text-xl sm:text-2xl font-bold font-mono text-foreground leading-none mt-0.5">{{ item.day }}</span>
                    <span class="text-[9px] text-muted-foreground font-mono leading-none mt-0.5">{{ item.year }}</span>
                </div>

                <!-- Konten Informasi di Kanan -->
                <div class="flex-1 space-y-2 min-w-0">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
                            <span v-if="item.is_pinned" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-700 dark:text-amber-300 font-bold text-[10px]">
                                <Pin class="w-3 h-3" />
                                Disematkan
                            </span>
                            <span class="font-semibold text-foreground px-2 py-0.5 rounded-md bg-muted">{{ item.category }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 font-semibold text-[10px]">
                                {{ item.target_label }}
                            </span>
                            <span>&bull;</span>
                            <span>{{ item.date_formatted }}</span>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-foreground leading-snug">
                            {{ item.title }}
                        </h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-[11px] text-muted-foreground">
                        <div class="flex items-center gap-1.5">
                            <Clock class="h-3 w-3 shrink-0" />
                            <span>{{ item.time }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <MapPin class="h-3 w-3 shrink-0" />
                            <span>{{ item.location }}</span>
                        </div>
                    </div>

                    <p class="text-xs text-foreground/85 leading-relaxed whitespace-pre-line">
                        {{ item.description }}
                    </p>

                    <div v-if="item.has_attachment && item.attachment_url" class="pt-1">
                        <a
                            :href="item.attachment_url"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline"
                        >
                            <ArrowDownToLine class="h-3.5 w-3.5" />
                            <span>Unduh Lampiran Resmi ({{ item.attachment_name }})</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Helpdesk Banner -->
        <div v-if="schoolWaUrl" class="rounded-xl border border-border/70 bg-muted/20 p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="space-y-0.5 text-center sm:text-left">
                <h3 class="text-xs sm:text-sm font-bold text-foreground">Ada Pertanyaan Seputar Pengumuman?</h3>
                <p class="text-[11px] text-muted-foreground">
                    Tim Tata Usaha {{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }} siap membantu konfirmasi informasi.
                </p>
            </div>

            <a
                :href="schoolWaUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="shrink-0"
            >
                <Button variant="outline" size="sm" class="rounded-xl h-8.5 text-[11px] font-semibold gap-1.5 border-border/80">
                    <MessageCircle class="h-3.5 w-3.5 text-emerald-500" />
                    <span>WhatsApp Tata Usaha</span>
                </Button>
            </a>
        </div>
    </div>
</template>
