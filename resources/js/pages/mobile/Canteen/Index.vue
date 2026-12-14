<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CreditCard, Plus, Settings, Store, UtensilsCrossed, X } from '@lucide/vue';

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

    <div class="p-4 space-y-3.5">
        <div
            v-if="showDevNotice"
            class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 flex items-center justify-between gap-2 text-[11px] text-amber-800 dark:text-amber-300"
        >
            <div class="flex items-center gap-2 min-w-0">
                <Store class="w-4 h-4 shrink-0" />
                <span class="truncate">Integrasi kartu RFID &amp; POS kantin sedang dalam tahap uji coba.</span>
            </div>
            <button type="button" @click="showDevNotice = false" class="p-0.5"><X class="w-3.5 h-3.5" /></button>
        </div>

        <!-- Hero Dompet Kantin -->
        <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg space-y-3">
            <div class="flex items-center justify-between text-[11px] text-emerald-100">
                <span class="font-bold uppercase tracking-wider">Saldo SANS Pay</span>
                <span class="font-mono flex items-center gap-1"><CreditCard class="w-3.5 h-3.5" />{{ cardInfo.card_number }}</span>
            </div>
            <div class="text-3xl font-extrabold font-mono leading-none">{{ cardInfo.balance_formatted }}</div>
            <div class="flex items-center justify-between text-[11px] text-emerald-100">
                <span>Jajan hari ini: <strong>{{ cardInfo.today_spent_formatted }}</strong></span>
                <span>Batas/hari: <strong>{{ cardInfo.daily_limit_formatted }}</strong></span>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/15">
                <button type="button" @click="isTopUpModalOpen = true" class="h-9 rounded-xl bg-white text-[#007a38] text-xs font-extrabold flex items-center justify-center gap-1 cursor-pointer">
                    <Plus class="w-3.5 h-3.5" />
                    <span>Isi Saldo</span>
                </button>
                <button type="button" @click="isSettingsModalOpen = true" class="h-9 rounded-xl bg-white/15 text-white text-xs font-bold flex items-center justify-center gap-1 cursor-pointer">
                    <Settings class="w-3.5 h-3.5" />
                    <span>Batas &amp; Alergi</span>
                </button>
            </div>
        </section>

        <!-- Riwayat Transaksi Kantin -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Riwayat Jajan</h2>
                <span class="text-[11px] font-bold text-slate-500">{{ summary.transaction_count }}x &bull; {{ summary.month_spent }}</span>
            </div>

            <div v-if="transactions.length > 0" class="space-y-2">
                <div
                    v-for="trx in transactions"
                    :key="trx.id"
                    class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <UtensilsCrossed class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ trx.items }}</div>
                            <div class="text-[10.5px] text-slate-500 dark:text-zinc-400 truncate">{{ trx.outlet }} &bull; {{ trx.datetime }}</div>
                        </div>
                    </div>
                    <span class="text-xs font-black font-mono text-rose-600 dark:text-rose-400 shrink-0">-{{ trx.amount_formatted }}</span>
                </div>
            </div>
            <p v-else class="text-xs text-slate-400 text-center py-6">Belum ada transaksi kantin.</p>
        </section>
    </div>

    <!-- Bottom Sheet Top Up & Batas -->
    <Teleport to="body">
        <div v-if="isTopUpModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain" @click.self="isTopUpModalOpen = false">
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex justify-between items-center border-b border-slate-100 dark:border-zinc-800 pb-2.5">
                    <h2 class="text-sm font-extrabold">Isi Saldo Kantin</h2>
                    <button type="button" @click="isTopUpModalOpen = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>
                <form @submit.prevent="submitTopUp" class="space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <button v-for="nom in [25000, 50000, 100000]" :key="nom" type="button" @click="topUpForm.amount = nom" class="py-2 rounded-xl border text-xs font-bold font-mono cursor-pointer" :class="topUpForm.amount === nom ? 'border-[#009846] bg-emerald-50/70 dark:bg-emerald-950/40 text-[#007a38]' : 'border-slate-200 dark:border-zinc-700'">
                            Rp {{ (nom / 1000) }}rb
                        </button>
                    </div>
                    <input v-model.number="topUpForm.amount" type="number" min="10000" step="5000" class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono" />
                    <button type="submit" :disabled="topUpForm.processing" class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Konfirmasi Top Up</button>
                </form>
            </div>
        </div>

        <div v-if="isSettingsModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain" @click.self="isSettingsModalOpen = false">
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex justify-between items-center border-b border-slate-100 dark:border-zinc-800 pb-2.5">
                    <h2 class="text-sm font-extrabold">Batas Jajan &amp; Catatan Alergi</h2>
                    <button type="button" @click="isSettingsModalOpen = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>
                <form @submit.prevent="submitSettings" class="space-y-3">
                    <div>
                        <label class="text-[11px] font-bold">Batas Maksimal Jajan / Hari (Rp)</label>
                        <input v-model.number="settingsForm.daily_limit" type="number" min="0" step="1000" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono" />
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Catatan Alergi Makanan</label>
                        <textarea v-model="settingsForm.allergies" rows="3" placeholder="Misal: Alergi kacang / susu sapi..." class="mt-1 w-full rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 p-3 text-xs"></textarea>
                    </div>
                    <button type="submit" :disabled="settingsForm.processing" class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Pengaturan</button>
                </form>
            </div>
        </div>
    </Teleport>
</template>
