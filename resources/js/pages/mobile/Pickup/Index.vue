<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Bike,
    Car,
    CheckCircle2,
    Clock,
    QrCode,
    UserCheck,
    Users,
    X,
    XCircle,
} from '@lucide/vue';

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

const isFormOpen = ref(
    !props.todayPickup || props.todayPickup.status === 'cancelled',
);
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
        router.post(
            `/pickup/${id}/cancel`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    isFormOpen.value = true;
                },
            },
        );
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

    <div class="space-y-4 p-4">
        <!-- Status Card Hari Ini -->
        <section
            class="relative space-y-3 overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
        >
            <div class="flex items-center justify-between gap-2">
                <span
                    class="text-[10px] font-bold tracking-wider text-emerald-100 uppercase"
                    >Smart Pass Hari Ini</span
                >
                <button
                    type="button"
                    @click="showQrModal = true"
                    class="inline-flex cursor-pointer items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[10.5px] font-bold"
                >
                    <QrCode class="h-3.5 w-3.5" />
                    <span>QR Pass</span>
                </button>
            </div>

            <div
                v-if="todayPickup && todayPickup.status !== 'cancelled'"
                class="space-y-2"
            >
                <div class="text-xl leading-tight font-extrabold">
                    {{ todayPickup.status_label }}
                </div>
                <p class="text-xs text-emerald-100">
                    {{ todayPickup.method_label }}
                    <template v-if="todayPickup.picker_name">
                        &bull; {{ todayPickup.picker_name }}</template
                    >
                    <template v-if="todayPickup.pickup_time_limit">
                        &bull; Est.
                        {{ todayPickup.pickup_time_limit }}</template
                    >
                </p>

                <div
                    v-if="todayPickup.status === 'pending'"
                    class="flex gap-2 pt-1"
                >
                    <button
                        type="button"
                        @click="isFormOpen = !isFormOpen"
                        class="h-9 flex-1 cursor-pointer rounded-xl bg-white text-xs font-extrabold text-[#007a38]"
                    >
                        {{ isFormOpen ? 'Tutup Form' : 'Ubah Rencana' }}
                    </button>
                    <button
                        type="button"
                        @click="cancelPickup(todayPickup.id)"
                        class="h-9 cursor-pointer rounded-xl bg-rose-600/90 px-3.5 text-xs font-bold text-white"
                    >
                        Batalkan
                    </button>
                </div>
            </div>

            <div v-else class="space-y-1">
                <div class="text-lg font-extrabold">
                    Belum Ada Konfirmasi Jemput
                </div>
                <p class="text-xs text-emerald-100">
                    Silakan isi metode penjemputan di bawah agar gerbang sekolah
                    bersiap.
                </p>
            </div>
        </section>

        <!-- Formulir Konfirmasi Penjemputan -->
        <section
            v-if="isFormOpen"
            class="space-y-3.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <h2
                class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                Rencana Penjemputan
            </h2>

            <form @submit.prevent="submitPickup" class="space-y-3">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        v-for="m in methods"
                        :key="m.id"
                        type="button"
                        @click="form.pickup_method = m.id as any"
                        class="flex cursor-pointer items-center gap-2 rounded-2xl border p-3 text-left transition"
                        :class="
                            form.pickup_method === m.id
                                ? 'border-[#009846] bg-emerald-50/70 text-[#007a38] dark:bg-emerald-950/40 dark:text-emerald-300'
                                : 'border-slate-200 text-slate-700 dark:border-zinc-800 dark:text-zinc-200'
                        "
                    >
                        <component :is="m.icon" class="h-4 w-4 shrink-0" />
                        <span class="text-xs leading-tight font-bold">{{
                            m.label
                        }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label
                            class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                            >Estimasi Jam</label
                        >
                        <input
                            v-model="form.pickup_time_limit"
                            type="time"
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div>
                        <label
                            class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                            >Plat Kendaraan</label
                        >
                        <input
                            v-model="form.vehicle_plate"
                            type="text"
                            placeholder="N 1234 AB"
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs uppercase dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                </div>

                <div>
                    <label
                        class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                        >Nama Penjemput</label
                    >
                    <input
                        v-model="form.picker_name"
                        type="text"
                        placeholder="Misal: Ayah / Bunda / Driver"
                        class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                </div>

                <div>
                    <label
                        class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                        >Catatan Tambahan</label
                    >
                    <input
                        v-model="form.notes"
                        type="text"
                        placeholder="Titip tas / menunggu di gerbang timur"
                        class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="h-11 w-full cursor-pointer rounded-2xl bg-[#009846] text-xs font-extrabold text-white shadow-md disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Mengirim...'
                            : 'Konfirmasi Penjemputan'
                    }}
                </button>
            </form>
        </section>

        <!-- Riwayat Penjemputan -->
        <section
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <h2
                class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                Riwayat Penjemputan
            </h2>
            <div v-if="history && history.length > 0" class="space-y-2">
                <div
                    v-for="item in history"
                    :key="item.id"
                    class="flex items-center justify-between gap-2 rounded-2xl border border-slate-100 bg-slate-50 p-3 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="min-w-0">
                        <div
                            class="text-xs font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ item.date }}
                        </div>
                        <div
                            class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            {{ item.method }}
                            <template v-if="item.picker_name"
                                >&bull; {{ item.picker_name }}</template
                            >
                        </div>
                    </div>
                    <span
                        class="inline-flex shrink-0 items-center gap-1 rounded-full bg-slate-200/70 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-zinc-800 dark:text-zinc-300"
                    >
                        <CheckCircle2
                            v-if="item.status === 'completed'"
                            class="h-3 w-3 text-[#009846]"
                        />
                        <XCircle
                            v-else-if="item.status === 'cancelled'"
                            class="h-3 w-3 text-rose-500"
                        />
                        <Clock v-else class="h-3 w-3 text-amber-500" />
                        <span>{{ item.status_label }}</span>
                    </span>
                </div>
            </div>
            <p v-else class="py-4 text-center text-xs text-slate-400">
                Belum ada riwayat penjemputan.
            </p>
        </section>
    </div>

    <!-- Bottom Sheet QR Pass -->
    <Teleport to="body">
        <div
            v-if="showQrModal"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="showQrModal = false"
        >
            <div
                class="w-full max-w-xl animate-in space-y-4 rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-center shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-zinc-800"
                >
                    <span
                        class="flex items-center gap-1.5 text-sm font-extrabold"
                        ><QrCode class="h-4 w-4 text-[#009846]" />Kartu Pass
                        Penjemput</span
                    >
                    <button
                        type="button"
                        @click="showQrModal = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <div
                    class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-slate-900"
                >
                    <div
                        class="flex justify-between text-[11px] font-bold text-slate-500"
                    >
                        <span>SANS SMART PASS</span
                        ><span>{{ passData.unit }}</span>
                    </div>
                    <svg
                        viewBox="0 0 100 100"
                        class="mx-auto h-36 w-36 fill-current text-slate-900"
                    >
                        <rect
                            x="5"
                            y="5"
                            width="25"
                            height="25"
                            rx="3"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="6"
                        />
                        <rect x="12" y="12" width="11" height="11" />
                        <rect
                            x="70"
                            y="5"
                            width="25"
                            height="25"
                            rx="3"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="6"
                        />
                        <rect x="77" y="12" width="11" height="11" />
                        <rect
                            x="5"
                            y="70"
                            width="25"
                            height="25"
                            rx="3"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="6"
                        />
                        <rect x="12" y="77" width="11" height="11" />
                        <circle cx="50" cy="50" r="8" />
                    </svg>
                    <div>
                        <div class="text-sm font-extrabold">
                            {{ passData.student_name }}
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ passData.classroom }} &bull; NIS
                            {{ passData.nis }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border bg-white p-1.5 font-mono text-[11px]"
                    >
                        {{ passData.code }}
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
