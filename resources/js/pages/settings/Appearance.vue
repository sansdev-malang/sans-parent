<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Palette } from '@lucide/vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Tampilan Aplikasi',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Tampilan Aplikasi" />

    <div
        class="space-y-5 rounded-2xl border border-border/70 bg-card p-5 shadow-xs sm:p-6"
    >
        <div class="flex items-center gap-2.5 border-b border-border/50 pb-4">
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400"
            >
                <Palette class="h-4.5 w-4.5" />
            </div>
            <div>
                <h2 class="text-sm font-bold text-foreground sm:text-base">
                    Tema Tampilan Aplikasi
                </h2>
                <p class="text-[11px] text-muted-foreground">
                    Pilih mode warna terang, gelap, atau sesuaikan otomatis
                    dengan tema perangkat HP/komputer Anda.
                </p>
            </div>
        </div>

        <AppearanceTabs />
    </div>
</template>
