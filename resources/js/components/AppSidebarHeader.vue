<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ChildSwitcher from '@/components/ChildSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between border-b border-sidebar-border/70 px-4 md:px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 bg-background/80 backdrop-blur sticky top-0 z-30"
    >
        <div class="flex items-center gap-2 min-w-0">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" class="hidden sm:flex" />
            </template>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            <!-- Tombol Switcher Dark / Light Mode -->
            <ThemeToggle />

            <!-- Multi-Child Switcher untuk Wali Murid -->
            <ChildSwitcher />
        </div>
    </header>
</template>
