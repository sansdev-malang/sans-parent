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
const isAlumni = computed(() => Boolean(props.studentProfile?.is_alumni || page.props.auth?.isAlumni));
const activeStudent = computed(() => page.props.auth?.activeStudent);
const students = computed<Student[]>(() => page.props.auth?.students || []);
const activeEnrollments = computed<StudentEnrollment[]>(() => activeStudent.value?.enrollments || []);
const studentClassrooms = computed(() => props.studentProfile?.classrooms || []);
const activePaudJournal = computed(() => props.paudJournals?.[selectedJournalIdx.value] || props.paudJournals?.[0] || null);
const portalFeatures = computed(() => page.props.auth?.portalFeatures || null);
const settings = computed(() => (page.props as any).systemSettings || {});
const appName = computed(() => settings.value.app_name || 'SAANS Parent');

const isChildActive = (child: Student) => {
    if (!activeStudent.value) return false;
    if (activeStudent.value.id === child.id) return true;
    return Boolean(child.enrollments?.some((e) => e.id === activeStudent.value?.id));
};

const shortChildName = (child: { nickname?: string | null; name?: string | null }) => {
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

const studentInitials = computed(() => formatInitials(props.studentProfile?.name));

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
    const ver = encodeURIComponent(String(settings.value.updated_at || raw || '1'));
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
              { title: 'Jemput', href: '/pickup', featureKey: 'pickup', icon: Car, color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' },
              { title: 'Presensi', href: '/attendance', featureKey: 'attendance', icon: CalendarCheck, color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400' },
              { title: 'Jurnal', href: '/academics/journal', featureKey: 'journal', icon: BookOpen, color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400' },
              { title: 'Rapor', href: '/reports', featureKey: 'reports', icon: GraduationCap, color: 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400' },
          ]
        : [
              { title: 'Jemput', href: '/pickup', featureKey: 'pickup', icon: Car, color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400' },
              { title: 'Presensi', href: '/attendance', featureKey: 'attendance', icon: CalendarCheck, color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400' },
              { title: 'Nilai CBT', href: '/academics/cbt', featureKey: 'cbt', icon: FileSpreadsheet, color: 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400' },
              { title: 'Rapor', href: '/reports', featureKey: 'reports', icon: GraduationCap, color: 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400' },
          ];

    return candidates.filter((c) => !c.featureKey || isFeatureActive(c.featureKey)).slice(0, 4);
});
</script>

<template>
    <Head title="Beranda" />

    <div class="p-4 space-y-4">
        <!-- SWITCHER ANAK CEPAT 1-TAP (Khusus Wali dengan >= 2 Anak) -->
        <section v-if="students.length > 1" class="space-y-1.5">
            <div class="flex items-center justify-between px-1">
                <span class="inline-flex items-center gap-1.5 text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                    <Users class="w-3.5 h-3.5 text-[#009846] dark:text-emerald-400" />
                    <span>Pilih Ananda ({{ students.length }})</span>
                </span>
                <Link href="/settings/profile" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                    Kelola
                </Link>
            </div>
            <div class="flex items-stretch gap-2 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    v-for="child in students"
                    :key="child.id"
                    type="button"
                    @click="switchEnrollment(child.id)"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-2xl border text-left transition-all active:scale-[0.98] shrink-0 cursor-pointer"
                    :class="[
                        students.length === 2 ? 'flex-1 min-w-0' : 'min-w-[165px] max-w-[220px]',
                        isChildActive(child)
                            ? 'bg-emerald-50/90 dark:bg-emerald-950/50 border-[#009846] dark:border-emerald-500/70 shadow-2xs ring-1 ring-[#009846]/25'
                            : 'bg-white dark:bg-zinc-900 border-slate-200/80 dark:border-zinc-800 hover:border-[#009846]/40',
                    ]"
                >
                    <div class="w-8 h-8 rounded-xl overflow-hidden bg-[#009846]/12 dark:bg-emerald-500/20 text-[#007a38] dark:text-emerald-300 font-extrabold text-[11px] flex items-center justify-center shrink-0">
                        <img v-if="child.photo_url" :src="child.photo_url" :alt="child.name" class="w-full h-full object-cover" />
                        <span v-else>{{ formatInitials(child.name || child.nickname) }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1">
                            <span
                                class="text-xs font-extrabold truncate"
                                :class="isChildActive(child) ? 'text-[#007a38] dark:text-emerald-300' : 'text-slate-800 dark:text-zinc-100'"
                            >
                                {{ shortChildName(child) }}
                            </span>
                            <Check v-if="isChildActive(child)" class="w-3.5 h-3.5 text-[#009846] dark:text-emerald-400 shrink-0" />
                        </div>
                        <div class="text-[10px] font-semibold text-slate-500 dark:text-zinc-400 truncate">
                            {{ String(child.unit || '').toUpperCase() }} &bull; {{ child.classroom || 'Aktif' }}
                        </div>
                    </div>
                </button>
            </div>
        </section>

        <!-- HERO STUDENT SUMMARY CARD (Identik sans-hrd) -->
        <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg shadow-[#009846]/20">
            <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-white/10 pointer-events-none"></div>

            <div class="flex items-center justify-between gap-2 relative">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100 truncate">
                    {{ studentProfile.unit_label }} &bull; TA {{ studentProfile.academic_year }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white whitespace-nowrap shrink-0">
                    {{ todayAttendance.status_label }}
                </span>
            </div>

            <div class="flex items-center gap-3.5 relative mt-3">
                <Link
                    href="/student/dossier"
                    class="w-14 h-16 rounded-2xl overflow-hidden bg-white/15 border border-white/25 shrink-0 flex items-center justify-center shadow-md"
                >
                    <img
                        v-if="studentProfile.photo_url"
                        :src="studentProfile.photo_url"
                        :alt="studentProfile.name"
                        class="w-full h-full object-cover"
                    />
                    <span v-else class="text-lg font-extrabold">{{ studentInitials }}</span>
                </Link>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-extrabold leading-snug text-white truncate">
                        {{ studentProfile.name }}
                    </h2>
                    <p class="text-[11px] text-emerald-100/90 mt-0.5 truncate">
                        NIS {{ studentProfile.nis }}
                        <template v-if="studentProfile.sub_unit"> &bull; {{ studentProfile.sub_unit }}</template>
                    </p>
                    <div v-if="studentClassrooms.length > 0" class="flex flex-wrap gap-1.5 mt-2">
                        <span
                            v-for="(cls, idx) in studentClassrooms"
                            :key="cls.id ?? idx"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/15 border border-white/15 text-[10px] font-bold text-white"
                        >
                            <span>{{ cls.name }}</span>
                            <span v-if="isPaud && cls.type_label" class="text-emerald-100/90 font-semibold">({{ cls.type_label }})</span>
                        </span>
                    </div>
                    <div v-if="activeEnrollments.length > 1" class="flex flex-wrap gap-1.5 mt-1.5">
                        <button
                            v-for="enr in activeEnrollments"
                            :key="enr.id"
                            type="button"
                            @click="switchEnrollment(enr.id)"
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold transition cursor-pointer"
                            :class="
                                activeStudent?.id === enr.id
                                    ? 'bg-white text-[#007a38]'
                                    : 'bg-white/15 text-white hover:bg-white/25'
                            "
                        >
                            {{ enr.unit.toUpperCase() }}: {{ enr.sub_unit || enr.classroom }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="relative mt-3.5">
                <div class="flex items-center justify-between text-[10.5px] font-semibold text-emerald-100 mb-1">
                    <span>Kehadiran {{ monthlyAttendance.month_label }}</span>
                    <span class="font-mono font-bold text-white">
                        {{ monthlyAttendance.total > 0 ? `${attendanceRate}%` : 'Belum ada rekap' }}
                    </span>
                </div>
                <div class="w-full h-2 rounded-full bg-white/20 overflow-hidden">
                    <div class="h-full rounded-full bg-[#9fe870] transition-all duration-500" :style="{ width: `${attendanceRate}%` }"></div>
                </div>
            </div>

            <div class="relative grid grid-cols-4 gap-2 mt-3.5 pt-3 border-t border-white/15 text-center">
                <div>
                    <span class="block text-[10px] text-emerald-100">Hadir</span>
                    <span class="text-sm font-extrabold font-mono">{{ monthlyAttendance.hadir }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Sakit</span>
                    <span class="text-sm font-extrabold font-mono">{{ monthlyAttendance.sakit }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Izin</span>
                    <span class="text-sm font-extrabold font-mono">{{ monthlyAttendance.izin }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Alpa</span>
                    <span class="text-sm font-extrabold font-mono">{{ monthlyAttendance.alpha }}</span>
                </div>
            </div>
        </section>

        <!-- INSTALL APLIKASI PLAY STORE STYLE -->
        <button
            v-if="!isStandalonePwa"
            type="button"
            @click="triggerPwaInstall"
            class="w-full flex items-center justify-between gap-3 p-3 rounded-2xl border border-dashed border-[#009846]/35 bg-white dark:bg-zinc-900 active:scale-[0.99] transition-all text-left shadow-2xs cursor-pointer"
        >
            <div class="flex items-center gap-2.5 min-w-0">
                <img
                    :src="pwaIconUrl"
                    :alt="appName"
                    class="w-9 h-9 rounded-xl object-contain bg-white border border-slate-200 dark:border-zinc-700 p-1 shrink-0"
                />
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                        Install <span class="text-[#009846] dark:text-emerald-400">{{ appName }}</span>
                    </p>
                    <p class="text-[10.5px] text-slate-500 dark:text-zinc-400 truncate">
                        Pantau ananda lebih praktis dari layar utama HP
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1 text-xs font-bold text-[#009846] dark:text-emerald-400 shrink-0">
                <Download class="w-3.5 h-3.5" />
                <span>Pasang</span>
            </span>
        </button>

        <!-- LAYANAN CEPAT (MAX 4) -->
        <section v-if="quickShortcuts.length > 0" class="space-y-2.5">
            <h2 class="px-1 text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Layanan Cepat</h2>
            <div class="grid grid-cols-4 gap-2">
                <Link
                    v-for="item in quickShortcuts"
                    :key="item.href"
                    :href="item.href"
                    class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform"
                >
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="item.color">
                        <component :is="item.icon" class="w-4 h-4" />
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">
                        {{ item.title }}
                    </span>
                </Link>
            </div>
        </section>

        <!-- LIVE STATUS HARI INI (PICKUP / IZIN / RAPOR) -->
        <section
            v-if="todayPickup || activePermit || reportSummary"
            class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5"
        >
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Status Terkini</h2>

            <Link
                v-if="todayPickup && isFeatureActive('pickup')"
                href="/pickup"
                class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/35 border border-emerald-200/60 dark:border-emerald-900/60"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-[#009846] text-white flex items-center justify-center shrink-0">
                        <Car class="w-4 h-4" />
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                            Pickup: {{ todayPickup.status_label }}
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                            {{ todayPickup.method_label }}
                            <template v-if="todayPickup.picker_name"> &bull; {{ todayPickup.picker_name }}</template>
                        </div>
                    </div>
                </div>
                <ChevronRight class="w-4 h-4 text-[#009846] shrink-0" />
            </Link>

            <Link
                v-if="activePermit && isFeatureActive('permits')"
                href="/permits"
                class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/35 border border-amber-200/60 dark:border-amber-900/60"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                        <FileText class="w-4 h-4" />
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                            {{ activePermit.type_label }} ({{ activePermit.status_label }})
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                            {{ activePermit.start_date }} s/d {{ activePermit.end_date }}
                        </div>
                    </div>
                </div>
                <ChevronRight class="w-4 h-4 text-amber-600 shrink-0" />
            </Link>

            <Link
                v-if="isFeatureActive('reports')"
                href="/reports"
                class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50/90 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                        <GraduationCap class="w-4 h-4" />
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                            Rapor {{ reportSummary.semester_label }}
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                            {{ reportSummary.status_label }}
                        </div>
                    </div>
                </div>
                <ChevronRight class="w-4 h-4 text-slate-400 shrink-0" />
            </Link>
        </section>

        <!-- GRUP MENU BERKATEGORI (COLLAPSIBLE SEPERTI sans-hrd) -->
        <MobileMenuGroups :collapsible="true" />

        <!-- JURNAL PEMBELAJARAN PER ROMBEL (KHUSUS PAUD - MENDUKUNG > 1 KELAS) -->
        <section
            v-if="isPaud && isFeatureActive('journal')"
            class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3"
        >
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Jurnal Kelas Terbaru</h2>
                <Link href="/academics/journal" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400 shrink-0">
                    <span>Riwayat</span>
                    <ChevronRight class="w-3.5 h-3.5" />
                </Link>
            </div>

            <div v-if="paudJournals && paudJournals.length > 1" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <button
                    v-for="(j, idx) in paudJournals"
                    :key="j.classroom_id"
                    type="button"
                    @click="selectedJournalIdx = idx"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold shrink-0 transition cursor-pointer"
                    :class="
                        selectedJournalIdx === idx
                            ? 'bg-[#009846] text-white shadow-2xs'
                            : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'
                    "
                >
                    {{ j.classroom_name }}<template v-if="j.type_label"> ({{ j.type_label }})</template>
                </button>
            </div>

            <div v-if="activePaudJournal" class="space-y-2.5 p-3 rounded-2xl bg-slate-50/90 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800/90">
                <div class="flex items-center justify-between gap-2 text-[10.5px] text-slate-500 dark:text-zinc-400">
                    <span class="font-bold text-[#007a38] dark:text-emerald-300 truncate">
                        {{ activePaudJournal.classroom_name }}<template v-if="activePaudJournal.type_label"> &bull; {{ activePaudJournal.type_label }}</template>
                    </span>
                    <span class="shrink-0">{{ activePaudJournal.date }}</span>
                </div>
                <div class="text-xs font-extrabold text-slate-900 dark:text-white leading-snug">
                    {{ activePaudJournal.theme }}
                </div>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Oleh: <strong class="text-slate-700 dark:text-zinc-200">{{ activePaudJournal.teacher }}</strong>
                </p>
                <ul v-if="activePaudJournal.activities && activePaudJournal.activities.length > 0" class="space-y-1 pt-1">
                    <li
                        v-for="(act, idx) in activePaudJournal.activities"
                        :key="idx"
                        class="flex items-start gap-2 text-[11px] text-slate-700 dark:text-zinc-200"
                    >
                        <span class="text-[#009846] dark:text-emerald-400 font-bold shrink-0">&bull;</span>
                        <span class="leading-relaxed">{{ act }}</span>
                    </li>
                </ul>
                <div v-if="activePaudJournal.student_condition" class="p-2.5 rounded-xl bg-amber-50/90 dark:bg-amber-950/35 border border-amber-200/70 dark:border-amber-800/50 text-[11px] text-amber-900 dark:text-amber-200">
                    {{ activePaudJournal.student_condition }}
                </div>
            </div>
            <div v-else class="py-3 text-center text-xs text-slate-400 dark:text-zinc-500">
                Belum ada jurnal kelas yang diterbitkan guru/pendamping.
            </div>
        </section>

        <!-- RINGKASAN AKADEMIK / KESEHATAN SESUAI JENJANG -->
        <section
            v-if="isPaud && ddtk && isFeatureActive('ddtk')"
            class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5"
        >
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Tumbuh Kembang (DDTK)</h2>
                <Link href="/growth/ddtk" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Detail</Link>
            </div>
            <div class="grid grid-cols-2 gap-2.5 text-center">
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800">
                    <div class="text-[10px] font-bold text-slate-400">Tinggi Badan</div>
                    <div class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5">{{ ddtk.height }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800">
                    <div class="text-[10px] font-bold text-slate-400">Berat Badan</div>
                    <div class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5">{{ ddtk.weight }}</div>
                </div>
            </div>
        </section>

        <!-- PENGUMUMAN TERBARU -->
        <section
            v-if="isFeatureActive('announcements')"
            class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3"
        >
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengumuman</h2>
                <Link href="/announcements" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                    <span>Semua</span>
                    <ChevronRight class="w-3.5 h-3.5" />
                </Link>
            </div>
            <div v-if="announcements && announcements.length > 0" class="space-y-2">
                <Link
                    v-for="ann in announcements.slice(0, 3)"
                    :key="ann.id"
                    href="/announcements"
                    class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50/90 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800/90"
                >
                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <Bell class="w-4 h-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ ann.title }}</div>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 line-clamp-1 mt-0.5">{{ ann.excerpt }}</p>
                        <span class="text-[10px] text-slate-400">{{ ann.date }} &bull; {{ ann.category }}</span>
                    </div>
                </Link>
            </div>
            <div v-else class="py-4 text-center text-xs text-slate-400 dark:text-zinc-500">
                Belum ada pengumuman terbaru.
            </div>
        </section>

        <!-- KONTAK WALI KELAS -->
        <section
            v-if="homeroomContacts && homeroomContacts.length > 0"
            class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5"
        >
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Wali Kelas &amp; Layanan</h2>
            <div class="space-y-2">
                <a
                    v-for="c in homeroomContacts"
                    :key="c.id"
                    :href="c.wa_url || schoolContact?.wa_url || '#'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50/90 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800"
                >
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ c.name }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ c.role }}</div>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-[#009846]/12 text-[#007a38] dark:text-emerald-300 text-[11px] font-bold shrink-0">
                        <MessageCircle class="w-3.5 h-3.5" />
                        <span>Chat WA</span>
                    </span>
                </a>
            </div>
        </section>
    </div>
</template>
