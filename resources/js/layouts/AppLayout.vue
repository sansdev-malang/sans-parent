<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import MobileLayout from '@/layouts/MobileLayout.vue';
import PwaInstallPrompt from '@/components/PwaInstallPrompt.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
const isMobileUi = computed(() => (page.props as any).uiMode === 'mobile');
</script>

<template>
    <MobileLayout v-if="isMobileUi" :breadcrumbs="breadcrumbs">
        <slot />
    </MobileLayout>
    <AppLayout v-else :breadcrumbs="breadcrumbs">
        <slot />
    </AppLayout>
    <PwaInstallPrompt />
</template>
