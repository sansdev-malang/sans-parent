<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';
import { Check } from '@lucide/vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

export interface ModernSelectOption {
    value: string | number;
    label: string;
    disabled?: boolean;
}

const EMPTY_SENTINEL = '__SAANS_EMPTY__';

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        options: Array<ModernSelectOption | string>;
        placeholder?: string;
        disabled?: boolean;
        id?: string;
        title?: string;
        size?: 'sm' | 'default';
        class?: HTMLAttributes['class'];
        triggerClass?: HTMLAttributes['class'];
        contentClass?: HTMLAttributes['class'];
    }>(),
    {
        modelValue: undefined,
        placeholder: 'Pilih opsi...',
        disabled: false,
        size: 'sm',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: any];
    change: [value: any];
}>();

const encode = (val: string | number | null | undefined): string => {
    if (val === '' || val === null || val === undefined) {
        return EMPTY_SENTINEL;
    }
    return String(val);
};

const normalizedOptions = computed(() =>
    props.options.map((opt) => {
        const item =
            typeof opt === 'string'
                ? { value: opt, label: opt, disabled: false }
                : opt;
        return {
            value: item.value,
            label: item.label,
            disabled: Boolean(item.disabled),
            encoded: encode(item.value),
        };
    }),
);

const encodedModelValue = computed(() => {
    if (props.modelValue === null || props.modelValue === undefined) {
        return undefined;
    }
    return encode(props.modelValue);
});

const handleUpdate = (encodedVal: any) => {
    if (encodedVal === null || encodedVal === undefined) return;
    const strVal = String(encodedVal);
    const matched = normalizedOptions.value.find(
        (opt) => opt.encoded === strVal,
    );
    const rawValue = matched
        ? matched.value
        : strVal === EMPTY_SENTINEL
          ? ''
          : strVal;
    emit('update:modelValue', rawValue);
    emit('change', rawValue);
};
</script>

<template>
    <Select
        :model-value="encodedModelValue"
        :disabled="disabled"
        @update:model-value="handleUpdate"
    >
        <SelectTrigger
            :id="id"
            :title="title"
            :size="size"
            :class="
                cn(
                    'w-full cursor-pointer justify-between gap-2 rounded-xl border border-slate-200/90 bg-slate-50/90 px-3 text-xs font-semibold text-slate-800 shadow-2xs transition-all dark:border-white/15 dark:bg-[#0d1210] dark:text-slate-100',
                    'hover:border-[#009846]/50 dark:hover:border-emerald-500/45',
                    'data-[state=open]:border-[#009846] data-[state=open]:ring-2 data-[state=open]:ring-[#009846]/20 dark:data-[state=open]:border-emerald-500 dark:data-[state=open]:ring-emerald-500/20',
                    'focus-visible:border-[#009846] focus-visible:ring-2 focus-visible:ring-[#009846]/20',
                    'disabled:cursor-not-allowed disabled:opacity-55',
                    size === 'sm' ? 'h-9' : 'h-10',
                    props.class,
                    triggerClass,
                )
            "
        >
            <span class="truncate text-left">
                <SelectValue :placeholder="placeholder" />
            </span>
        </SelectTrigger>

        <SelectContent
            position="popper"
            :side-offset="6"
            :class="
                cn(
                    'max-h-72 max-w-[calc(100vw-2rem)] min-w-[var(--reka-select-trigger-width)] rounded-2xl border border-slate-200/90 bg-white text-slate-800 shadow-xl shadow-slate-900/12 dark:border-white/15 dark:bg-[#161c19] dark:text-slate-100 dark:shadow-black/60',
                    contentClass,
                )
            "
        >
            <SelectItem
                v-for="opt in normalizedOptions"
                :key="opt.encoded"
                :value="opt.encoded"
                :disabled="opt.disabled"
                class="cursor-pointer rounded-xl py-2 pr-8 pl-3 text-xs font-semibold text-slate-700 transition-colors data-[highlighted]:bg-emerald-50 data-[highlighted]:text-[#007a38] data-[state=checked]:bg-[#009846]/12 data-[state=checked]:font-extrabold data-[state=checked]:text-[#007a38] dark:text-slate-200 dark:data-[highlighted]:bg-emerald-950/60 dark:data-[highlighted]:text-emerald-300 dark:data-[state=checked]:bg-emerald-500/15 dark:data-[state=checked]:text-emerald-300"
            >
                <template #indicator-icon>
                    <Check
                        class="size-3.5 text-[#009846] dark:text-emerald-400"
                    />
                </template>
                {{ opt.label }}
            </SelectItem>
        </SelectContent>
    </Select>
</template>
