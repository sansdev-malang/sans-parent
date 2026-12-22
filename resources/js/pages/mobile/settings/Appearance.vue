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

    <div class="space-y-4 p-4">
        <nav
            class="grid grid-cols-3 gap-1 rounded-2xl border border-slate-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <Link
                :href="editProfile()"
                class="flex items-center justify-center gap-1 rounded-xl py-2 text-center text-xs font-bold text-slate-600 dark:text-zinc-300"
            >
                <User class="h-3.5 w-3.5" />
                <span>Profil</span>
            </Link>
            <Link
                :href="editSecurity()"
                class="flex items-center justify-center gap-1 rounded-xl py-2 text-center text-xs font-bold text-slate-600 dark:text-zinc-300"
            >
                <ShieldCheck class="h-3.5 w-3.5" />
                <span>Keamanan</span>
            </Link>
            <Link
                :href="editAppearance()"
                class="flex items-center justify-center gap-1 rounded-xl bg-[#009846] py-2 text-center text-xs font-extrabold text-white"
            >
                <Palette class="h-3.5 w-3.5" />
                <span>Tampilan</span>
            </Link>
        </nav>

        <section
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="space-y-0.5">
                <h2
                    class="text-sm font-extrabold text-slate-900 dark:text-white"
                >
                    Tema Tampilan Aplikasi
                </h2>
                <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Pilih mode terang, gelap, atau ikuti pengaturan otomatis
                    perangkat HP Anda.
                </p>
            </div>
            <AppearanceTabs />
        </section>
    </div>
</template>
