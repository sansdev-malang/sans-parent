<script setup lang="ts">
import { defineAsyncComponent } from 'vue';

const Welcome = defineAsyncComponent(() => import('@/pages/Welcome.vue'));

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Welcome :status="status" />
</template>
