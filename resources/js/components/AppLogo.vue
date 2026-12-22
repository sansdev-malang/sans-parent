<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});

// Deteksi apakah logo berorientasi landscape/horizontal (rasio lebar:tinggi > 1.8)
// agar teks pendamping di sebelahnya proporsional dan tidak terjadi pengulangan merk yang berdesakan
const isWideLogo = ref(false);

const onLogoLoad = (e: Event) => {
    const img = e.target as HTMLImageElement;
    if (img && img.naturalWidth && img.naturalHeight) {
        isWideLogo.value = img.naturalWidth / img.naturalHeight > 1.8;
    }
};
</script>

<template>
    <!-- 1. Kondisi Sidebar Terbuka Penuh (Expanded) -->
    <div
        class="flex w-full min-w-0 items-center gap-2.5 py-1 group-data-[collapsible=icon]:hidden"
    >
        <!-- Logo Image Proporsional -->
        <img
            v-if="settings.app_logo"
            :src="settings.app_logo"
            :alt="settings.app_name"
            @load="onLogoLoad"
            :class="[
                'h-8 w-auto shrink-0 object-contain object-left drop-shadow-xs transition-all select-none sm:h-10',
                isWideLogo
                    ? 'max-w-[105px] sm:max-w-[145px]'
                    : 'max-w-[36px] sm:max-w-[44px]',
            ]"
        />

        <!-- Inisial jika belum ada upload file logo -->
        <div
            v-else
            class="flex h-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 px-2.5 text-sm font-black tracking-tight text-emerald-600 dark:text-emerald-400"
        >
            {{ settings.app_logo_text || 'SAANS' }}
        </div>

        <!-- Teks Portal & Yayasan (Adaptif: Jika logo sudah landscape/lebar berisi merk, tampilkan 'PARENT' agar bersih dan tidak dobel) -->
        <div
            class="grid min-w-0 flex-1 border-l border-border/70 pl-2 text-left"
        >
            <template v-if="isWideLogo">
                <span
                    class="truncate text-xs leading-tight font-black tracking-tight text-foreground uppercase"
                >
                    PARENT
                </span>
                <span
                    class="mt-0.5 truncate text-[9.5px] leading-tight font-medium text-muted-foreground"
                >
                    {{ settings.foundation_name || 'Yayasan Anak Saleh' }}
                </span>
            </template>
            <template v-else>
                <span
                    class="truncate text-xs leading-tight font-black tracking-tight text-foreground"
                >
                    {{ settings.app_name || 'SAANS Parent' }}
                </span>
                <span
                    class="mt-0.5 truncate text-[9.5px] leading-tight font-medium text-muted-foreground"
                >
                    {{ settings.foundation_name || 'Sekolah Alam Anak Saleh' }}
                </span>
            </template>
        </div>
    </div>

    <!-- 2. Kondisi Sidebar Menciut / Mini Icon (Collapsed Icon Mode) -->
    <div
        class="mx-auto hidden size-8 items-center justify-center group-data-[collapsible=icon]:flex"
    >
        <!-- Prioritas 1: Favicon khusus rasio 1:1 -->
        <img
            v-if="settings.app_favicon"
            :src="settings.app_favicon"
            :alt="settings.app_name"
            class="size-6 object-contain select-none"
        />
        <!-- Prioritas 2: Logo jika berformat square -->
        <img
            v-else-if="settings.app_logo && !isWideLogo"
            :src="settings.app_logo"
            :alt="settings.app_name"
            class="size-6 object-contain select-none"
        />
        <!-- Prioritas 3: Badge inisial bersih -->
        <div
            v-else
            class="flex size-7 items-center justify-center rounded-lg bg-emerald-500/15 text-xs font-black text-emerald-600 dark:text-emerald-400"
        >
            {{ (settings.app_logo_text || 'AS').substring(0, 2) }}
        </div>
    </div>
</template>
