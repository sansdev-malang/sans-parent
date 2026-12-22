<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Terang' },
    { value: 'dark', Icon: Moon, label: 'Gelap' },
    { value: 'system', Icon: Monitor, label: 'Ikuti Perangkat' },
] as const;
</script>

<template>
    <div
        class="inline-flex flex-wrap gap-1.5 rounded-xl border border-border/60 bg-muted/60 p-1.5"
    >
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            @click="updateAppearance(value)"
            :class="[
                'flex cursor-pointer items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition-all',
                appearance === value
                    ? 'border border-border/70 bg-background text-foreground shadow-xs'
                    : 'text-muted-foreground hover:bg-background/50 hover:text-foreground',
            ]"
        >
            <component :is="Icon" class="h-4 w-4" />
            <span>{{ label }}</span>
        </button>
    </div>
</template>
