<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
</script>

<template>
    <div class="flex items-center gap-2.5">
        <div class="flex aspect-square size-9 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 via-teal-600 to-emerald-700 text-white shadow-md shadow-emerald-500/25 shrink-0 overflow-hidden">
            <img v-if="settings.app_logo" :src="settings.app_logo" :alt="settings.app_name" class="w-full h-full object-contain p-1" />
            <span v-else class="font-bold text-xs tracking-wider">{{ settings.app_logo_text || 'SAANS' }}</span>
        </div>
        <div class="grid flex-1 text-left min-w-0">
            <span class="truncate text-sm font-bold text-foreground leading-tight">
                {{ settings.app_name || 'SAANS Parent' }}
            </span>
            <span class="truncate text-[10px] text-muted-foreground font-medium flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                <span class="truncate">{{ settings.foundation_name || 'Sekolah Alam Anak Saleh Malang' }}</span>
            </span>
        </div>
    </div>
</template>
