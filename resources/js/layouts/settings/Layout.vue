<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Palette, ShieldCheck, User } from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profil & Ananda',
        href: editProfile(),
        icon: User,
    },
    {
        title: 'Keamanan & Sandi',
        href: editSecurity(),
        icon: ShieldCheck,
    },
    {
        title: 'Tampilan Aplikasi',
        href: editAppearance(),
        icon: Palette,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="flex-1 p-4 sm:p-6 lg:p-8 w-full max-w-5xl space-y-6 font-sans">
        <!-- Header -->
        <div class="pb-4 border-b border-border/60 space-y-1">
            <p class="text-[11px] text-muted-foreground uppercase tracking-wider font-semibold">
                Pengaturan Akun Portal
            </p>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                Profil & Pengaturan Akun
            </h1>
            <p class="text-xs text-muted-foreground">
                Kelola identitas akun wali murid, daftar putra-putri terhubung, kata sandi, dan preferensi tema tampilan.
            </p>
        </div>

        <!-- Mobile Horizontal Tabs -->
        <nav class="flex lg:hidden items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar" aria-label="Pengaturan Akun">
            <Link
                v-for="item in sidebarNavItems"
                :key="`mob-${toUrl(item.href)}`"
                :href="item.href"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap border transition-colors shrink-0"
                :class="
                    isCurrentOrParentUrl(item.href)
                        ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs'
                        : 'bg-card text-muted-foreground border-border/70 hover:bg-muted/50 hover:text-foreground'
                "
            >
                <component :is="item.icon" class="w-3.5 h-3.5" />
                <span>{{ item.title }}</span>
            </Link>
        </nav>

        <div class="flex flex-col lg:flex-row gap-6 items-start">
            <!-- Desktop Side Nav -->
            <aside class="hidden lg:block w-56 shrink-0">
                <nav class="flex flex-col space-y-1 rounded-2xl border border-border/70 bg-card p-2 shadow-xs" aria-label="Pengaturan Akun">
                    <Link
                        v-for="item in sidebarNavItems"
                        :key="`desk-${toUrl(item.href)}`"
                        :href="item.href"
                        class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold transition-colors"
                        :class="
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-emerald-600/10 text-emerald-700 dark:text-emerald-300 font-bold'
                                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground'
                        "
                    >
                        <component :is="item.icon" class="w-4 h-4 shrink-0" />
                        <span>{{ item.title }}</span>
                    </Link>
                </nav>
            </aside>

            <!-- Content Area -->
            <div class="flex-1 w-full min-w-0 space-y-5">
                <slot />
            </div>
        </div>
    </div>
</template>
