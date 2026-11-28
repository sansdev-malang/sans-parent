<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    user: User;
    showEmail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

// Compute whether we should show the avatar image
const showAvatar = computed(
    () => props.user.avatar && props.user.avatar !== '',
);
</script>

<template>
    <Avatar class="h-8 w-8 overflow-hidden rounded-lg">
        <AvatarImage v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
        <AvatarFallback class="rounded-lg text-black dark:text-white">
            {{ getInitials(user.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-1 text-left text-sm leading-tight">
        <div class="flex items-center gap-1.5 min-w-0">
            <span class="truncate font-semibold text-xs text-foreground">{{ user.name }}</span>
        </div>
        <div class="flex items-center gap-1 mt-0.5">
            <span
                v-if="user.role === 'super_admin'"
                class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-purple-500/15 text-purple-700 dark:text-purple-300"
            >
                Super Admin
            </span>
            <span
                v-else-if="user.role === 'admin'"
                class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300"
            >
                Admin {{ (user.unit || '').toUpperCase() }}
            </span>
            <span
                v-else
                class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
            >
                Wali Murid
            </span>
            <span v-if="showEmail" class="truncate text-[10px] text-muted-foreground">{{ user.email }}</span>
        </div>
    </div>
</template>
