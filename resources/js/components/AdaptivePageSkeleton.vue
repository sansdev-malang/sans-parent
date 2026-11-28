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
const pageType = computed<'dashboard' | 'database-connections' | 'students' | 'attendance' | 'finance' | 'reports' | 'settings' | 'table-crud' | 'default'>(() => {
    const url = (props.targetUrl || '').toLowerCase();

    if (!url) return 'default';
    if (url.includes('/admin/database-connections')) return 'database-connections';
    if (url.includes('/admin/students')) return 'students';
    if (url.includes('/dashboard')) return 'dashboard';
    if (url.includes('/attendance')) return 'attendance';
    if (url.includes('/finance')) return 'finance';
    if (url.includes('/reports')) return 'reports';
    if (url.includes('/settings') || url.includes('/system-settings')) return 'settings';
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
    <div class="w-full flex-1 p-4 sm:p-6 lg:p-8 font-sans space-y-6 animate-in fade-in duration-150">
        <!-- ========================================================================= -->
        <!-- 1. DASHBOARD VARIANT (Admin / Wali Murid) -->
        <!-- ========================================================================= -->
        <template v-if="pageType === 'dashboard'">
            <!-- Hero Welcome Banner -->
            <div class="relative overflow-hidden rounded-3xl bg-slate-900/90 border border-border/60 p-6 sm:p-8 space-y-4">
                <div class="flex items-center gap-2">
                    <Skeleton class="h-6 w-36 rounded-full bg-slate-800" />
                    <Skeleton class="h-4 w-24 rounded-full bg-slate-800" />
                </div>
                <Skeleton class="h-9 w-72 sm:w-96 rounded-xl bg-slate-800" />
                <Skeleton class="h-4 w-full max-w-xl rounded-md bg-slate-800/80" />
                <div class="flex items-center gap-3 pt-2">
                    <Skeleton class="h-10 w-32 rounded-xl bg-slate-800" />
                    <Skeleton class="h-10 w-36 rounded-xl bg-emerald-950/60" />
                </div>
            </div>

            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <div v-for="i in 4" :key="i" class="p-5 rounded-2xl border border-border/70 bg-card/60 space-y-3 shadow-2xs">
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
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left 8 Cols -->
                <div class="lg:col-span-8 space-y-6">
                    <div class="p-6 rounded-2xl border border-border/70 bg-card/60 space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-border/50">
                            <Skeleton class="h-6 w-48 rounded-lg" />
                            <div class="flex items-center gap-2">
                                <Skeleton class="h-8 w-20 rounded-lg" />
                                <Skeleton class="h-8 w-20 rounded-lg" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div v-for="n in 3" :key="n" class="p-4 rounded-xl border border-border/50 bg-muted/20 space-y-3">
                                <Skeleton class="h-5 w-24 rounded-md" />
                                <Skeleton class="h-8 w-16 rounded-lg" />
                                <Skeleton class="h-3 w-full rounded-md" />
                            </div>
                        </div>
                        <Skeleton class="h-44 w-full rounded-xl bg-muted/30" />
                    </div>
                </div>

                <!-- Right 4 Cols -->
                <div class="lg:col-span-4 space-y-6">
                    <div class="p-5 rounded-2xl border border-border/70 bg-card/60 space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-border/50">
                            <Skeleton class="h-5 w-36 rounded-md" />
                            <Skeleton class="h-4 w-16 rounded-md" />
                        </div>
                        <div v-for="j in 3" :key="j" class="p-3 rounded-xl border border-border/40 bg-muted/20 space-y-2">
                            <div class="flex items-center justify-between">
                                <Skeleton class="h-4 w-20 rounded-full" />
                                <Skeleton class="h-3 w-16 rounded-md" />
                            </div>
                            <Skeleton class="h-4 w-44 rounded-md" />
                            <Skeleton class="h-3 w-full rounded-md" />
                        </div>
                    </div>

                    <div class="p-5 rounded-2xl border border-border/70 bg-card/60 space-y-3">
                        <Skeleton class="h-5 w-32 rounded-md" />
                        <div class="grid grid-cols-2 gap-2">
                            <Skeleton v-for="k in 4" :key="k" class="h-10 rounded-xl" />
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
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div class="space-y-2">
                    <Skeleton class="h-8 w-64 rounded-xl" />
                    <Skeleton class="h-4 w-96 max-w-full rounded-md" />
                </div>
                <div class="flex items-center gap-2">
                    <Skeleton class="h-10 w-36 rounded-xl" />
                </div>
            </div>

            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div v-for="i in 4" :key="i" class="p-4 rounded-2xl border border-border/70 bg-card/60 space-y-2">
                    <Skeleton class="h-3.5 w-24 rounded-md" />
                    <Skeleton class="h-7 w-20 rounded-lg" />
                    <Skeleton class="h-3 w-32 rounded-md" />
                </div>
            </div>

            <!-- Grid of 6 Connection Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                <div v-for="i in 6" :key="i" class="p-5 rounded-2xl border border-border/80 bg-card/70 space-y-4 shadow-2xs">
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

                    <div class="p-3 rounded-xl bg-muted/40 space-y-2">
                        <div class="flex justify-between">
                            <Skeleton class="h-3.5 w-20 rounded-md" />
                            <Skeleton class="h-3.5 w-32 rounded-md" />
                        </div>
                        <div class="flex justify-between">
                            <Skeleton class="h-3.5 w-16 rounded-md" />
                            <Skeleton class="h-3.5 w-24 rounded-md" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-border/50">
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
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-1">
                <div class="space-y-2">
                    <Skeleton class="h-8 w-60 rounded-xl" />
                    <Skeleton class="h-4 w-80 rounded-md" />
                </div>
                <div class="flex items-center gap-2">
                    <Skeleton class="h-9 w-28 rounded-lg" />
                </div>
            </div>

            <!-- Unit Pills & Search Filter Bar -->
            <div class="p-4 rounded-2xl border border-border/70 bg-card/60 space-y-4">
                <!-- Unit Tabs -->
                <div class="flex flex-wrap items-center gap-2 pb-2 border-b border-border/50">
                    <Skeleton class="h-9 w-24 rounded-xl" />
                    <Skeleton class="h-9 w-28 rounded-xl" />
                    <Skeleton class="h-9 w-28 rounded-xl" />
                    <Skeleton class="h-9 w-32 rounded-xl" />
                </div>

                <!-- Search and Filters -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <Skeleton class="h-10 w-full sm:w-80 rounded-xl" />
                    <div class="flex items-center gap-2">
                        <Skeleton class="h-10 w-36 rounded-xl" />
                        <Skeleton class="h-10 w-28 rounded-xl" />
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="rounded-2xl border border-border/80 bg-card/70 overflow-hidden shadow-2xs">
                <!-- Table Header Row -->
                <div class="p-4 bg-muted/40 border-b border-border/60 flex items-center justify-between gap-4">
                    <Skeleton class="h-4 w-12 rounded-md" />
                    <Skeleton class="h-4 w-40 rounded-md flex-1" />
                    <Skeleton class="h-4 w-24 rounded-md" />
                    <Skeleton class="h-4 w-24 rounded-md" />
                    <Skeleton class="h-4 w-20 rounded-md" />
                    <Skeleton class="h-4 w-16 rounded-md" />
                </div>

                <!-- Table Rows -->
                <div class="divide-y divide-border/40">
                    <div v-for="i in 8" :key="i" class="p-4 flex items-center justify-between gap-4">
                        <Skeleton class="h-4 w-6 rounded-md" />
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <Skeleton class="h-9 w-9 rounded-full shrink-0" />
                            <div class="space-y-1.5 flex-1 min-w-0">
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
                <div class="p-4 bg-muted/20 border-t border-border/60 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <Skeleton class="h-4 w-48 rounded-md" />
                    <div class="flex items-center gap-1.5">
                        <Skeleton v-for="p in 5" :key="p" class="h-9 w-9 rounded-lg" />
                    </div>
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 4. ATTENDANCE / PRESENSI VARIANT -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'attendance'">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div class="space-y-2">
                    <Skeleton class="h-8 w-56 rounded-xl" />
                    <Skeleton class="h-4 w-72 rounded-md" />
                </div>
                <div class="flex items-center gap-2">
                    <Skeleton class="h-10 w-44 rounded-xl" />
                </div>
            </div>

            <!-- Attendance Stats -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div v-for="i in 4" :key="i" class="p-4 rounded-2xl border border-border/70 bg-card/60 space-y-2">
                    <Skeleton class="h-4 w-20 rounded-md" />
                    <Skeleton class="h-8 w-16 rounded-lg" />
                    <Skeleton class="h-3 w-28 rounded-md" />
                </div>
            </div>

            <!-- Calendar / List Layout -->
            <div class="p-6 rounded-2xl border border-border/80 bg-card/70 space-y-4">
                <div class="flex items-center justify-between pb-4 border-b border-border/50">
                    <Skeleton class="h-6 w-40 rounded-lg" />
                    <Skeleton class="h-8 w-32 rounded-lg" />
                </div>
                <div class="grid grid-cols-7 gap-2">
                    <Skeleton v-for="d in 7" :key="`header-${d}`" class="h-8 rounded-lg bg-muted/40" />
                    <Skeleton v-for="c in 28" :key="`cell-${c}`" class="h-16 rounded-xl bg-muted/20" />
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
            <div class="p-6 rounded-3xl bg-slate-900 border border-border/60 text-white space-y-4">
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
                <div v-for="i in 3" :key="i" class="p-5 rounded-2xl border border-border/70 bg-card/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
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
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div class="space-y-2">
                    <Skeleton class="h-8 w-48 rounded-xl" />
                    <Skeleton class="h-4 w-64 rounded-md" />
                </div>
                <Skeleton class="h-10 w-48 rounded-xl" />
            </div>

            <!-- Summary GPA Card -->
            <div class="p-6 rounded-2xl border border-border/70 bg-card/60 flex items-center justify-between gap-6">
                <div class="space-y-2">
                    <Skeleton class="h-4 w-36 rounded-md" />
                    <Skeleton class="h-9 w-28 rounded-lg" />
                </div>
                <Skeleton class="h-12 w-28 rounded-xl" />
            </div>

            <!-- Subject Grade Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div v-for="i in 6" :key="i" class="p-5 rounded-2xl border border-border/70 bg-card/60 space-y-3">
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
            <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-border/50">
                <Skeleton v-for="t in 5" :key="t" class="h-10 w-32 rounded-xl shrink-0" />
            </div>

            <!-- Settings Form Card -->
            <div class="p-6 rounded-2xl border border-border/70 bg-card/60 space-y-6">
                <div class="space-y-2 pb-4 border-b border-border/50">
                    <Skeleton class="h-6 w-48 rounded-md" />
                    <Skeleton class="h-4 w-80 rounded-md" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div v-for="f in 4" :key="f" class="space-y-2">
                        <Skeleton class="h-4 w-28 rounded-md" />
                        <Skeleton class="h-10 w-full rounded-xl" />
                    </div>
                </div>

                <div class="space-y-2">
                    <Skeleton class="h-4 w-36 rounded-md" />
                    <Skeleton class="h-24 w-full rounded-xl" />
                </div>

                <div class="flex justify-end pt-4 border-t border-border/50">
                    <Skeleton class="h-10 w-36 rounded-xl" />
                </div>
            </div>
        </template>

        <!-- ========================================================================= -->
        <!-- 8. TABLE / GENERAL CRUD VARIANT (Users, School Units, Announcements, etc.) -->
        <!-- ========================================================================= -->
        <template v-else-if="pageType === 'table-crud'">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div class="space-y-2">
                    <Skeleton class="h-8 w-56 rounded-xl" />
                    <Skeleton class="h-4 w-72 rounded-md" />
                </div>
                <Skeleton class="h-10 w-36 rounded-xl" />
            </div>

            <!-- Filter Row -->
            <div class="p-4 rounded-2xl border border-border/70 bg-card/60 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <Skeleton class="h-10 w-full sm:w-80 rounded-xl" />
                <div class="flex items-center gap-2">
                    <Skeleton class="h-10 w-32 rounded-xl" />
                    <Skeleton class="h-10 w-28 rounded-xl" />
                </div>
            </div>

            <!-- Table Card -->
            <div class="rounded-2xl border border-border/80 bg-card/70 overflow-hidden shadow-2xs">
                <div class="p-4 bg-muted/40 border-b border-border/60 flex items-center justify-between gap-4">
                    <Skeleton class="h-4 w-12 rounded-md" />
                    <Skeleton class="h-4 w-48 rounded-md flex-1" />
                    <Skeleton class="h-4 w-28 rounded-md" />
                    <Skeleton class="h-4 w-20 rounded-md" />
                    <Skeleton class="h-4 w-16 rounded-md" />
                </div>
                <div class="divide-y divide-border/40">
                    <div v-for="i in 6" :key="i" class="p-4 flex items-center justify-between gap-4">
                        <Skeleton class="h-4 w-6 rounded-md" />
                        <div class="flex items-center gap-3 flex-1">
                            <Skeleton class="h-8 w-8 rounded-lg shrink-0" />
                            <div class="space-y-1.5 flex-1">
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
                <div class="p-4 bg-muted/20 border-t border-border/60 flex items-center justify-between">
                    <Skeleton class="h-4 w-36 rounded-md" />
                    <div class="flex items-center gap-1.5">
                        <Skeleton v-for="p in 4" :key="p" class="h-8 w-8 rounded-lg" />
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
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div v-for="i in 3" :key="i" class="p-5 rounded-2xl border border-border/70 bg-card/60 space-y-2">
                    <Skeleton class="h-4 w-24 rounded-md" />
                    <Skeleton class="h-8 w-20 rounded-lg" />
                    <Skeleton class="h-3 w-32 rounded-md" />
                </div>
            </div>

            <!-- Content Card -->
            <div class="p-6 rounded-2xl border border-border/70 bg-card/60 space-y-4">
                <Skeleton class="h-6 w-44 rounded-md" />
                <Skeleton class="h-4 w-full max-w-lg rounded-md" />
                <div class="space-y-3 pt-3">
                    <Skeleton v-for="i in 5" :key="i" class="h-12 w-full rounded-xl bg-muted/30" />
                </div>
            </div>
        </template>
    </div>
</template>
