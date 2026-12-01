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
    <Head title="Tampilan Aplikasi - Portal Wali Murid" />

    <div class="rounded-2xl border border-border/70 bg-card p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex items-center gap-2.5 pb-4 border-b border-border/50">
            <div class="w-9 h-9 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                <Palette class="w-4.5 h-4.5" />
            </div>
            <div>
                <h2 class="text-sm sm:text-base font-bold text-foreground">Tema Tampilan Aplikasi</h2>
                <p class="text-[11px] text-muted-foreground">
                    Pilih mode warna terang, gelap, atau sesuaikan otomatis dengan tema perangkat HP/komputer Anda.
                </p>
            </div>
        </div>

        <AppearanceTabs />
    </div>
</template>
