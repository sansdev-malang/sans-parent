<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue';
import { usePage } from '@inertiajs/vue3';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
const iconSrc = computed(
    () => settings.value.app_favicon || settings.value.app_logo || null,
);
const initialText = computed(() =>
    (settings.value.app_logo_text || settings.value.app_short_name || 'AS')
        .substring(0, 2)
        .toUpperCase(),
);
</script>

<template>
    <img
        v-if="iconSrc"
        :src="iconSrc"
        :alt="settings.app_name || 'Logo Sekolah'"
        :class="['object-contain select-none', className]"
        v-bind="$attrs"
    />
    <div
        v-else
        :class="[
            'flex items-center justify-center rounded-lg bg-emerald-600 text-xs font-black text-white select-none',
            className,
        ]"
        v-bind="$attrs"
    >
        {{ initialText }}
    </div>
</template>
