<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

export type NavItemWithColor = {
    title: string;
    href: string;
    icon: any;
    color?: string;
    badge?: string;
};

export type NavGroup = {
    label: string;
    items: NavItemWithColor[];
};

const props = defineProps<{
    groups?: NavGroup[];
    items?: NavItemWithColor[];
}>();

const { isCurrentUrl } = useCurrentUrl();
const { setOpenMobile, isMobile } = useSidebar();

const handleNavClick = () => {
    if (isMobile.value) {
        setOpenMobile(false);
    }
};

const getBadgeClass = (badge: string, isActive: boolean) => {
    if (isActive) {
        return 'bg-emerald-500/25 text-emerald-900 dark:text-emerald-100 font-bold';
    }
    switch (badge) {
        case 'Hadir':
        case 'Lunas':
            return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
        case 'Online':
        case '3 Baru':
        case 'Baru':
            return 'bg-amber-500/15 text-amber-700 dark:text-amber-300';
        case 'Harian':
            return 'bg-blue-500/15 text-blue-700 dark:text-blue-300';
        case 'Sehat':
            return 'bg-rose-500/15 text-rose-700 dark:text-rose-300';
        case 'SANS Pay':
            return 'bg-pink-500/15 text-pink-700 dark:text-pink-300';
        case 'Smart Pass':
            return 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300';
        case 'Kurikulum':
            return 'bg-purple-500/15 text-purple-700 dark:text-purple-300';
        default:
            return 'bg-muted text-muted-foreground';
    }
};
</script>

<template>
    <div class="space-y-3.5 py-1">
        <!-- Render Groups if provided -->
        <template v-if="groups && groups.length > 0">
            <SidebarGroup
                v-for="group in groups"
                :key="group.label"
                class="px-2 py-0"
            >
                <SidebarGroupLabel
                    class="mb-1 px-2.5 text-[10px] font-bold tracking-wider text-muted-foreground/75 uppercase group-data-[collapsible=icon]:hidden"
                >
                    {{ group.label }}
                </SidebarGroupLabel>
                <SidebarMenu class="space-y-1">
                    <SidebarMenuItem
                        v-for="item in group.items"
                        :key="item.title"
                    >
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(item.href)"
                            :tooltip="item.title"
                            class="h-9.5 rounded-xl text-xs font-medium transition-all"
                            :class="[
                                isCurrentUrl(item.href)
                                    ? 'border-l-3 border-emerald-500 bg-emerald-500/12 pl-2 font-bold text-emerald-950 shadow-2xs dark:text-emerald-200'
                                    : 'text-foreground/80 hover:bg-muted/70 hover:text-foreground',
                            ]"
                        >
                            <Link
                                :href="item.href"
                                @click="handleNavClick"
                                class="flex w-full items-center gap-3 px-1"
                            >
                                <component
                                    :is="item.icon"
                                    class="h-4 w-4 shrink-0 transition-colors"
                                    :class="[
                                        isCurrentUrl(item.href)
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-muted-foreground group-hover:text-foreground',
                                    ]"
                                />
                                <span
                                    class="flex-1 truncate group-data-[collapsible=icon]:hidden"
                                    >{{ item.title }}</span
                                >
                                <span
                                    v-if="item.badge"
                                    class="shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-semibold transition-colors group-data-[collapsible=icon]:hidden"
                                    :class="
                                        getBadgeClass(
                                            item.badge,
                                            isCurrentUrl(item.href),
                                        )
                                    "
                                >
                                    {{ item.badge }}
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </template>

        <!-- Fallback to plain items -->
        <SidebarGroup v-else-if="items" class="px-2 py-0">
            <SidebarMenu class="space-y-1">
                <SidebarMenuItem v-for="item in items" :key="item.title">
                    <SidebarMenuButton
                        as-child
                        :is-active="isCurrentUrl(item.href)"
                        :tooltip="item.title"
                        class="h-10 rounded-xl text-xs"
                    >
                        <Link
                            :href="item.href"
                            @click="handleNavClick"
                            class="flex w-full items-center gap-2.5"
                        >
                            <component :is="item.icon" class="h-4 w-4" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>
    </div>
</template>
