<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ChildSwitcher from '@/components/ChildSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { Auth, BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage<{ auth: Auth }>();
const isAdmin = computed(() => Boolean(page.props.auth?.isAdmin));
const isImpersonating = computed(() => Boolean(page.props.auth?.isImpersonating));
const showChildSwitcher = computed(() => !isAdmin.value || isImpersonating.value);
const mobileHomeHref = computed(() => (isAdmin.value && !isImpersonating.value ? '/admin/dashboard' : '/dashboard'));
</script>

<template>
    <header
        class="flex h-15 sm:h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-3 sm:px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 bg-background/80 backdrop-blur sticky top-0 z-30"
    >
        <div class="flex items-center gap-2 sm:gap-2.5 min-w-0 flex-1">
            <!-- Sidebar Trigger (Desktop Only, di mobile navigasi menu diwakilkan Bottom Nav) -->
            <SidebarTrigger class="-ml-1 hidden md:flex" />

            <!-- Logo di Mobile (Identik dengan Logo Sidebar Desktop) -->
            <Link :href="mobileHomeHref" class="flex items-center md:hidden min-w-0 max-w-full">
                <AppLogo />
            </Link>

            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" class="hidden sm:flex" />
            </template>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
            <!-- Tombol Switcher Dark / Light Mode -->
            <ThemeToggle />

            <!-- Multi-Child Switcher hanya untuk Wali Murid atau Admin yang sedang Impersonate -->
            <ChildSwitcher v-if="showChildSwitcher" />
        </div>
    </header>
</template>
