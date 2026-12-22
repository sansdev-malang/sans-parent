<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    BookOpen,
    CalendarCheck,
    Car,
    Check,
    ChevronRight,
    Download,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    HeartPulse,
    MessageCircle,
    Users,
} from '@lucide/vue';
import MobileMenuGroups from '@/components/mobile/MobileMenuGroups.vue';
import type { Auth, Student, StudentEnrollment } from '@/types';

const props = defineProps<{
    studentProfile: {
        name: string;
        nickname: string | null;
        nis: string;
        unit: string;
        unit_label: string;
        sub_unit?: string | null;
        academic_year: string;
        photo_url: string | null;
        is_alumni?: boolean;
        status_label?: string;
        dossier_completeness: number;
        classrooms?: Array<{
            id: number | null;
            name: string;
            type: string;
            type_label: string;
            teacher_name?: string | null;
        }>;
    };
    todayPickup: {
        id: number;
        status: string;
        status_label: string;
        method_label: string;
        picker_name: string | null;
    } | null;
    activePermit: {
        id: number;
        type_label: string;
        status_label: string;
        start_date: string;
        end_date: string;
    } | null;
    todayAttendance: {
        date: string;
        status: string;
        status_label: string;
    };
    monthlyAttendance: {
        month_label: string;
        hadir: number;
        izin: number;
        sakit: number;
        alpha: number;
        total: number;
    };
    ddtk: {
        last_check: string;
        height: string;
        weight: string;
    } | null;
    paudJournals: Array<{
        classroom_id: number;
        classroom_name: string;
        type_label?: string;
        date: string;
        theme: string;
        teacher: string;
        activities?: string[];
        student_condition?: string | null;
    }>;
    recentCbt: Array<{
        subject: string;
        type: string;
        score: number;
        max_score: number;
    }>;
    reportSummary: {
        semester_label: string;
        ready_count: number;
        is_available: boolean;
        status_label: string;
    };
    announcements: Array<{
        id: number;
        title: string;
        excerpt: string;
        date: string;
        category: string;
    }>;
    homeroomContacts: Array<{
        id: number;
        name: string;
        role: string;
        wa_url: string | null;
    }>;
    schoolContact: {
        name: string;
        wa_url: string | null;
    };
}>();

const page = usePage<{ auth: Auth }>();
const isPaud = computed(() => props.studentProfile?.unit === 'paud');
const isAlumni = computed(() =>
    Boolean(props.studentProfile?.is_alumni || page.props.auth?.isAlumni),
);
const activeStudent = computed(() => page.props.auth?.activeStudent);
const students = computed<Student[]>(() => page.props.auth?.students || []);
const activeEnrollments = computed<StudentEnrollment[]>(
    () => activeStudent.value?.enrollments || [],
);
const studentClassrooms = computed(
    () => props.studentProfile?.classrooms || [],
);
const activePaudJournal = computed(
    () =>
        props.paudJournals?.[selectedJournalIdx.value] ||
        props.paudJournals?.[0] ||
        null,
);
const portalFeatures = computed(() => page.props.auth?.portalFeatures || null);
const settings = computed(() => (page.props as any).systemSettings || {});
const appName = computed(() => settings.value.app_name || 'SAANS Parent');

const isChildActive = (child: Student) => {
    if (!activeStudent.value) return false;
    if (activeStudent.value.id === child.id) return true;
    return Boolean(
        child.enrollments?.some((e) => e.id === activeStudent.value?.id),
    );
};

const shortChildName = (child: {
    nickname?: string | null;
    name?: string | null;
}) => {
    const rawNick = (child.nickname || '').split('/')[0]?.trim();
    if (rawNick) return rawNick;
    const words = (child.name || '').trim().split(/\s+/).filter(Boolean);
    return words.slice(0, 2).join(' ') || 'Ananda';
};

const formatInitials = (name?: string | null) => {
    const words = (name || '')
        .replace(/[^a-zA-Z0-9\s]/g, ' ')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return (words[0]?.slice(0, 2) || 'AN').toUpperCase();
};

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

const selectedJournalIdx = ref(0);
watch(
    () => props.paudJournals,
    () => {
        selectedJournalIdx.value = 0;
    },
);

const studentInitials = computed(() =>
    formatInitials(props.studentProfile?.name),
);

const attendanceRate = computed(() => {
    const m = props.monthlyAttendance;
    if (!m || !m.total) return 0;
    return Math.min(100, Math.round((m.hadir / m.total) * 100));
});

const isStandalonePwa = computed(() => {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
});

const pwaIconUrl = computed(() => {
    const raw = settings.value.app_favicon || settings.value.app_logo || '';
    const ver = encodeURIComponent(
        String(settings.value.updated_at || raw || '1'),
    );
    return `/pwa-icon/192?v=${ver}`;
});

const triggerPwaInstall = () => {
    const fn = (window as any).__saansShowPwaInstall;
    if (typeof fn === 'function') {
        void fn();
    } else {
        window.dispatchEvent(new CustomEvent('saans-show-pwa-install'));
    }
};

const quickShortcuts = computed(() => {
    const candidates = isPaud.value
        ? [
              {
                  title: 'Jemput',
                  href: '/pickup',
                  featureKey: 'pickup',
                  icon: Car,
                  color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
              },
              {
                  title: 'Presensi',
                  href: '/attendance',
                  featureKey: 'attendance',
                  icon: CalendarCheck,
                  color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
              },
              {
                  title: 'Jurnal',
                  href: '/academics/journal',
                  featureKey: 'journal',
                  icon: BookOpen,
                  color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
              },
              {
                  title: 'Rapor',
                  href: '/reports',
                  featureKey: 'reports',
                  icon: GraduationCap,
                  color: 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400',
              },
          ]
        : [
              {
                  title: 'Jemput',
                  href: '/pickup',
                  featureKey: 'pickup',
                  icon: Car,
                  color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
              },
              {
                  title: 'Presensi',
                  href: '/attendance',
                  featureKey: 'attendance',
                  icon: CalendarCheck,
                  color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
              },
              {
                  title: 'Nilai CBT',
                  href: '/academics/cbt',
                  featureKey: 'cbt',
                  icon: FileSpreadsheet,
                  color: 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400',
              },
              {
                  title: 'Rapor',
                  href: '/reports',
                  featureKey: 'reports',
                  icon: GraduationCap,
                  color: 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400',
              },
          ];

    return candidates
        .filter((c) => !c.featureKey || isFeatureActive(c.featureKey))
        .slice(0, 4);
});
</script>

<template>
    <Head title="Beranda" />

    <div class="space-y-4 p-4">
        <!-- SWITCHER ANAK CEPAT 1-TAP (Khusus Wali dengan >= 2 Anak) -->
        <section v-if="students.length > 1" class="space-y-1.5">
            <div class="flex items-center justify-between px-1">
                <span
                    class="inline-flex items-center gap-1.5 text-[10.5px] font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    <Users
                        class="h-3.5 w-3.5 text-[#009846] dark:text-emerald-400"
                    />
                    <span>Pilih Ananda ({{ students.length }})</span>
                </span>
                <Link
                    href="/settings/profile"
                    class="text-[11px] font-bold text-[#009846] dark:text-emerald-400"
                >
                    Kelola
                </Link>
            </div>
            <div
                class="no-scrollbar flex items-stretch gap-2 overflow-x-auto pb-0.5"
            >
                <button
                    v-for="child in students"
                    :key="child.id"
                    type="button"
                    @click="switchEnrollment(child.id)"
                    class="flex shrink-0 cursor-pointer items-center gap-2.5 rounded-2xl border px-3 py-2 text-left transition-all active:scale-[0.98]"
                    :class="[
                        students.length === 2
                            ? 'min-w-0 flex-1'
                            : 'max-w-[220px] min-w-[165px]',
                        isChildActive(child)
                            ? 'border-[#009846] bg-emerald-50/90 shadow-2xs ring-1 ring-[#009846]/25 dark:border-emerald-500/70 dark:bg-emerald-950/50'
                            : 'border-slate-200/80 bg-white hover:border-[#009846]/40 dark:border-zinc-800 dark:bg-zinc-900',
                    ]"
                >
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#009846]/12 text-[11px] font-extrabold text-[#007a38] dark:bg-emerald-500/20 dark:text-emerald-300"
                    >
                        <img
                            v-if="child.photo_url"
                            :src="child.photo_url"
                            :alt="child.name"
                            class="h-full w-full object-cover"
                        />
                        <span v-else>{{
                            formatInitials(child.name || child.nickname)
                        }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1">
                            <span
                                class="truncate text-xs font-extrabold"
                                :class="
                                    isChildActive(child)
                                        ? 'text-[#007a38] dark:text-emerald-300'
                                        : 'text-slate-800 dark:text-zinc-100'
                                "
                            >
                                {{ shortChildName(child) }}
                            </span>
                            <Check
                                v-if="isChildActive(child)"
                                class="h-3.5 w-3.5 shrink-0 text-[#009846] dark:text-emerald-400"
                            />
                        </div>
                        <div
                            class="truncate text-[10px] font-semibold text-slate-500 dark:text-zinc-400"
                        >
                            {{ String(child.unit || '').toUpperCase() }} &bull;
                            {{ child.classroom || 'Aktif' }}
                        </div>
                    </div>
                </button>
            </div>
        </section>

        <!-- HERO STUDENT SUMMARY CARD (Identik sans-hrd) -->
        <section
            class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg shadow-[#009846]/20 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
        >
            <div
                class="pointer-events-none absolute -top-8 -right-8 h-36 w-36 rounded-full bg-white/10"
            ></div>

            <div class="relative flex items-center justify-between gap-2">
                <span
                    class="truncate text-[10px] font-bold tracking-wider text-emerald-100 uppercase"
                >
                    {{ studentProfile.unit_label }} &bull; TA
                    {{ studentProfile.academic_year }}
                </span>
                <span
                    class="shrink-0 rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold whitespace-nowrap text-white"
                >
                    {{ todayAttendance.status_label }}
                </span>
            </div>

            <div class="relative mt-3 flex items-center gap-3.5">
                <Link
                    href="/student/dossier"
                    class="flex h-16 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-white/25 bg-white/15 shadow-md"
                >
                    <img
                        v-if="studentProfile.photo_url"
                        :src="studentProfile.photo_url"
                        :alt="studentProfile.name"
                        class="h-full w-full object-cover"
                    />
                    <span v-else class="text-lg font-extrabold">{{
                        studentInitials
                    }}</span>
                </Link>
                <div class="min-w-0 flex-1">
                    <h2
                        class="truncate text-base leading-snug font-extrabold text-white"
                    >
                        {{ studentProfile.name }}
                    </h2>
                    <p class="mt-0.5 truncate text-[11px] text-emerald-100/90">
                        NIS {{ studentProfile.nis }}
                        <template v-if="studentProfile.sub_unit">
                            &bull; {{ studentProfile.sub_unit }}</template
                        >
                    </p>
                    <div
                        v-if="studentClassrooms.length > 0"
                        class="mt-2 flex flex-wrap gap-1.5"
                    >
                        <span
                            v-for="(cls, idx) in studentClassrooms"
                            :key="cls.id ?? idx"
                            class="inline-flex items-center gap-1 rounded-full border border-white/15 bg-white/15 px-2 py-0.5 text-[10px] font-bold text-white"
                        >
                            <span>{{ cls.name }}</span>
                            <span
                                v-if="isPaud && cls.type_label"
                                class="font-semibold text-emerald-100/90"
                                >({{ cls.type_label }})</span
                            >
                        </span>
                    </div>
                    <div
                        v-if="activeEnrollments.length > 1"
                        class="mt-1.5 flex flex-wrap gap-1.5"
                    >
                        <button
                            v-for="enr in activeEnrollments"
                            :key="enr.id"
                            type="button"
                            @click="switchEnrollment(enr.id)"
                            class="cursor-pointer rounded-full px-2 py-0.5 text-[10px] font-bold transition"
                            :class="
                                activeStudent?.id === enr.id
                                    ? 'bg-white text-[#007a38]'
                                    : 'bg-white/15 text-white hover:bg-white/25'
                            "
                        >
                            {{ enr.unit.toUpperCase() }}:
                            {{ enr.sub_unit || enr.classroom }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="relative mt-3.5">
                <div
                    class="mb-1 flex items-center justify-between text-[10.5px] font-semibold text-emerald-100"
                >
                    <span>Kehadiran {{ monthlyAttendance.month_label }}</span>
                    <span class="font-mono font-bold text-white">
                        {{
                            monthlyAttendance.total > 0
                                ? `${attendanceRate}%`
                                : 'Belum ada rekap'
                        }}
                    </span>
                </div>
                <div
                    class="h-2 w-full overflow-hidden rounded-full bg-white/20"
                >
                    <div
                        class="h-full rounded-full bg-[#9fe870] transition-all duration-500"
                        :style="{ width: `${attendanceRate}%` }"
                    ></div>
                </div>
            </div>

            <div
                class="relative mt-3.5 grid grid-cols-4 gap-2 border-t border-white/15 pt-3 text-center"
            >
                <div>
                    <span class="block text-[10px] text-emerald-100"
                        >Hadir</span
                    >
                    <span class="font-mono text-sm font-extrabold">{{
                        monthlyAttendance.hadir
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100"
                        >Sakit</span
                    >
                    <span class="font-mono text-sm font-extrabold">{{
                        monthlyAttendance.sakit
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Izin</span>
                    <span class="font-mono text-sm font-extrabold">{{
                        monthlyAttendance.izin
                    }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Alpa</span>
                    <span class="font-mono text-sm font-extrabold">{{
                        monthlyAttendance.alpha
                    }}</span>
                </div>
            </div>
        </section>

        <!-- INSTALL APLIKASI PLAY STORE STYLE -->
        <button
            v-if="!isStandalonePwa"
            type="button"
            @click="triggerPwaInstall"
            class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-2xl border border-dashed border-[#009846]/35 bg-white p-3 text-left shadow-2xs transition-all active:scale-[0.99] dark:bg-zinc-900"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <img
                    :src="pwaIconUrl"
                    :alt="appName"
                    class="h-9 w-9 shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1 dark:border-zinc-700"
                />
                <div class="min-w-0">
                    <p
                        class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                    >
                        Install
                        <span class="text-[#009846] dark:text-emerald-400">{{
                            appName
                        }}</span>
                    </p>
                    <p
                        class="truncate text-[10.5px] text-slate-500 dark:text-zinc-400"
                    >
                        Pantau ananda lebih praktis dari layar utama HP
                    </p>
                </div>
            </div>
            <span
                class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-[#009846] dark:text-emerald-400"
            >
                <Download class="h-3.5 w-3.5" />
                <span>Pasang</span>
            </span>
        </button>

        <!-- LAYANAN CEPAT (MAX 4) -->
        <section v-if="quickShortcuts.length > 0" class="space-y-2.5">
            <h2
                class="px-1 text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                Layanan Cepat
            </h2>
            <div class="grid grid-cols-4 gap-2">
                <Link
                    v-for="item in quickShortcuts"
                    :key="item.href"
                    :href="item.href"
                    class="flex flex-col items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-3 text-center transition-transform active:scale-95 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                        :class="item.color"
                    >
                        <component :is="item.icon" class="h-4 w-4" />
                    </span>
                    <span
                        class="text-[10px] leading-tight font-bold text-slate-700 dark:text-zinc-200"
                    >
                        {{ item.title }}
                    </span>
                </Link>
            </div>
        </section>

        <!-- LIVE STATUS HARI INI (PICKUP / IZIN / RAPOR) -->
        <section
            v-if="todayPickup || activePermit || reportSummary"
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <h2
                class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                Status Terkini
            </h2>

            <Link
                v-if="todayPickup && isFeatureActive('pickup')"
                href="/pickup"
                class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-200/60 bg-emerald-50/70 p-3 dark:border-emerald-900/60 dark:bg-emerald-950/35"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#009846] text-white"
                    >
                        <Car class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                        >
                            Pickup: {{ todayPickup.status_label }}
                        </div>
                        <div
                            class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ todayPickup.method_label }}
                            <template v-if="todayPickup.picker_name">
                                &bull; {{ todayPickup.picker_name }}</template
                            >
                        </div>
                    </div>
                </div>
                <ChevronRight class="h-4 w-4 shrink-0 text-[#009846]" />
            </Link>

            <Link
                v-if="activePermit && isFeatureActive('permits')"
                href="/permits"
                class="flex items-center justify-between gap-3 rounded-2xl border border-amber-200/60 bg-amber-50/70 p-3 dark:border-amber-900/60 dark:bg-amber-950/35"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white"
                    >
                        <FileText class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ activePermit.type_label }} ({{
                                activePermit.status_label
                            }})
                        </div>
                        <div
                            class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ activePermit.start_date }} s/d
                            {{ activePermit.end_date }}
                        </div>
                    </div>
                </div>
                <ChevronRight class="h-4 w-4 shrink-0 text-amber-600" />
            </Link>

            <Link
                v-if="isFeatureActive('reports')"
                href="/reports"
                class="flex items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/90 p-3 dark:border-zinc-800 dark:bg-zinc-950"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400"
                    >
                        <GraduationCap class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                        >
                            Rapor {{ reportSummary.semester_label }}
                        </div>
                        <div
                            class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ reportSummary.status_label }}
                        </div>
                    </div>
                </div>
                <ChevronRight class="h-4 w-4 shrink-0 text-slate-400" />
            </Link>
        </section>

        <!-- GRUP MENU BERKATEGORI (COLLAPSIBLE SEPERTI sans-hrd) -->
        <MobileMenuGroups :collapsible="true" />

        <!-- JURNAL PEMBELAJARAN PER ROMBEL (KHUSUS PAUD - MENDUKUNG > 1 KELAS) -->
        <section
            v-if="isPaud && isFeatureActive('journal')"
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between gap-2">
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Jurnal Kelas Terbaru
                </h2>
                <Link
                    href="/academics/journal"
                    class="inline-flex shrink-0 items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400"
                >
                    <span>Riwayat</span>
                    <ChevronRight class="h-3.5 w-3.5" />
                </Link>
            </div>

            <div
                v-if="paudJournals && paudJournals.length > 1"
                class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5"
            >
                <button
                    v-for="(j, idx) in paudJournals"
                    :key="j.classroom_id"
                    type="button"
                    @click="selectedJournalIdx = idx"
                    class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-[11px] font-bold transition"
                    :class="
                        selectedJournalIdx === idx
                            ? 'bg-[#009846] text-white shadow-2xs'
                            : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
                    "
                >
                    {{ j.classroom_name
                    }}<template v-if="j.type_label">
                        ({{ j.type_label }})</template
                    >
                </button>
            </div>

            <div
                v-if="activePaudJournal"
                class="space-y-2.5 rounded-2xl border border-slate-100 bg-slate-50/90 p-3 dark:border-zinc-800/90 dark:bg-zinc-950"
            >
                <div
                    class="flex items-center justify-between gap-2 text-[10.5px] text-slate-500 dark:text-zinc-400"
                >
                    <span
                        class="truncate font-bold text-[#007a38] dark:text-emerald-300"
                    >
                        {{ activePaudJournal.classroom_name
                        }}<template v-if="activePaudJournal.type_label">
                            &bull; {{ activePaudJournal.type_label }}</template
                        >
                    </span>
                    <span class="shrink-0">{{ activePaudJournal.date }}</span>
                </div>
                <div
                    class="text-xs leading-snug font-extrabold text-slate-900 dark:text-white"
                >
                    {{ activePaudJournal.theme }}
                </div>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Oleh:
                    <strong class="text-slate-700 dark:text-zinc-200">{{
                        activePaudJournal.teacher
                    }}</strong>
                </p>
                <ul
                    v-if="
                        activePaudJournal.activities &&
                        activePaudJournal.activities.length > 0
                    "
                    class="space-y-1 pt-1"
                >
                    <li
                        v-for="(act, idx) in activePaudJournal.activities"
                        :key="idx"
                        class="flex items-start gap-2 text-[11px] text-slate-700 dark:text-zinc-200"
                    >
                        <span
                            class="shrink-0 font-bold text-[#009846] dark:text-emerald-400"
                            >&bull;</span
                        >
                        <span class="leading-relaxed">{{ act }}</span>
                    </li>
                </ul>
                <div
                    v-if="activePaudJournal.student_condition"
                    class="rounded-xl border border-amber-200/70 bg-amber-50/90 p-2.5 text-[11px] text-amber-900 dark:border-amber-800/50 dark:bg-amber-950/35 dark:text-amber-200"
                >
                    {{ activePaudJournal.student_condition }}
                </div>
            </div>
            <div
                v-else
                class="py-3 text-center text-xs text-slate-400 dark:text-zinc-500"
            >
                Belum ada jurnal kelas yang diterbitkan guru/pendamping.
            </div>
        </section>

        <!-- RINGKASAN AKADEMIK / KESEHATAN SESUAI JENJANG -->
        <section
            v-if="isPaud && ddtk && isFeatureActive('ddtk')"
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between">
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Tumbuh Kembang (DDTK)
                </h2>
                <Link
                    href="/growth/ddtk"
                    class="text-[11px] font-bold text-[#009846] dark:text-emerald-400"
                    >Detail</Link
                >
            </div>
            <div class="grid grid-cols-2 gap-2.5 text-center">
                <div
                    class="rounded-2xl border border-slate-100 bg-slate-50 p-3 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="text-[10px] font-bold text-slate-400">
                        Tinggi Badan
                    </div>
                    <div
                        class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ ddtk.height }}
                    </div>
                </div>
                <div
                    class="rounded-2xl border border-slate-100 bg-slate-50 p-3 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="text-[10px] font-bold text-slate-400">
                        Berat Badan
                    </div>
                    <div
                        class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ ddtk.weight }}
                    </div>
                </div>
            </div>
        </section>

        <!-- PENGUMUMAN TERBARU -->
        <section
            v-if="isFeatureActive('announcements')"
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between">
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Pengumuman
                </h2>
                <Link
                    href="/announcements"
                    class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400"
                >
                    <span>Semua</span>
                    <ChevronRight class="h-3.5 w-3.5" />
                </Link>
            </div>
            <div
                v-if="announcements && announcements.length > 0"
                class="space-y-2"
            >
                <Link
                    v-for="ann in announcements.slice(0, 3)"
                    :key="ann.id"
                    href="/announcements"
                    class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-slate-50/90 p-3 dark:border-zinc-800/90 dark:bg-zinc-950"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400"
                    >
                        <Bell class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div
                            class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ ann.title }}
                        </div>
                        <p
                            class="mt-0.5 line-clamp-1 text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ ann.excerpt }}
                        </p>
                        <span class="text-[10px] text-slate-400"
                            >{{ ann.date }} &bull; {{ ann.category }}</span
                        >
                    </div>
                </Link>
            </div>
            <div
                v-else
                class="py-4 text-center text-xs text-slate-400 dark:text-zinc-500"
            >
                Belum ada pengumuman terbaru.
            </div>
        </section>

        <!-- KONTAK WALI KELAS -->
        <section
            v-if="homeroomContacts && homeroomContacts.length > 0"
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <h2
                class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                Wali Kelas &amp; Layanan
            </h2>
            <div class="space-y-2">
                <a
                    v-for="c in homeroomContacts"
                    :key="c.id"
                    :href="c.wa_url || schoolContact?.wa_url || '#'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/90 p-3 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ c.name }}
                        </div>
                        <div
                            class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ c.role }}
                        </div>
                    </div>
                    <span
                        class="inline-flex shrink-0 items-center gap-1 rounded-xl bg-[#009846]/12 px-2.5 py-1.5 text-[11px] font-bold text-[#007a38] dark:text-emerald-300"
                    >
                        <MessageCircle class="h-3.5 w-3.5" />
                        <span>Chat WA</span>
                    </span>
                </a>
            </div>
        </section>
    </div>
</template>
