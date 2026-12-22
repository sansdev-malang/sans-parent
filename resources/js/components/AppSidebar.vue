<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    LayoutGrid,
    CalendarCheck,
    FileText,
    BookOpen,
    FileSpreadsheet,
    GraduationCap,
    HeartPulse,
    CreditCard,
    Car,
    UtensilsCrossed,
    QrCode,
    Bell,
    Sliders,
    Megaphone,
    Users,
    ShieldCheck,
    Lock,
    Palette,
    Building2,
    Database,
    PhoneCall,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain, { type NavGroup } from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

const page = usePage<{ auth: Auth }>();
const user = computed(() => page.props.auth?.user);
const isSuperAdmin = computed(
    () => page.props.auth?.isSuperAdmin || user.value?.role === 'super_admin',
);
const isAdmin = computed(
    () =>
        page.props.auth?.isAdmin ||
        ['super_admin', 'admin'].includes(user.value?.role || ''),
);
const isImpersonating = computed(() =>
    Boolean(page.props.auth?.isImpersonating),
);
const isAlumni = computed(() => Boolean(page.props.auth?.isAlumni));
const userUnit = computed(() => page.props.auth?.userUnit || user.value?.unit);
const activeStudent = computed(() => page.props.auth?.activeStudent);
const portalFeatures = computed(() => page.props.auth?.portalFeatures || null);

const dailyOperationalKeys = new Set(['pickup', 'permits', 'canteen']);
const isFeatureActive = (key: string) => {
    if (isAlumni.value && dailyOperationalKeys.has(key)) return false;
    if (!portalFeatures.value) return true;
    return portalFeatures.value[key] !== false;
};

const navGroups = computed<NavGroup[]>(() => {
    // 1. Jika Super Admin (dan tidak sedang Impersonate Wali Murid)
    if (isSuperAdmin.value && !isImpersonating.value) {
        return [
            {
                label: 'Dashboard & Eksekutif',
                items: [
                    {
                        title: 'Dashboard Utama',
                        href: '/admin/dashboard',
                        icon: LayoutGrid,
                        color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    },
                ],
            },
            {
                label: 'Sistem & Konfigurasi Yayasan',
                items: [
                    {
                        title: 'Branding & Identitas',
                        href: '/admin/system-settings',
                        icon: Palette,
                        color: 'bg-pink-500/15 text-pink-600 dark:text-pink-400',
                    },
                    {
                        title: 'Unit Sekolah',
                        href: '/admin/school-units',
                        icon: Building2,
                        color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    },
                    {
                        title: 'Koneksi Database Unit',
                        href: '/admin/database-connections',
                        icon: Database,
                        color: 'bg-cyan-500/15 text-cyan-600 dark:text-cyan-400',
                    },
                    {
                        title: 'Admin & Hak Akses',
                        href: '/admin/users',
                        icon: ShieldCheck,
                        color: 'bg-purple-500/15 text-purple-600 dark:text-purple-400',
                    },
                    {
                        title: 'Pengguna Online',
                        href: '/admin/online-users',
                        icon: Activity,
                        color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    },
                ],
            },
            {
                label: 'Layanan Portal (Semua Unit)',
                items: [
                    {
                        title: 'Pengaturan Modul Portal',
                        href: '/admin/settings',
                        icon: Sliders,
                        color: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
                    },
                    {
                        title: 'Broadcast Pengumuman',
                        href: '/admin/announcements',
                        icon: Megaphone,
                        color: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                    },
                    {
                        title: 'Data Siswa & Akun Wali',
                        href: '/admin/students',
                        icon: Users,
                        color: 'bg-teal-500/15 text-teal-600 dark:text-teal-400',
                    },
                    {
                        title: 'Kontak & Helpdesk',
                        href: '/admin/helpdesk-contacts',
                        icon: PhoneCall,
                        color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    },
                ],
            },
        ];
    }

    // 2. Jika Admin Unit (PAUD / SD / SMP) dan tidak sedang Impersonate
    if (isAdmin.value && !isImpersonating.value) {
        const unitName = (userUnit.value || '').toUpperCase();
        return [
            {
                label: 'Dashboard & Eksekutif',
                items: [
                    {
                        title: `Dashboard Unit (${unitName})`,
                        href: '/admin/dashboard',
                        icon: LayoutGrid,
                        color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    },
                ],
            },
            {
                label: `Panel Admin Unit (${unitName})`,
                items: [
                    {
                        title: `Pengaturan Portal ${unitName}`,
                        href: '/admin/settings',
                        icon: Sliders,
                        color: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
                    },
                    {
                        title: 'Broadcast Pengumuman',
                        href: '/admin/announcements',
                        icon: Megaphone,
                        color: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                    },
                    {
                        title: 'Data Siswa & Akun Wali',
                        href: '/admin/students',
                        icon: Users,
                        color: 'bg-teal-500/15 text-teal-600 dark:text-teal-400',
                    },
                    {
                        title: 'Kontak & Helpdesk',
                        href: '/admin/helpdesk-contacts',
                        icon: PhoneCall,
                        color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    },
                ],
            },
        ];
    }

    // 3. Jika Wali Murid Reguler atau Admin sedang Impersonate (Kontekstual per Modul Aktif & Unit)
    const isPaudUnit =
        (activeStudent.value?.unit || '').toLowerCase() === 'paud';

    const primaryItems = [
        {
            title: 'Beranda',
            href: '/dashboard',
            icon: LayoutGrid,
            color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
        },
        ...(isFeatureActive('attendance')
            ? [
                  {
                      title: 'Presensi Kehadiran',
                      href: '/attendance',
                      icon: CalendarCheck,
                      color: 'bg-teal-500/15 text-teal-600 dark:text-teal-400',
                  },
              ]
            : []),
        ...(isFeatureActive('permits')
            ? [
                  {
                      title: 'Surat Izin Digital',
                      href: '/permits',
                      icon: FileText,
                      color: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                  },
              ]
            : []),
    ];

    const academicItems = [
        ...(isPaudUnit && isFeatureActive('journal')
            ? [
                  {
                      title: 'Jurnal Belajar',
                      href: '/academics/journal',
                      icon: BookOpen,
                      color: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
                  },
              ]
            : []),
        ...(!isPaudUnit && isFeatureActive('cbt')
            ? [
                  {
                      title: 'Evaluasi & Nilai CBT',
                      href: '/academics/cbt',
                      icon: FileSpreadsheet,
                      color: 'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
                  },
              ]
            : []),
        ...(isPaudUnit && isFeatureActive('ddtk')
            ? [
                  {
                      title: 'Tumbuh Kembang',
                      href: '/growth/ddtk',
                      icon: HeartPulse,
                      color: 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
                  },
              ]
            : []),
        ...(isFeatureActive('reports')
            ? [
                  {
                      title: 'Rapor Digital',
                      href: '/reports',
                      icon: GraduationCap,
                      color: 'bg-purple-500/15 text-purple-600 dark:text-purple-400',
                  },
              ]
            : []),
    ];

    const serviceItems = [
        ...(isFeatureActive('pickup')
            ? [
                  {
                      title: 'Digital Pickup',
                      href: '/pickup',
                      icon: Car,
                      color: 'bg-cyan-500/15 text-cyan-600 dark:text-cyan-400',
                  },
              ]
            : []),
        ...(isFeatureActive('dossier')
            ? [
                  {
                      title: 'Buku Induk Siswa',
                      href: '/student/dossier',
                      icon: FileText,
                      color: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                  },
              ]
            : []),
        ...(isFeatureActive('announcements')
            ? [
                  {
                      title: 'Pengumuman',
                      href: '/announcements',
                      icon: Bell,
                      color: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                  },
              ]
            : []),
    ];

    return [
        { label: 'Utama & Kehadiran', items: primaryItems },
        ...(academicItems.length > 0
            ? [{ label: 'Akademik & Perkembangan', items: academicItems }]
            : []),
        ...(serviceItems.length > 0
            ? [{ label: 'Layanan Siswa', items: serviceItems }]
            : []),
    ];
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <!-- Sidebar Header: Portal Brand -->
        <SidebarHeader class="p-3 pb-2">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="h-auto rounded-2xl p-1.5 transition-colors hover:bg-muted/50"
                    >
                        <Link
                            :href="
                                isAdmin && !isImpersonating
                                    ? '/admin/dashboard'
                                    : dashboard()
                            "
                        >
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <!-- Sidebar Content: Categorized Colorful Navigation -->
        <SidebarContent class="px-1 py-1">
            <NavMain :groups="navGroups" />
        </SidebarContent>

        <!-- Sidebar Footer: Clean User Profile Menu -->
        <SidebarFooter class="p-3">
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
