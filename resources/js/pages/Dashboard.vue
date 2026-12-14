<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDownToLine,
    ArrowUpRight,
    Bell,
    BookOpen,
    CalendarCheck,
    CalendarDays,
    Car,
    CheckCircle2,
    FileCheck2,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    HeartPulse,
    History,
    MessageCircle,
    Phone,
    Radio,
    UserCheck,
    UtensilsCrossed,
    Wallet,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import type { Auth, StudentEnrollment } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: dashboard(),
            },
        ],
    },
});

type ClassroomInfo = {
    id: number | null;
    name: string;
    type: string;
    type_label: string;
    teacher_name: string | null;
};

type StudentProfile = {
    name: string;
    nickname: string | null;
    nis: string;
    nisn: string | null;
    unit: string;
    unit_label: string;
    sub_unit?: string | null;
    academic_year: string;
    photo_url: string | null;
    classrooms: ClassroomInfo[];
    status?: string;
    status_label?: string;
    is_alumni?: boolean;
    graduation_year?: string | null;
    diploma_number?: string | null;
    continued_school?: string | null;
    dossier_completeness: number;
    dossier_missing: number;
};

type TodayPickup = {
    id: number;
    status: 'pending' | 'called' | 'completed' | 'cancelled';
    status_label: string;
    method_label: string;
    picker_name: string | null;
    pickup_time_limit: string | null;
    called_at: string | null;
    call_count: number;
    completed_at: string | null;
};

type ActivePermit = {
    id: number;
    type_label: string;
    status: 'pending' | 'approved' | 'rejected';
    status_label: string;
    start_date: string;
    end_date: string;
    reason: string;
};

type Attendance = {
    date: string;
    status: 'hadir' | 'sakit' | 'izin' | 'alpha' | 'pending' | 'unrecorded';
    status_label: string;
    recorded_by: string;
    note: string;
};

type MonthlyAttendance = {
    month_label: string;
    hadir: number;
    izin: number;
    sakit: number;
    alpha: number;
    total: number;
};

type Ddtk = {
    last_check: string;
    height: string;
    weight: string;
    head_circumference: string | null;
    notes: string;
};

type PaudJournal = {
    classroom_id: number;
    classroom_name: string;
    type_label: string;
    date: string;
    theme: string;
    teacher: string;
    activities: string[];
    student_condition: string | null;
};

type CbtScore = {
    subject: string;
    type: string;
    exam_date: string;
    score: number;
    max_score: number;
    status: string;
};

type ReportSummary = {
    academic_year: string;
    semester_label: string;
    ready_count: number;
    is_available: boolean;
    status_label: string;
};

type Announcement = {
    id: number;
    title: string;
    excerpt: string;
    date: string;
    category: string;
};

type Holiday = {
    id: number;
    name: string;
    date: string;
    days_left: number;
};

type HomeroomContact = {
    id: number;
    name: string;
    role: string;
    phone: string | null;
    wa_url: string | null;
};

type SchoolContact = {
    name: string;
    phone: string | null;
    wa_url: string | null;
};

type AcademicTimelineItem = {
    id: string;
    enrollment_id: number;
    unit: string;
    unit_label: string;
    sub_unit?: string | null;
    academic_year: string;
    grade_level?: string | null;
    classroom_name: string;
    homeroom_teacher_name?: string | null;
    status: string;
    status_label: string;
    start_date?: string | null;
    end_date?: string | null;
    notes?: string | null;
};

type Props = {
    studentProfile: StudentProfile;
    todayPickup: TodayPickup | null;
    activePermit: ActivePermit | null;
    todayAttendance: Attendance;
    monthlyAttendance: MonthlyAttendance;
    ddtk: Ddtk | null;
    paudJournals: PaudJournal[];
    recentCbt: CbtScore[];
    reportSummary: ReportSummary;
    announcements: Announcement[];
    upcomingHolidays: Holiday[];
    homeroomContacts: HomeroomContact[];
    academicTimeline?: AcademicTimelineItem[];
    schoolContact: SchoolContact;
};

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const user = computed(() => page.props.auth?.user);
const isPaud = computed(() => props.studentProfile.unit === 'paud');
const isAlumni = computed(() => Boolean(props.studentProfile.is_alumni || page.props.auth?.isAlumni));
const activeStudent = computed(() => page.props.auth?.activeStudent);
const activeEnrollments = computed<StudentEnrollment[]>(() => activeStudent.value?.enrollments || []);
const portalFeatures = computed(() => page.props.auth?.portalFeatures || null);
const portalMaintenance = computed(() => Boolean(page.props.auth?.portalMaintenance));

const dailyOperationalKeys = new Set(['pickup', 'permits', 'canteen']);
const isFeatureActive = (key: string) => {
    if (isAlumni.value && dailyOperationalKeys.has(key)) return false;
    if (!portalFeatures.value) return true;
    return portalFeatures.value[key] !== false;
};

const switchEnrollment = (enrollmentId: number) => {
    if (activeStudent.value?.id === enrollmentId) return;
    router.post(`/switch-student/${enrollmentId}`);
};

// Selected PAUD journal tab (when student has multi-rombel like KB A1 + TPA 1)
const selectedJournalIdx = ref(0);
watch(
    () => props.paudJournals,
    () => {
        selectedJournalIdx.value = 0;
    },
);

const activePaudJournal = computed(() => {
    if (!props.paudJournals || props.paudJournals.length === 0) return null;
    return props.paudJournals[selectedJournalIdx.value] ?? props.paudJournals[0];
});

// Initials fallback for student avatar
const studentInitials = computed(() => {
    const name = props.studentProfile?.name || 'A';
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((n) => n[0]?.toUpperCase())
        .join('');
});

// Contextual Quick Access Tiles per unit & modul aktif
const quickTiles = computed(() => {
    const tiles = isPaud.value
        ? [
              {
                  featureKey: 'pickup',
                  title: 'Digital Pickup',
                  subtitle: 'Penjemputan siswa',
                  href: '/pickup',
                  icon: Car,
                  gradient: 'from-emerald-500 to-teal-600',
                  shadow: 'shadow-emerald-500/25',
                  border: 'border-emerald-500/25 hover:bg-emerald-500/5 hover:border-emerald-500/50',
                  hoverText: 'group-hover:text-emerald-600 dark:group-hover:text-emerald-400',
              },
              {
                  featureKey: 'journal',
                  title: 'Jurnal Belajar',
                  subtitle: 'Aktivitas sentra',
                  href: '/academics/journal',
                  icon: BookOpen,
                  gradient: 'from-blue-500 to-indigo-600',
                  shadow: 'shadow-blue-500/25',
                  border: 'border-blue-500/25 hover:bg-blue-500/5 hover:border-blue-500/50',
                  hoverText: 'group-hover:text-blue-600 dark:group-hover:text-blue-400',
              },
              {
                  featureKey: 'ddtk',
                  title: 'Tumbuh Kembang',
                  subtitle: 'Rekam DDTK anak',
                  href: '/growth/ddtk',
                  icon: HeartPulse,
                  gradient: 'from-rose-500 to-pink-600',
                  shadow: 'shadow-rose-500/25',
                  border: 'border-rose-500/25 hover:bg-rose-500/5 hover:border-rose-500/50',
                  hoverText: 'group-hover:text-rose-600 dark:group-hover:text-rose-400',
              },
              {
                  featureKey: 'permits',
                  title: 'Surat Izin',
                  subtitle: 'Izin sakit online',
                  href: '/permits',
                  icon: FileCheck2,
                  gradient: 'from-amber-500 to-orange-500',
                  shadow: 'shadow-amber-500/25',
                  border: 'border-amber-500/25 hover:bg-amber-500/5 hover:border-amber-500/50',
                  hoverText: 'group-hover:text-amber-600 dark:group-hover:text-amber-400',
              },
              {
                  featureKey: 'reports',
                  title: 'Rapor Digital',
                  subtitle: 'Laporan belajar',
                  href: '/reports',
                  icon: GraduationCap,
                  gradient: 'from-purple-500 to-violet-600',
                  shadow: 'shadow-purple-500/25',
                  border: 'border-purple-500/25 hover:bg-purple-500/5 hover:border-purple-500/50',
                  hoverText: 'group-hover:text-purple-600 dark:group-hover:text-purple-400',
              },
              {
                  featureKey: 'dossier',
                  title: 'Buku Induk',
                  subtitle: 'Profil & Dapodik',
                  href: '/student/dossier',
                  icon: FileText,
                  gradient: 'from-cyan-500 to-teal-500',
                  shadow: 'shadow-cyan-500/25',
                  border: 'border-cyan-500/25 hover:bg-cyan-500/5 hover:border-cyan-500/50',
                  hoverText: 'group-hover:text-cyan-600 dark:group-hover:text-cyan-400',
              },
              {
                  featureKey: 'attendance',
                  title: 'Presensi',
                  subtitle: 'Rekap kehadiran',
                  href: '/attendance',
                  icon: CalendarCheck,
                  gradient: 'from-teal-500 to-emerald-600',
                  shadow: 'shadow-teal-500/25',
                  border: 'border-teal-500/25 hover:bg-teal-500/5 hover:border-teal-500/50',
                  hoverText: 'group-hover:text-teal-600 dark:group-hover:text-teal-400',
              },
              {
                  featureKey: 'finance',
                  title: 'Tagihan & SPP',
                  subtitle: 'Riwayat bayar',
                  href: '/finance',
                  icon: Wallet,
                  gradient: 'from-sky-500 to-blue-600',
                  shadow: 'shadow-sky-500/25',
                  border: 'border-sky-500/25 hover:bg-sky-500/5 hover:border-sky-500/50',
                  hoverText: 'group-hover:text-sky-600 dark:group-hover:text-sky-400',
              },
              {
                  featureKey: 'canteen',
                  title: 'Kantin Sehat',
                  subtitle: 'Dompet SANS Pay',
                  href: '/canteen',
                  icon: UtensilsCrossed,
                  gradient: 'from-pink-500 to-rose-600',
                  shadow: 'shadow-pink-500/25',
                  border: 'border-pink-500/25 hover:bg-pink-500/5 hover:border-pink-500/50',
                  hoverText: 'group-hover:text-pink-600 dark:group-hover:text-pink-400',
              },
          ]
        : [
              {
                  featureKey: 'pickup',
                  title: 'Digital Pickup',
                  subtitle: 'Penjemputan siswa',
                  href: '/pickup',
                  icon: Car,
                  gradient: 'from-emerald-500 to-teal-600',
                  shadow: 'shadow-emerald-500/25',
                  border: 'border-emerald-500/25 hover:bg-emerald-500/5 hover:border-emerald-500/50',
                  hoverText: 'group-hover:text-emerald-600 dark:group-hover:text-emerald-400',
              },
              {
                  featureKey: 'attendance',
                  title: 'Presensi',
                  subtitle: 'Rekap kehadiran',
                  href: '/attendance',
                  icon: CalendarCheck,
                  gradient: 'from-cyan-500 to-teal-500',
                  shadow: 'shadow-cyan-500/25',
                  border: 'border-cyan-500/25 hover:bg-cyan-500/5 hover:border-cyan-500/50',
                  hoverText: 'group-hover:text-cyan-600 dark:group-hover:text-cyan-400',
              },
              {
                  featureKey: 'cbt',
                  title: 'Nilai CBT',
                  subtitle: 'Hasil asesmen',
                  href: '/academics/cbt',
                  icon: FileSpreadsheet,
                  gradient: 'from-blue-500 to-indigo-600',
                  shadow: 'shadow-blue-500/25',
                  border: 'border-blue-500/25 hover:bg-blue-500/5 hover:border-blue-500/50',
                  hoverText: 'group-hover:text-blue-600 dark:group-hover:text-blue-400',
              },
              {
                  featureKey: 'permits',
                  title: 'Surat Izin',
                  subtitle: 'Izin sakit online',
                  href: '/permits',
                  icon: FileCheck2,
                  gradient: 'from-amber-500 to-orange-500',
                  shadow: 'shadow-amber-500/25',
                  border: 'border-amber-500/25 hover:bg-amber-500/5 hover:border-amber-500/50',
                  hoverText: 'group-hover:text-amber-600 dark:group-hover:text-amber-400',
              },
              {
                  featureKey: 'reports',
                  title: 'Rapor Digital',
                  subtitle: 'Dokumen semester',
                  href: '/reports',
                  icon: GraduationCap,
                  gradient: 'from-purple-500 to-violet-600',
                  shadow: 'shadow-purple-500/25',
                  border: 'border-purple-500/25 hover:bg-purple-500/5 hover:border-purple-500/50',
                  hoverText: 'group-hover:text-purple-600 dark:group-hover:text-purple-400',
              },
              {
                  featureKey: 'dossier',
                  title: 'Buku Induk',
                  subtitle: 'Profil & Dapodik',
                  href: '/student/dossier',
                  icon: FileText,
                  gradient: 'from-rose-500 to-pink-600',
                  shadow: 'shadow-rose-500/25',
                  border: 'border-rose-500/25 hover:bg-rose-500/5 hover:border-rose-500/50',
                  hoverText: 'group-hover:text-rose-600 dark:group-hover:text-rose-400',
              },
              {
                  featureKey: 'finance',
                  title: 'Tagihan & SPP',
                  subtitle: 'Riwayat bayar',
                  href: '/finance',
                  icon: Wallet,
                  gradient: 'from-sky-500 to-blue-600',
                  shadow: 'shadow-sky-500/25',
                  border: 'border-sky-500/25 hover:bg-sky-500/5 hover:border-sky-500/50',
                  hoverText: 'group-hover:text-sky-600 dark:group-hover:text-sky-400',
              },
              {
                  featureKey: 'canteen',
                  title: 'Kantin Sehat',
                  subtitle: 'Dompet SANS Pay',
                  href: '/canteen',
                  icon: UtensilsCrossed,
                  gradient: 'from-pink-500 to-rose-600',
                  shadow: 'shadow-pink-500/25',
                  border: 'border-pink-500/25 hover:bg-pink-500/5 hover:border-pink-500/50',
                  hoverText: 'group-hover:text-pink-600 dark:group-hover:text-pink-400',
              },
          ];

    return tiles.filter((tile) => isFeatureActive(tile.featureKey));
});

// Live polling for todayPickup every 10 seconds when user is on dashboard
let pickupPollTimer: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
    pickupPollTimer = setInterval(() => {
        if (document.visibilityState === 'visible') {
            router.reload({
                only: ['todayPickup'],
            });
        }
    }, 10000);
});

onUnmounted(() => {
    if (pickupPollTimer) clearInterval(pickupPollTimer);
});
</script>

<template>
    <Head title="Beranda" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">

        <!-- Status Pemeliharaan Sistem Unit (jika diaktifkan di Pengaturan Portal) -->
        <div
            v-if="portalMaintenance"
            class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-3.5 sm:px-4 flex items-start gap-3 shadow-xs"
        >
            <div class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                <AlertTriangle class="w-4 h-4" />
            </div>
            <div class="text-xs space-y-0.5">
                <p class="font-bold text-rose-800 dark:text-rose-200">
                    Portal {{ studentProfile.unit_label }} Sedang Dalam Pemeliharaan
                </p>
                <p class="text-rose-700/90 dark:text-rose-300/90 leading-relaxed">
                    Sebagian layanan atau data sedang dalam proses pembaruan sementara oleh admin sekolah.
                </p>
            </div>
        </div>

        <!-- Banner Mode Alumni / Arsip Pendidikan -->
        <div
            v-if="isAlumni"
            class="rounded-2xl border border-amber-500/35 bg-amber-500/10 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs"
        >
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <GraduationCap class="w-5 h-5" />
                </div>
                <div class="text-xs space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-amber-500/20 text-amber-800 dark:text-amber-200">
                            Mode Arsip &bull; {{ studentProfile.status_label || 'Alumni / Lulus' }}
                        </span>
                        <span v-if="studentProfile.graduation_year" class="text-[11px] font-semibold text-foreground">
                            Lulus TA {{ studentProfile.graduation_year }}
                        </span>
                    </div>
                    <p class="text-muted-foreground leading-relaxed">
                        <template v-if="studentProfile.continued_school">
                            Sekolah lanjutan: <strong class="text-foreground">{{ studentProfile.continued_school }}</strong> &bull;
                        </template>
                        <template v-if="studentProfile.diploma_number">
                            No. Ijazah/SKL: <strong class="text-foreground">{{ studentProfile.diploma_number }}</strong> &bull;
                        </template>
                        Layanan harian (Digital Pickup &amp; Surat Izin) dinonaktifkan. Arsip e-Rapor, Buku Induk, dan riwayat belajar tetap dapat diakses selamanya.
                    </p>
                </div>
            </div>
        </div>

        <!-- 1. Hero Card Profil Ananda Personal (Bersih & Nyaman di Layar HP maupun Desktop) -->
        <div class="rounded-3xl bg-linear-to-br from-emerald-700 via-teal-800 to-emerald-950 dark:from-emerald-900/95 dark:via-teal-950 dark:to-slate-950 dark:border dark:border-emerald-500/20 text-white p-4 sm:p-6 shadow-xl shadow-emerald-950/20 relative overflow-hidden">
            <!-- Decorative Glow -->
            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-emerald-400/20 blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-56 h-56 rounded-full bg-teal-400/15 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 space-y-3.5 sm:space-y-4">
                <!-- Baris Atas: Salam & Tahun Ajaran (Bersih tanpa badge) -->
                <div class="flex items-center justify-between gap-2 text-[11px] sm:text-xs text-emerald-100/85">
                    <p class="truncate">
                        Assalamu'alaikum, <span class="font-semibold text-white">{{ user?.name }}</span>
                    </p>
                    <span class="font-mono text-emerald-200/90 shrink-0">
                        TA {{ studentProfile.academic_year }}
                    </span>
                </div>

                <!-- Baris Tengah: Foto & Identitas Ringkas -->
                <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                    <Link
                        href="/student/dossier"
                        class="w-13 h-15 sm:w-16 sm:h-20 rounded-2xl overflow-hidden bg-white/15 border border-white/25 shrink-0 flex items-center justify-center shadow-md hover:scale-105 transition-transform"
                        title="Lihat Buku Induk Siswa"
                    >
                        <img
                            v-if="studentProfile.photo_url"
                            :src="studentProfile.photo_url"
                            :alt="studentProfile.name"
                            class="w-full h-full object-cover"
                        />
                        <span v-else class="text-base sm:text-xl font-bold tracking-tight text-white">
                            {{ studentInitials }}
                        </span>
                    </Link>

                    <div class="space-y-1 min-w-0 flex-1">
                        <h1 class="text-base sm:text-2xl font-bold tracking-tight text-white leading-snug line-clamp-2 sm:truncate">
                            {{ studentProfile.name }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] sm:text-xs text-emerald-100/90">
                            <span class="font-bold text-emerald-950 bg-emerald-300 px-1.5 py-0.5 rounded text-[10px] leading-none">
                                {{ studentProfile.unit_label }}
                            </span>
                            <span
                                v-if="studentProfile.sub_unit"
                                class="font-bold bg-white/15 text-white px-1.5 py-0.5 rounded text-[10px] leading-none"
                            >
                                {{ studentProfile.sub_unit }}
                            </span>
                            <span
                                v-if="isAlumni"
                                class="font-bold bg-amber-400 text-amber-950 px-1.5 py-0.5 rounded text-[10px] leading-none"
                            >
                                {{ studentProfile.status_label || 'Alumni' }}
                            </span>
                            <span class="font-mono text-emerald-100/85">NIS {{ studentProfile.nis }}</span>
                        </div>

                        <p v-if="studentProfile.classrooms.length > 0" class="text-[11px] sm:text-xs text-emerald-50/90 font-medium truncate">
                            {{ studentProfile.classrooms.map((c) => (isPaud ? `${c.name} (${c.type_label})` : c.name)).join(' • ') }}
                        </p>

                        <!-- Pemilih Jenjang / Riwayat Pendidikan jika anak punya > 1 unit (misal PAUD/TK -> SD -> SMP) -->
                        <div v-if="activeEnrollments.length > 1" class="flex flex-wrap items-center gap-1.5 pt-1.5">
                            <button
                                v-for="enr in activeEnrollments"
                                :key="enr.id"
                                type="button"
                                @click="switchEnrollment(enr.id)"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold transition-colors cursor-pointer border"
                                :class="activeStudent?.id === enr.id
                                    ? 'bg-white text-emerald-950 border-white shadow-xs'
                                    : 'bg-white/10 text-emerald-100 border-white/20 hover:bg-white/20'"
                            >
                                {{ enr.unit?.toUpperCase() }}{{ enr.sub_unit ? ` (${enr.sub_unit})` : '' }} &bull; {{ enr.is_alumni ? 'Arsip' : 'Aktif' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Baris Bawah: Progress Buku Induk Ringkas (Hairline Strip, tidak sesak) -->
                <div v-if="isFeatureActive('dossier')" class="pt-3 border-t border-white/15 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <FileText class="w-3.5 h-3.5 text-amber-300 shrink-0" />
                        <div class="flex items-center gap-2 min-w-0 flex-1 max-w-xs">
                            <span class="text-[11px] font-medium text-emerald-100 whitespace-nowrap">
                                Buku Induk <strong class="font-mono text-white">{{ studentProfile.dossier_completeness }}%</strong>
                            </span>
                            <div class="flex-1 h-1.5 bg-white/15 rounded-full overflow-hidden hidden sm:block">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="studentProfile.dossier_completeness >= 90 ? 'bg-emerald-300' : 'bg-amber-300'"
                                    :style="{ width: `${studentProfile.dossier_completeness}%` }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <Link
                        href="/student/dossier"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold transition-colors shrink-0"
                        :class="studentProfile.dossier_missing > 0
                            ? 'bg-amber-400 hover:bg-amber-300 text-amber-950'
                            : 'bg-white/15 hover:bg-white/25 text-white'"
                    >
                        <span>{{ studentProfile.dossier_missing > 0 ? 'Lengkapi Data' : 'Buku Induk' }}</span>
                        <ArrowUpRight class="w-3 h-3" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- 2. Live Strip: Status Digital Pickup & Surat Izin Aktif -->
        <div
            v-if="isFeatureActive('pickup') || (isFeatureActive('permits') && activePermit)"
            class="grid grid-cols-1 gap-3"
            :class="isFeatureActive('pickup') && isFeatureActive('permits') && activePermit ? 'lg:grid-cols-12' : ''"
        >
            <!-- Digital Pickup Live Banner -->
            <div v-if="isFeatureActive('pickup')" :class="isFeatureActive('permits') && activePermit ? 'lg:col-span-7' : ''">
                <!-- Jika sudah ada pickup hari ini -->
                <Link
                    v-if="todayPickup"
                    href="/pickup"
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl border transition-all shadow-xs group"
                    :class="{
                        'bg-amber-500/10 border-amber-500/40 hover:border-amber-500/70': todayPickup.status === 'called',
                        'bg-cyan-500/10 border-cyan-500/35 hover:border-cyan-500/60': todayPickup.status === 'pending',
                        'bg-emerald-500/10 border-emerald-500/35 hover:border-emerald-500/60': todayPickup.status === 'completed',
                    }"
                >
                    <div class="flex items-start sm:items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 text-white shadow-sm"
                            :class="{
                                'bg-amber-500 animate-pulse': todayPickup.status === 'called',
                                'bg-cyan-600': todayPickup.status === 'pending',
                                'bg-emerald-600': todayPickup.status === 'completed',
                            }"
                        >
                            <Radio v-if="todayPickup.status === 'called'" class="w-5 h-5" />
                            <CheckCircle2 v-else-if="todayPickup.status === 'completed'" class="w-5 h-5" />
                            <Car v-else class="w-5 h-5" />
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-xs font-extrabold uppercase tracking-wide"
                                    :class="{
                                        'text-amber-700 dark:text-amber-300': todayPickup.status === 'called',
                                        'text-cyan-700 dark:text-cyan-300': todayPickup.status === 'pending',
                                        'text-emerald-700 dark:text-emerald-300': todayPickup.status === 'completed',
                                    }"
                                >
                                    {{ todayPickup.status === 'called' ? 'Dipanggil ke Area Penjemputan!' : todayPickup.status_label }}
                                </span>
                                <span v-if="todayPickup.status === 'called' && todayPickup.called_at" class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-800 dark:text-amber-200 font-bold">
                                    Pukul {{ todayPickup.called_at }}
                                </span>
                                <span v-else-if="todayPickup.status === 'completed' && todayPickup.completed_at" class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-800 dark:text-emerald-200 font-bold">
                                    Selesai {{ todayPickup.completed_at }}
                                </span>
                            </div>
                            <p class="text-xs text-foreground/85">
                                <span class="font-semibold">{{ todayPickup.method_label }}</span>
                                <template v-if="todayPickup.picker_name"> &bull; Penjemput: {{ todayPickup.picker_name }}</template>
                                <template v-if="todayPickup.pickup_time_limit"> &bull; Estimasi: {{ todayPickup.pickup_time_limit }}</template>
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 text-xs font-bold shrink-0 group-hover:translate-x-0.5 transition-transform text-foreground">
                        <span>Kelola Penjemputan</span>
                        <ArrowUpRight class="w-4 h-4" />
                    </span>
                </Link>

                <!-- Jika belum mengajukan penjemputan hari ini -->
                <div
                    v-else
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 sm:px-4 rounded-2xl border border-emerald-500/25 bg-emerald-500/5"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <Car class="w-5 h-5" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-foreground">Penjemputan Pulang Hari Ini</p>
                            <p class="text-[11px] text-muted-foreground">Kirim informasi penjemput agar sekolah menyiapkan ananda di area penjemputan.</p>
                        </div>
                    </div>
                    <Link
                        href="/pickup"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-colors shrink-0"
                    >
                        <span>Kirim Info Jemput</span>
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </Link>
                </div>
            </div>

            <!-- Surat Izin Aktif (jika ada izin berjalan / pending) -->
            <Link
                v-if="isFeatureActive('permits') && activePermit"
                href="/permits"
                :class="isFeatureActive('pickup') ? 'lg:col-span-5' : ''"
                class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-amber-500/30 bg-amber-500/5 hover:border-amber-500/60 transition-all shadow-xs"
            >
                <div class="flex items-start gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                        <FileCheck2 class="w-4 h-4" />
                    </div>
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-foreground truncate">{{ activePermit.type_label }}</span>
                            <span
                                class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                :class="{
                                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400': activePermit.status === 'approved',
                                    'bg-amber-500/15 text-amber-600 dark:text-amber-400': activePermit.status === 'pending',
                                    'bg-rose-500/15 text-rose-600 dark:text-rose-400': activePermit.status === 'rejected',
                                }"
                            >
                                {{ activePermit.status_label }}
                            </span>
                        </div>
                        <p class="text-[11px] text-muted-foreground truncate">
                            {{ activePermit.start_date }} - {{ activePermit.end_date }} &bull; {{ activePermit.reason }}
                        </p>
                    </div>
                </div>
                <ArrowUpRight class="w-4 h-4 text-muted-foreground shrink-0" />
            </Link>
        </div>

        <!-- 3. Quick Access Hub (Kontekstual per Jenjang Unit & Modul Aktif) -->
        <div
            v-if="quickTiles.length > 0"
            class="grid gap-2.5 sm:gap-3"
            :class="[
                quickTiles.length <= 4
                    ? 'grid-cols-2 sm:grid-cols-4'
                    : quickTiles.length <= 6
                      ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6'
                      : 'grid-cols-2 sm:grid-cols-4 lg:grid-cols-4',
            ]"
        >
            <Link
                v-for="tile in quickTiles"
                :key="tile.href"
                :href="tile.href"
                class="flex items-center gap-2.5 sm:gap-3 p-3 rounded-2xl border bg-card transition-all shadow-xs group active:scale-95 cursor-pointer"
                :class="tile.border"
            >
                <div
                    class="w-10 h-10 rounded-xl bg-linear-to-br text-white flex items-center justify-center shrink-0 shadow-md group-hover:scale-105 transition-transform"
                    :class="[tile.gradient, tile.shadow]"
                >
                    <component :is="tile.icon" class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-foreground truncate transition-colors" :class="tile.hoverText">
                        {{ tile.title }}
                    </div>
                    <div class="text-[10px] text-muted-foreground truncate">{{ tile.subtitle }}</div>
                </div>
            </Link>
        </div>

        <!-- 4. Quick Metric Cards (3 Kartu Real-Time) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
            <!-- Kartu 1: Presensi Kehadiran Hari Ini & Rekap Bulan -->
            <Link
                v-if="isFeatureActive('attendance')"
                href="/attendance"
                class="rounded-2xl border p-4 bg-card shadow-xs space-y-2.5 hover:border-emerald-500/40 transition-colors flex flex-col justify-between"
                :class="{
                    'border-emerald-500/30': todayAttendance.status === 'hadir',
                    'border-amber-500/30': ['pending', 'sakit'].includes(todayAttendance.status),
                    'border-blue-500/30': todayAttendance.status === 'izin',
                    'border-rose-500/30': todayAttendance.status === 'alpha',
                    'border-border/80': todayAttendance.status === 'unrecorded',
                }"
            >
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-semibold text-foreground flex items-center gap-1.5">
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="{
                                'bg-emerald-500 animate-pulse': todayAttendance.status === 'hadir',
                                'bg-amber-500': ['pending', 'sakit'].includes(todayAttendance.status),
                                'bg-blue-500': todayAttendance.status === 'izin',
                                'bg-rose-500': todayAttendance.status === 'alpha',
                                'bg-slate-400': todayAttendance.status === 'unrecorded',
                            }"
                        ></span>
                        Presensi Hari Ini
                    </span>
                    <span class="text-[10px] font-medium text-muted-foreground">{{ monthlyAttendance.month_label }}</span>
                </div>
                <div>
                    <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground block">
                        {{ todayAttendance.status_label }}
                    </span>
                    <p class="text-[11px] text-muted-foreground mt-0.5 truncate">{{ todayAttendance.note }}</p>
                </div>
                <div class="border-t border-border/40 pt-2 flex items-center justify-between text-[10px] text-muted-foreground gap-2">
                    <div class="flex items-center gap-2 font-semibold">
                        <span class="text-emerald-600 dark:text-emerald-400">{{ monthlyAttendance.hadir }} Hadir</span>
                        <span>&bull;</span>
                        <span>{{ monthlyAttendance.sakit }} S</span>
                        <span>{{ monthlyAttendance.izin }} I</span>
                        <span v-if="monthlyAttendance.alpha > 0" class="text-rose-500">{{ monthlyAttendance.alpha }} A</span>
                    </div>
                    <span class="shrink-0 truncate max-w-[120px]">{{ todayAttendance.recorded_by }}</span>
                </div>
            </Link>

            <!-- Kartu 2 (Khusus PAUD): Tumbuh Kembang DDTK Ananda -->
            <Link
                v-if="isPaud && isFeatureActive('ddtk')"
                href="/growth/ddtk"
                class="rounded-2xl border border-cyan-500/25 p-4 bg-card shadow-xs space-y-2.5 hover:border-cyan-500/50 transition-colors flex flex-col justify-between"
            >
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-semibold text-cyan-800 dark:text-cyan-300 flex items-center gap-1.5">
                        <HeartPulse class="w-3.5 h-3.5 text-cyan-500" />
                        Tumbuh Kembang (DDTK)
                    </span>
                    <span v-if="ddtk" class="text-[10px] text-muted-foreground font-medium">{{ ddtk.last_check }}</span>
                </div>

                <div v-if="ddtk">
                    <div class="flex items-baseline gap-3">
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground">{{ ddtk.height }}</span>
                        <span class="text-xs text-muted-foreground font-medium">&bull;</span>
                        <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground">{{ ddtk.weight }}</span>
                    </div>
                    <p class="text-[11px] text-muted-foreground mt-0.5 truncate">
                        <template v-if="ddtk.head_circumference">Lingkar Kepala {{ ddtk.head_circumference }} &bull; </template>
                        {{ ddtk.notes }}
                    </p>
                </div>
                <div v-else>
                    <span class="text-base font-bold text-foreground block">Belum Ada Pengukuran</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Rekam tinggi, berat, dan lingkar kepala ananda belum diinput.</p>
                </div>

                <div class="border-t border-border/40 pt-2 flex items-center justify-between text-[11px] font-bold text-cyan-600 dark:text-cyan-400">
                    <span>Lihat Grafik & Riwayat DDTK</span>
                    <ArrowUpRight class="w-3.5 h-3.5" />
                </div>
            </Link>

            <!-- Kartu 2 (Khusus SD & SMP): Rekap Evaluasi CBT -->
            <Link
                v-if="!isPaud && isFeatureActive('cbt')"
                href="/academics/cbt"
                class="rounded-2xl border border-indigo-500/25 p-4 bg-card shadow-xs space-y-2.5 hover:border-indigo-500/50 transition-colors flex flex-col justify-between"
            >
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-semibold text-indigo-800 dark:text-indigo-300 flex items-center gap-1.5">
                        <FileSpreadsheet class="w-3.5 h-3.5 text-indigo-500" />
                        Evaluasi Nilai CBT
                    </span>
                    <span v-if="recentCbt.length > 0" class="text-[10px] text-muted-foreground font-medium">{{ recentCbt[0].exam_date }}</span>
                </div>

                <div v-if="recentCbt.length > 0">
                    <div class="flex items-baseline gap-2">
                        <span class="text-xl sm:text-2xl font-bold font-mono tracking-tight text-foreground">{{ recentCbt[0].score }}</span>
                        <span class="text-xs text-muted-foreground">/ {{ recentCbt[0].max_score }}</span>
                        <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                            {{ recentCbt[0].status }}
                        </span>
                    </div>
                    <p class="text-[11px] text-muted-foreground mt-0.5 truncate">
                        {{ recentCbt[0].subject }} &bull; {{ recentCbt[0].type }}
                    </p>
                </div>
                <div v-else>
                    <span class="text-base font-bold text-foreground block">Belum Ada Rekap Nilai</span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">Nilai ujian CBT akan muncul setelah asesmen diterbitkan guru.</p>
                </div>

                <div class="border-t border-border/40 pt-2 flex items-center justify-between text-[11px] font-bold text-indigo-600 dark:text-indigo-400">
                    <span>Buka Daftar Nilai CBT</span>
                    <ArrowUpRight class="w-3.5 h-3.5" />
                </div>
            </Link>

            <!-- Kartu 3: Dokumen e-Rapor Dinamis -->
            <Link
                v-if="isFeatureActive('reports')"
                href="/reports"
                class="rounded-2xl border border-purple-500/25 p-4 bg-card shadow-xs space-y-2.5 hover:border-purple-500/50 transition-colors flex flex-col justify-between"
            >
                <div class="flex items-center justify-between text-xs">
                    <span class="text-[11px] font-semibold text-purple-800 dark:text-purple-300 flex items-center gap-1.5">
                        <GraduationCap class="w-3.5 h-3.5 text-purple-500" />
                        Dokumen e-Rapor
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/15 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                        {{ reportSummary.semester_label }}
                    </span>
                </div>
                <div>
                    <span class="text-lg sm:text-xl font-bold tracking-tight text-foreground block">
                        {{ reportSummary.status_label }}
                    </span>
                    <p class="text-[11px] text-muted-foreground mt-0.5">
                        Tahun Ajaran {{ reportSummary.academic_year }}
                    </p>
                </div>
                <div class="border-t border-border/40 pt-2 flex items-center justify-between text-[11px] font-bold text-purple-600 dark:text-purple-400">
                    <span class="inline-flex items-center gap-1">
                        <ArrowDownToLine class="h-3.5 w-3.5" />
                        {{ reportSummary.is_available ? 'Unduh PDF e-Rapor Resmi' : 'Lihat Halaman Rapor Digital' }}
                    </span>
                    <ArrowUpRight class="w-3.5 h-3.5" />
                </div>
            </Link>
        </div>

        <!-- 5. Main Content Columns (Desktop 7:5, Mobile 1-Col) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Kolom Kiri (lg:col-span-7): Jurnal (PAUD) / Nilai CBT (SD-SMP) + Agenda Libur -->
            <div class="lg:col-span-7 space-y-5">
                <!-- KHUSUS PAUD: Jurnal Pembelajaran Multi-Rombel Riil -->
                <div v-if="isPaud && isFeatureActive('journal')" class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-4 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <BookOpen class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Jurnal Pembelajaran Kelas</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">
                                    <template v-if="activePaudJournal">
                                        {{ activePaudJournal.date }} &bull; {{ activePaudJournal.teacher }}
                                    </template>
                                    <template v-else>Aktivitas pembelajaran & pengasuhan PAUD</template>
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/academics/journal"
                            class="text-[11px] font-bold text-blue-600 dark:text-blue-400 hover:underline inline-flex items-center gap-0.5"
                        >
                            <span>Lihat Riwayat</span>
                            <ArrowUpRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    <!-- Switcher Multi-Rombel jika anak di PAUD punya > 1 kelas (misal KB A1 + TPA 1) -->
                    <div v-if="paudJournals.length > 1" class="flex flex-wrap gap-1.5">
                        <button
                            v-for="(j, idx) in paudJournals"
                            :key="j.classroom_id"
                            type="button"
                            @click="selectedJournalIdx = idx"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-colors cursor-pointer border"
                            :class="selectedJournalIdx === idx
                                ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                                : 'bg-muted/40 text-muted-foreground border-border/60 hover:bg-muted'"
                        >
                            {{ j.classroom_name }} ({{ j.type_label }})
                        </button>
                    </div>

                    <div v-if="activePaudJournal" class="space-y-3.5">
                        <div class="space-y-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Tema / Topik Pembelajaran</p>
                            <p class="text-xs sm:text-sm font-semibold text-foreground leading-snug">{{ activePaudJournal.theme }}</p>
                        </div>

                        <div v-if="activePaudJournal.activities.length > 0" class="space-y-1.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">Catatan Kegiatan Kelas</p>
                            <ul class="space-y-1.5">
                                <li
                                    v-for="(act, idx) in activePaudJournal.activities"
                                    :key="idx"
                                    class="flex items-start gap-2.5 text-xs text-foreground"
                                >
                                    <span class="h-5 w-5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5 text-[11px] font-bold">✓</span>
                                    <span class="leading-relaxed">{{ act }}</span>
                                </li>
                            </ul>
                        </div>

                        <div v-if="activePaudJournal.student_condition" class="p-3.5 rounded-xl bg-amber-500/10 border-l-3 border-amber-500 text-xs text-foreground space-y-0.5">
                            <p class="font-bold text-amber-900 dark:text-amber-200 text-[11px]">Catatan Kondisi Kelas / Ananda:</p>
                            <p class="leading-relaxed text-[11px] text-amber-950/90 dark:text-amber-100/90">{{ activePaudJournal.student_condition }}</p>
                        </div>
                    </div>

                    <div v-else class="py-6 text-center space-y-1">
                        <p class="text-xs font-semibold text-foreground">Belum Ada Jurnal Kelas Terbaru</p>
                        <p class="text-[11px] text-muted-foreground">Guru/pendamping belum mempublikasikan jurnal kegiatan kelas untuk rombel ananda.</p>
                    </div>
                </div>

                <!-- KHUSUS SD & SMP: Hasil Asesmen Terbaru (CBT) -->
                <div v-else-if="!isPaud && isFeatureActive('cbt')" class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3.5 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <FileSpreadsheet class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Hasil Asesmen Terbaru (CBT)</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">Rekap nilai ujian berbasis komputer ananda</p>
                            </div>
                        </div>
                        <Link
                            href="/academics/cbt"
                            class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline inline-flex items-center gap-0.5"
                        >
                            <span>Lihat Semua</span>
                            <ArrowUpRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    <div v-if="recentCbt && recentCbt.length > 0" class="divide-y divide-border/50">
                        <div
                            v-for="(cbt, index) in recentCbt"
                            :key="index"
                            class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3 text-xs"
                        >
                            <div class="space-y-0.5 min-w-0">
                                <p class="font-semibold text-foreground truncate">{{ cbt.subject }}</p>
                                <p class="text-[11px] text-muted-foreground">{{ cbt.type }} &bull; {{ cbt.exam_date }}</p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0 text-right">
                                <div>
                                    <span class="text-sm sm:text-base font-bold font-mono text-foreground">{{ cbt.score }}</span>
                                    <span class="text-[10px] text-muted-foreground font-normal">/{{ cbt.max_score }}</span>
                                </div>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="cbt.score >= 75 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'"
                                >
                                    {{ cbt.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="py-6 text-center space-y-1">
                        <p class="text-xs font-semibold text-foreground">Belum Ada Rekap Nilai CBT</p>
                        <p class="text-[11px] text-muted-foreground">Pelaksanaan asesmen digital dijadwalkan berkala oleh pihak sekolah.</p>
                    </div>
                </div>

                <!-- Agenda & Hari Libur Terdekat dari Database Unit -->
                <div v-if="!isAlumni" class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-border/50">
                        <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0">
                            <CalendarDays class="w-4 h-4" />
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Kalender & Hari Libur Sekolah</h2>
                            <p class="text-[11px] text-muted-foreground mt-0.5">Jadwal hari libur terdekat unit {{ studentProfile.unit_label }}</p>
                        </div>
                    </div>

                    <div v-if="upcomingHolidays && upcomingHolidays.length > 0" class="space-y-2">
                        <div
                            v-for="holiday in upcomingHolidays"
                            :key="holiday.id"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl border border-border/50 bg-muted/20"
                        >
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-foreground truncate">{{ holiday.name }}</p>
                                <p class="text-[11px] text-muted-foreground">{{ holiday.date }}</p>
                            </div>
                            <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-teal-500/15 text-teal-700 dark:text-teal-300 shrink-0">
                                {{ holiday.days_left === 0 ? 'Hari Ini' : `${holiday.days_left} hari lagi` }}
                            </span>
                        </div>
                    </div>
                    <div v-else class="py-4 text-center space-y-1">
                        <p class="text-xs font-semibold text-foreground">Kegiatan Belajar Mengajar Normal</p>
                        <p class="text-[11px] text-muted-foreground">Belum ada jadwal hari libur sekolah terdekat yang tercatat.</p>
                    </div>
                </div>

                <!-- Jejak Pendidikan & Riwayat Kelas (KB -> TK -> SD -> SMP) -->
                <div v-if="academicTimeline && academicTimeline.length > 0" class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3.5 shadow-xs">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                <History class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Jejak Kelas &amp; Riwayat Pendidikan</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">Rekam perjalanan belajar ananda dari tahun ke tahun</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-muted text-muted-foreground">
                            {{ academicTimeline.length }} Periode
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <div
                            v-for="item in academicTimeline"
                            :key="item.id"
                            class="p-3 rounded-xl border border-border/60 bg-muted/20 flex items-start justify-between gap-3"
                        >
                            <div class="space-y-0.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-primary/10 text-primary">
                                        {{ item.unit }}{{ item.sub_unit ? ` • ${item.sub_unit}` : '' }}
                                    </span>
                                    <span class="text-xs font-bold text-foreground">
                                        {{ item.classroom_name }}
                                    </span>
                                    <span class="text-[10px] text-muted-foreground font-mono">
                                        (TA {{ item.academic_year }})
                                    </span>
                                </div>
                                <p v-if="item.homeroom_teacher_name" class="text-[11px] text-muted-foreground truncate">
                                    Wali Kelas: {{ item.homeroom_teacher_name }}
                                </p>
                                <p v-if="item.notes" class="text-[10px] text-muted-foreground/90">
                                    {{ item.notes }}
                                </p>
                            </div>
                            <span
                                class="text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0"
                                :class="{
                                    'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300': item.status === 'aktif' || item.status === 'naik_kelas',
                                    'bg-amber-500/15 text-amber-700 dark:text-amber-300': item.status === 'lulus',
                                    'bg-rose-500/15 text-rose-700 dark:text-rose-300': ['mutasi', 'mutasi_keluar', 'keluar'].includes(item.status),
                                    'bg-muted text-muted-foreground': !['aktif', 'naik_kelas', 'lulus', 'mutasi', 'mutasi_keluar', 'keluar'].includes(item.status),
                                }"
                            >
                                {{ item.status_label }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (lg:col-span-5): Pengumuman Unit + Kontak Wali Kelas Riil -->
            <div class="lg:col-span-5 space-y-5">
                <!-- Pengumuman Resmi Unit -->
                <div v-if="isFeatureActive('announcements')" class="rounded-2xl border border-border/70 bg-card p-4 sm:p-5 space-y-3 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-border/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <Bell class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-sm sm:text-base font-bold text-foreground">Pengumuman</h2>
                                <p class="text-[11px] text-muted-foreground mt-0.5">Informasi resmi {{ studentProfile.unit_label }}</p>
                            </div>
                        </div>
                        <Link
                            href="/announcements"
                            class="text-[11px] font-bold text-amber-600 dark:text-amber-400 hover:underline inline-flex items-center gap-0.5"
                        >
                            <span>Semua</span>
                            <ArrowUpRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>

                    <div v-if="announcements && announcements.length > 0" class="space-y-2.5">
                        <Link
                            v-for="item in announcements"
                            :key="item.id"
                            href="/announcements"
                            class="block p-3 rounded-xl border border-border/50 bg-muted/20 hover:bg-muted/40 transition-colors space-y-1"
                        >
                            <div class="flex items-center justify-between text-[10px] text-muted-foreground">
                                <span class="font-bold text-foreground px-2 py-0.5 rounded-md bg-muted">{{ item.category }}</span>
                                <span>{{ item.date }}</span>
                            </div>
                            <p class="text-xs font-semibold text-foreground leading-snug">
                                {{ item.title }}
                            </p>
                            <p v-if="item.excerpt" class="text-[11px] text-muted-foreground line-clamp-2">
                                {{ item.excerpt }}
                            </p>
                        </Link>
                    </div>
                    <div v-else class="py-6 text-center space-y-1">
                        <p class="text-xs font-semibold text-foreground">Belum Ada Pengumuman</p>
                        <p class="text-[11px] text-muted-foreground">Unit sekolah belum menerbitkan pengumuman baru untuk wali murid.</p>
                    </div>
                </div>

                <!-- Kontak Wali Kelas & Pendamping Riil -->
                <div class="rounded-2xl border border-emerald-500/25 bg-linear-to-br from-emerald-500/10 via-teal-500/5 to-transparent p-4 sm:p-5 space-y-3.5 shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <UserCheck class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-bold text-foreground">Wali Kelas & Konsultasi</h3>
                            <p class="text-[11px] text-muted-foreground">Koordinasi langsung dengan pengampu kelas ananda</p>
                        </div>
                    </div>

                    <div v-if="homeroomContacts && homeroomContacts.length > 0" class="space-y-2.5">
                        <div
                            v-for="teacher in homeroomContacts"
                            :key="teacher.id"
                            class="p-3 rounded-xl bg-card/80 border border-border/60 flex items-center justify-between gap-2.5"
                        >
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-foreground truncate">{{ teacher.name }}</p>
                                <p class="text-[11px] text-muted-foreground truncate">{{ teacher.role }}</p>
                            </div>

                            <a
                                v-if="teacher.wa_url"
                                :href="teacher.wa_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs shrink-0 transition-colors"
                            >
                                <MessageCircle class="w-3.5 h-3.5" />
                                <span>Chat WA</span>
                            </a>
                            <span v-else class="text-[10px] text-muted-foreground italic shrink-0">
                                Via Admin Unit
                            </span>
                        </div>
                    </div>

                    <a
                        v-if="schoolContact.wa_url"
                        :href="schoolContact.wa_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl h-9 px-3.5 text-xs font-bold border border-emerald-600/30 bg-card hover:bg-emerald-600 hover:text-white text-emerald-700 dark:text-emerald-300 transition-colors"
                    >
                        <Phone class="h-3.5 w-3.5" />
                        <span>Hubungi Tata Usaha {{ schoolContact.name }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
