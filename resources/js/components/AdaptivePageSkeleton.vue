<script setup lang="ts">
import { computed } from 'vue';
import { Skeleton } from '@/components/ui/skeleton';

interface Props {
    targetUrl?: string;
}

const props = withDefaults(defineProps<Props>(), {
    targetUrl: '',
});

/**
 * Tentukan varian skeleton berdasarkan URL tujuan
 */
const pageType = computed<
    | 'dashboard'
    | 'database-connections'
    | 'students'
    | 'attendance'
    | 'finance'
    | 'reports'
    | 'settings'
    | 'table-crud'
    | 'default'
>(() => {
    const url = (props.targetUrl || '').toLowerCase();

    if (!url) return 'default';
    if (url.includes('/admin/database-connections'))
        return 'database-connections';
    if (url.includes('/admin/students')) return 'students';
    if (url.includes('/dashboard')) return 'dashboard';
    if (url.includes('/attendance')) return 'attendance';
    if (url.includes('/finance')) return 'finance';
    if (url.includes('/reports')) return 'reports';
    if (url.includes('/settings') || url.includes('/system-settings'))
        return 'settings';
    if (
        url.includes('/admin/users') ||
        url.includes('/admin/school-units') ||
        url.includes('/admin/announcements') ||
        url.includes('/announcements') ||
        url.includes('/permits') ||
        url.includes('/canteen') ||
        url.includes('/academics') ||
        url.includes('/pickup') ||
        url.includes('/growth')
    ) {
        return 'table-crud';
    }
    return 'default';
});
</script>

<template>
    <div
        class="w-full flex-1 animate-in space-y-6 p-4 font-sans duration-150 fade-in sm:p-6 lg:p-8"
    >
        <!-- ========================================================================= -->
        <!-- 1. DASHBOARD VARIANT (Admin / Wali Murid) -->
        <!-- ========================================================================= -->
        <template v-if="pageType === 'dashboard'">
            <!-- Hero Welcome Banner -->
            <div
                class="relative space-y-4 overflow-hidden rounded-3xl border border-border/60 bg-slate-900/90 p-6 sm:p-8"
            >
                <div class="flex items-center gap-2">
                    <Skeleton class="h-6 w-36 rounded-full bg-slate-800" />
                    <Skeleton class="h-4 w-24 rounded-full bg-slate-800" />
                </div>
                <Skeleton class="h-9 w-72 rounded-xl bg-slate-800 sm:w-96" />
                <Skeleton
                    class="h-4 w-full max-w-xl rounded-md bg-slate-800/80"
                />
                <div class="flex items-center gap-3 pt-2">
                    <Skeleton class="h-10 w-32 rounded-xl bg-slate-800" />
                    <Skeleton class="h-10 w-36 rounded-xl bg-emerald-950/60" />
                </div>
            </div>

            <!-- 4 Metric Cards -->
            <div
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6 lg:grid-cols-4"
            >
                <div
                    v-for="i in 4"
                    :key="i"
                    class="space-y-3 rounded-2xl border border-border/70 bg-card/60 p-5 shadow-2xs"
                >
                    <div class="flex items-center justify-between">
                        <Skeleton class="h-4 w-28 rounded-md" />
                        <Skeleton class="h-10 w-10 rounded-xl" />
                    </div>
                    <Skeleton class="h-8 w-24 rounded-lg" />
                    <div class="flex items-center gap-2 pt-1">
                        <Skeleton class="h-3 w-16 rounded-full" />
                        <Skeleton class="h-3 w-28 rounded-md" />
                    </div>
                </div>
            </div>

            <!-- 12-Column Grid (8 cols left + 4 cols right) -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left 8 Cols -->
                <div class="space-y-6 lg:col-span-8">
                    <div
                        class="space-y-5 rounded-2xl border border-border/70 bg-card/60 p-6"
                    >
                        <div
                            class="flex items-center justify-between border-b border-border/50 pb-3"
                        >
                            <Skeleton class="h-6 w-48 rounded-lg" />
                            <div class="flex items-center gap-2">
                                <Skeleton class="h-8 w-20 rounded-lg" />
                                <Skeleton class="h-8 w-20 rounded-lg" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div
                                v-for="n in 3"
                                :key="n"
                                class="space-y-3 rounded-xl border border-border/50 bg-muted/20 p-4"
                            >
                                <Skeleton class="h-5 w-24 rounded-md" />
                                <Skeleton class="h-8 w-16 rounded-lg" />
                                <Skeleton class="h-3 w-full rounded-md" />
                            </div>
                        </div>
                        <Skeleton class="h-44 w-full rounded-xl bg-muted/30" />
                    </div>
                </div>

                <!-- Right 4 Cols -->
                <div class="space-y-6 lg:col-span-4">
                    <div
                        class="space-y-4 rounded-2xl border border-border/70 bg-card/60 p-5"
                    >
                        <div
                            class="flex items-center justify-between border-b border-border/50 pb-3"
                        >
                            <Skeleton class="h-5 w-36 rounded-md" />
                            <Skeleton class="h-4 w-16 rounded-md" />
                        </div>
                        <div
                            v-for="j in 3"
                            :key="j"
                            class="space-y-2 rounded-xl border border-border/40 bg-muted/20 p-3"
                        >
                            <div class="flex items-center justify-between">
                                <Skeleton class="h-4 w-20 rounded-full" />
                                <Skeleton class="h-3 w-16 rounded-md" />
                            </div>
                            <Skeleton class="h-4 w-44 rounded-md" />
                            <Skeleton class="h-3 w-full rounded-md" />
                        </div>
                    </div>

                    <div
                        class="space-y-3 rounded-2xl border border-border/70 bg-card/60 p-5"
                    >
                        <Skeleton class="h-5 w-32 rounded-md" />
                        <div class="grid grid-cols-2 gap-2">
                            <Skeleton
                                v-for="k in 4"
                                :key="k"
                                class="h-10 rounded-xl"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 2. DATABASE CONNECTIONS VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'database-connections'">
            <!-- Page Header -->
            <div
                class="flex flex-col justify-between gap-4 pb-2 sm:flex-row sm:items-center"
            >
                <div class="space-y-2">
                    <Skeleton class="h-8 w-64 rounded-xl" />
                    <Skeleton class="h-4 w-96 max-w-full rounded-md" />
                </div>
                <div class="flex items-center gap-2">
                    <Skeleton class="h-10 w-36 rounded-xl" />
                </div>
            </div>

            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div
                    v-for="i in 4"
                    :key="i"
                    class="space-y-2 rounded-2xl border border-border/70 bg-card/60 p-4"
                >
                    <Skeleton class="h-3.5 w-24 rounded-md" />
                    <Skeleton class="h-7 w-20 rounded-lg" />
                    <Skeleton class="h-3 w-32 rounded-md" />
                </div>
            </div>

            <!-- Grid of 6 Connection Cards -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="i in 6"
                    :key="i"
                    class="space-y-4 rounded-2xl border border-border/80 bg-card/70 p-5 shadow-2xs"
                >
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <Skeleton class="h-11 w-11 rounded-xl" />
                            <div class="space-y-1.5">
                                <Skeleton class="h-5 w-28 rounded-md" />
                                <Skeleton class="h-3.5 w-36 rounded-md" />
                            </div>
                        </div>
                        <Skeleton class="h-6 w-16 rounded-full" />
                    </div>

                    <div class="space-y-2 rounded-xl bg-muted/40 p-3">
                        <div class="flex justify-between">
                            <Skeleton class="h-3.5 w-20 rounded-md" />
                            <Skeleton class="h-3.5 w-32 rounded-md" />
                        </div>
                        <div class="flex justify-between">
                            <Skeleton class="h-3.5 w-16 rounded-md" />
                            <Skeleton class="h-3.5 w-24 rounded-md" />
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between border-t border-border/50 pt-2"
                    >
                        <Skeleton class="h-8 w-24 rounded-lg" />
                        <Skeleton class="h-8 w-24 rounded-lg" />
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 3. STUDENTS MONITORING VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'students'">
            <!-- Page Title -->
            <div
                class="flex flex-col justify-between gap-4 pb-1 sm:flex-row sm:items-center"
            >
                <div class="space-y-2">
                    <Skeleton class="h-8 w-60 rounded-xl" />
                    <Skeleton class="h-4 w-80 rounded-md" />
                </div>
                <div class="flex items-center gap-2">
                    <Skeleton class="h-9 w-28 rounded-lg" />
                </div>
            </div>

            <!-- Unit Pills & Search Filter Bar -->
            <div
                class="space-y-4 rounded-2xl border border-border/70 bg-card/60 p-4"
            >
                <!-- Unit Tabs -->
                <div
                    class="flex flex-wrap items-center gap-2 border-b border-border/50 pb-2"
                >
                    <Skeleton class="h-9 w-24 rounded-xl" />
                    <Skeleton class="h-9 w-28 rounded-xl" />
                    <Skeleton class="h-9 w-28 rounded-xl" />
                    <Skeleton class="h-9 w-32 rounded-xl" />
                </div>

                <!-- Search and Filters -->
                <div
                    class="flex flex-col items-stretch justify-between gap-3 sm:flex-row sm:items-center"
                >
                    <Skeleton class="h-10 w-full rounded-xl sm:w-80" />
                    <div class="flex items-center gap-2">
                        <Skeleton class="h-10 w-36 rounded-xl" />
                        <Skeleton class="h-10 w-28 rounded-xl" />
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div
                class="overflow-hidden rounded-2xl border border-border/80 bg-card/70 shadow-2xs"
            >
                <!-- Table Header Row -->
                <div
                    class="flex items-center justify-between gap-4 border-b border-border/60 bg-muted/40 p-4"
                >
                    <Skeleton class="h-4 w-12 rounded-md" />
                    <Skeleton class="h-4 w-40 flex-1 rounded-md" />
                    <Skeleton class="h-4 w-24 rounded-md" />
                    <Skeleton class="h-4 w-24 rounded-md" />
                    <Skeleton class="h-4 w-20 rounded-md" />
                    <Skeleton class="h-4 w-16 rounded-md" />
                </div>

                <!-- Table Rows -->
                <div class="divide-y divide-border/40">
                    <div
                        v-for="i in 8"
                        :key="i"
                        class="flex items-center justify-between gap-4 p-4"
                    >
                        <Skeleton class="h-4 w-6 rounded-md" />
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <Skeleton class="h-9 w-9 shrink-0 rounded-full" />
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <Skeleton class="h-4 w-48 rounded-md" />
                                <Skeleton class="h-3 w-28 rounded-md" />
                            </div>
                        </div>
                        <Skeleton class="h-6 w-20 rounded-full" />
                        <Skeleton class="h-6 w-24 rounded-md" />
                        <Skeleton class="h-6 w-16 rounded-full" />
                        <div class="flex items-center gap-2">
                            <Skeleton class="h-8 w-8 rounded-lg" />
                            <Skeleton class="h-8 w-8 rounded-lg" />
                        </div>
                    </div>
                </div>

                <!-- Table Pagination Footer -->
                <div
                    class="flex flex-col items-center justify-between gap-3 border-t border-border/60 bg-muted/20 p-4 sm:flex-row"
                >
                    <Skeleton class="h-4 w-48 rounded-md" />
                    <div class="flex items-center gap-1.5">
                        <Skeleton
                            v-for="p in 5"
                            :key="p"
                            class="h-9 w-9 rounded-lg"
                        />
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 4. ATTENDANCE / PRESENSI VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'attendance'">
            <div
                class="flex flex-col justify-between gap-4 pb-2 sm:flex-row sm:items-center"
            >
                <div class="space-y-2">
                    <Skeleton class="h-8 w-56 rounded-xl" />
                    <Skeleton class="h-4 w-72 rounded-md" />
                </div>
                <div class="flex items-center gap-2">
                    <Skeleton class="h-10 w-44 rounded-xl" />
                </div>
            </div>

            <!-- Attendance Stats -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div
                    v-for="i in 4"
                    :key="i"
                    class="space-y-2 rounded-2xl border border-border/70 bg-card/60 p-4"
                >
                    <Skeleton class="h-4 w-20 rounded-md" />
                    <Skeleton class="h-8 w-16 rounded-lg" />
                    <Skeleton class="h-3 w-28 rounded-md" />
                </div>
            </div>

            <!-- Calendar / List Layout -->
            <div
                class="space-y-4 rounded-2xl border border-border/80 bg-card/70 p-6"
            >
                <div
                    class="flex items-center justify-between border-b border-border/50 pb-4"
                >
                    <Skeleton class="h-6 w-40 rounded-lg" />
                    <Skeleton class="h-8 w-32 rounded-lg" />
                </div>
                <div class="grid grid-cols-7 gap-2">
                    <Skeleton
                        v-for="d in 7"
                        :key="`header-${d}`"
                        class="h-8 rounded-lg bg-muted/40"
                    />
                    <Skeleton
                        v-for="c in 28"
                        :key="`cell-${c}`"
                        class="h-16 rounded-xl bg-muted/20"
                    />
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 5. FINANCE / TAGIHAN SPP VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'finance'">
            <div class="space-y-2 pb-2">
                <Skeleton class="h-8 w-52 rounded-xl" />
                <Skeleton class="h-4 w-72 rounded-md" />
            </div>

            <!-- Virtual Account / Billing Highlight -->
            <div
                class="space-y-4 rounded-3xl border border-border/60 bg-slate-900 p-6 text-white"
            >
                <div class="flex items-center justify-between">
                    <Skeleton class="h-4 w-32 rounded-md bg-slate-800" />
                    <Skeleton class="h-6 w-24 rounded-full bg-slate-800" />
                </div>
                <Skeleton class="h-10 w-64 rounded-xl bg-slate-800" />
                <div class="flex items-center justify-between pt-2">
                    <Skeleton class="h-4 w-44 rounded-md bg-slate-800" />
                    <Skeleton class="h-10 w-36 rounded-xl bg-emerald-950/70" />
                </div>
            </div>

            <!-- Invoice Cards -->
            <div class="space-y-4">
                <div
                    v-for="i in 3"
                    :key="i"
                    class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/60 p-5 sm:flex-row sm:items-center"
                >
                    <div class="space-y-2">
                        <Skeleton class="h-5 w-48 rounded-md" />
                        <Skeleton class="h-4 w-36 rounded-md" />
                        <Skeleton class="h-3.5 w-60 rounded-md" />
                    </div>
                    <div class="flex items-center gap-3">
                        <Skeleton class="h-6 w-24 rounded-full" />
                        <Skeleton class="h-9 w-28 rounded-xl" />
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 6. REPORTS / RAPOR VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'reports'">
            <div
                class="flex flex-col justify-between gap-4 pb-2 sm:flex-row sm:items-center"
            >
                <div class="space-y-2">
                    <Skeleton class="h-8 w-48 rounded-xl" />
                    <Skeleton class="h-4 w-64 rounded-md" />
                </div>
                <Skeleton class="h-10 w-48 rounded-xl" />
            </div>

            <!-- Summary GPA Card -->
            <div
                class="flex items-center justify-between gap-6 rounded-2xl border border-border/70 bg-card/60 p-6"
            >
                <div class="space-y-2">
                    <Skeleton class="h-4 w-36 rounded-md" />
                    <Skeleton class="h-9 w-28 rounded-lg" />
                </div>
                <Skeleton class="h-12 w-28 rounded-xl" />
            </div>

            <!-- Subject Grade Cards Grid -->
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="i in 6"
                    :key="i"
                    class="space-y-3 rounded-2xl border border-border/70 bg-card/60 p-5"
                >
                    <div class="flex items-start justify-between">
                        <div class="space-y-1.5">
                            <Skeleton class="h-5 w-36 rounded-md" />
                            <Skeleton class="h-3.5 w-24 rounded-md" />
                        </div>
                        <Skeleton class="h-8 w-12 rounded-lg" />
                    </div>
                    <Skeleton class="h-2 w-full rounded-full bg-muted/40" />
                    <Skeleton class="h-3.5 w-full rounded-md" />
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 7. SETTINGS VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'settings'">
            <div class="space-y-2 pb-2">
                <Skeleton class="h-8 w-56 rounded-xl" />
                <Skeleton class="h-4 w-80 rounded-md" />
            </div>

            <!-- Settings Tabs Skeleton -->
            <div
                class="flex items-center gap-2 overflow-x-auto border-b border-border/50 pb-2"
            >
                <Skeleton
                    v-for="t in 5"
                    :key="t"
                    class="h-10 w-32 shrink-0 rounded-xl"
                />
            </div>

            <!-- Settings Form Card -->
            <div
                class="space-y-6 rounded-2xl border border-border/70 bg-card/60 p-6"
            >
                <div class="space-y-2 border-b border-border/50 pb-4">
                    <Skeleton class="h-6 w-48 rounded-md" />
                    <Skeleton class="h-4 w-80 rounded-md" />
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div v-for="f in 4" :key="f" class="space-y-2">
                        <Skeleton class="h-4 w-28 rounded-md" />
                        <Skeleton class="h-10 w-full rounded-xl" />
                    </div>
                </div>

                <div class="space-y-2">
                    <Skeleton class="h-4 w-36 rounded-md" />
                    <Skeleton class="h-24 w-full rounded-xl" />
                </div>

                <div class="flex justify-end border-t border-border/50 pt-4">
                    <Skeleton class="h-10 w-36 rounded-xl" />
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 8. TABLE / GENERAL CRUD VARIANT (Users, School Units, Announcements, etc.) -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'table-crud'">
            <div
                class="flex flex-col justify-between gap-4 pb-2 sm:flex-row sm:items-center"
            >
                <div class="space-y-2">
                    <Skeleton class="h-8 w-56 rounded-xl" />
                    <Skeleton class="h-4 w-72 rounded-md" />
                </div>
                <Skeleton class="h-10 w-36 rounded-xl" />
            </div>

            <!-- Filter Row -->
            <div
                class="flex flex-col items-stretch justify-between gap-3 rounded-2xl border border-border/70 bg-card/60 p-4 sm:flex-row sm:items-center"
            >
                <Skeleton class="h-10 w-full rounded-xl sm:w-80" />
                <div class="flex items-center gap-2">
                    <Skeleton class="h-10 w-32 rounded-xl" />
                    <Skeleton class="h-10 w-28 rounded-xl" />
                </div>
            </div>

            <!-- Table Card -->
            <div
                class="overflow-hidden rounded-2xl border border-border/80 bg-card/70 shadow-2xs"
            >
                <div
                    class="flex items-center justify-between gap-4 border-b border-border/60 bg-muted/40 p-4"
                >
                    <Skeleton class="h-4 w-12 rounded-md" />
                    <Skeleton class="h-4 w-48 flex-1 rounded-md" />
                    <Skeleton class="h-4 w-28 rounded-md" />
                    <Skeleton class="h-4 w-20 rounded-md" />
                    <Skeleton class="h-4 w-16 rounded-md" />
                </div>
                <div class="divide-y divide-border/40">
                    <div
                        v-for="i in 6"
                        :key="i"
                        class="flex items-center justify-between gap-4 p-4"
                    >
                        <Skeleton class="h-4 w-6 rounded-md" />
                        <div class="flex flex-1 items-center gap-3">
                            <Skeleton class="h-8 w-8 shrink-0 rounded-lg" />
                            <div class="flex-1 space-y-1.5">
                                <Skeleton class="h-4 w-44 rounded-md" />
                                <Skeleton class="h-3 w-28 rounded-md" />
                            </div>
                        </div>
                        <Skeleton class="h-6 w-24 rounded-full" />
                        <Skeleton class="h-6 w-16 rounded-full" />
                        <div class="flex items-center gap-2">
                            <Skeleton class="h-8 w-8 rounded-lg" />
                            <Skeleton class="h-8 w-8 rounded-lg" />
                        </div>
                    </div>
                </div>
                <div
                    class="flex items-center justify-between border-t border-border/60 bg-muted/20 p-4"
                >
                    <Skeleton class="h-4 w-36 rounded-md" />
                    <div class="flex items-center gap-1.5">
                        <Skeleton
                            v-for="p in 4"
                            :key="p"
                            class="h-8 w-8 rounded-lg"
                        />
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 9. DEFAULT / FALLBACK VARIANT -->
        <!-- ========================================================================= -->
        <template v-else>
            <div class="space-y-2 pb-2">
                <Skeleton class="h-8 w-52 rounded-xl" />
                <Skeleton class="h-4 w-72 rounded-md" />
            </div>

            <!-- 3 Stat Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div
                    v-for="i in 3"
                    :key="i"
                    class="space-y-2 rounded-2xl border border-border/70 bg-card/60 p-5"
                >
                    <Skeleton class="h-4 w-24 rounded-md" />
                    <Skeleton class="h-8 w-20 rounded-lg" />
                    <Skeleton class="h-3 w-32 rounded-md" />
                </div>
            </div>

            <!-- Content Card -->
            <div
                class="space-y-4 rounded-2xl border border-border/70 bg-card/60 p-6"
            >
                <Skeleton class="h-6 w-44 rounded-md" />
                <Skeleton class="h-4 w-full max-w-lg rounded-md" />
                <div class="space-y-3 pt-3">
                    <Skeleton
                        v-for="i in 5"
                        :key="i"
                        class="h-12 w-full rounded-xl bg-muted/30"
                    />
                </div>
            </div>
        </template>
    </div>
</template>
