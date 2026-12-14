<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Bike, Car, CheckCircle2, Clock, QrCode, UserCheck, Users, X, XCircle } from '@lucide/vue';

interface TodayPickup {
    id: number;
    pickup_method: 'self' | 'ojol' | 'shuttle' | 'other';
    method_label: string;
    picker_name?: string | null;
    vehicle_plate?: string | null;
    notes?: string | null;
    pickup_date: string;
    pickup_time_limit?: string | null;
    status: 'pending' | 'called' | 'completed' | 'cancelled';
    status_label: string;
    called_at?: string | null;
    completed_at?: string | null;
}

const props = defineProps<{
    todayPickup: TodayPickup | null;
    history: Array<{
        id: number;
        date: string;
        method: string;
        picker_name?: string | null;
        status: string;
        status_label: string;
    }>;
    passData: {
        code: string;
        student_name: string;
        nis: string;
        unit: string;
        classroom: string;
    };
    todayDate: string;
}>();

const isFormOpen = ref(!props.todayPickup || props.todayPickup.status === 'cancelled');
const showQrModal = ref(false);

const form = useForm({
    pickup_method: props.todayPickup?.pickup_method || 'self',
    pickup_date: props.todayDate,
    pickup_time_limit: props.todayPickup?.pickup_time_limit || '14:00',
    picker_name: props.todayPickup?.picker_name || '',
    vehicle_plate: props.todayPickup?.vehicle_plate || '',
    notes: props.todayPickup?.notes || '',
});

const submitPickup = () => {
    form.post('/pickup', {
        preserveScroll: true,
        onSuccess: () => {
            isFormOpen.value = false;
        },
    });
};

const cancelPickup = (id: number) => {
    if (confirm('Batalkan rencana penjemputan hari ini?')) {
        router.post(`/pickup/${id}/cancel`, {}, {
            preserveScroll: true,
            onSuccess: () => {
                isFormOpen.value = true;
            },
        });
    }
};

let poll: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
    poll = setInterval(() => {
        if (document.visibilityState === 'visible') {
            router.reload({ only: ['todayPickup', 'history'] });
        }
    }, 5000);
});
onUnmounted(() => {
    if (poll) clearInterval(poll);
});

const methods = [
    { id: 'self', label: 'Dijemput Sendiri', icon: UserCheck },
    { id: 'ojol', label: 'Ojek Online', icon: Bike },
    { id: 'shuttle', label: 'Antar Jemput', icon: Car },
    { id: 'other', label: 'Keluarga / Lain', icon: Users },
];
</script>

<template>
    <Head title="Digital Pickup" />

    <div class="p-4 space-y-4">
        <!-- Status Card Hari Ini -->
        <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Smart Pass Hari Ini</span>
                <button
                    type="button"
                    @click="showQrModal = true"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/15 text-[10.5px] font-bold cursor-pointer"
                >
                    <QrCode class="w-3.5 h-3.5" />
                    <span>QR Pass</span>
                </button>
            </div>

            <div v-if="todayPickup && todayPickup.status !== 'cancelled'" class="space-y-2">
                <div class="text-xl font-extrabold leading-tight">{{ todayPickup.status_label }}</div>
                <p class="text-xs text-emerald-100">
                    {{ todayPickup.method_label }}
                    <template v-if="todayPickup.picker_name"> &bull; {{ todayPickup.picker_name }}</template>
                    <template v-if="todayPickup.pickup_time_limit"> &bull; Est. {{ todayPickup.pickup_time_limit }}</template>
                </p>

                <div v-if="todayPickup.status === 'pending'" class="flex gap-2 pt-1">
                    <button
                        type="button"
                        @click="isFormOpen = !isFormOpen"
                        class="flex-1 h-9 rounded-xl bg-white text-[#007a38] text-xs font-extrabold cursor-pointer"
                    >
                        {{ isFormOpen ? 'Tutup Form' : 'Ubah Rencana' }}
                    </button>
                    <button
                        type="button"
                        @click="cancelPickup(todayPickup.id)"
                        class="h-9 px-3.5 rounded-xl bg-rose-600/90 text-white text-xs font-bold cursor-pointer"
                    >
                        Batalkan
                    </button>
                </div>
            </div>

            <div v-else class="space-y-1">
                <div class="text-lg font-extrabold">Belum Ada Konfirmasi Jemput</div>
                <p class="text-xs text-emerald-100">Silakan isi metode penjemputan di bawah agar gerbang sekolah bersiap.</p>
            </div>
        </section>

        <!-- Formulir Konfirmasi Penjemputan -->
        <section v-if="isFormOpen" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3.5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Rencana Penjemputan</h2>

            <form @submit.prevent="submitPickup" class="space-y-3">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        v-for="m in methods"
                        :key="m.id"
                        type="button"
                        @click="form.pickup_method = m.id as any"
                        class="p-3 rounded-2xl border text-left flex items-center gap-2 transition cursor-pointer"
                        :class="
                            form.pickup_method === m.id
                                ? 'border-[#009846] bg-emerald-50/70 dark:bg-emerald-950/40 text-[#007a38] dark:text-emerald-300'
                                : 'border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-200'
                        "
                    >
                        <component :is="m.icon" class="w-4 h-4 shrink-0" />
                        <span class="text-xs font-bold leading-tight">{{ m.label }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-[11px] font-bold text-slate-600 dark:text-zinc-300">Estimasi Jam</label>
                        <input v-model="form.pickup_time_limit" type="time" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono" />
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-600 dark:text-zinc-300">Plat Kendaraan</label>
                        <input v-model="form.vehicle_plate" type="text" placeholder="N 1234 AB" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs uppercase font-mono" />
                    </div>
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-600 dark:text-zinc-300">Nama Penjemput</label>
                    <input v-model="form.picker_name" type="text" placeholder="Misal: Ayah / Bunda / Driver" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-600 dark:text-zinc-300">Catatan Tambahan</label>
                    <input v-model="form.notes" type="text" placeholder="Titip tas / menunggu di gerbang timur" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shadow-md cursor-pointer disabled:opacity-60"
                >
                    {{ form.processing ? 'Mengirim...' : 'Konfirmasi Penjemputan' }}
                </button>
            </form>
        </section>

        <!-- Riwayat Penjemputan -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Riwayat Penjemputan</h2>
            <div v-if="history && history.length > 0" class="space-y-2">
                <div
                    v-for="item in history"
                    :key="item.id"
                    class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2"
                >
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white">{{ item.date }}</div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                            {{ item.method }} <template v-if="item.picker_name">&bull; {{ item.picker_name }}</template>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200/70 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 shrink-0">
                        <CheckCircle2 v-if="item.status === 'completed'" class="w-3 h-3 text-[#009846]" />
                        <XCircle v-else-if="item.status === 'cancelled'" class="w-3 h-3 text-rose-500" />
                        <Clock v-else class="w-3 h-3 text-amber-500" />
                        <span>{{ item.status_label }}</span>
                    </span>
                </div>
            </div>
            <p v-else class="text-xs text-slate-400 text-center py-4">Belum ada riwayat penjemputan.</p>
        </section>
    </div>

    <!-- Bottom Sheet QR Pass -->
    <Teleport to="body">
        <div
            v-if="showQrModal"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain"
            @click.self="showQrModal = false"
        >
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl text-center animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-2.5">
                    <span class="text-sm font-extrabold flex items-center gap-1.5"><QrCode class="w-4 h-4 text-[#009846]" />Kartu Pass Penjemput</span>
                    <button type="button" @click="showQrModal = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 text-slate-900 space-y-3">
                    <div class="flex justify-between text-[11px] font-bold text-slate-500"><span>SANS SMART PASS</span><span>{{ passData.unit }}</span></div>
                    <svg viewBox="0 0 100 100" class="w-36 h-36 mx-auto text-slate-900 fill-current">
                        <rect x="5" y="5" width="25" height="25" rx="3" fill="none" stroke="currentColor" stroke-width="6" />
                        <rect x="12" y="12" width="11" height="11" />
                        <rect x="70" y="5" width="25" height="25" rx="3" fill="none" stroke="currentColor" stroke-width="6" />
                        <rect x="77" y="12" width="11" height="11" />
                        <rect x="5" y="70" width="25" height="25" rx="3" fill="none" stroke="currentColor" stroke-width="6" />
                        <rect x="12" y="77" width="11" height="11" />
                        <circle cx="50" cy="50" r="8" />
                    </svg>
                    <div>
                        <div class="text-sm font-extrabold">{{ passData.student_name }}</div>
                        <div class="text-xs text-slate-500">{{ passData.classroom }} &bull; NIS {{ passData.nis }}</div>
                    </div>
                    <div class="text-[11px] font-mono bg-white p-1.5 rounded-lg border">{{ passData.code }}</div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
