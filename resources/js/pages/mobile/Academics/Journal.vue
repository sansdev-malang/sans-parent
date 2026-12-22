<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Calendar, MessageSquare, Send, X } from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';

interface JournalEntry {
    id: number;
    date: string;
    theme: string;
    teacher: string;
    activities: string[];
    note?: string | null;
    photo_url?: string | null;
}

interface WeeklyFeedbackItem {
    id: number;
    classroom_name: string;
    week_label: string;
    week_range: string;
    teacher: string;
    teacher_narrative: string;
    home_suggestion?: string | null;
    parent_feedback?: string | null;
    parent_mood?: string | null;
    teacher_reply?: string | null;
}

const props = withDefaults(
    defineProps<{
        isPaud: boolean;
        enrolledClassrooms?: Array<{
            id: number;
            name: string;
            full_name: string;
        }>;
        selectedClassroomId?: number | string | null;
        journals: JournalEntry[];
        weeklyFeedbacks?: WeeklyFeedbackItem[];
        pendingFeedbackCount?: number;
        selectedAcademicYearId?: number | string;
        academicYears?: Array<{ id: number; name: string }>;
        selectedMonth?: string;
        availableMonths?: Array<{ value: string | number; label: string }>;
    }>(),
    {
        isPaud: false,
        enrolledClassrooms: () => [],
        journals: () => [],
        weeklyFeedbacks: () => [],
        pendingFeedbackCount: 0,
        academicYears: () => [],
        availableMonths: () => [],
        selectedMonth: 'all',
    },
);

const activeTab = ref<'daily' | 'weekly'>('daily');
const activePhotoModal = ref<{
    url: string;
    title: string;
    date: string;
} | null>(null);
const drafts = ref<
    Record<number, { parent_feedback: string; parent_mood: string }>
>({});
const getDraft = (item: WeeklyFeedbackItem) => {
    if (!drafts.value[item.id]) {
        drafts.value[item.id] = {
            parent_feedback: item.parent_feedback || '',
            parent_mood: item.parent_mood || 'senang',
        };
    }
    return drafts.value[item.id];
};

const submitFeedback = (item: WeeklyFeedbackItem) => {
    const d = getDraft(item);
    if (!d.parent_feedback.trim()) return;
    useForm({
        feedback_id: item.id,
        parent_feedback: d.parent_feedback,
        parent_mood: d.parent_mood,
    }).post('/academics/journal/feedback', { preserveScroll: true });
};

const onFilterChange = (payload: Record<string, any>) => {
    router.get(
        '/academics/journal',
        {
            classroom_id: payload.classroom_id ?? props.selectedClassroomId,
            academic_year_id:
                payload.academic_year_id ?? props.selectedAcademicYearId,
            month: payload.month ?? props.selectedMonth,
        },
        { preserveState: true, preserveScroll: true },
    );
};
</script>

<template>
    <Head title="Jurnal Belajar" />

    <div class="space-y-3.5 p-4">
        <div
            v-if="!isPaud"
            class="space-y-2 rounded-3xl border border-slate-200/80 bg-white p-6 text-center dark:border-zinc-800 dark:bg-zinc-900"
        >
            <BookOpen class="mx-auto h-8 w-8 text-[#009846]" />
            <h2 class="text-sm font-extrabold">
                Jurnal Harian Khusus Jenjang PAUD
            </h2>
            <p class="text-xs text-slate-500 dark:text-zinc-400">
                Untuk SD dan SMP, perkembangan belajar tersedia di Nilai CBT
                &amp; Rapor Digital.
            </p>
        </div>

        <template v-else>
            <!-- Filter + Tab -->
            <section
                class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    v-if="enrolledClassrooms.length > 1"
                    class="no-scrollbar flex gap-1.5 overflow-x-auto"
                >
                    <button
                        v-for="cls in enrolledClassrooms"
                        :key="cls.id"
                        type="button"
                        @click="
                            onFilterChange({
                                classroom_id: cls.id,
                                month: 'all',
                            })
                        "
                        class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-[11px] font-bold"
                        :class="
                            Number(selectedClassroomId) === cls.id
                                ? 'bg-[#009846] text-white'
                                : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
                        "
                    >
                        {{ cls.full_name || cls.name }}
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <ModernSelect
                        :model-value="selectedAcademicYearId"
                        :options="
                            academicYears.map((ay) => ({
                                value: ay.id,
                                label: ay.name,
                            }))
                        "
                        trigger-class="text-[11px]"
                        @update:model-value="
                            onFilterChange({
                                academic_year_id: $event,
                                month: 'all',
                            })
                        "
                    />
                    <ModernSelect
                        :model-value="selectedMonth"
                        :options="availableMonths"
                        trigger-class="text-[11px]"
                        @update:model-value="onFilterChange({ month: $event })"
                    />
                </div>

                <div
                    class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 dark:bg-zinc-950"
                >
                    <button
                        type="button"
                        @click="activeTab = 'daily'"
                        class="cursor-pointer rounded-xl py-1.5 text-xs font-bold"
                        :class="
                            activeTab === 'daily'
                                ? 'bg-[#009846] text-white'
                                : 'text-slate-600 dark:text-zinc-300'
                        "
                    >
                        Jurnal Harian
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'weekly'"
                        class="flex cursor-pointer items-center justify-center gap-1 rounded-xl py-1.5 text-xs font-bold"
                        :class="
                            activeTab === 'weekly'
                                ? 'bg-[#009846] text-white'
                                : 'text-slate-600 dark:text-zinc-300'
                        "
                    >
                        <span>Umpan Balik</span>
                        <span
                            v-if="pendingFeedbackCount > 0"
                            class="py-0.2 rounded-full bg-rose-500 px-1.5 text-[9.5px] text-white"
                            >{{ pendingFeedbackCount }}</span
                        >
                    </button>
                </div>
            </section>

            <!-- Feed Harian -->
            <section v-if="activeTab === 'daily'" class="space-y-2.5">
                <div
                    v-for="j in journals"
                    :key="j.id"
                    class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div
                        class="flex items-center justify-between text-[11px] text-slate-500 dark:text-zinc-400"
                    >
                        <span
                            class="flex items-center gap-1 font-bold text-[#009846] dark:text-emerald-400"
                            ><Calendar class="h-3.5 w-3.5" />{{ j.date }}</span
                        >
                        <span class="truncate">{{ j.teacher }}</span>
                    </div>
                    <h3
                        class="text-sm font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ j.theme }}
                    </h3>
                    <ul
                        v-if="j.activities && j.activities.length > 0"
                        class="space-y-1"
                    >
                        <li
                            v-for="(act, idx) in j.activities"
                            :key="idx"
                            class="flex items-start gap-2 text-xs text-slate-600 dark:text-zinc-300"
                        >
                            <span class="font-bold text-[#009846]">•</span>
                            <span>{{ act }}</span>
                        </li>
                    </ul>
                    <img
                        v-if="j.photo_url"
                        :src="j.photo_url"
                        :alt="j.theme"
                        @click="
                            activePhotoModal = {
                                url: j.photo_url,
                                title: j.theme,
                                date: j.date,
                            }
                        "
                        class="h-44 w-full cursor-pointer rounded-2xl object-cover"
                    />
                </div>
                <p
                    v-if="journals.length === 0"
                    class="py-6 text-center text-xs text-slate-400"
                >
                    Belum ada jurnal pada periode ini.
                </p>
            </section>

            <!-- Feed Mingguan -->
            <section v-else class="space-y-3">
                <div
                    v-for="wf in weeklyFeedbacks"
                    :key="wf.id"
                    class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-extrabold text-[#009846]">{{
                            wf.week_label
                        }}</span>
                        <span class="text-slate-400">{{ wf.week_range }}</span>
                    </div>
                    <p
                        class="text-xs leading-relaxed text-slate-700 dark:text-zinc-200"
                    >
                        {{ wf.teacher_narrative }}
                    </p>
                    <div
                        v-if="wf.home_suggestion"
                        class="rounded-2xl bg-amber-50 p-2.5 text-[11px] text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                    >
                        <strong>Saran di Rumah:</strong>
                        {{ wf.home_suggestion }}
                    </div>

                    <div
                        v-if="wf.parent_feedback"
                        class="space-y-1 rounded-2xl bg-emerald-50/70 p-3 text-xs dark:bg-emerald-950/35"
                    >
                        <div
                            class="flex items-center gap-1 font-bold text-[#007a38] dark:text-emerald-300"
                        >
                            <MessageSquare class="h-3.5 w-3.5" />Tanggapan Wali
                        </div>
                        <p>{{ wf.parent_feedback }}</p>
                        <p
                            v-if="wf.teacher_reply"
                            class="border-t border-emerald-200/60 pt-1 text-[11px] text-slate-600 dark:text-zinc-300"
                        >
                            <strong>Balasan Guru:</strong>
                            {{ wf.teacher_reply }}
                        </p>
                    </div>
                    <form
                        v-else
                        @submit.prevent="submitFeedback(wf)"
                        class="space-y-2 pt-1"
                    >
                        <textarea
                            v-model="getDraft(wf).parent_feedback"
                            rows="2"
                            placeholder="Tulis tanggapan wali murid..."
                            class="w-full rounded-2xl border border-slate-200 bg-slate-50 p-2.5 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        ></textarea>
                        <button
                            type="submit"
                            class="flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                        >
                            <Send class="h-3.5 w-3.5" />
                            <span>Kirim Tanggapan</span>
                        </button>
                    </form>
                </div>
            </section>
        </template>
    </div>

    <Teleport to="body">
        <div
            v-if="activePhotoModal"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
            @click.self="activePhotoModal = null"
        >
            <div
                class="w-full max-w-lg space-y-3 rounded-3xl bg-white p-4 dark:bg-zinc-900"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold">{{
                        activePhotoModal.title
                    }}</span
                    ><button type="button" @click="activePhotoModal = null">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <img
                    :src="activePhotoModal.url"
                    :alt="activePhotoModal.title"
                    class="max-h-[70dvh] w-full rounded-2xl object-contain"
                />
            </div>
        </div>
    </Teleport>
</template>
