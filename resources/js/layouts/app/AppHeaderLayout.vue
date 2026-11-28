<script setup lang="ts">
import AdaptivePageSkeleton from '@/components/AdaptivePageSkeleton.vue';
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import { Toaster } from '@/components/ui/sonner';
import { usePageTransition } from '@/composables/usePageTransition';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const { isNavigating, targetUrl } = usePageTransition();
</script>

<template>
    <AppShell variant="header">
        <AppHeader :breadcrumbs="breadcrumbs" />
        <AppContent variant="header">
            <!-- Adaptive Skeleton saat transisi navigasi instan -->
            <AdaptivePageSkeleton v-if="isNavigating" :target-url="targetUrl" />

            <div v-show="!isNavigating" class="animate-in fade-in duration-150">
                <slot />
            </div>
        </AppContent>
        <Toaster />
    </AppShell>
</template>
