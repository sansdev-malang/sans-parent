<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Button } from '@/components/ui/button';
import { Moon, Sun } from '@lucide/vue';

const { resolvedAppearance, updateAppearance } = useAppearance();

const toggleTheme = () => {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
};
</script>

<template>
    <Button
        variant="outline"
        size="icon"
        class="h-10 w-10 shrink-0 cursor-pointer rounded-xl border border-border/80 bg-card text-muted-foreground transition-all hover:bg-accent/60 hover:text-foreground"
        :title="
            resolvedAppearance === 'dark'
                ? 'Ganti ke Mode Terang'
                : 'Ganti ke Mode Gelap'
        "
        @click="toggleTheme"
    >
        <Sun
            v-if="resolvedAppearance === 'dark'"
            class="h-4 w-4 text-amber-400 transition-transform"
        />
        <Moon v-else class="h-4 w-4 text-slate-700 transition-transform" />
        <span class="sr-only">Toggle theme</span>
    </Button>
</template>
