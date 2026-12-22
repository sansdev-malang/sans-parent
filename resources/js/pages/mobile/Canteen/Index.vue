<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    CreditCard,
    Plus,
    Settings,
    Store,
    UtensilsCrossed,
    X,
} from '@lucide/vue';

const props = defineProps<{
    cardInfo: {
        card_number: string;
        balance_formatted: string;
        daily_limit: number;
        daily_limit_formatted: string;
        today_spent_formatted: string;
        status: string;
        allergies: string;
    };
    transactions: Array<{
        id: number;
        datetime: string;
        outlet: string;
        items: string;
        amount_formatted: string;
    }>;
    summary: {
        month_spent: string;
        transaction_count: number;
    };
}>();

const isTopUpModalOpen = ref(false);
const isSettingsModalOpen = ref(false);
const showDevNotice = ref(true);

const topUpForm = useForm({ amount: 50000 });
const settingsForm = useForm({
    daily_limit: props.cardInfo.daily_limit,
    allergies: props.cardInfo.allergies,
});

const submitTopUp = () => {
    topUpForm.post('/canteen/topup', {
        preserveScroll: true,
        onSuccess: () => {
            isTopUpModalOpen.value = false;
        },
    });
};

const submitSettings = () => {
    settingsForm.post('/canteen/limit', {
        preserveScroll: true,
        onSuccess: () => {
            isSettingsModalOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Kantin Sehat & Saku" />

    <div class="space-y-3.5 p-4">
        <div
            v-if="showDevNotice"
            class="flex items-center justify-between gap-2 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300"
        >
            <div class="flex min-w-0 items-center gap-2">
                <Store class="h-4 w-4 shrink-0" />
                <span class="truncate"
                    >Integrasi kartu RFID &amp; POS kantin sedang dalam tahap
                    uji coba.</span
                >
            </div>
            <button type="button" @click="showDevNotice = false" class="p-0.5">
                <X class="h-3.5 w-3.5" />
            </button>
        </div>

        <!-- Hero Dompet Kantin -->
        <section
            class="relative space-y-3 overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
        >
            <div
                class="flex items-center justify-between text-[11px] text-emerald-100"
            >
                <span class="font-bold tracking-wider uppercase"
                    >Saldo SANS Pay</span
                >
                <span class="flex items-center gap-1 font-mono"
                    ><CreditCard class="h-3.5 w-3.5" />{{
                        cardInfo.card_number
                    }}</span
                >
            </div>
            <div class="font-mono text-3xl leading-none font-extrabold">
                {{ cardInfo.balance_formatted }}
            </div>
            <div
                class="flex items-center justify-between text-[11px] text-emerald-100"
            >
                <span
                    >Jajan hari ini:
                    <strong>{{ cardInfo.today_spent_formatted }}</strong></span
                >
                <span
                    >Batas/hari:
                    <strong>{{ cardInfo.daily_limit_formatted }}</strong></span
                >
            </div>
            <div class="grid grid-cols-2 gap-2 border-t border-white/15 pt-2">
                <button
                    type="button"
                    @click="isTopUpModalOpen = true"
                    class="flex h-9 cursor-pointer items-center justify-center gap-1 rounded-xl bg-white text-xs font-extrabold text-[#007a38]"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Isi Saldo</span>
                </button>
                <button
                    type="button"
                    @click="isSettingsModalOpen = true"
                    class="flex h-9 cursor-pointer items-center justify-center gap-1 rounded-xl bg-white/15 text-xs font-bold text-white"
                >
                    <Settings class="h-3.5 w-3.5" />
                    <span>Batas &amp; Alergi</span>
                </button>
            </div>
        </section>

        <!-- Riwayat Transaksi Kantin -->
        <section
            class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex items-center justify-between">
                <h2
                    class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                >
                    Riwayat Jajan
                </h2>
                <span class="text-[11px] font-bold text-slate-500"
                    >{{ summary.transaction_count }}x &bull;
                    {{ summary.month_spent }}</span
                >
            </div>

            <div v-if="transactions.length > 0" class="space-y-2">
                <div
                    v-for="trx in transactions"
                    :key="trx.id"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-3 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400"
                        >
                            <UtensilsCrossed class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <div
                                class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                            >
                                {{ trx.items }}
                            </div>
                            <div
                                class="truncate text-[10.5px] text-slate-500 dark:text-zinc-400"
                            >
                                {{ trx.outlet }} &bull; {{ trx.datetime }}
                            </div>
                        </div>
                    </div>
                    <span
                        class="shrink-0 font-mono text-xs font-black text-rose-600 dark:text-rose-400"
                        >-{{ trx.amount_formatted }}</span
                    >
                </div>
            </div>
            <p v-else class="py-6 text-center text-xs text-slate-400">
                Belum ada transaksi kantin.
            </p>
        </section>
    </div>

    <!-- Bottom Sheet Top Up & Batas -->
    <Teleport to="body">
        <div
            v-if="isTopUpModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isTopUpModalOpen = false"
        >
            <div
                class="w-full max-w-xl animate-in space-y-4 rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-zinc-800"
                >
                    <h2 class="text-sm font-extrabold">Isi Saldo Kantin</h2>
                    <button
                        type="button"
                        @click="isTopUpModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitTopUp" class="space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="nom in [25000, 50000, 100000]"
                            :key="nom"
                            type="button"
                            @click="topUpForm.amount = nom"
                            class="cursor-pointer rounded-xl border py-2 font-mono text-xs font-bold"
                            :class="
                                topUpForm.amount === nom
                                    ? 'border-[#009846] bg-emerald-50/70 text-[#007a38] dark:bg-emerald-950/40'
                                    : 'border-slate-200 dark:border-zinc-700'
                            "
                        >
                            Rp {{ nom / 1000 }}rb
                        </button>
                    </div>
                    <input
                        v-model.number="topUpForm.amount"
                        type="number"
                        min="10000"
                        step="5000"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <button
                        type="submit"
                        :disabled="topUpForm.processing"
                        class="h-10 w-full rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                    >
                        Konfirmasi Top Up
                    </button>
                </form>
            </div>
        </div>

        <div
            v-if="isSettingsModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isSettingsModalOpen = false"
        >
            <div
                class="w-full max-w-xl animate-in space-y-4 rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-2.5 dark:border-zinc-800"
                >
                    <h2 class="text-sm font-extrabold">
                        Batas Jajan &amp; Catatan Alergi
                    </h2>
                    <button
                        type="button"
                        @click="isSettingsModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <form @submit.prevent="submitSettings" class="space-y-3">
                    <div>
                        <label class="text-[11px] font-bold"
                            >Batas Maksimal Jajan / Hari (Rp)</label
                        >
                        <input
                            v-model.number="settingsForm.daily_limit"
                            type="number"
                            min="0"
                            step="1000"
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div>
                        <label class="text-[11px] font-bold"
                            >Catatan Alergi Makanan</label
                        >
                        <textarea
                            v-model="settingsForm.allergies"
                            rows="3"
                            placeholder="Misal: Alergi kacang / susu sapi..."
                            class="mt-1 w-full rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        ></textarea>
                    </div>
                    <button
                        type="submit"
                        :disabled="settingsForm.processing"
                        class="h-10 w-full rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                    >
                        Simpan Pengaturan
                    </button>
                </form>
            </div>
        </div>
    </Teleport>
</template>
