<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Eye, LogOut } from '@lucide/vue';
import AdaptivePageSkeleton from '@/components/AdaptivePageSkeleton.vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import LiveChatHelpdesk from '@/components/LiveChatHelpdesk.vue';
import MobileBottomNav from '@/components/MobileBottomNav.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { usePageTransition } from '@/composables/usePageTransition';
import type { Auth, BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage<{ auth: Auth }>();
const { isNavigating, targetUrl } = usePageTransition();

const isImpersonating = computed(() =>
    Boolean(page.props.auth?.isImpersonating),
);
const activeStudent = computed(() => page.props.auth?.activeStudent);
const impersonatedParent = computed(() => page.props.auth?.impersonatedParent);
const isStoppingImpersonate = ref(false);

const stopImpersonate = () => {
    isStoppingImpersonate.value = true;
    router.post(
        '/admin/impersonate/stop',
        {},
        {
            onFinish: () => {
                isStoppingImpersonate.value = false;
            },
        },
    );
};

const lastShownFlashId = ref<string | null>(null);

// Pantau flash message dari controller backend hanya ketika ID flash baru diterbitkan
watch(
    () => (page.props as any).flash,
    (flash) => {
        if (!flash?.id || flash.id === lastShownFlashId.value) {
            return;
        }

        lastShownFlashId.value = flash.id;

        if (flash.success) {
            toast.success(flash.success);
        }
        if (flash.error) {
            toast.error(flash.error);
        }
        if (flash.info) {
            toast.info(flash.info);
        }
        if (flash.warning) {
            toast.warning(flash.warning);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="min-w-0 overflow-x-clip pb-20 md:pb-6"
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />

            <!-- Banner Mode Impersonate Admin -> Wali Murid -->
            <div
                v-if="isImpersonating && activeStudent"
                class="flex flex-col justify-between gap-2.5 border-b border-amber-500/30 bg-amber-500/12 px-3.5 py-2.5 sm:flex-row sm:items-center sm:px-6"
            >
                <div class="flex min-w-0 items-start gap-2.5 sm:items-center">
                    <div
                        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-lg bg-amber-500/20 text-amber-700 sm:mt-0 dark:text-amber-300"
                    >
                        <Eye class="size-4" />
                    </div>
                    <div class="min-w-0 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-extrabold tracking-wide text-amber-800 uppercase dark:text-amber-200"
                            >
                                Mode Impersonate
                            </span>
                            <span class="truncate font-bold text-foreground">
                                {{ activeStudent.name }}
                            </span>
                            <span class="text-muted-foreground">
                                (NIS: {{ activeStudent.nis }} &bull;
                                {{ activeStudent.unit?.toUpperCase() }} &bull;
                                {{ activeStudent.classroom }})
                            </span>
                        </div>
                        <div
                            v-if="impersonatedParent"
                            class="mt-0.5 truncate text-[11px] text-muted-foreground"
                        >
                            Akun Wali:
                            <strong class="text-foreground/90">{{
                                impersonatedParent.name
                            }}</strong>
                            <span v-if="impersonatedParent.phone">
                                &bull; {{ impersonatedParent.phone }}</span
                            >
                        </div>
                    </div>
                </div>

                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="isStoppingImpersonate"
                    @click="stopImpersonate"
                    class="flex h-8 shrink-0 cursor-pointer items-center gap-1.5 self-start rounded-xl border-amber-500/40 bg-background px-3 text-xs font-bold text-amber-800 hover:bg-amber-500/15 sm:self-auto dark:text-amber-200"
                >
                    <LogOut class="size-3.5" />
                    <span>{{
                        isStoppingImpersonate
                            ? 'Keluar...'
                            : 'Keluar ke Panel Admin'
                    }}</span>
                </Button>
            </div>

            <!-- Adaptive Skeleton saat transisi navigasi instan -->
            <AdaptivePageSkeleton v-if="isNavigating" :target-url="targetUrl" />

            <!-- Konten halaman asli (disembunyikan saat skeleton aktif, fade in halus saat selesai) -->
            <div v-show="!isNavigating" class="animate-in duration-150 fade-in">
                <slot />
            </div>
        </AppContent>
        <MobileBottomNav />
        <LiveChatHelpdesk />
        <Toaster rich-colors position="top-right" :close-button="true" />
    </AppShell>
</template>
