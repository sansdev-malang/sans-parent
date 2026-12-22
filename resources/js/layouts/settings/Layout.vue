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
    <div class="w-full max-w-5xl flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div class="space-y-1 border-b border-border/60 pb-4">
            <p
                class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
            >
                Pengaturan Akun Portal
            </p>
            <h1
                class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
            >
                Profil & Pengaturan Akun
            </h1>
            <p class="text-xs text-muted-foreground">
                Kelola identitas akun wali murid, daftar putra-putri terhubung,
                kata sandi, dan preferensi tema tampilan.
            </p>
        </div>

        <!-- Mobile Horizontal Tabs -->
        <nav
            class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-1 lg:hidden"
            aria-label="Pengaturan Akun"
        >
            <Link
                v-for="item in sidebarNavItems"
                :key="`mob-${toUrl(item.href)}`"
                :href="item.href"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold whitespace-nowrap transition-colors"
                :class="
                    isCurrentOrParentUrl(item.href)
                        ? 'border-emerald-600 bg-emerald-600 text-white shadow-xs'
                        : 'border-border/70 bg-card text-muted-foreground hover:bg-muted/50 hover:text-foreground'
                "
            >
                <component :is="item.icon" class="h-3.5 w-3.5" />
                <span>{{ item.title }}</span>
            </Link>
        </nav>

        <div class="flex flex-col items-start gap-6 lg:flex-row">
            <!-- Desktop Side Nav -->
            <aside class="hidden w-56 shrink-0 lg:block">
                <nav
                    class="flex flex-col space-y-1 rounded-2xl border border-border/70 bg-card p-2 shadow-xs"
                    aria-label="Pengaturan Akun"
                >
                    <Link
                        v-for="item in sidebarNavItems"
                        :key="`desk-${toUrl(item.href)}`"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-xs font-semibold transition-colors"
                        :class="
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-emerald-600/10 font-bold text-emerald-700 dark:text-emerald-300'
                                : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground'
                        "
                    >
                        <component :is="item.icon" class="h-4 w-4 shrink-0" />
                        <span>{{ item.title }}</span>
                    </Link>
                </nav>
            </aside>

            <!-- Content Area -->
            <div class="w-full min-w-0 flex-1 space-y-5">
                <slot />
            </div>
        </div>
    </div>
</template>
