<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="flex items-center gap-2.5">
        <div class="flex aspect-square size-9 items-center justify-center rounded-xl bg-linear-to-br from-emerald-500 via-teal-600 to-emerald-700 text-white shadow-md shadow-emerald-500/25 shrink-0">
            <span class="font-bold text-sm tracking-wider">AS</span>
        </div>
        <div class="grid flex-1 text-left min-w-0">
            <span class="truncate text-sm font-bold text-foreground leading-tight">
                SANS Parent
            </span>
            <span class="truncate text-[10px] text-muted-foreground font-medium flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Sekolah Anak Saleh Malang
            </span>
        </div>
    </div>
</template>
