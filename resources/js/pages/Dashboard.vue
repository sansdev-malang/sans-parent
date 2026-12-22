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
const isAlumni = computed(() =>
    Boolean(props.studentProfile.is_alumni || page.props.auth?.isAlumni),
);
const activeStudent = computed(() => page.props.auth?.activeStudent);
const activeEnrollments = computed<StudentEnrollment[]>(
    () => activeStudent.value?.enrollments || [],
);
const portalFeatures = computed(() => page.props.auth?.portalFeatures || null);
const portalMaintenance = computed(() =>
    Boolean(page.props.auth?.portalMaintenance),
);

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
    return (
        props.paudJournals[selectedJournalIdx.value] ?? props.paudJournals[0]
    );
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
                  hoverText:
                      'group-hover:text-emerald-600 dark:group-hover:text-emerald-400',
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
                  hoverText:
                      'group-hover:text-blue-600 dark:group-hover:text-blue-400',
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
                  hoverText:
                      'group-hover:text-rose-600 dark:group-hover:text-rose-400',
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
                  hoverText:
                      'group-hover:text-amber-600 dark:group-hover:text-amber-400',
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
                  hoverText:
                      'group-hover:text-purple-600 dark:group-hover:text-purple-400',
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
                  hoverText:
                      'group-hover:text-cyan-600 dark:group-hover:text-cyan-400',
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
                  hoverText:
                      'group-hover:text-teal-600 dark:group-hover:text-teal-400',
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
                  hoverText:
                      'group-hover:text-emerald-600 dark:group-hover:text-emerald-400',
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
                  hoverText:
                      'group-hover:text-cyan-600 dark:group-hover:text-cyan-400',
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
                  hoverText:
                      'group-hover:text-blue-600 dark:group-hover:text-blue-400',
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
                  hoverText:
                      'group-hover:text-amber-600 dark:group-hover:text-amber-400',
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
                  hoverText:
                      'group-hover:text-purple-600 dark:group-hover:text-purple-400',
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
                  hoverText:
                      'group-hover:text-rose-600 dark:group-hover:text-rose-400',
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

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Status Pemeliharaan Sistem Unit (jika diaktifkan di Pengaturan Portal) -->
        <div
            v-if="portalMaintenance"
            class="flex items-start gap-3 rounded-2xl border border-rose-500/35 bg-rose-500/10 p-3.5 shadow-xs sm:px-4"
        >
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-rose-500/20 text-rose-600 dark:text-rose-300"
            >
                <AlertTriangle class="h-4 w-4" />
            </div>
            <div class="space-y-0.5 text-xs">
                <p class="font-bold text-rose-800 dark:text-rose-200">
                    Portal {{ studentProfile.unit_label }} Sedang Dalam
                    Pemeliharaan
                </p>
                <p
                    class="leading-relaxed text-rose-700/90 dark:text-rose-300/90"
                >
                    Sebagian layanan atau data sedang dalam proses pembaruan
                    sementara oleh admin sekolah.
                </p>
            </div>
        </div>

        <!-- Banner Mode Alumni / Arsip Pendidikan -->
        <div
            v-if="isAlumni"
            class="flex flex-col justify-between gap-3 rounded-2xl border border-amber-500/35 bg-amber-500/10 p-4 shadow-xs sm:flex-row sm:items-center"
        >
            <div class="flex items-start gap-3">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300"
                >
                    <GraduationCap class="h-5 w-5" />
                </div>
                <div class="space-y-1 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-full bg-amber-500/20 px-2 py-0.5 text-[10px] font-extrabold text-amber-800 uppercase dark:text-amber-200"
                        >
                            Mode Arsip &bull;
                            {{
                                studentProfile.status_label || 'Alumni / Lulus'
                            }}
                        </span>
                        <span
                            v-if="studentProfile.graduation_year"
                            class="text-[11px] font-semibold text-foreground"
                        >
                            Lulus TA {{ studentProfile.graduation_year }}
                        </span>
                    </div>
                    <p class="leading-relaxed text-muted-foreground">
                        <template v-if="studentProfile.continued_school">
                            Sekolah lanjutan:
                            <strong class="text-foreground">{{
                                studentProfile.continued_school
                            }}</strong>
                            &bull;
                        </template>
                        <template v-if="studentProfile.diploma_number">
                            No. Ijazah/SKL:
                            <strong class="text-foreground">{{
                                studentProfile.diploma_number
                            }}</strong>
                            &bull;
                        </template>
                        Layanan harian (Digital Pickup &amp; Surat Izin)
                        dinonaktifkan. Arsip e-Rapor, Buku Induk, dan riwayat
                        belajar tetap dapat diakses selamanya.
                    </p>
                </div>
            </div>
        </div>

        <!-- 1. Hero Card Profil Ananda Personal (Bersih & Nyaman di Layar HP maupun Desktop) -->
        <div
            class="relative overflow-hidden rounded-3xl bg-linear-to-br from-emerald-700 via-teal-800 to-emerald-950 p-4 text-white shadow-xl shadow-emerald-950/20 sm:p-6 dark:border dark:border-emerald-500/20 dark:from-emerald-900/95 dark:via-teal-950 dark:to-slate-950"
        >
            <!-- Decorative Glow -->
            <div
                class="pointer-events-none absolute -top-16 -right-16 h-56 w-56 rounded-full bg-emerald-400/20 blur-2xl"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-16 -left-16 h-56 w-56 rounded-full bg-teal-400/15 blur-2xl"
            ></div>

            <div class="relative z-10 space-y-3.5 sm:space-y-4">
                <!-- Baris Atas: Salam & Tahun Ajaran (Bersih tanpa badge) -->
                <div
                    class="flex items-center justify-between gap-2 text-[11px] text-emerald-100/85 sm:text-xs"
                >
                    <p class="truncate">
                        Assalamu'alaikum,
                        <span class="font-semibold text-white">{{
                            user?.name
                        }}</span>
                    </p>
                    <span class="shrink-0 font-mono text-emerald-200/90">
                        TA {{ studentProfile.academic_year }}
                    </span>
                </div>

                <!-- Baris Tengah: Foto & Identitas Ringkas -->
                <div class="flex min-w-0 items-center gap-3.5 sm:gap-4">
                    <Link
                        href="/student/dossier"
                        class="flex h-15 w-13 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-white/25 bg-white/15 shadow-md transition-transform hover:scale-105 sm:h-20 sm:w-16"
                        title="Lihat Buku Induk Siswa"
                    >
                        <img
                            v-if="studentProfile.photo_url"
                            :src="studentProfile.photo_url"
                            :alt="studentProfile.name"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="text-base font-bold tracking-tight text-white sm:text-xl"
                        >
                            {{ studentInitials }}
                        </span>
                    </Link>

                    <div class="min-w-0 flex-1 space-y-1">
                        <h1
                            class="line-clamp-2 text-base leading-snug font-bold tracking-tight text-white sm:truncate sm:text-2xl"
                        >
                            {{ studentProfile.name }}
                        </h1>

                        <div
                            class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-emerald-100/90 sm:text-xs"
                        >
                            <span
                                class="rounded bg-emerald-300 px-1.5 py-0.5 text-[10px] leading-none font-bold text-emerald-950"
                            >
                                {{ studentProfile.unit_label }}
                            </span>
                            <span
                                v-if="studentProfile.sub_unit"
                                class="rounded bg-white/15 px-1.5 py-0.5 text-[10px] leading-none font-bold text-white"
                            >
                                {{ studentProfile.sub_unit }}
                            </span>
                            <span
                                v-if="isAlumni"
                                class="rounded bg-amber-400 px-1.5 py-0.5 text-[10px] leading-none font-bold text-amber-950"
                            >
                                {{ studentProfile.status_label || 'Alumni' }}
                            </span>
                            <span class="font-mono text-emerald-100/85"
                                >NIS {{ studentProfile.nis }}</span
                            >
                        </div>

                        <p
                            v-if="studentProfile.classrooms.length > 0"
                            class="truncate text-[11px] font-medium text-emerald-50/90 sm:text-xs"
                        >
                            {{
                                studentProfile.classrooms
                                    .map((c) =>
                                        isPaud
                                            ? `${c.name} (${c.type_label})`
                                            : c.name,
                                    )
                                    .join(' • ')
                            }}
                        </p>

                        <!-- Pemilih Jenjang / Riwayat Pendidikan jika anak punya > 1 unit (misal PAUD/TK -> SD -> SMP) -->
                        <div
                            v-if="activeEnrollments.length > 1"
                            class="flex flex-wrap items-center gap-1.5 pt-1.5"
                        >
                            <button
                                v-for="enr in activeEnrollments"
                                :key="enr.id"
                                type="button"
                                @click="switchEnrollment(enr.id)"
                                class="cursor-pointer rounded-lg border px-2.5 py-1 text-[10px] font-bold transition-colors"
                                :class="
                                    activeStudent?.id === enr.id
                                        ? 'border-white bg-white text-emerald-950 shadow-xs'
                                        : 'border-white/20 bg-white/10 text-emerald-100 hover:bg-white/20'
                                "
                            >
                                {{ enr.unit?.toUpperCase()
                                }}{{
                                    enr.sub_unit ? ` (${enr.sub_unit})` : ''
                                }}
                                &bull; {{ enr.is_alumni ? 'Arsip' : 'Aktif' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Baris Bawah: Progress Buku Induk Ringkas (Hairline Strip, tidak sesak) -->
                <div
                    v-if="isFeatureActive('dossier')"
                    class="flex items-center justify-between gap-3 border-t border-white/15 pt-3"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-2.5">
                        <FileText class="h-3.5 w-3.5 shrink-0 text-amber-300" />
                        <div
                            class="flex max-w-xs min-w-0 flex-1 items-center gap-2"
                        >
                            <span
                                class="text-[11px] font-medium whitespace-nowrap text-emerald-100"
                            >
                                Buku Induk
                                <strong class="font-mono text-white"
                                    >{{
                                        studentProfile.dossier_completeness
                                    }}%</strong
                                >
                            </span>
                            <div
                                class="hidden h-1.5 flex-1 overflow-hidden rounded-full bg-white/15 sm:block"
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="
                                        studentProfile.dossier_completeness >=
                                        90
                                            ? 'bg-emerald-300'
                                            : 'bg-amber-300'
                                    "
                                    :style="{
                                        width: `${studentProfile.dossier_completeness}%`,
                                    }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <Link
                        href="/student/dossier"
                        class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-bold transition-colors"
                        :class="
                            studentProfile.dossier_missing > 0
                                ? 'bg-amber-400 text-amber-950 hover:bg-amber-300'
                                : 'bg-white/15 text-white hover:bg-white/25'
                        "
                    >
                        <span>{{
                            studentProfile.dossier_missing > 0
                                ? 'Lengkapi Data'
                                : 'Buku Induk'
                        }}</span>
                        <ArrowUpRight class="h-3 w-3" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- 2. Live Strip: Status Digital Pickup & Surat Izin Aktif -->
        <div
            v-if="
                isFeatureActive('pickup') ||
                (isFeatureActive('permits') && activePermit)
            "
            class="grid grid-cols-1 gap-3"
            :class="
                isFeatureActive('pickup') &&
                isFeatureActive('permits') &&
                activePermit
                    ? 'lg:grid-cols-12'
                    : ''
            "
        >
            <!-- Digital Pickup Live Banner -->
            <div
                v-if="isFeatureActive('pickup')"
                :class="
                    isFeatureActive('permits') && activePermit
                        ? 'lg:col-span-7'
                        : ''
                "
            >
                <!-- Jika sudah ada pickup hari ini -->
                <Link
                    v-if="todayPickup"
                    href="/pickup"
                    class="group flex flex-col justify-between gap-3 rounded-2xl border p-4 shadow-xs transition-all sm:flex-row sm:items-center"
                    :class="{
                        'border-amber-500/40 bg-amber-500/10 hover:border-amber-500/70':
                            todayPickup.status === 'called',
                        'border-cyan-500/35 bg-cyan-500/10 hover:border-cyan-500/60':
                            todayPickup.status === 'pending',
                        'border-emerald-500/35 bg-emerald-500/10 hover:border-emerald-500/60':
                            todayPickup.status === 'completed',
                    }"
                >
                    <div class="flex items-start gap-3 sm:items-center">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white shadow-sm"
                            :class="{
                                'animate-pulse bg-amber-500':
                                    todayPickup.status === 'called',
                                'bg-cyan-600': todayPickup.status === 'pending',
                                'bg-emerald-600':
                                    todayPickup.status === 'completed',
                            }"
                        >
                            <Radio
                                v-if="todayPickup.status === 'called'"
                                class="h-5 w-5"
                            />
                            <CheckCircle2
                                v-else-if="todayPickup.status === 'completed'"
                                class="h-5 w-5"
                            />
                            <Car v-else class="h-5 w-5" />
                        </div>
                        <div class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-xs font-extrabold tracking-wide uppercase"
                                    :class="{
                                        'text-amber-700 dark:text-amber-300':
                                            todayPickup.status === 'called',
                                        'text-cyan-700 dark:text-cyan-300':
                                            todayPickup.status === 'pending',
                                        'text-emerald-700 dark:text-emerald-300':
                                            todayPickup.status === 'completed',
                                    }"
                                >
                                    {{
                                        todayPickup.status === 'called'
                                            ? 'Dipanggil ke Area Penjemputan!'
                                            : todayPickup.status_label
                                    }}
                                </span>
                                <span
                                    v-if="
                                        todayPickup.status === 'called' &&
                                        todayPickup.called_at
                                    "
                                    class="rounded-full bg-amber-500/20 px-2 py-0.5 font-mono text-[10px] font-bold text-amber-800 dark:text-amber-200"
                                >
                                    Pukul {{ todayPickup.called_at }}
                                </span>
                                <span
                                    v-else-if="
                                        todayPickup.status === 'completed' &&
                                        todayPickup.completed_at
                                    "
                                    class="rounded-full bg-emerald-500/20 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-800 dark:text-emerald-200"
                                >
                                    Selesai {{ todayPickup.completed_at }}
                                </span>
                            </div>
                            <p class="text-xs text-foreground/85">
                                <span class="font-semibold">{{
                                    todayPickup.method_label
                                }}</span>
                                <template v-if="todayPickup.picker_name">
                                    &bull; Penjemput:
                                    {{ todayPickup.picker_name }}</template
                                >
                                <template v-if="todayPickup.pickup_time_limit">
                                    &bull; Estimasi:
                                    {{
                                        todayPickup.pickup_time_limit
                                    }}</template
                                >
                            </p>
                        </div>
                    </div>
                    <span
                        class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-foreground transition-transform group-hover:translate-x-0.5"
                    >
                        <span>Kelola Penjemputan</span>
                        <ArrowUpRight class="h-4 w-4" />
                    </span>
                </Link>

                <!-- Jika belum mengajukan penjemputan hari ini -->
                <div
                    v-else
                    class="flex flex-col justify-between gap-3 rounded-2xl border border-emerald-500/25 bg-emerald-500/5 p-3.5 sm:flex-row sm:items-center sm:px-4"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600/15 text-emerald-600 dark:text-emerald-400"
                        >
                            <Car class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-foreground">
                                Penjemputan Pulang Hari Ini
                            </p>
                            <p class="text-[11px] text-muted-foreground">
                                Kirim informasi penjemput agar sekolah
                                menyiapkan ananda di area penjemputan.
                            </p>
                        </div>
                    </div>
                    <Link
                        href="/pickup"
                        class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-emerald-700"
                    >
                        <span>Kirim Info Jemput</span>
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                </div>
            </div>

            <!-- Surat Izin Aktif (jika ada izin berjalan / pending) -->
            <Link
                v-if="isFeatureActive('permits') && activePermit"
                href="/permits"
                :class="isFeatureActive('pickup') ? 'lg:col-span-5' : ''"
                class="flex items-center justify-between gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/5 p-4 shadow-xs transition-all hover:border-amber-500/60"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <div
                        class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400"
                    >
                        <FileCheck2 class="h-4 w-4" />
                    </div>
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span
                                class="truncate text-xs font-bold text-foreground"
                                >{{ activePermit.type_label }}</span
                            >
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="{
                                    'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400':
                                        activePermit.status === 'approved',
                                    'bg-amber-500/15 text-amber-600 dark:text-amber-400':
                                        activePermit.status === 'pending',
                                    'bg-rose-500/15 text-rose-600 dark:text-rose-400':
                                        activePermit.status === 'rejected',
                                }"
                            >
                                {{ activePermit.status_label }}
                            </span>
                        </div>
                        <p class="truncate text-[11px] text-muted-foreground">
                            {{ activePermit.start_date }} -
                            {{ activePermit.end_date }} &bull;
                            {{ activePermit.reason }}
                        </p>
                    </div>
                </div>
                <ArrowUpRight class="h-4 w-4 shrink-0 text-muted-foreground" />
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
                class="group flex cursor-pointer items-center gap-2.5 rounded-2xl border bg-card p-3 shadow-xs transition-all active:scale-95 sm:gap-3"
                :class="tile.border"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br text-white shadow-md transition-transform group-hover:scale-105"
                    :class="[tile.gradient, tile.shadow]"
                >
                    <component :is="tile.icon" class="h-5 w-5 stroke-[2.2]" />
                </div>
                <div class="min-w-0">
                    <div
                        class="truncate text-xs font-bold text-foreground transition-colors"
                        :class="tile.hoverText"
                    >
                        {{ tile.title }}
                    </div>
                    <div class="truncate text-[10px] text-muted-foreground">
                        {{ tile.subtitle }}
                    </div>
                </div>
            </Link>
        </div>

        <!-- 4. Quick Metric Cards (3 Kartu Real-Time) -->
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
            <!-- Kartu 1: Presensi Kehadiran Hari Ini & Rekap Bulan -->
            <Link
                v-if="isFeatureActive('attendance')"
                href="/attendance"
                class="flex flex-col justify-between space-y-2.5 rounded-2xl border bg-card p-4 shadow-xs transition-colors hover:border-emerald-500/40"
                :class="{
                    'border-emerald-500/30': todayAttendance.status === 'hadir',
                    'border-amber-500/30': ['pending', 'sakit'].includes(
                        todayAttendance.status,
                    ),
                    'border-blue-500/30': todayAttendance.status === 'izin',
                    'border-rose-500/30': todayAttendance.status === 'alpha',
                    'border-border/80': todayAttendance.status === 'unrecorded',
                }"
            >
                <div class="flex items-center justify-between text-xs">
                    <span
                        class="flex items-center gap-1.5 text-[11px] font-semibold text-foreground"
                    >
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="{
                                'animate-pulse bg-emerald-500':
                                    todayAttendance.status === 'hadir',
                                'bg-amber-500': ['pending', 'sakit'].includes(
                                    todayAttendance.status,
                                ),
                                'bg-blue-500':
                                    todayAttendance.status === 'izin',
                                'bg-rose-500':
                                    todayAttendance.status === 'alpha',
                                'bg-slate-400':
                                    todayAttendance.status === 'unrecorded',
                            }"
                        ></span>
                        Presensi Hari Ini
                    </span>
                    <span
                        class="text-[10px] font-medium text-muted-foreground"
                        >{{ monthlyAttendance.month_label }}</span
                    >
                </div>
                <div>
                    <span
                        class="block text-lg font-bold tracking-tight text-foreground sm:text-xl"
                    >
                        {{ todayAttendance.status_label }}
                    </span>
                    <p
                        class="mt-0.5 truncate text-[11px] text-muted-foreground"
                    >
                        {{ todayAttendance.note }}
                    </p>
                </div>
                <div
                    class="flex items-center justify-between gap-2 border-t border-border/40 pt-2 text-[10px] text-muted-foreground"
                >
                    <div class="flex items-center gap-2 font-semibold">
                        <span class="text-emerald-600 dark:text-emerald-400"
                            >{{ monthlyAttendance.hadir }} Hadir</span
                        >
                        <span>&bull;</span>
                        <span>{{ monthlyAttendance.sakit }} S</span>
                        <span>{{ monthlyAttendance.izin }} I</span>
                        <span
                            v-if="monthlyAttendance.alpha > 0"
                            class="text-rose-500"
                            >{{ monthlyAttendance.alpha }} A</span
                        >
                    </div>
                    <span class="max-w-[120px] shrink-0 truncate">{{
                        todayAttendance.recorded_by
                    }}</span>
                </div>
            </Link>

            <!-- Kartu 2 (Khusus PAUD): Tumbuh Kembang DDTK Ananda -->
            <Link
                v-if="isPaud && isFeatureActive('ddtk')"
                href="/growth/ddtk"
                class="flex flex-col justify-between space-y-2.5 rounded-2xl border border-cyan-500/25 bg-card p-4 shadow-xs transition-colors hover:border-cyan-500/50"
            >
                <div class="flex items-center justify-between text-xs">
                    <span
                        class="flex items-center gap-1.5 text-[11px] font-semibold text-cyan-800 dark:text-cyan-300"
                    >
                        <HeartPulse class="h-3.5 w-3.5 text-cyan-500" />
                        Tumbuh Kembang (DDTK)
                    </span>
                    <span
                        v-if="ddtk"
                        class="text-[10px] font-medium text-muted-foreground"
                        >{{ ddtk.last_check }}</span
                    >
                </div>

                <div v-if="ddtk">
                    <div class="flex items-baseline gap-3">
                        <span
                            class="text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ ddtk.height }}</span
                        >
                        <span class="text-xs font-medium text-muted-foreground"
                            >&bull;</span
                        >
                        <span
                            class="text-lg font-bold tracking-tight text-foreground sm:text-xl"
                            >{{ ddtk.weight }}</span
                        >
                    </div>
                    <p
                        class="mt-0.5 truncate text-[11px] text-muted-foreground"
                    >
                        <template v-if="ddtk.head_circumference"
                            >Lingkar Kepala {{ ddtk.head_circumference }} &bull;
                        </template>
                        {{ ddtk.notes }}
                    </p>
                </div>
                <div v-else>
                    <span class="block text-base font-bold text-foreground"
                        >Belum Ada Pengukuran</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Rekam tinggi, berat, dan lingkar kepala ananda belum
                        diinput.
                    </p>
                </div>

                <div
                    class="flex items-center justify-between border-t border-border/40 pt-2 text-[11px] font-bold text-cyan-600 dark:text-cyan-400"
                >
                    <span>Lihat Grafik & Riwayat DDTK</span>
                    <ArrowUpRight class="h-3.5 w-3.5" />
                </div>
            </Link>

            <!-- Kartu 2 (Khusus SD & SMP): Rekap Evaluasi CBT -->
            <Link
                v-if="!isPaud && isFeatureActive('cbt')"
                href="/academics/cbt"
                class="flex flex-col justify-between space-y-2.5 rounded-2xl border border-indigo-500/25 bg-card p-4 shadow-xs transition-colors hover:border-indigo-500/50"
            >
                <div class="flex items-center justify-between text-xs">
                    <span
                        class="flex items-center gap-1.5 text-[11px] font-semibold text-indigo-800 dark:text-indigo-300"
                    >
                        <FileSpreadsheet class="h-3.5 w-3.5 text-indigo-500" />
                        Evaluasi Nilai CBT
                    </span>
                    <span
                        v-if="recentCbt.length > 0"
                        class="text-[10px] font-medium text-muted-foreground"
                        >{{ recentCbt[0].exam_date }}</span
                    >
                </div>

                <div v-if="recentCbt.length > 0">
                    <div class="flex items-baseline gap-2">
                        <span
                            class="font-mono text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                            >{{ recentCbt[0].score }}</span
                        >
                        <span class="text-xs text-muted-foreground"
                            >/ {{ recentCbt[0].max_score }}</span
                        >
                        <span
                            class="ml-auto rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400"
                        >
                            {{ recentCbt[0].status }}
                        </span>
                    </div>
                    <p
                        class="mt-0.5 truncate text-[11px] text-muted-foreground"
                    >
                        {{ recentCbt[0].subject }} &bull;
                        {{ recentCbt[0].type }}
                    </p>
                </div>
                <div v-else>
                    <span class="block text-base font-bold text-foreground"
                        >Belum Ada Rekap Nilai</span
                    >
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Nilai ujian CBT akan muncul setelah asesmen diterbitkan
                        guru.
                    </p>
                </div>

                <div
                    class="flex items-center justify-between border-t border-border/40 pt-2 text-[11px] font-bold text-indigo-600 dark:text-indigo-400"
                >
                    <span>Buka Daftar Nilai CBT</span>
                    <ArrowUpRight class="h-3.5 w-3.5" />
                </div>
            </Link>

            <!-- Kartu 3: Dokumen e-Rapor Dinamis -->
            <Link
                v-if="isFeatureActive('reports')"
                href="/reports"
                class="flex flex-col justify-between space-y-2.5 rounded-2xl border border-purple-500/25 bg-card p-4 shadow-xs transition-colors hover:border-purple-500/50"
            >
                <div class="flex items-center justify-between text-xs">
                    <span
                        class="flex items-center gap-1.5 text-[11px] font-semibold text-purple-800 dark:text-purple-300"
                    >
                        <GraduationCap class="h-3.5 w-3.5 text-purple-500" />
                        Dokumen e-Rapor
                    </span>
                    <span
                        class="inline-flex items-center rounded-full border border-purple-500/20 bg-purple-500/15 px-2 py-0.5 text-[10px] font-bold text-purple-600 dark:text-purple-400"
                    >
                        {{ reportSummary.semester_label }}
                    </span>
                </div>
                <div>
                    <span
                        class="block text-lg font-bold tracking-tight text-foreground sm:text-xl"
                    >
                        {{ reportSummary.status_label }}
                    </span>
                    <p class="mt-0.5 text-[11px] text-muted-foreground">
                        Tahun Ajaran {{ reportSummary.academic_year }}
                    </p>
                </div>
                <div
                    class="flex items-center justify-between border-t border-border/40 pt-2 text-[11px] font-bold text-purple-600 dark:text-purple-400"
                >
                    <span class="inline-flex items-center gap-1">
                        <ArrowDownToLine class="h-3.5 w-3.5" />
                        {{
                            reportSummary.is_available
                                ? 'Unduh PDF e-Rapor Resmi'
                                : 'Lihat Halaman Rapor Digital'
                        }}
                    </span>
                    <ArrowUpRight class="h-3.5 w-3.5" />
                </div>
            </Link>
        </div>

        <!-- 5. Main Content Columns (Desktop 7:5, Mobile 1-Col) -->
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
            <!-- Kolom Kiri (lg:col-span-7): Jurnal (PAUD) / Nilai CBT (SD-SMP) + Agenda Libur -->
            <div class="space-y-5 lg:col-span-7">
                <!-- KHUSUS PAUD: Jurnal Pembelajaran Multi-Rombel Riil -->
                <div
                    v-if="isPaud && isFeatureActive('journal')"
                    class="space-y-4 rounded-2xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-border/50 pb-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400"
                            >
                                <BookOpen class="h-4 w-4" />
                            </div>
                            <div>
                                <h2
                                    class="text-sm font-bold text-foreground sm:text-base"
                                >
                                    Jurnal Pembelajaran Kelas
                                </h2>
                                <p
                                    class="mt-0.5 text-[11px] text-muted-foreground"
                                >
                                    <template v-if="activePaudJournal">
                                        {{ activePaudJournal.date }} &bull;
                                        {{ activePaudJournal.teacher }}
                                    </template>
                                    <template v-else
                                        >Aktivitas pembelajaran & pengasuhan
                                        PAUD</template
                                    >
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/academics/journal"
                            class="inline-flex items-center gap-0.5 text-[11px] font-bold text-blue-600 hover:underline dark:text-blue-400"
                        >
                            <span>Lihat Riwayat</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <!-- Switcher Multi-Rombel jika anak di PAUD punya > 1 kelas (misal KB A1 + TPA 1) -->
                    <div
                        v-if="paudJournals.length > 1"
                        class="flex flex-wrap gap-1.5"
                    >
                        <button
                            v-for="(j, idx) in paudJournals"
                            :key="j.classroom_id"
                            type="button"
                            @click="selectedJournalIdx = idx"
                            class="cursor-pointer rounded-xl border px-3 py-1.5 text-[11px] font-bold transition-colors"
                            :class="
                                selectedJournalIdx === idx
                                    ? 'border-blue-600 bg-blue-600 text-white shadow-xs'
                                    : 'border-border/60 bg-muted/40 text-muted-foreground hover:bg-muted'
                            "
                        >
                            {{ j.classroom_name }} ({{ j.type_label }})
                        </button>
                    </div>

                    <div v-if="activePaudJournal" class="space-y-3.5">
                        <div class="space-y-1">
                            <p
                                class="text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Tema / Topik Pembelajaran
                            </p>
                            <p
                                class="text-xs leading-snug font-semibold text-foreground sm:text-sm"
                            >
                                {{ activePaudJournal.theme }}
                            </p>
                        </div>

                        <div
                            v-if="activePaudJournal.activities.length > 0"
                            class="space-y-1.5"
                        >
                            <p
                                class="text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                            >
                                Catatan Kegiatan Kelas
                            </p>
                            <ul class="space-y-1.5">
                                <li
                                    v-for="(
                                        act, idx
                                    ) in activePaudJournal.activities"
                                    :key="idx"
                                    class="flex items-start gap-2.5 text-xs text-foreground"
                                >
                                    <span
                                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-emerald-500/10 text-[11px] font-bold text-emerald-600 dark:text-emerald-400"
                                        >✓</span
                                    >
                                    <span class="leading-relaxed">{{
                                        act
                                    }}</span>
                                </li>
                            </ul>
                        </div>

                        <div
                            v-if="activePaudJournal.student_condition"
                            class="space-y-0.5 rounded-xl border-l-3 border-amber-500 bg-amber-500/10 p-3.5 text-xs text-foreground"
                        >
                            <p
                                class="text-[11px] font-bold text-amber-900 dark:text-amber-200"
                            >
                                Catatan Kondisi Kelas / Ananda:
                            </p>
                            <p
                                class="text-[11px] leading-relaxed text-amber-950/90 dark:text-amber-100/90"
                            >
                                {{ activePaudJournal.student_condition }}
                            </p>
                        </div>
                    </div>

                    <div v-else class="space-y-1 py-6 text-center">
                        <p class="text-xs font-semibold text-foreground">
                            Belum Ada Jurnal Kelas Terbaru
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Guru/pendamping belum mempublikasikan jurnal
                            kegiatan kelas untuk rombel ananda.
                        </p>
                    </div>
                </div>

                <!-- KHUSUS SD & SMP: Hasil Asesmen Terbaru (CBT) -->
                <div
                    v-else-if="!isPaud && isFeatureActive('cbt')"
                    class="space-y-3.5 rounded-2xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/50 pb-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400"
                            >
                                <FileSpreadsheet class="h-4 w-4" />
                            </div>
                            <div>
                                <h2
                                    class="text-sm font-bold text-foreground sm:text-base"
                                >
                                    Hasil Asesmen Terbaru (CBT)
                                </h2>
                                <p
                                    class="mt-0.5 text-[11px] text-muted-foreground"
                                >
                                    Rekap nilai ujian berbasis komputer ananda
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/academics/cbt"
                            class="inline-flex items-center gap-0.5 text-[11px] font-bold text-indigo-600 hover:underline dark:text-indigo-400"
                        >
                            <span>Lihat Semua</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div
                        v-if="recentCbt && recentCbt.length > 0"
                        class="divide-y divide-border/50"
                    >
                        <div
                            v-for="(cbt, index) in recentCbt"
                            :key="index"
                            class="flex items-center justify-between gap-3 py-2.5 text-xs first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <p
                                    class="truncate font-semibold text-foreground"
                                >
                                    {{ cbt.subject }}
                                </p>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ cbt.type }} &bull; {{ cbt.exam_date }}
                                </p>
                            </div>
                            <div
                                class="flex shrink-0 items-center gap-3 text-right"
                            >
                                <div>
                                    <span
                                        class="font-mono text-sm font-bold text-foreground sm:text-base"
                                        >{{ cbt.score }}</span
                                    >
                                    <span
                                        class="text-[10px] font-normal text-muted-foreground"
                                        >/{{ cbt.max_score }}</span
                                    >
                                </div>
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                    :class="
                                        cbt.score >= 75
                                            ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                            : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'
                                    "
                                >
                                    {{ cbt.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="space-y-1 py-6 text-center">
                        <p class="text-xs font-semibold text-foreground">
                            Belum Ada Rekap Nilai CBT
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Pelaksanaan asesmen digital dijadwalkan berkala oleh
                            pihak sekolah.
                        </p>
                    </div>
                </div>

                <!-- Agenda & Hari Libur Terdekat dari Database Unit -->
                <div
                    v-if="!isAlumni"
                    class="space-y-3 rounded-2xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                >
                    <div
                        class="flex items-center gap-2.5 border-b border-border/50 pb-3"
                    >
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-500/10 text-teal-600 dark:text-teal-400"
                        >
                            <CalendarDays class="h-4 w-4" />
                        </div>
                        <div>
                            <h2
                                class="text-sm font-bold text-foreground sm:text-base"
                            >
                                Kalender & Hari Libur Sekolah
                            </h2>
                            <p class="mt-0.5 text-[11px] text-muted-foreground">
                                Jadwal hari libur terdekat unit
                                {{ studentProfile.unit_label }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="upcomingHolidays && upcomingHolidays.length > 0"
                        class="space-y-2"
                    >
                        <div
                            v-for="holiday in upcomingHolidays"
                            :key="holiday.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-border/50 bg-muted/20 p-3"
                        >
                            <div class="min-w-0">
                                <p
                                    class="truncate text-xs font-semibold text-foreground"
                                >
                                    {{ holiday.name }}
                                </p>
                                <p class="text-[11px] text-muted-foreground">
                                    {{ holiday.date }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full bg-teal-500/15 px-2.5 py-1 text-[10px] font-bold text-teal-700 dark:text-teal-300"
                            >
                                {{
                                    holiday.days_left === 0
                                        ? 'Hari Ini'
                                        : `${holiday.days_left} hari lagi`
                                }}
                            </span>
                        </div>
                    </div>
                    <div v-else class="space-y-1 py-4 text-center">
                        <p class="text-xs font-semibold text-foreground">
                            Kegiatan Belajar Mengajar Normal
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Belum ada jadwal hari libur sekolah terdekat yang
                            tercatat.
                        </p>
                    </div>
                </div>

                <!-- Jejak Pendidikan & Riwayat Kelas (KB -> TK -> SD -> SMP) -->
                <div
                    v-if="academicTimeline && academicTimeline.length > 0"
                    class="space-y-3.5 rounded-2xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                >
                    <div
                        class="flex items-center justify-between gap-2 border-b border-border/50 pb-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400"
                            >
                                <History class="h-4 w-4" />
                            </div>
                            <div>
                                <h2
                                    class="text-sm font-bold text-foreground sm:text-base"
                                >
                                    Jejak Kelas &amp; Riwayat Pendidikan
                                </h2>
                                <p
                                    class="mt-0.5 text-[11px] text-muted-foreground"
                                >
                                    Rekam perjalanan belajar ananda dari tahun
                                    ke tahun
                                </p>
                            </div>
                        </div>
                        <span
                            class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-bold text-muted-foreground"
                        >
                            {{ academicTimeline.length }} Periode
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <div
                            v-for="item in academicTimeline"
                            :key="item.id"
                            class="flex items-start justify-between gap-3 rounded-xl border border-border/60 bg-muted/20 p-3"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <span
                                        class="rounded bg-primary/10 px-1.5 py-0.5 text-[9px] font-extrabold text-primary uppercase"
                                    >
                                        {{ item.unit
                                        }}{{
                                            item.sub_unit
                                                ? ` • ${item.sub_unit}`
                                                : ''
                                        }}
                                    </span>
                                    <span
                                        class="text-xs font-bold text-foreground"
                                    >
                                        {{ item.classroom_name }}
                                    </span>
                                    <span
                                        class="font-mono text-[10px] text-muted-foreground"
                                    >
                                        (TA {{ item.academic_year }})
                                    </span>
                                </div>
                                <p
                                    v-if="item.homeroom_teacher_name"
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    Wali Kelas: {{ item.homeroom_teacher_name }}
                                </p>
                                <p
                                    v-if="item.notes"
                                    class="text-[10px] text-muted-foreground/90"
                                >
                                    {{ item.notes }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="{
                                    'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300':
                                        item.status === 'aktif' ||
                                        item.status === 'naik_kelas',
                                    'bg-amber-500/15 text-amber-700 dark:text-amber-300':
                                        item.status === 'lulus',
                                    'bg-rose-500/15 text-rose-700 dark:text-rose-300':
                                        [
                                            'mutasi',
                                            'mutasi_keluar',
                                            'keluar',
                                        ].includes(item.status),
                                    'bg-muted text-muted-foreground': ![
                                        'aktif',
                                        'naik_kelas',
                                        'lulus',
                                        'mutasi',
                                        'mutasi_keluar',
                                        'keluar',
                                    ].includes(item.status),
                                }"
                            >
                                {{ item.status_label }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (lg:col-span-5): Pengumuman Unit + Kontak Wali Kelas Riil -->
            <div class="space-y-5 lg:col-span-5">
                <!-- Pengumuman Resmi Unit -->
                <div
                    v-if="isFeatureActive('announcements')"
                    class="space-y-3 rounded-2xl border border-border/70 bg-card p-4 shadow-xs sm:p-5"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/50 pb-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400"
                            >
                                <Bell class="h-4 w-4" />
                            </div>
                            <div>
                                <h2
                                    class="text-sm font-bold text-foreground sm:text-base"
                                >
                                    Pengumuman
                                </h2>
                                <p
                                    class="mt-0.5 text-[11px] text-muted-foreground"
                                >
                                    Informasi resmi
                                    {{ studentProfile.unit_label }}
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/announcements"
                            class="inline-flex items-center gap-0.5 text-[11px] font-bold text-amber-600 hover:underline dark:text-amber-400"
                        >
                            <span>Semua</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div
                        v-if="announcements && announcements.length > 0"
                        class="space-y-2.5"
                    >
                        <Link
                            v-for="item in announcements"
                            :key="item.id"
                            href="/announcements"
                            class="block space-y-1 rounded-xl border border-border/50 bg-muted/20 p-3 transition-colors hover:bg-muted/40"
                        >
                            <div
                                class="flex items-center justify-between text-[10px] text-muted-foreground"
                            >
                                <span
                                    class="rounded-md bg-muted px-2 py-0.5 font-bold text-foreground"
                                    >{{ item.category }}</span
                                >
                                <span>{{ item.date }}</span>
                            </div>
                            <p
                                class="text-xs leading-snug font-semibold text-foreground"
                            >
                                {{ item.title }}
                            </p>
                            <p
                                v-if="item.excerpt"
                                class="line-clamp-2 text-[11px] text-muted-foreground"
                            >
                                {{ item.excerpt }}
                            </p>
                        </Link>
                    </div>
                    <div v-else class="space-y-1 py-6 text-center">
                        <p class="text-xs font-semibold text-foreground">
                            Belum Ada Pengumuman
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            Unit sekolah belum menerbitkan pengumuman baru untuk
                            wali murid.
                        </p>
                    </div>
                </div>

                <!-- Kontak Wali Kelas & Pendamping Riil -->
                <div
                    class="space-y-3.5 rounded-2xl border border-emerald-500/25 bg-linear-to-br from-emerald-500/10 via-teal-500/5 to-transparent p-4 shadow-xs sm:p-5"
                >
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white"
                        >
                            <UserCheck class="h-4 w-4" />
                        </div>
                        <div>
                            <h3
                                class="text-xs font-bold text-foreground sm:text-sm"
                            >
                                Wali Kelas & Konsultasi
                            </h3>
                            <p class="text-[11px] text-muted-foreground">
                                Koordinasi langsung dengan pengampu kelas ananda
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="homeroomContacts && homeroomContacts.length > 0"
                        class="space-y-2.5"
                    >
                        <div
                            v-for="teacher in homeroomContacts"
                            :key="teacher.id"
                            class="flex items-center justify-between gap-2.5 rounded-xl border border-border/60 bg-card/80 p-3"
                        >
                            <div class="min-w-0">
                                <p
                                    class="truncate text-xs font-bold text-foreground"
                                >
                                    {{ teacher.name }}
                                </p>
                                <p
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    {{ teacher.role }}
                                </p>
                            </div>

                            <a
                                v-if="teacher.wa_url"
                                :href="teacher.wa_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white shadow-xs transition-colors hover:bg-emerald-700"
                            >
                                <MessageCircle class="h-3.5 w-3.5" />
                                <span>Chat WA</span>
                            </a>
                            <span
                                v-else
                                class="shrink-0 text-[10px] text-muted-foreground italic"
                            >
                                Via Admin Unit
                            </span>
                        </div>
                    </div>

                    <a
                        v-if="schoolContact.wa_url"
                        :href="schoolContact.wa_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-xl border border-emerald-600/30 bg-card px-3.5 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-600 hover:text-white dark:text-emerald-300"
                    >
                        <Phone class="h-3.5 w-3.5" />
                        <span>Hubungi Tata Usaha {{ schoolContact.name }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
