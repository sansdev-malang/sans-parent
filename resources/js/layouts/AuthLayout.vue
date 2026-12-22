<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';
import MobileAuthLayout from '@/layouts/MobileAuthLayout.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const isMobileUi = computed(() => (page.props as any).uiMode === 'mobile');
</script>

<template>
    <MobileAuthLayout v-if="isMobileUi">
        <div v-if="title" class="pb-1">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                {{ title }}
            </h2>
            <p
                v-if="description"
                class="mt-0.5 text-[11px] text-slate-500 dark:text-zinc-400"
            >
                {{ description }}
            </p>
        </div>
        <slot />
    </MobileAuthLayout>
    <AuthLayout v-else :title="title" :description="description">
        <slot />
    </AuthLayout>
</template>
