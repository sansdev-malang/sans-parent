<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpen,
    CalendarCheck,
    Check,
    Clock,
    Image as ImageIcon,
    MessageCircle,
    Sparkles,
    UserCheck,
    X,
    ZoomIn,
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
                title: 'Jurnal Belajar',
                href: '/academics/journal',
            },
        ],
    },
});

type JournalEntry = {
    id: number;
    date: string;
    date_short: string;
    time?: string | null;
    theme: string;
    teacher: string;
    teacher_role: string;
    activities: string[];
    raw_condition?: string;
    habituation: string[];
    note?: string | null;
    photo_url?: string | null;
};

type JournalSummary = {
    total_entries_month: number;
    prayer_habituation: string;
    tahfidz_progress: string;
};

type AcademicYearOption = {
    id: number;
    name: string;
    is_active: boolean;
};

type OptionItem = {
    value: string | number;
    label: string;
};

type Props = {
    isPaud: boolean;
    unitName: string;
    classroomName?: string | null;
    journals: JournalEntry[];
    summary: JournalSummary;
    selectedAcademicYearId?: number | string;
    academicYears?: AcademicYearOption[];
    selectedMonth?: string;
    availableMonths?: OptionItem[];
};

const props = withDefaults(defineProps<Props>(), {
    isPaud: false,
    unitName: 'PAUD',
    classroomName: null,
    journals: () => [],
    academicYears: () => [],
    availableMonths: () => [],
    selectedMonth: 'all',
});

const page = usePage<{ auth: Auth }>();
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

// Modal Photo Preview / Lightbox
const activePhotoModal = ref<{ url: string; title: string; date: string } | null>(null);

const openPhotoModal = (url: string, title: string, date: string) => {
    activePhotoModal.value = { url, title, date };
};

const closePhotoModal = () => {
    activePhotoModal.value = null;
};

// Event Handler: Ganti Tahun Ajaran
const onAcademicYearChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/academics/journal',
        {
            academic_year_id: target.value,
            month: 'all',
        },
        { preserveState: true, preserveScroll: true },
    );
};

// Event Handler: Ganti Bulan / Periode
const onMonthChange = (event: Event) => {
    const target = event.target as HTMLSelectElement;
    router.get(
        '/academics/journal',
        {
            academic_year_id: props.selectedAcademicYearId,
            month: target.value,
        },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Jurnal Belajar Kelas - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman (Kompak & Rapi) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-3">
            <div class="space-y-0.5">
                <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-semibold">
                    Aktivitas & Pembelajaran Harian
                </p>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Jurnal Kelas & KBM
                </h1>
                <p class="text-xs text-muted-foreground">
                    Memantau kegiatan belajar ananda
                    <strong class="font-semibold text-foreground">{{ activeStudent?.name }}</strong>
                    &bull; {{ activeStudent?.classroom }} ({{ activeStudent?.unit_label || activeStudent?.unit?.toUpperCase() }})
                </p>
            </div>

            <a
                :href="`https://wa.me/6281234567890?text=Assalamu%27alaikum%20Ustadz/Ustadzah%20Wali%20Kelas,%20saya%20wali%20murid%20dari%20${encodeURIComponent(activeStudent?.name || '')}%20ingin%20berdiskusi%20terkait%20kegiatan%20belajar%20ananda.`"
                target="_blank"
                rel="noopener noreferrer"
            >
                <Button variant="outline" size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 border-border/80">
                    <MessageCircle class="h-4 w-4 text-emerald-500" />
                    <span>Konsultasi dengan Guru Kelas</span>
                </Button>
            </a>
        </div>

        <!-- ============================================================== -->
        <!-- STATE 1: BUKAN UNIT PAUD (SD / SMP) -->
        <!-- ============================================================== -->
        <div v-if="!isPaud" class="py-8">
            <div class="max-w-2xl mx-auto rounded-2xl border border-border/70 bg-card p-6 sm:p-8 text-center space-y-4 shadow-xs">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                    <BookOpen class="w-6 h-6 text-muted-foreground/80" />
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-foreground">Jurnal Belajar Belum Tersedia untuk Jenjang Ini</h3>
                    <p class="text-xs text-muted-foreground leading-relaxed max-w-lg mx-auto">
                        Fitur Jurnal Belajar harian saat ini khusus aktif untuk unit PAUD / TK. Untuk jenjang
                        <strong class="text-foreground">{{ unitName || 'SD & SMP' }}</strong>, informasi agenda pembelajaran dan kegiatan kelas dikoordinasikan langsung bersama pihak sekolah dan wali kelas masing-masing.
                    </p>
                </div>
                <div class="pt-2 flex flex-wrap justify-center items-center gap-2.5">
                    <Link href="/dashboard">
                        <Button variant="outline" size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
                            <ArrowLeft class="h-3.5 w-3.5" />
                            <span>Kembali ke Beranda</span>
                        </Button>
                    </Link>
                    <a
                        :href="`https://wa.me/6281234567890?text=Assalamu%27alaikum%20Ustadz/Ustadzah%20Wali%20Kelas,%20saya%20wali%20murid%20dari%20${encodeURIComponent(activeStudent?.name || '')}%20ingin%20berdiskusi%20terkait%20informasi%20pembelajaran%20ananda.`"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <Button size="sm" class="rounded-xl h-9 text-xs font-semibold gap-1.5 cursor-pointer">
                            <MessageCircle class="h-3.5 w-3.5" />
                            <span>Hubungi Wali Kelas</span>
                        </Button>
                    </a>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- STATE 2: UNIT PAUD (DATA RIIL DARI SIM PAUD) -->
        <!-- ============================================================== -->
        <div v-else class="space-y-5">
            <!-- 3 Quick Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <!-- 1. Jurnal Terbit -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Jurnal Pembelajaran</span>
                        <BookOpen class="h-3.5 w-3.5 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground font-mono">{{ summary.total_entries_month }} Entri</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Terverifikasi ustadzah sentra</p>
                    </div>
                </div>

                <!-- 2. Pembiasaan Ibadah -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Pembiasaan Ibadah & Adab</span>
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">{{ summary.prayer_habituation }}</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Sholat Dhuha & Doa Harian</p>
                    </div>
                </div>

                <!-- 3. Target Tahfidz & Quran -->
                <div class="rounded-xl border border-border/70 p-3.5 sm:p-4 bg-card/70 backdrop-blur-sm space-y-1.5 shadow-xs">
                    <div class="flex items-center justify-between text-[11px] text-muted-foreground font-medium">
                        <span>Target Hafalan / Tahfidz</span>
                        <Sparkles class="h-3.5 w-3.5 text-muted-foreground" />
                    </div>
                    <div>
                        <span class="text-sm sm:text-base font-bold tracking-tight text-foreground block truncate">{{ summary.tahfidz_progress }}</span>
                        <p class="text-[11px] text-muted-foreground mt-0.5">Murojaah rutin pagi sentra</p>
                    </div>
                </div>
            </div>

            <!-- Feed Riwayat Jurnal Harian dengan Filter di Pojok Kanan Header -->
            <div class="rounded-xl border border-border/70 bg-card overflow-hidden shadow-xs">
                <!-- Header Card dengan Filter Tahun Ajaran & Periode Sejajar di Pojok Kanan -->
                <div class="p-4 sm:p-5 border-b border-border/60 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-foreground">Daftar Jurnal Pembelajaran Harian</h2>
                        <p class="text-[11px] text-muted-foreground mt-0.5">
                            Catatan resmi kegiatan belajar sentra dan perkembangan kelas ananda
                            <span v-if="classroomName" class="font-semibold text-foreground">({{ classroomName }})</span>
                        </p>
                    </div>

                    <!-- Filter Bar: Tahun Ajaran & Periode (Sejajar di Pojok Kanan) -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Dropdown Tahun Ajaran -->
                        <div v-if="academicYears && academicYears.length > 0" class="flex items-center gap-1.5">
                            <label for="ay-select" class="text-xs text-muted-foreground font-medium hidden sm:inline">
                                Tahun Ajaran:
                            </label>
                            <select
                                id="ay-select"
                                :value="selectedAcademicYearId"
                                @change="onAcademicYearChange"
                                class="h-9 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-semibold text-foreground shadow-xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                            >
                                <option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                    {{ ay.name }} {{ ay.is_active ? '(Aktif)' : '' }}
                                </option>
                            </select>
                        </div>

                        <!-- Dropdown Periode (Bulan) -->
                        <div v-if="availableMonths && availableMonths.length > 0" class="flex items-center gap-1.5">
                            <label for="month-select" class="text-xs text-muted-foreground font-medium hidden sm:inline">
                                Periode:
                            </label>
                            <select
                                id="month-select"
                                :value="selectedMonth"
                                @change="onMonthChange"
                                class="h-9 rounded-lg border border-border/70 bg-card px-2.5 text-xs font-semibold text-foreground shadow-xs focus:outline-none focus:ring-1 focus:ring-ring cursor-pointer"
                            >
                                <option v-for="m in availableMonths" :key="m.value" :value="m.value">
                                    {{ m.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Empty State jika belum ada jurnal pada periode terpilih -->
                <div v-if="journals.length === 0" class="p-10 text-center space-y-3">
                    <div class="mx-auto w-12 h-12 rounded-2xl bg-muted/60 flex items-center justify-center text-muted-foreground">
                        <CalendarCheck class="w-6 h-6 text-muted-foreground/80" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-foreground">Belum Ada Jurnal Pembelajaran</h3>
                        <p class="text-xs text-muted-foreground max-w-md mx-auto">
                            Jurnal pembelajaran harian dicatat oleh ustadzah setelah kegiatan sentra selesai. Data jurnal ananda akan otomatis tampil setelah diisi oleh pihak sekolah.
                        </p>
                    </div>
                </div>

                <!-- Feed Entri Jurnal Harian -->
                <div v-else class="divide-y divide-border/50 p-4 sm:p-5 space-y-5">
                    <div
                        v-for="entry in journals"
                        :key="entry.id"
                        class="rounded-xl border border-border/60 bg-muted/10 p-4 sm:p-5 space-y-4 hover:bg-muted/20 transition-colors shadow-2xs"
                    >
                        <!-- Top Info: Tanggal, Waktu KBM, Tema, & Ustadzah Pengampu -->
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between pb-3 border-b border-border/50 gap-2">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-foreground">{{ entry.date }}</span>
                                    <span
                                        v-if="entry.time"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-muted text-[10px] font-semibold text-muted-foreground border border-border/50"
                                    >
                                        <Clock class="h-3 w-3" />
                                        <span>{{ entry.time }}</span>
                                    </span>
                                </div>
                                <h3 class="text-sm sm:text-base font-bold text-foreground leading-snug">
                                    {{ entry.theme }}
                                </h3>
                            </div>

                            <div class="text-left sm:text-right text-xs shrink-0 bg-card/60 sm:bg-transparent p-2.5 sm:p-0 rounded-lg border sm:border-0 border-border/40">
                                <div class="flex items-center sm:justify-end gap-1.5">
                                    <UserCheck class="h-3.5 w-3.5 text-muted-foreground shrink-0 sm:hidden" />
                                    <span class="font-bold text-foreground text-xs">{{ entry.teacher }}</span>
                                </div>
                                <span class="text-[11px] text-muted-foreground block">{{ entry.teacher_role }}</span>
                            </div>
                        </div>

                        <!-- Uraian Aktivitas Pembelajaran -->
                        <div class="space-y-2">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                                Uraian Kegiatan Pembelajaran & Sentra
                            </p>

                            <!-- Jika hanya ada 1 uraian teks panjang -->
                            <div
                                v-if="entry.activities.length === 1"
                                class="text-xs text-foreground/90 leading-relaxed whitespace-pre-line bg-card/60 p-3.5 rounded-xl border border-border/50"
                            >
                                {{ entry.activities[0] }}
                            </div>

                            <!-- Jika berbentuk poin-poin aktivitas -->
                            <ul v-else class="space-y-1.5 bg-card/60 p-3.5 rounded-xl border border-border/50">
                                <li
                                    v-for="(act, idx) in entry.activities"
                                    :key="idx"
                                    class="flex items-start gap-2 text-xs text-foreground/90"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shrink-0 mt-1.5"></span>
                                    <span class="leading-relaxed">{{ act }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Foto Dokumentasi KBM (Jika Ada) -->
                        <div v-if="entry.photo_url" class="space-y-1.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">
                                Foto Dokumentasi Kegiatan
                            </p>
                            <div
                                class="relative group cursor-pointer overflow-hidden rounded-xl border border-border/60 max-w-sm max-h-56 bg-muted/30"
                                @click="openPhotoModal(entry.photo_url, entry.theme, entry.date)"
                            >
                                <img
                                    :src="entry.photo_url"
                                    :alt="entry.theme"
                                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    loading="lazy"
                                />
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5 text-white text-xs font-semibold">
                                    <ZoomIn class="h-4 w-4" />
                                    <span>Lihat Foto Penuh</span>
                                </div>
                            </div>
                        </div>

                        <!-- Pembiasaan Ibadah Terlaksana -->
                        <div class="pt-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-muted-foreground mb-1.5">
                                Pembiasaan Ibadah & Karakter Hari Ini
                            </p>
                            <div class="flex flex-wrap gap-1.5 text-xs">
                                <div
                                    v-for="item in entry.habituation"
                                    :key="item"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-card border border-border/60 text-foreground text-[11px] font-medium"
                                >
                                    <Check class="h-3 w-3 text-emerald-500" />
                                    <span>{{ item }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Khusus Ustadzah / Evaluasi -->
                        <div
                            v-if="entry.note"
                            class="p-3.5 rounded-xl bg-amber-500/10 border-l-3 border-amber-500 text-xs text-foreground/90 space-y-1"
                        >
                            <p class="font-bold text-foreground text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                <span>Catatan Ustadzah:</span>
                            </p>
                            <p class="leading-relaxed text-[11px] whitespace-pre-line text-foreground/90">
                                {{ entry.note }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- MODAL LIGHTBOX FOTO DOKUMENTASI -->
        <!-- ============================================================== -->
        <div
            v-if="activePhotoModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-xs p-4 animate-in fade-in duration-200"
            @click.self="closePhotoModal"
        >
            <div class="relative max-w-3xl w-full bg-card rounded-2xl overflow-hidden shadow-2xl border border-border/80 space-y-3 p-4 sm:p-5">
                <div class="flex items-center justify-between pb-2 border-b border-border/60">
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-foreground leading-snug">
                            {{ activePhotoModal.title }}
                        </h4>
                        <span class="text-[11px] text-muted-foreground">{{ activePhotoModal.date }}</span>
                    </div>
                    <button
                        type="button"
                        @click="closePhotoModal"
                        class="p-1.5 rounded-lg text-muted-foreground hover:text-foreground hover:bg-muted cursor-pointer transition-colors"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="max-h-[70vh] overflow-hidden rounded-xl flex items-center justify-center bg-muted/40">
                    <img
                        :src="activePhotoModal.url"
                        :alt="activePhotoModal.title"
                        class="max-h-[70vh] w-auto object-contain rounded-lg"
                    />
                </div>

                <div class="flex justify-end pt-1">
                    <Button
                        variant="outline"
                        size="sm"
                        @click="closePhotoModal"
                        class="rounded-xl h-8.5 text-xs font-semibold cursor-pointer"
                    >
                        Tutup
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
