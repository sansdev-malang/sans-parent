<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Home,
    CalendarCheck,
    Car,
    LayoutGrid,
    BookOpen,
    FileSpreadsheet,
    GraduationCap,
    HeartPulse,
    Bell,
    UtensilsCrossed,
    FileText,
    User,
    X,
    ChevronRight,
    Headphones,
    LogOut,
    Sparkles,
    Users,
    Megaphone,
    Sliders,
    Palette,
    Building2,
    Database,
    ShieldCheck,
    PhoneCall,
    Smartphone,
} from '@lucide/vue';
import { useAiAssistant } from '@/composables/useAiAssistant';
import { logout } from '@/routes';

const handleMobileLogout = () => {
    closeMenu();
    router.flushAll();
};

const page = usePage();
const appName = computed(
    () =>
        (page.props as any).systemSettings?.app_name ||
        (page.props as any).name ||
        'Portal Wali Murid',
);
const { openAiChat } = useAiAssistant();
const isMenuSheetOpen = ref(false);

const handleOpenAi = () => {
    closeMenu();
    openAiChat();
};

const currentPath = computed(() => page.url);
const user = computed(() => (page.props.auth as any)?.user);
const activeStudent = computed(() => (page.props.auth as any)?.activeStudent);
const isSuperAdmin = computed(
    () =>
        Boolean((page.props.auth as any)?.isSuperAdmin) ||
        user.value?.role === 'super_admin',
);
const isAdmin = computed(
    () =>
        Boolean((page.props.auth as any)?.isAdmin) ||
        ['super_admin', 'admin'].includes(user.value?.role || ''),
);
const isImpersonating = computed(() =>
    Boolean((page.props.auth as any)?.isImpersonating),
);
const isAdminMode = computed(() => isAdmin.value && !isImpersonating.value);
const userUnit = computed(() =>
    (
        (page.props.auth as any)?.userUnit ||
        user.value?.unit ||
        ''
    ).toUpperCase(),
);
const isAlumni = computed(() => Boolean((page.props.auth as any)?.isAlumni));
const portalFeatures = computed<Record<string, boolean> | null>(
    () => (page.props.auth as any)?.portalFeatures || null,
);
const dailyOperationalKeys = new Set(['pickup', 'permits', 'canteen']);
const isFeatureActive = (key: string) => {
    if (isAlumni.value && dailyOperationalKeys.has(key)) return false;
    return !portalFeatures.value ? true : portalFeatures.value[key] !== false;
};

const isTabActive = (path: string) => {
    if (path === '/dashboard') {
        return currentPath.value === '/dashboard' || currentPath.value === '/';
    }
    return currentPath.value.startsWith(path);
};

const allMenuItems = [
    {
        title: 'Surat Izin Digital',
        description: 'Pengajuan izin sakit & keperluan',
        href: '/permits',
        featureKey: 'permits',
        icon: FileText,
        color: 'text-amber-600 dark:text-amber-400 bg-amber-500/15 dark:bg-amber-500/20',
    },
    {
        title: 'Jurnal Belajar Kelas',
        description: 'Aktivitas harian, pembiasaan & catatan guru',
        href: '/academics/journal',
        featureKey: 'journal',
        icon: BookOpen,
        color: 'text-blue-600 dark:text-blue-400 bg-blue-500/15 dark:bg-blue-500/20',
        onlyFor: ['paud'],
    },
    {
        title: 'Evaluasi & Nilai CBT',
        description: 'Nilai STS, SAS & grafik rata-rata kelas',
        href: '/academics/cbt',
        featureKey: 'cbt',
        icon: FileSpreadsheet,
        color: 'text-indigo-600 dark:text-indigo-400 bg-indigo-500/15 dark:bg-indigo-500/20',
        onlyForNonPaud: true,
    },
    {
        title: 'Tumbuh Kembang',
        description: 'Antropometri TB/BB & kurva WHO',
        href: '/growth/ddtk',
        featureKey: 'ddtk',
        icon: HeartPulse,
        color: 'text-rose-600 dark:text-rose-400 bg-rose-500/15 dark:bg-rose-500/20',
        onlyFor: ['paud'],
    },
    {
        title: 'Rapor Digital',
        description: 'Capaian Kurikulum Merdeka & unduh PDF',
        href: '/reports',
        featureKey: 'reports',
        icon: GraduationCap,
        color: 'text-purple-600 dark:text-purple-400 bg-purple-500/15 dark:bg-purple-500/20',
    },
    {
        title: 'Buku Induk Siswa',
        description: 'Lembar pokok data murid resmi & unduh PDF',
        href: '/student/dossier',
        featureKey: 'dossier',
        icon: FileText,
        color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
    },
    {
        title: 'Pengumuman',
        description: 'Surat edaran resmi & info kegiatan',
        href: '/announcements',
        featureKey: 'announcements',
        icon: Bell,
        color: 'text-amber-600 dark:text-amber-400 bg-amber-500/15 dark:bg-amber-500/20',
    },
    {
        title: 'Profil & Pengaturan Akun',
        description: 'Data diri wali, keamanan & ganti kata sandi',
        href: '/settings/profile',
        icon: User,
        color: 'text-slate-600 dark:text-slate-300 bg-slate-500/15 dark:bg-slate-500/20',
    },
];

const extraMenuItems = computed(() => {
    const unit = (activeStudent.value?.unit || '').toLowerCase();
    return allMenuItems.filter((item: any) => {
        if (item.featureKey && !isFeatureActive(item.featureKey)) {
            return false;
        }
        if (item.onlyFor && !item.onlyFor.includes(unit)) {
            return false;
        }
        if (item.onlyForNonPaud && unit === 'paud') {
            return false;
        }
        return true;
    });
});

const adminMenuItems = computed(() => {
    if (isSuperAdmin.value) {
        return [
            {
                title: 'Dashboard Utama',
                description: 'Ringkasan portal & statistik lintas unit',
                href: '/admin/dashboard',
                icon: LayoutGrid,
                color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
            },
            {
                title: 'Data Siswa & Akun Wali',
                description: 'Kelola akun wali, NIS & impersonate siswa',
                href: '/admin/students',
                icon: Users,
                color: 'text-teal-600 dark:text-teal-400 bg-teal-500/15 dark:bg-teal-500/20',
            },
            {
                title: 'Pengaturan Modul Portal',
                description: 'Aktif/nonaktifkan fitur portal per unit',
                href: '/admin/settings',
                icon: Sliders,
                color: 'text-blue-600 dark:text-blue-400 bg-blue-500/15 dark:bg-blue-500/20',
            },
            {
                title: 'Broadcast Pengumuman',
                description: 'Kirim edaran & info ke wali murid',
                href: '/admin/announcements',
                icon: Megaphone,
                color: 'text-amber-600 dark:text-amber-400 bg-amber-500/15 dark:bg-amber-500/20',
            },
            {
                title: 'Branding & Identitas',
                description: 'Logo, nama aplikasi & identitas yayasan',
                href: '/admin/system-settings',
                icon: Palette,
                color: 'text-pink-600 dark:text-pink-400 bg-pink-500/15 dark:bg-pink-500/20',
            },
            {
                title: 'Unit Sekolah',
                description: 'Kelola unit PAUD, SD & SMP',
                href: '/admin/school-units',
                icon: Building2,
                color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
            },
            {
                title: 'Koneksi Database Unit',
                description: 'Konfigurasi koneksi DB antar unit',
                href: '/admin/database-connections',
                icon: Database,
                color: 'text-cyan-600 dark:text-cyan-400 bg-cyan-500/15 dark:bg-cyan-500/20',
            },
            {
                title: 'Admin & Hak Akses',
                description: 'Kelola akun superadmin & admin unit',
                href: '/admin/users',
                icon: ShieldCheck,
                color: 'text-purple-600 dark:text-purple-400 bg-purple-500/15 dark:bg-purple-500/20',
            },
            {
                title: 'Kontak & Helpdesk',
                description: 'Kontak layanan WhatsApp per unit',
                href: '/admin/helpdesk-contacts',
                icon: PhoneCall,
                color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
            },
            {
                title: 'Profil & Pengaturan Akun',
                description: 'Data diri, keamanan & ganti kata sandi',
                href: '/settings/profile',
                icon: User,
                color: 'text-slate-600 dark:text-slate-300 bg-slate-500/15 dark:bg-slate-500/20',
            },
        ];
    }

    const unitLabel = userUnit.value || 'UNIT';
    return [
        {
            title: `Dashboard Unit (${unitLabel})`,
            description: 'Ringkasan data & aktivitas portal unit',
            href: '/admin/dashboard',
            icon: LayoutGrid,
            color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
        },
        {
            title: 'Data Siswa & Akun Wali',
            description: 'Kelola akun wali, NIS & impersonate siswa',
            href: '/admin/students',
            icon: Users,
            color: 'text-teal-600 dark:text-teal-400 bg-teal-500/15 dark:bg-teal-500/20',
        },
        {
            title: `Pengaturan Portal ${unitLabel}`,
            description: 'Aktif/nonaktifkan modul layanan wali murid',
            href: '/admin/settings',
            icon: Sliders,
            color: 'text-blue-600 dark:text-blue-400 bg-blue-500/15 dark:bg-blue-500/20',
        },
        {
            title: 'Broadcast Pengumuman',
            description: 'Kirim edaran & informasi ke wali murid',
            href: '/admin/announcements',
            icon: Megaphone,
            color: 'text-amber-600 dark:text-amber-400 bg-amber-500/15 dark:bg-amber-500/20',
        },
        {
            title: 'Kontak & Helpdesk',
            description: 'Kontak layanan WhatsApp unit',
            href: '/admin/helpdesk-contacts',
            icon: PhoneCall,
            color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
        },
        {
            title: 'Profil & Pengaturan Akun',
            description: 'Data diri, keamanan & ganti kata sandi',
            href: '/settings/profile',
            icon: User,
            color: 'text-slate-600 dark:text-slate-300 bg-slate-500/15 dark:bg-slate-500/20',
        },
    ];
});

const drawerMenuItems = computed(() =>
    isAdminMode.value ? adminMenuItems.value : extraMenuItems.value,
);

const adminMenuCategories = computed(() => {
    if (isSuperAdmin.value) {
        return [
            {
                title: 'KONTROL PORTAL & SISWA',
                items: [
                    {
                        title: 'Dashboard',
                        href: '/admin/dashboard',
                        icon: LayoutGrid,
                        color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
                    },
                    {
                        title: 'Siswa & Wali',
                        href: '/admin/students',
                        icon: Users,
                        color: 'text-teal-600 dark:text-teal-400 bg-teal-500/15 dark:bg-teal-500/20',
                    },
                    {
                        title: 'Modul Portal',
                        href: '/admin/settings',
                        icon: Sliders,
                        color: 'text-blue-600 dark:text-blue-400 bg-blue-500/15 dark:bg-blue-500/20',
                    },
                    {
                        title: 'Broadcast',
                        href: '/admin/announcements',
                        icon: Megaphone,
                        color: 'text-amber-600 dark:text-amber-400 bg-amber-500/15 dark:bg-amber-500/20',
                    },
                ],
            },
            {
                title: 'SISTEM & KONFIGURASI',
                items: [
                    {
                        title: 'Branding',
                        href: '/admin/system-settings',
                        icon: Palette,
                        color: 'text-pink-600 dark:text-pink-400 bg-pink-500/15 dark:bg-pink-500/20',
                    },
                    {
                        title: 'Unit Sekolah',
                        href: '/admin/school-units',
                        icon: Building2,
                        color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
                    },
                    {
                        title: 'Database',
                        href: '/admin/database-connections',
                        icon: Database,
                        color: 'text-cyan-600 dark:text-cyan-400 bg-cyan-500/15 dark:bg-cyan-500/20',
                    },
                    {
                        title: 'Hak Akses',
                        href: '/admin/users',
                        icon: ShieldCheck,
                        color: 'text-purple-600 dark:text-purple-400 bg-purple-500/15 dark:bg-purple-500/20',
                    },
                    {
                        title: 'Helpdesk',
                        href: '/admin/helpdesk-contacts',
                        icon: PhoneCall,
                        color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
                    },
                    {
                        title: 'Akun Saya',
                        href: '/settings/profile',
                        icon: User,
                        color: 'text-slate-600 dark:text-slate-300 bg-slate-500/15 dark:bg-slate-500/20',
                    },
                ],
            },
        ];
    }

    const unitLabel = userUnit.value || 'UNIT';
    return [
        {
            title: `LAYANAN PORTAL ${unitLabel}`,
            items: [
                {
                    title: 'Dashboard',
                    href: '/admin/dashboard',
                    icon: LayoutGrid,
                    color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
                },
                {
                    title: 'Siswa & Wali',
                    href: '/admin/students',
                    icon: Users,
                    color: 'text-teal-600 dark:text-teal-400 bg-teal-500/15 dark:bg-teal-500/20',
                },
                {
                    title: 'Modul Portal',
                    href: '/admin/settings',
                    icon: Sliders,
                    color: 'text-blue-600 dark:text-blue-400 bg-blue-500/15 dark:bg-blue-500/20',
                },
                {
                    title: 'Broadcast',
                    href: '/admin/announcements',
                    icon: Megaphone,
                    color: 'text-amber-600 dark:text-amber-400 bg-amber-500/15 dark:bg-amber-500/20',
                },
            ],
        },
        {
            title: 'KONTAK & PENGATURAN AKUN',
            items: [
                {
                    title: 'Helpdesk',
                    href: '/admin/helpdesk-contacts',
                    icon: PhoneCall,
                    color: 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 dark:bg-emerald-500/20',
                },
                {
                    title: 'Akun Saya',
                    href: '/settings/profile',
                    icon: User,
                    color: 'text-slate-600 dark:text-slate-300 bg-slate-500/15 dark:bg-slate-500/20',
                },
            ],
        },
    ];
});

const closeMenu = () => {
    isMenuSheetOpen.value = false;
};

const isStandalonePwa = computed(() => {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
});

const triggerPwaInstall = () => {
    closeMenu();
    const fn = (window as any).__saansShowPwaInstall;
    if (typeof fn === 'function') {
        void fn();
    } else {
        window.dispatchEvent(new CustomEvent('saans-show-pwa-install'));
    }
};
</script>

<template>
    <!-- Native App Bottom Navigation Bar -->
    <nav
        aria-label="Navigasi Bawah Layar Mobile"
        class="fixed inset-x-0 bottom-0 z-40 flex h-16 items-center justify-between border-t border-border/80 bg-background/95 px-2 pb-[calc(env(safe-area-inset-bottom,0px)+0.25rem)] shadow-2xl backdrop-blur-xl transition-all md:hidden dark:bg-card/95"
    >
        <!-- Navigasi Bawah Khusus Superadmin & Admin Unit -->
        <template v-if="isAdminMode">
            <Link
                href="/admin/dashboard"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/admin/dashboard')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/admin/dashboard')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <Home
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/admin/dashboard')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Dashboard</span>
            </Link>

            <Link
                href="/admin/students"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/admin/students')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/admin/students')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <Users
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/admin/students')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Siswa &amp; Wali</span>
            </Link>

            <Link
                href="/admin/announcements"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/admin/announcements')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/admin/announcements')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <Megaphone
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/admin/announcements')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Info</span>
            </Link>

            <Link
                href="/admin/settings"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/admin/settings')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/admin/settings')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <Sliders
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/admin/settings')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Modul</span>
            </Link>

            <button
                type="button"
                class="group flex flex-1 cursor-pointer flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isMenuSheetOpen
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="isMenuSheetOpen = !isMenuSheetOpen"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isMenuSheetOpen
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <LayoutGrid
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isMenuSheetOpen
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Menu</span>
            </button>
        </template>

        <!-- Navigasi Bawah Khusus Wali Murid & Mode Impersonate -->
        <template v-else>
            <!-- 1. Beranda -->
            <Link
                href="/dashboard"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/dashboard')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/dashboard')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <Home
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/dashboard')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Beranda</span>
            </Link>

            <!-- 2. Presensi -->
            <Link
                v-if="isFeatureActive('attendance')"
                href="/attendance"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/attendance')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/attendance')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <CalendarCheck
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/attendance')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Presensi</span>
            </Link>

            <!-- 3. Smart Pass (Vibrant Center Action Button) -->
            <Link
                v-if="isFeatureActive('pickup')"
                href="/pickup"
                class="group -mt-5 flex flex-1 flex-col items-center justify-center px-1 py-0.5 transition-all"
                @click="closeMenu"
            >
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-2xl border-2 border-background shadow-lg ring-4 transition-all active:scale-90"
                    :class="[
                        isTabActive('/pickup')
                            ? 'bg-gradient-to-br from-emerald-500 via-teal-600 to-emerald-700 text-white shadow-emerald-500/40 ring-emerald-500/30'
                            : 'bg-gradient-to-br from-emerald-600 to-teal-700 text-white shadow-emerald-950/20 ring-emerald-500/10 hover:scale-105',
                    ]"
                >
                    <Car class="h-6 w-6 stroke-[2.2]" />
                </div>
                <span
                    class="mt-0.5 text-[9.5px] leading-tight font-bold"
                    :class="[
                        isTabActive('/pickup')
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-foreground',
                    ]"
                    >Digital Pickup</span
                >
            </Link>

            <!-- 3B. Fallback Buku Induk saat Pickup tidak aktif (mis. Mode Alumni / Arsip) -->
            <Link
                v-else-if="isFeatureActive('dossier')"
                href="/student/dossier"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/student/dossier')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/student/dossier')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <FileText
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/student/dossier')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Buku Induk</span>
            </Link>

            <!-- 4. Rapor Digital -->
            <Link
                v-if="isFeatureActive('reports')"
                href="/reports"
                class="group flex flex-1 flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isTabActive('/reports')
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="closeMenu"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isTabActive('/reports')
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <GraduationCap
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isTabActive('/reports')
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Rapor</span>
            </Link>

            <!-- 5. Menu Lainnya (Buka Bottom Sheet) -->
            <button
                type="button"
                class="group flex flex-1 cursor-pointer flex-col items-center justify-center px-1 py-1 text-[10px] font-medium transition-all"
                :class="[
                    isMenuSheetOpen
                        ? 'font-bold text-emerald-600 dark:text-emerald-400'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
                @click="isMenuSheetOpen = !isMenuSheetOpen"
            >
                <div
                    class="mb-0.5 flex h-7 w-11 items-center justify-center rounded-full transition-colors"
                    :class="[
                        isMenuSheetOpen
                            ? 'bg-emerald-500/15 dark:bg-emerald-400/15'
                            : '',
                    ]"
                >
                    <LayoutGrid
                        class="h-4.5 w-4.5 transition-transform"
                        :class="[
                            isMenuSheetOpen
                                ? 'scale-105 stroke-[2.25]'
                                : 'stroke-[1.75]',
                        ]"
                    />
                </div>
                <span>Menu</span>
            </button>
        </template>
    </nav>

    <!-- Mobile All-Modules Bottom Sheet Drawer -->
    <Teleport to="body">
        <div
            v-if="isMenuSheetOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex animate-in flex-col justify-end overscroll-contain bg-black/60 backdrop-blur-xs duration-200 fade-in md:hidden"
            @click.self="closeMenu"
        >
            <div
                class="max-h-[85dvh] animate-in space-y-3.5 overflow-y-auto rounded-t-3xl border-t border-border bg-card p-4 pb-[calc(env(safe-area-inset-bottom,0px)+1.5rem)] shadow-2xl duration-250 slide-in-from-bottom sm:p-5"
            >
                <!-- Sheet Drag Handle -->
                <div
                    class="mx-auto -mt-1 h-1 w-10 rounded-full bg-muted-foreground/35"
                ></div>

                <!-- Sheet Header -->
                <div
                    class="flex items-center justify-between border-b border-border/70 pt-1 pb-2"
                >
                    <div>
                        <h3 class="text-sm font-bold text-foreground">
                            {{
                                isAdminMode
                                    ? `Menu Admin ${isSuperAdmin ? 'Yayasan' : userUnit}`
                                    : `Menu ${appName}`
                            }}
                        </h3>
                        <p class="text-xs text-muted-foreground">
                            {{
                                isAdminMode
                                    ? 'Akses cepat pengelolaan sistem & portal unit'
                                    : 'Akses seluruh modul pendidikan Sekolah Anak Saleh'
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Tutup menu"
                        class="cursor-pointer rounded-xl bg-muted/50 p-1.5 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                        @click="closeMenu"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Ringkasan Akun / Siswa Aktif -->
                <div
                    class="flex items-center justify-between gap-3 rounded-2xl border border-border/80 bg-muted/30 p-3 dark:bg-muted/25"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emerald-500/25 bg-emerald-600/15 text-sm font-bold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300"
                        >
                            {{
                                (isAdminMode
                                    ? user?.name
                                    : activeStudent?.name || user?.name || 'W'
                                )
                                    .slice(0, 2)
                                    .toUpperCase()
                            }}
                        </div>
                        <div class="min-w-0">
                            <div
                                class="truncate text-xs font-bold text-foreground"
                            >
                                {{
                                    isAdminMode
                                        ? user?.name || 'Administrator'
                                        : activeStudent?.name ||
                                          user?.name ||
                                          'Wali Murid'
                                }}
                            </div>
                            <div
                                class="truncate text-[11px] text-muted-foreground"
                            >
                                <template v-if="isAdminMode">
                                    {{
                                        isSuperAdmin
                                            ? 'Superadmin Yayasan'
                                            : `Admin Unit ${userUnit}`
                                    }}
                                    • {{ user?.email }}
                                </template>
                                <template v-else-if="activeStudent">
                                    {{
                                        (activeStudent.unit || '').toUpperCase()
                                    }}
                                    {{
                                        activeStudent.classroom
                                            ? `• ${activeStudent.classroom}`
                                            : ''
                                    }}
                                </template>
                                <template v-else>
                                    {{ user?.email || 'Akun Wali Murid' }}
                                </template>
                            </div>
                        </div>
                    </div>
                    <span
                        v-if="isImpersonating"
                        class="shrink-0 rounded-full border border-amber-500/30 bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300"
                    >
                        Simulasi
                    </span>
                </div>

                <!-- Featured Helpdesk Layanan in Mobile Sheet (Wali Murid) -->
                <button
                    v-if="!isAdminMode"
                    type="button"
                    @click="handleOpenAi"
                    class="flex w-full cursor-pointer items-center justify-between rounded-2xl border border-emerald-500/30 bg-linear-to-r from-emerald-500/15 via-teal-500/10 to-emerald-500/5 p-3 text-left shadow-xs transition-all hover:bg-muted/50 active:scale-[0.99]"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs"
                        >
                            <Headphones class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-bold text-foreground"
                                    >Helpdesk Layanan Sekolah</span
                                >
                                <span
                                    class="py-0.2 rounded-full bg-emerald-500/20 px-1.5 text-[9px] font-bold text-emerald-700 dark:text-emerald-300"
                                    >Online</span
                                >
                            </div>
                            <div
                                class="truncate text-[11px] text-muted-foreground"
                            >
                                Bantuan presensi, rapor, jemputan &amp; kendala
                                portal
                            </div>
                        </div>
                    </div>
                    <Sparkles class="h-4 w-4 shrink-0 text-emerald-500" />
                </button>

                <!-- Menu Grid / List -->
                <div v-if="isAdminMode" class="space-y-3 pt-0.5">
                    <div
                        v-for="cat in adminMenuCategories"
                        :key="cat.title"
                        class="space-y-2.5 rounded-2xl border border-border/75 bg-muted/20 p-3 dark:bg-muted/15"
                    >
                        <div
                            class="px-0.5 text-[10.5px] font-extrabold tracking-wider text-muted-foreground uppercase"
                        >
                            {{ cat.title }}
                        </div>
                        <div class="grid grid-cols-4 gap-2">
                            <Link
                                v-for="item in cat.items"
                                :key="item.href"
                                :href="item.href"
                                class="flex flex-col items-center justify-start gap-1.5 rounded-xl px-1 py-2 text-center transition-all active:scale-95"
                                :class="[
                                    isTabActive(item.href)
                                        ? 'bg-emerald-500/12 ring-1 ring-emerald-500/40 dark:bg-emerald-500/18'
                                        : 'hover:bg-muted/50',
                                ]"
                                @click="closeMenu"
                            >
                                <div
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                                    :class="item.color"
                                >
                                    <component
                                        :is="item.icon"
                                        class="h-5 w-5"
                                    />
                                </div>
                                <span
                                    class="line-clamp-2 text-[10.5px] leading-tight font-semibold text-foreground"
                                >
                                    {{ item.title }}
                                </span>
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="grid grid-cols-1 gap-2 pt-0.5">
                    <Link
                        v-for="item in drawerMenuItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex cursor-pointer items-center justify-between rounded-2xl border p-3 transition-all active:scale-[0.99]"
                        :class="[
                            isTabActive(item.href)
                                ? 'border-emerald-500/45 bg-emerald-500/10 shadow-xs dark:bg-emerald-500/15'
                                : 'border-border/75 bg-muted/20 hover:bg-muted/50',
                        ]"
                        @click="closeMenu"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                                :class="item.color"
                            >
                                <component
                                    :is="item.icon"
                                    class="h-4.5 w-4.5"
                                />
                            </div>
                            <div class="min-w-0">
                                <div
                                    class="truncate text-xs font-bold text-foreground"
                                >
                                    {{ item.title }}
                                </div>
                                <div
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    {{ item.description }}
                                </div>
                            </div>
                        </div>
                        <ChevronRight
                            class="h-4 w-4 shrink-0 text-muted-foreground/70"
                        />
                    </Link>
                </div>

                <div class="space-y-2 pt-0.5">
                    <button
                        v-if="!isStandalonePwa"
                        type="button"
                        @click="triggerPwaInstall"
                        class="mt-1 flex w-full cursor-pointer items-center justify-between rounded-2xl border border-emerald-500/30 bg-emerald-500/8 p-3 text-left transition-all hover:bg-emerald-500/15 active:scale-[0.99] dark:bg-emerald-500/12"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400"
                            >
                                <Smartphone class="h-4.5 w-4.5" />
                            </div>
                            <div class="min-w-0">
                                <div
                                    class="text-xs font-bold text-emerald-700 dark:text-emerald-300"
                                >
                                    Pasang Aplikasi di HP
                                </div>
                                <div
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    Install ke layar utama untuk akses cepat
                                </div>
                            </div>
                        </div>
                        <ChevronRight
                            class="h-4 w-4 shrink-0 text-emerald-500"
                        />
                    </button>

                    <Link
                        :href="logout()"
                        method="post"
                        as="button"
                        @click="handleMobileLogout"
                        class="mt-1 flex w-full cursor-pointer items-center justify-between rounded-2xl border border-rose-500/30 bg-rose-500/8 p-3 text-left transition-all hover:bg-rose-500/15 active:scale-[0.99] dark:bg-rose-500/12"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-500/15 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400"
                            >
                                <LogOut class="h-4.5 w-4.5" />
                            </div>
                            <div class="min-w-0">
                                <div
                                    class="text-xs font-bold text-rose-600 dark:text-rose-400"
                                >
                                    Keluar Akun
                                </div>
                                <div
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    Akhiri sesi portal di perangkat ini
                                </div>
                            </div>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-rose-400" />
                    </Link>
                </div>
            </div>
        </div>
    </Teleport>
</template>
