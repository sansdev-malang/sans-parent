<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
</script>

<template>
    <div class="flex items-center gap-2.5 py-0.5">
        <img
            v-if="settings.app_logo"
            :src="settings.app_logo"
            :alt="settings.app_name"
            class="h-8 w-auto max-w-[42px] object-contain drop-shadow-xs shrink-0 select-none"
        />
        <div v-else class="text-primary font-black text-base tracking-tight shrink-0">
            {{ settings.app_logo_text || 'SAANS' }}
        </div>
        <div class="grid flex-1 text-left min-w-0 group-data-[collapsible=icon]:hidden">
            <span class="truncate text-sm font-extrabold text-foreground tracking-tight leading-tight">
                {{ settings.app_name || 'SAANS Parent' }}
            </span>
            <span class="truncate text-[10px] text-muted-foreground font-medium mt-0.5">
                {{ settings.foundation_name || 'Sekolah Alam Anak Saleh' }}
            </span>
        </div>
    </div>
</template>
