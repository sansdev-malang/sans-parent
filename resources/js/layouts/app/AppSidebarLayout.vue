<script setup lang="ts">
import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import AdaptivePageSkeleton from '@/components/AdaptivePageSkeleton.vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import LiveChatHelpdesk from '@/components/LiveChatHelpdesk.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import { Toaster } from '@/components/ui/sonner';
import { usePageTransition } from '@/composables/usePageTransition';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const { isNavigating, targetUrl } = usePageTransition();

// Pantau flash message dari controller backend (Inertia session flash)
watch(
    () => (page.props as any).flash,
    (flash) => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
        if (flash?.info) {
            toast.info(flash.info);
        }
        if (flash?.warning) {
            toast.warning(flash.warning);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip pb-20 md:pb-6">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />

            <!-- Adaptive Skeleton saat transisi navigasi instan -->
            <AdaptivePageSkeleton v-if="isNavigating" :target-url="targetUrl" />

            <!-- Konten halaman asli (disembunyikan saat skeleton aktif, fade in halus saat selesai) -->
            <div v-show="!isNavigating" class="animate-in fade-in duration-150">
                <slot />
            </div>
        </AppContent>
        <MobileBottomNav />
        <LiveChatHelpdesk />
        <Toaster rich-colors position="top-right" :close-button="true" />
    </AppShell>
</template>
