<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Palette, ShieldCheck, User } from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
</script>

<template>
    <Head title="Tampilan Aplikasi" />

    <div class="p-4 space-y-4">
        <nav class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <Link :href="editProfile()" class="py-2 rounded-xl text-xs font-bold text-center text-slate-600 dark:text-zinc-300 flex items-center justify-center gap-1">
                <User class="w-3.5 h-3.5" />
                <span>Profil</span>
            </Link>
            <Link :href="editSecurity()" class="py-2 rounded-xl text-xs font-bold text-center text-slate-600 dark:text-zinc-300 flex items-center justify-center gap-1">
                <ShieldCheck class="w-3.5 h-3.5" />
                <span>Keamanan</span>
            </Link>
            <Link :href="editAppearance()" class="py-2 rounded-xl text-xs font-extrabold text-center bg-[#009846] text-white flex items-center justify-center gap-1">
                <Palette class="w-3.5 h-3.5" />
                <span>Tampilan</span>
            </Link>
        </nav>

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="space-y-0.5">
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Tema Tampilan Aplikasi</h2>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Pilih mode terang, gelap, atau ikuti pengaturan otomatis perangkat HP Anda.
                </p>
            </div>
            <AppearanceTabs />
        </section>
    </div>
</template>
