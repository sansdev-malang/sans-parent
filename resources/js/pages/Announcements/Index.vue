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
                title: 'Agenda & Pengumuman',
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
    date_formatted: string;
    day: string;
    month: string;
    year: string;
    time: string;
    location: string;
    speaker: string;
    description: string;
    has_attachment: boolean;
    attachment_name?: string | null;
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
};

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

const onCategoryChange = (category: string) => {
    router.get(
        '/announcements',
        { category: category === 'all' ? undefined : category },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Agenda & Pengumuman - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-5 lg:p-6 max-w-5xl mx-auto w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-medium">
                    Informasi & Kalender Sekolah
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Agenda & Surat Edaran
                </h1>
                <p class="text-xs text-muted-foreground">
                    Informasi kegiatan sekolah untuk wali murid
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>

            <!-- Filter Kategori Tabs -->
            <div class="inline-flex p-1 rounded-lg bg-muted/60 border border-border/60 self-start sm:self-auto">
                <button
                    @click="onCategoryChange('all')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedCategory === 'all' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    Semua
                </button>
                <button
                    @click="onCategoryChange('agenda')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedCategory === 'agenda' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    Agenda
                </button>
                <button
                    @click="onCategoryChange('edaran')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedCategory === 'edaran' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    Surat Edaran
                </button>
                <button
                    @click="onCategoryChange('parenting')"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium transition-all cursor-pointer"
                    :class="[selectedCategory === 'parenting' ? 'bg-background text-foreground shadow-xs font-semibold' : 'text-muted-foreground hover:text-foreground']"
                >
                    Parenting
                </button>
            </div>
        </div>

        <!-- 3 Quick Metric Cards (Kompak) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <!-- 1. Agenda Terdekat -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Agenda Mendatang</span>
                    <Calendar class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.upcoming_events }}</span>
                    <span class="text-xs text-muted-foreground ml-1">Kegiatan</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Parenting & Outing Class</p>
                </div>
            </div>

            <!-- 2. Surat Edaran -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Surat Edaran Aktif</span>
                    <FileText class="h-3 w-3 text-muted-foreground" />
                </div>
                <div>
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.active_circulars }}</span>
                    <span class="text-xs text-muted-foreground ml-1">Dokumen</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Jadwal SAS & Libur</p>
                </div>
            </div>

            <!-- 3. Periode Akademik -->
            <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                    <span>Kalender Akademik</span>
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </div>
                <div>
                    <span class="text-sm sm:text-base font-bold tracking-tight text-foreground block truncate">{{ summary.academic_period }}</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Yayasan Anak Saleh</p>
                </div>
            </div>
        </div>

        <!-- Feed Agenda & Pengumuman (Kompak) -->
        <div class="space-y-3.5">
            <div
                v-for="item in announcements"
                :key="item.id"
                class="rounded-xl border border-border/70 bg-card p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row gap-4"
            >
                <!-- Blok Tanggal di Kiri -->
                <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-muted/60 border border-border/60 flex flex-col items-center justify-center shrink-0 self-start text-center">
                    <span class="text-[10px] uppercase tracking-wider text-muted-foreground font-semibold leading-none">{{ item.month }}</span>
                    <span class="text-xl sm:text-2xl font-bold font-mono text-foreground leading-none mt-0.5">{{ item.day }}</span>
                    <span class="text-[9px] text-muted-foreground font-mono leading-none mt-0.5">{{ item.year }}</span>
                </div>

                <!-- Konten Informasi di Kanan -->
                <div class="flex-1 space-y-2 min-w-0">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                            <span class="font-semibold text-foreground">{{ item.category }}</span>
                            <span>&bull;</span>
                            <span>{{ item.date_formatted }}</span>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-foreground leading-snug">
                            {{ item.title }}
                        </h2>
                    </div>

                    <!-- Meta: Waktu & Lokasi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px] text-muted-foreground">
                        <div class="flex items-center gap-1.5">
                            <Clock class="h-3 w-3 shrink-0" />
                            <span class="truncate">{{ item.time }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <MapPin class="h-3 w-3 shrink-0" />
                            <span class="truncate">{{ item.location }}</span>
                        </div>
                    </div>

                    <!-- Deskripsi Lengkap -->
                    <p class="text-xs text-foreground/80 leading-relaxed">
                        {{ item.description }}
                    </p>

                    <!-- Lampiran File PDF jika ada -->
                    <div v-if="item.has_attachment" class="pt-1">
                        <a
                            href="/reports/download"
                            download
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline"
                        >
                            <ArrowDownToLine class="h-3 w-3" />
                            <span>Unduh Lampiran Resmi ({{ item.attachment_name }})</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Helpdesk Banner -->
        <div class="rounded-xl border border-border/70 bg-muted/20 p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="space-y-0.5 text-center sm:text-left">
                <h3 class="text-xs sm:text-sm font-bold text-foreground">Ada Pertanyaan Seputar Agenda Sekolah?</h3>
                <p class="text-[11px] text-muted-foreground">
                    Tim Sekretariat dan Tata Usaha Yayasan siap melayani konfirmasi kegiatan Anda.
                </p>
            </div>

            <a
                href="https://wa.me/6281234567890?text=Halo%20Sekretariat%20Sekolah%20Anak%20Saleh,%20saya%20ingin%20bertanya%20mengenai%20agenda%20sekolah."
                target="_blank"
                rel="noopener noreferrer"
                class="shrink-0"
            >
                <Button variant="outline" size="sm" class="rounded-xl h-8.5 text-[11px] font-semibold gap-1.5 border-border/80">
                    <MessageCircle class="h-3.5 w-3.5 text-emerald-500" />
                    <span>WhatsApp Sekretariat</span>
                </Button>
            </a>
        </div>
    </div>
</template>
