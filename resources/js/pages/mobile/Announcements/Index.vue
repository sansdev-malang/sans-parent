<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowDownToLine, Bell, Clock, MapPin, MessageCircle, Pin } from '@lucide/vue';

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
    router.get('/announcements', { category: category === 'all' ? undefined : category }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Pengumuman" />

    <div class="p-4 space-y-3.5">
        <!-- Category Pills -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            <button
                v-for="cat in categories"
                :key="cat.slug"
                type="button"
                @click="onCategoryChange(cat.slug)"
                class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 cursor-pointer"
                :class="selectedCategory === cat.slug ? 'bg-[#009846] text-white shadow-2xs' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
            >
                {{ cat.label }}
            </button>
        </div>

        <section v-if="announcements.length > 0" class="space-y-3">
            <article
                v-for="item in announcements"
                :key="item.id"
                class="bg-white dark:bg-zinc-900 border rounded-3xl p-4 shadow-2xs space-y-2.5"
                :class="item.is_pinned ? 'border-amber-400/60 dark:border-amber-600/50' : 'border-slate-200/80 dark:border-zinc-800'"
            >
                <div class="flex items-start gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-[#007a38] dark:text-emerald-300 flex flex-col items-center justify-center shrink-0">
                        <span class="text-[9.5px] font-bold uppercase">{{ item.month }}</span>
                        <span class="text-base font-black font-mono leading-none">{{ item.day }}</span>
                    </div>
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span v-if="item.is_pinned" class="inline-flex items-center gap-0.5 text-[10px] font-bold text-amber-600">
                                <Pin class="w-3 h-3" />Pin
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold">{{ item.category }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-[#009846]/12 text-[#007a38] dark:text-emerald-300 text-[10px] font-bold">{{ item.target_label }}</span>
                        </div>
                        <h2 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug">{{ item.title }}</h2>
                    </div>
                </div>

                <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed whitespace-pre-line">{{ item.description }}</p>

                <div class="flex flex-wrap items-center gap-3 text-[10.5px] text-slate-400 dark:text-zinc-500 pt-1 border-t border-slate-100 dark:border-zinc-800">
                    <span class="flex items-center gap-1"><Clock class="w-3 h-3" />{{ item.time }}</span>
                    <span class="flex items-center gap-1"><MapPin class="w-3 h-3" />{{ item.location }}</span>
                </div>

                <a
                    v-if="item.has_attachment && item.attachment_url"
                    :href="item.attachment_url"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-[#009846] dark:text-emerald-400"
                >
                    <ArrowDownToLine class="w-3.5 h-3.5" />
                    <span>Unduh {{ item.attachment_name || 'Lampiran' }}</span>
                </a>
            </article>
        </section>

        <div v-else class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-2">
            <Bell class="w-8 h-8 text-slate-300 dark:text-zinc-600 mx-auto" />
            <p class="text-xs font-semibold text-slate-500">Belum ada pengumuman resmi untuk kategori ini.</p>
        </div>

        <a
            v-if="schoolWaUrl"
            :href="schoolWaUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center justify-center gap-2 h-10 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-[#007a38] dark:text-emerald-300"
        >
            <MessageCircle class="w-4 h-4" />
            <span>Tanya Tata Usaha via WhatsApp</span>
        </a>
    </div>
</template>
