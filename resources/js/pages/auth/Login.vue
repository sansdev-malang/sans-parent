<script setup lang="ts">
import { defineAsyncComponent } from 'vue';

const Welcome = defineAsyncComponent(() => import('@/pages/Welcome.vue'));

defineProps<{
    status?: string;
    canResetPassword?: boolean;
}>();
</script>

<template>
    <Welcome :status="status" :can-reset-password="canResetPassword" />
</template>
