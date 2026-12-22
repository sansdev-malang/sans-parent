<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    Bell,
    BookOpen,
    Building2,
    CalendarCheck,
    Car,
    ChevronDown,
    Database,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    HeartPulse,
    Megaphone,
    Palette,
    PhoneCall,
    ShieldCheck,
    Sliders,
    Users,
    UtensilsCrossed,
} from '@lucide/vue';

interface MenuItem {
    title: string;
    href: string;
    icon: any;
    color: string;
    featureKey?: string;
    onlyFor?: string[];
    onlyForNonPaud?: boolean;
}

interface MenuGroup {
    title: string;
    items: MenuItem[];
}

const props = withDefaults(
    defineProps<{
        collapsible?: boolean;
    }>(),
    {
        collapsible: false,
    },
);

const page = usePage();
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
const isAlumni = computed(() => Boolean((page.props.auth as any)?.isAlumni));
const portalFeatures = computed<Record<string, boolean> | null>(
    () => (page.props.auth as any)?.portalFeatures || null,
);

const dailyOperationalKeys = new Set(['pickup', 'permits', 'canteen']);
const isFeatureActive = (key?: string) => {
    if (!key) return true;
    if (isAlumni.value && dailyOperationalKeys.has(key)) return false;
    return !portalFeatures.value ? true : portalFeatures.value[key] !== false;
};

const expandedGroups = ref<Record<string, boolean>>({});
const toggleGroup = (title: string) => {
    expandedGroups.value[title] = !expandedGroups.value[title];
};

const groups = computed<MenuGroup[]>(() => {
    if (isAdminMode.value) {
        if (isSuperAdmin.value) {
            return [
                {
                    title: 'Manajemen Portal & Siswa',
                    items: [
                        {
                            title: 'Siswa & Wali',
                            href: '/admin/students',
                            icon: Users,
                            color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
                        },
                        {
                            title: 'Unit Sekolah',
                            href: '/admin/school-units',
                            icon: Building2,
                            color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
                        },
                        {
                            title: 'Modul Portal',
                            href: '/admin/settings',
                            icon: Sliders,
                            color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
                        },
                        {
                            title: 'Broadcast',
                            href: '/admin/announcements',
                            icon: Megaphone,
                            color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                        },
                    ],
                },
                {
                    title: 'Pengaturan Sistem',
                    items: [
                        {
                            title: 'Branding',
                            href: '/admin/system-settings',
                            icon: Palette,
                            color: 'bg-pink-50 dark:bg-pink-950/50 text-pink-600 dark:text-pink-400',
                        },
                        {
                            title: 'Database Unit',
                            href: '/admin/database-connections',
                            icon: Database,
                            color: 'bg-cyan-50 dark:bg-cyan-950/50 text-cyan-600 dark:text-cyan-400',
                        },
                        {
                            title: 'Hak Akses',
                            href: '/admin/users',
                            icon: ShieldCheck,
                            color: 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400',
                        },
                        {
                            title: 'User Online',
                            href: '/admin/online-users',
                            icon: Activity,
                            color: 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                        },
                        {
                            title: 'Helpdesk WA',
                            href: '/admin/helpdesk-contacts',
                            icon: PhoneCall,
                            color: 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                        },
                    ],
                },
            ];
        }

        return [
            {
                title: 'Manajemen Portal Unit',
                items: [
                    {
                        title: 'Siswa & Wali',
                        href: '/admin/students',
                        icon: Users,
                        color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
                    },
                    {
                        title: 'Modul Portal',
                        href: '/admin/settings',
                        icon: Sliders,
                        color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
                    },
                    {
                        title: 'Broadcast',
                        href: '/admin/announcements',
                        icon: Megaphone,
                        color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                    },
                    {
                        title: 'Helpdesk WA',
                        href: '/admin/helpdesk-contacts',
                        icon: PhoneCall,
                        color: 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                    },
                ],
            },
        ];
    }

    const unit = String(activeStudent.value?.unit || '').toLowerCase();
    const filterItems = (items: MenuItem[]) =>
        items.filter((item) => {
            if (!isFeatureActive(item.featureKey)) return false;
            if (item.onlyFor && !item.onlyFor.includes(unit)) return false;
            if (item.onlyForNonPaud && unit === 'paud') return false;
            return true;
        });

    const rawGroups: MenuGroup[] = [
        {
            title: 'Layanan Harian',
            items: filterItems([
                {
                    title: 'Presensi',
                    href: '/attendance',
                    featureKey: 'attendance',
                    icon: CalendarCheck,
                    color: 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400',
                },
                {
                    title: 'Digital Pickup',
                    href: '/pickup',
                    featureKey: 'pickup',
                    icon: Car,
                    color: 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400',
                },
                {
                    title: 'Surat Izin',
                    href: '/permits',
                    featureKey: 'permits',
                    icon: FileText,
                    color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                },
            ]),
        },
        {
            title: 'Akademik & Data Murid',
            items: filterItems([
                {
                    title: 'Jurnal Kelas',
                    href: '/academics/journal',
                    featureKey: 'journal',
                    onlyFor: ['paud'],
                    icon: BookOpen,
                    color: 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
                },
                {
                    title: 'Tumbuh Kembang',
                    href: '/growth/ddtk',
                    featureKey: 'ddtk',
                    onlyFor: ['paud'],
                    icon: HeartPulse,
                    color: 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400',
                },
                {
                    title: 'Nilai CBT',
                    href: '/academics/cbt',
                    featureKey: 'cbt',
                    onlyForNonPaud: true,
                    icon: FileSpreadsheet,
                    color: 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400',
                },
                {
                    title: 'Rapor Digital',
                    href: '/reports',
                    featureKey: 'reports',
                    icon: GraduationCap,
                    color: 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400',
                },
                {
                    title: 'Buku Induk',
                    href: '/student/dossier',
                    featureKey: 'dossier',
                    icon: FileText,
                    color: 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                },
            ]),
        },
        {
            title: 'Informasi Sekolah',
            items: filterItems([
                {
                    title: 'Pengumuman',
                    href: '/announcements',
                    featureKey: 'announcements',
                    icon: Bell,
                    color: 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                },
            ]),
        },
    ];

    return rawGroups.filter((g) => g.items.length > 0);
});
</script>

<template>
    <div class="space-y-3">
        <section
            v-for="group in groups"
            :key="group.title"
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between gap-2">
                <h3
                    class="text-[11px] font-extrabold tracking-wider text-slate-400 uppercase dark:text-zinc-400"
                >
                    {{ group.title }}
                </h3>
                <button
                    v-if="props.collapsible && group.items.length > 4"
                    type="button"
                    @click="toggleGroup(group.title)"
                    :aria-expanded="Boolean(expandedGroups[group.title])"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1 text-[11px] font-extrabold text-[#009846] active:opacity-75 dark:text-emerald-400"
                >
                    <span>{{
                        expandedGroups[group.title] ? 'Tutup' : 'Lihat Semua'
                    }}</span>
                    <ChevronDown
                        class="h-3.5 w-3.5 transition-transform duration-200"
                        :class="{ 'rotate-180': expandedGroups[group.title] }"
                    />
                </button>
            </div>

            <div class="grid grid-cols-4 gap-x-2 gap-y-4 text-center">
                <Link
                    v-for="(item, idx) in group.items"
                    v-show="
                        !props.collapsible ||
                        expandedGroups[group.title] ||
                        idx < 4
                    "
                    :key="item.href"
                    :href="item.href"
                    class="flex flex-col items-center gap-1.5 transition-transform active:scale-95"
                >
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl"
                        :class="item.color"
                    >
                        <component :is="item.icon" class="h-5 w-5" />
                    </span>
                    <span
                        class="line-clamp-2 text-[10px] leading-tight font-bold text-slate-700 dark:text-zinc-200"
                    >
                        {{ item.title }}
                    </span>
                </Link>
            </div>
        </section>
    </div>
</template>
