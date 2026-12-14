<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Clock, FileText, Paperclip, Plus, X, XCircle } from '@lucide/vue';

const props = defineProps<{
    permits: Array<{
        id: number;
        type_label: string;
        start_date: string;
        end_date: string;
        duration: string;
        reason: string;
        attachment_url?: string | null;
        status: 'approved' | 'pending' | 'rejected';
        status_label: string;
        teacher_note: string;
    }>;
    summary: {
        total_permits: number;
        approved_count: number;
        pending_count: number;
        homeroom_teacher: string;
    };
}>();

const isCreateModalOpen = ref(false);
const selectedFileName = ref('');
const form = useForm({
    type: 'sakit' as 'sakit' | 'izin' | 'lomba',
    start_date: new Date().toISOString().split('T')[0],
    end_date: new Date().toISOString().split('T')[0],
    reason: '',
    attachment: null as File | null,
});

const calculateDays = computed(() => {
    if (!form.start_date || !form.end_date) return 1;
    const diff = Math.ceil((new Date(form.end_date).getTime() - new Date(form.start_date).getTime()) / 86400000) + 1;
    return diff > 0 ? diff : 1;
});

const handleFile = (e: Event) => {
    const f = (e.target as HTMLInputElement).files?.[0];
    if (f) {
        form.attachment = f;
        selectedFileName.value = f.name;
    }
};

const submitPermit = () => {
    form.post('/permits', {
        preserveScroll: true,
        onSuccess: () => {
            isCreateModalOpen.value = false;
            form.reset();
            selectedFileName.value = '';
        },
    });
};
</script>

<template>
    <Head title="Surat Izin Digital" />

    <div class="p-4 space-y-3.5">
        <!-- Ringkasan + Tombol Ajukan -->
        <section class="grid grid-cols-3 gap-2 text-center">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                <div class="text-[10px] font-bold uppercase text-slate-400">Total</div>
                <div class="text-lg font-black text-slate-900 dark:text-white font-mono">{{ summary.total_permits }}</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                <div class="text-[10px] font-bold uppercase text-slate-400">Disetujui</div>
                <div class="text-lg font-black text-[#009846] dark:text-emerald-400 font-mono">{{ summary.approved_count }}</div>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                <div class="text-[10px] font-bold uppercase text-slate-400">Proses</div>
                <div class="text-lg font-black text-amber-600 dark:text-amber-400 font-mono">{{ summary.pending_count }}</div>
            </div>
        </section>

        <button
            type="button"
            @click="isCreateModalOpen = true"
            class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-md cursor-pointer"
        >
            <Plus class="w-4 h-4" />
            <span>Ajukan Surat Izin Baru</span>
        </button>

        <section class="space-y-2.5">
            <div
                v-for="p in permits"
                :key="p.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white">{{ p.type_label }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400">
                            {{ p.start_date }} - {{ p.end_date }} ({{ p.duration }})
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0"
                        :class="{
                            'bg-emerald-50 dark:bg-emerald-950/60 text-[#007a38] dark:text-emerald-300': p.status === 'approved',
                            'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300': p.status === 'pending',
                            'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300': p.status === 'rejected',
                        }"
                    >
                        <CheckCircle2 v-if="p.status === 'approved'" class="w-3 h-3" />
                        <XCircle v-else-if="p.status === 'rejected'" class="w-3 h-3" />
                        <Clock v-else class="w-3 h-3" />
                        <span>{{ p.status_label }}</span>
                    </span>
                </div>
                <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed">{{ p.reason }}</p>
                <div v-if="p.teacher_note" class="p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 text-[11px] text-slate-600 dark:text-zinc-300">
                    <strong>Catatan Guru:</strong> {{ p.teacher_note }}
                </div>
                <a v-if="p.attachment_url" :href="p.attachment_url" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#009846]">
                    <Paperclip class="w-3.5 h-3.5" />
                    <span>Lihat Lampiran</span>
                </a>
            </div>

            <div v-if="permits.length === 0" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-2">
                <FileText class="w-8 h-8 text-slate-300 dark:text-zinc-600 mx-auto" />
                <p class="text-xs font-semibold text-slate-500">Belum ada pengajuan surat izin.</p>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div v-if="isCreateModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain" @click.self="isCreateModalOpen = false">
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl max-h-[92dvh] overflow-y-auto animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-3">
                    <h2 class="text-sm font-extrabold">Ajukan Surat Izin</h2>
                    <button type="button" @click="isCreateModalOpen = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>

                <form @submit.prevent="submitPermit" class="space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="t in [
                                { id: 'sakit', label: 'Sakit' },
                                { id: 'izin', label: 'Izin' },
                                { id: 'lomba', label: 'Dispensasi' },
                            ]"
                            :key="t.id"
                            type="button"
                            @click="form.type = t.id as any"
                            class="py-2.5 rounded-2xl border text-xs font-bold cursor-pointer"
                            :class="form.type === t.id ? 'border-[#009846] bg-emerald-50/70 dark:bg-emerald-950/40 text-[#007a38] dark:text-emerald-300' : 'border-slate-200 dark:border-zinc-700'"
                        >
                            {{ t.label }}
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[11px] font-bold">Mulai Tanggal</label>
                            <input v-model="form.start_date" type="date" required class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                        </div>
                        <div>
                            <label class="text-[11px] font-bold">Sampai Tanggal</label>
                            <input v-model="form.end_date" type="date" required class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                        </div>
                    </div>
                    <p class="text-[11px] font-semibold text-[#009846]">Durasi: {{ calculateDays }} hari</p>

                    <div>
                        <label class="text-[11px] font-bold">Alasan / Keterangan</label>
                        <textarea v-model="form.reason" rows="3" required placeholder="Tuliskan kondisi atau alasan izin..." class="mt-1 w-full rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 p-3 text-xs"></textarea>
                    </div>

                    <div>
                        <label class="text-[11px] font-bold">Lampiran Surat Dokter / Foto (Opsional)</label>
                        <input type="file" accept="image/*,.pdf" @change="handleFile" class="mt-1 w-full text-xs" />
                        <p v-if="selectedFileName" class="text-[10.5px] text-[#009846] mt-0.5">{{ selectedFileName }}</p>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="isCreateModalOpen = false" class="flex-1 h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold">Batal</button>
                        <button type="submit" :disabled="form.processing" class="flex-1 h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">
                            {{ form.processing ? 'Mengirim...' : 'Kirim Surat Izin' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
