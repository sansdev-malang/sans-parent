<script setup lang="ts">
import { computed } from 'vue';
import { User as UserIcon } from '@lucide/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import type { User } from '@/types';

type Props = {
    user: User;
    showEmail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

// Compute whether we should show the avatar image
const showAvatar = computed(() =>
    Boolean(props.user.avatar && props.user.avatar !== ''),
);

// Subtext: jika email ada dan bukan email sintetis, tampilkan email. Jika kosong, tampilkan nomor HP atau keterangan Wali Murid
const userSubtitle = computed(() => {
    if (
        props.user.email &&
        !props.user.email.startsWith('wali.') &&
        !props.user.email.endsWith('@saans.sch.id') &&
        !props.user.email.endsWith('@sekolahanaksaleh.sch.id')
    ) {
        return props.user.email;
    }
    if (props.user.phone) {
        return props.user.phone;
    }
    return props.user.role === 'parent' ? 'Wali Murid' : '';
});
</script>

<template>
    <Avatar
        class="h-8 w-8 shrink-0 overflow-hidden rounded-xl border border-primary/20 shadow-2xs"
    >
        <AvatarImage v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
        <AvatarFallback
            class="flex items-center justify-center rounded-xl bg-primary/10 text-primary"
        >
            <UserIcon class="size-4.5" />
        </AvatarFallback>
    </Avatar>

    <div class="grid min-w-0 flex-1 text-left text-sm leading-tight">
        <span class="truncate text-xs font-semibold text-foreground">{{
            user.name
        }}</span>
        <span
            v-if="showEmail && userSubtitle"
            class="mt-0.5 truncate text-[11px] text-muted-foreground"
        >
            {{ userSubtitle }}
        </span>
    </div>
</template>
