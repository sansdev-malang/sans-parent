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
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);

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
    <Head title="Pengumuman" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div
            class="flex flex-col justify-between gap-3 border-b border-border/60 pb-4 sm:flex-row sm:items-end"
        >
            <div class="space-y-0.5">
                <p
                    class="text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Informasi & Surat Edaran Sekolah
                </p>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Pengumuman Resmi
                </h1>
                <p class="text-xs text-muted-foreground">
                    Informasi resmi unit sekolah untuk wali murid
                    <strong class="font-semibold text-foreground">{{
                        activeStudent?.name
                    }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{
                        activeStudent?.unit_label ||
                        activeStudent?.unit?.toUpperCase()
                    }})
                </p>
            </div>
        </div>

        <!-- Filter Kategori -->
        <div class="flex flex-wrap items-center gap-1.5">
            <button
                v-for="cat in categories"
                :key="cat.slug"
                type="button"
                @click="onCategoryChange(cat.slug)"
                class="cursor-pointer rounded-xl border px-3 py-1.5 text-xs font-semibold transition-colors"
                :class="
                    selectedCategory === cat.slug
                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-xs'
                        : 'border-border/70 bg-card text-muted-foreground hover:bg-muted/50 hover:text-foreground'
                "
            >
                {{ cat.label }}
            </button>
        </div>

        <!-- 3 Quick Metric Cards (Kompak) -->
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Pengumuman Aktif</span>
                    <Calendar class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span
                        class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >{{ summary.upcoming_events }}</span
                    >
                    <span class="ml-1 text-xs text-muted-foreground"
                        >Informasi</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Unit {{ activeStudent?.unit?.toUpperCase() }}
                    </p>
                </div>
            </div>

            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Lampiran Surat Edaran</span>
                    <FileText class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span
                        class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                        >{{ summary.active_circulars }}</span
                    >
                    <span class="ml-1 text-xs text-muted-foreground"
                        >Dokumen</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Tersedia untuk diunduh
                    </p>
                </div>
            </div>

            <div
                class="space-y-1.5 rounded-xl border border-border/70 bg-card/70 p-3.5 shadow-xs backdrop-blur-sm sm:p-4"
            >
                <div
                    class="flex items-center justify-between text-[11px] font-medium text-muted-foreground"
                >
                    <span>Periode Akademik</span>
                    <span
                        class="h-1.5 w-1.5 rounded-full bg-emerald-500"
                    ></span>
                </div>
                <div>
                    <span
                        class="block truncate text-sm font-bold tracking-tight text-foreground sm:text-base"
                        >{{ summary.academic_period }}</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Yayasan Anak Saleh
                    </p>
                </div>
            </div>
        </div>

        <!-- Feed Pengumuman -->
        <div
            v-if="announcements.length === 0"
            class="space-y-3 rounded-2xl border border-border/70 bg-card p-10 text-center shadow-xs sm:p-12"
        >
            <div
                class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-muted/60 text-muted-foreground"
            >
                <FileText class="h-6 w-6" />
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-foreground">
                    Belum Ada Pengumuman
                </h3>
                <p class="mx-auto max-w-md text-xs text-muted-foreground">
                    Saat ini belum ada pengumuman khusus wali murid yang
                    diterbitkan oleh unit
                    {{
                        activeStudent?.unit_label ||
                        activeStudent?.unit?.toUpperCase()
                    }}.
                </p>
            </div>
        </div>

        <div v-else class="space-y-3.5">
            <div
                v-for="item in announcements"
                :key="item.id"
                class="flex flex-col gap-4 rounded-2xl border bg-card p-4 shadow-xs sm:flex-row sm:p-5"
                :class="
                    item.is_pinned
                        ? 'border-amber-500/40 bg-amber-500/5'
                        : 'border-border/70'
                "
            >
                <!-- Blok Tanggal di Kiri -->
                <div
                    class="flex h-14 w-14 shrink-0 flex-col items-center justify-center self-start rounded-xl border border-border/60 bg-muted/60 text-center sm:h-16 sm:w-16"
                >
                    <span
                        class="text-[10px] leading-none font-semibold tracking-wider text-muted-foreground uppercase"
                        >{{ item.month }}</span
                    >
                    <span
                        class="mt-0.5 font-mono text-xl leading-none font-bold text-foreground sm:text-2xl"
                        >{{ item.day }}</span
                    >
                    <span
                        class="mt-0.5 font-mono text-[9px] leading-none text-muted-foreground"
                        >{{ item.year }}</span
                    >
                </div>

                <!-- Konten Informasi di Kanan -->
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="space-y-1">
                        <div
                            class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground"
                        >
                            <span
                                v-if="item.is_pinned"
                                class="inline-flex items-center gap-1 rounded-md bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300"
                            >
                                <Pin class="h-3 w-3" />
                                Disematkan
                            </span>
                            <span
                                class="rounded-md bg-muted px-2 py-0.5 font-semibold text-foreground"
                                >{{ item.category }}</span
                            >
                            <span
                                class="rounded-md bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300"
                            >
                                {{ item.target_label }}
                            </span>
                            <span>&bull;</span>
                            <span>{{ item.date_formatted }}</span>
                        </div>
                        <h2
                            class="text-sm leading-snug font-bold text-foreground sm:text-base"
                        >
                            {{ item.title }}
                        </h2>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-4 text-[11px] text-muted-foreground"
                    >
                        <div class="flex items-center gap-1.5">
                            <Clock class="h-3 w-3 shrink-0" />
                            <span>{{ item.time }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <MapPin class="h-3 w-3 shrink-0" />
                            <span>{{ item.location }}</span>
                        </div>
                    </div>

                    <p
                        class="text-xs leading-relaxed whitespace-pre-line text-foreground/85"
                    >
                        {{ item.description }}
                    </p>

                    <div
                        v-if="item.has_attachment && item.attachment_url"
                        class="pt-1"
                    >
                        <a
                            :href="item.attachment_url"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 hover:underline dark:text-emerald-400"
                        >
                            <ArrowDownToLine class="h-3.5 w-3.5" />
                            <span
                                >Unduh Lampiran Resmi ({{
                                    item.attachment_name
                                }})</span
                            >
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Helpdesk Banner -->
        <div
            v-if="schoolWaUrl"
            class="flex flex-col items-center justify-between gap-3 rounded-xl border border-border/70 bg-muted/20 p-4 sm:flex-row sm:p-5"
        >
            <div class="space-y-0.5 text-center sm:text-left">
                <h3 class="text-xs font-bold text-foreground sm:text-sm">
                    Ada Pertanyaan Seputar Pengumuman?
                </h3>
                <p class="text-[11px] text-muted-foreground">
                    Tim Tata Usaha
                    {{
                        activeStudent?.unit_label ||
                        activeStudent?.unit?.toUpperCase()
                    }}
                    siap membantu konfirmasi informasi.
                </p>
            </div>

            <a
                :href="schoolWaUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="shrink-0"
            >
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8.5 gap-1.5 rounded-xl border-border/80 text-[11px] font-semibold"
                >
                    <MessageCircle class="h-3.5 w-3.5 text-emerald-500" />
                    <span>WhatsApp Tata Usaha</span>
                </Button>
            </a>
        </div>
    </div>
</template>
