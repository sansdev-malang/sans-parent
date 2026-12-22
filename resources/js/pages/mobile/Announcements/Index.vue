<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    Bell,
    Clock,
    MapPin,
    MessageCircle,
    Pin,
} from '@lucide/vue';

defineProps<{
    announcements: Array<{
        id: number;
        title: string;
        category: string;
        is_pinned: boolean;
        target_label: string;
        date_formatted: string;
        day: string;
        month: string;
        time: string;
        location: string;
        description: string;
        has_attachment: boolean;
        attachment_name?: string | null;
        attachment_url?: string | null;
    }>;
    selectedCategory: string;
    schoolWaUrl?: string | null;
}>();

const categories = [
    { slug: 'all', label: 'Semua' },
    { slug: 'umum', label: 'Umum' },
    { slug: 'akademik', label: 'Akademik' },
    { slug: 'kegiatan', label: 'Kegiatan' },
    { slug: 'keuangan', label: 'Keuangan' },
    { slug: 'penting', label: 'Penting' },
];

const onCategoryChange = (category: string) => {
    router.get(
        '/announcements',
        { category: category === 'all' ? undefined : category },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Pengumuman" />

    <div class="space-y-3.5 p-4">
        <!-- Category Pills -->
        <div
            class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5"
        >
            <button
                v-for="cat in categories"
                :key="cat.slug"
                type="button"
                @click="onCategoryChange(cat.slug)"
                class="shrink-0 cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-bold"
                :class="
                    selectedCategory === cat.slug
                        ? 'bg-[#009846] text-white shadow-2xs'
                        : 'border border-slate-200 bg-white text-slate-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300'
                "
            >
                {{ cat.label }}
            </button>
        </div>

        <section v-if="announcements.length > 0" class="space-y-3">
            <article
                v-for="item in announcements"
                :key="item.id"
                class="space-y-2.5 rounded-3xl border bg-white p-4 shadow-2xs dark:bg-zinc-900"
                :class="
                    item.is_pinned
                        ? 'border-amber-400/60 dark:border-amber-600/50'
                        : 'border-slate-200/80 dark:border-zinc-800'
                "
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-2xl bg-emerald-50 text-[#007a38] dark:bg-emerald-950/50 dark:text-emerald-300"
                    >
                        <span class="text-[9.5px] font-bold uppercase">{{
                            item.month
                        }}</span>
                        <span
                            class="font-mono text-base leading-none font-black"
                            >{{ item.day }}</span
                        >
                    </div>
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                v-if="item.is_pinned"
                                class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-600"
                            >
                                <Pin class="h-3 w-3" />Pin
                            </span>
                            <span
                                class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold dark:bg-zinc-800"
                                >{{ item.category }}</span
                            >
                            <span
                                class="rounded-md bg-[#009846]/12 px-2 py-0.5 text-[10px] font-bold text-[#007a38] dark:text-emerald-300"
                                >{{ item.target_label }}</span
                            >
                        </div>
                        <h2
                            class="text-sm leading-snug font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ item.title }}
                        </h2>
                    </div>
                </div>

                <p
                    class="text-xs leading-relaxed whitespace-pre-line text-slate-600 dark:text-zinc-300"
                >
                    {{ item.description }}
                </p>

                <div
                    class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-1 text-[10.5px] text-slate-400 dark:border-zinc-800 dark:text-zinc-500"
                >
                    <span class="flex items-center gap-1"
                        ><Clock class="h-3 w-3" />{{ item.time }}</span
                    >
                    <span class="flex items-center gap-1"
                        ><MapPin class="h-3 w-3" />{{ item.location }}</span
                    >
                </div>

                <a
                    v-if="item.has_attachment && item.attachment_url"
                    :href="item.attachment_url"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-[#009846] dark:text-emerald-400"
                >
                    <ArrowDownToLine class="h-3.5 w-3.5" />
                    <span>Unduh {{ item.attachment_name || 'Lampiran' }}</span>
                </a>
            </article>
        </section>

        <div
            v-else
            class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-8 text-center dark:border-zinc-800 dark:bg-zinc-900"
        >
            <Bell class="mx-auto h-8 w-8 text-slate-300 dark:text-zinc-600" />
            <p class="text-xs font-semibold text-slate-500">
                Belum ada pengumuman resmi untuk kategori ini.
            </p>
        </div>

        <a
            v-if="schoolWaUrl"
            :href="schoolWaUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="flex h-10 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white text-xs font-bold text-[#007a38] dark:border-zinc-800 dark:bg-zinc-900 dark:text-emerald-300"
        >
            <MessageCircle class="h-4 w-4" />
            <span>Tanya Tata Usaha via WhatsApp</span>
        </a>
    </div>
</template>
