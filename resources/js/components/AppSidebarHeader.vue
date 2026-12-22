<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Smartphone } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ChildSwitcher from '@/components/ChildSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { Auth, BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage<{ auth: Auth }>();
const isAdmin = computed(() => Boolean(page.props.auth?.isAdmin));
const isImpersonating = computed(() =>
    Boolean(page.props.auth?.isImpersonating),
);
const showChildSwitcher = computed(
    () => !isAdmin.value || isImpersonating.value,
);
const mobileHomeHref = computed(() =>
    isAdmin.value && !isImpersonating.value ? '/admin/dashboard' : '/dashboard',
);
const currentPath = computed(() => (page.url || '').split('?')[0]);
const isMobileHome = computed(
    () =>
        currentPath.value === '/' || currentPath.value === mobileHomeHref.value,
);

const mobileTitle = computed(() => {
    const items = props.breadcrumbs || [];
    if (items.length > 0) {
        return items[items.length - 1].title;
    }
    if (currentPath.value.startsWith('/admin/students'))
        return 'Data Siswa & Wali';
    if (currentPath.value.startsWith('/admin/settings')) return 'Modul Portal';
    if (currentPath.value.startsWith('/admin/announcements'))
        return 'Broadcast Info';
    if (currentPath.value.startsWith('/admin/system-settings'))
        return 'Branding & Identitas';
    if (currentPath.value.startsWith('/admin/school-units'))
        return 'Unit Sekolah';
    if (currentPath.value.startsWith('/admin/database-connections'))
        return 'Koneksi Database';
    if (currentPath.value.startsWith('/admin/users'))
        return 'Admin & Hak Akses';
    if (currentPath.value.startsWith('/admin/helpdesk-contacts'))
        return 'Kontak Helpdesk';
    if (currentPath.value.startsWith('/attendance')) return 'Presensi Harian';
    if (currentPath.value.startsWith('/pickup')) return 'Digital Pickup';
    if (currentPath.value.startsWith('/reports')) return 'Rapor Digital';
    if (currentPath.value.startsWith('/student/dossier'))
        return 'Buku Induk Siswa';
    if (currentPath.value.startsWith('/permits')) return 'Surat Izin Digital';
    if (currentPath.value.startsWith('/canteen')) return 'Kantin & Saku';
    if (currentPath.value.startsWith('/academics/journal'))
        return 'Jurnal Belajar';
    if (currentPath.value.startsWith('/academics/cbt')) return 'Evaluasi & CBT';
    if (currentPath.value.startsWith('/growth/ddtk')) return 'Tumbuh Kembang';
    if (currentPath.value.startsWith('/announcements')) return 'Pengumuman';
    if (currentPath.value.startsWith('/settings')) return 'Pengaturan Akun';
    return 'Portal SAANS';
});

const mobileSubtitle = computed(() => {
    const student = (page.props.auth as any)?.activeStudent;
    if (showChildSwitcher.value && student?.name) {
        const unit = student.unit ? String(student.unit).toUpperCase() : '';
        return [student.name, unit].filter(Boolean).join(' • ');
    }
    if (isAdmin.value) {
        const role = (page.props.auth as any)?.user?.role;
        return role === 'super_admin'
            ? 'Mode Superadmin Yayasan'
            : 'Mode Admin Unit';
    }
    return '';
});

const handleMobileBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
        return;
    }
    router.visit(mobileHomeHref.value);
};
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-15 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 bg-background/85 px-3 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 sm:h-16 sm:px-6"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-2.5">
            <!-- Sidebar Trigger (Desktop Only, di mobile navigasi menu diwakilkan Bottom Nav) -->
            <SidebarTrigger class="-ml-1 hidden md:flex" />

            <!-- Mobile Home Header: Logo di Mobile (Identik dengan Logo Sidebar Desktop) -->
            <Link
                v-if="isMobileHome"
                :href="mobileHomeHref"
                class="flex max-w-full min-w-0 items-center md:hidden"
            >
                <AppLogo />
            </Link>

            <!-- Mobile Subpage Header: Tombol Kembali + Judul Halaman Aktif -->
            <div
                v-else
                class="flex min-w-0 flex-1 items-center gap-2 md:hidden"
            >
                <button
                    type="button"
                    aria-label="Kembali"
                    class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-border/80 bg-muted/40 text-foreground transition hover:bg-muted active:scale-95"
                    @click="handleMobileBack"
                >
                    <ArrowLeft class="h-4 w-4" />
                </button>
                <div class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-sm font-bold text-foreground">
                        {{ mobileTitle }}
                    </div>
                    <div
                        v-if="mobileSubtitle"
                        class="truncate text-[10.5px] text-muted-foreground"
                    >
                        {{ mobileSubtitle }}
                    </div>
                </div>
            </div>

            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs
                    :breadcrumbs="breadcrumbs"
                    class="hidden md:flex"
                />
            </template>
        </div>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
            <!-- Tombol Switch ke Mode Mobile -->
            <a
                href="/ui-mode/mobile"
                title="Buka Tampilan Mobile"
                aria-label="Buka Tampilan Mobile"
                class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-border/70 bg-muted/40 px-2.5 text-xs font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
            >
                <Smartphone
                    class="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400"
                />
                <span class="hidden lg:inline">Mode Mobile</span>
            </a>

            <!-- Tombol Switcher Dark / Light Mode -->
            <ThemeToggle />

            <!-- Multi-Child Switcher hanya untuk Wali Murid atau Admin yang sedang Impersonate -->
            <ChildSwitcher v-if="showChildSwitcher" />
        </div>
    </header>
</template>
