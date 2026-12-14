<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { ArrowDownToLine, CheckCircle2, Copy, CreditCard, Wallet, X } from '@lucide/vue';

interface ActiveBill {
    id: number;
    title: string;
    category: string;
    amount_formatted: string;
    due_date: string;
    status_label: string;
}

const props = withDefaults(
    defineProps<{
        isIntegrated?: boolean;
        unitName?: string;
        activeBills: ActiveBill[];
        paidHistory: Array<{
            id: number;
            title: string;
            amount_formatted: string;
            paid_at: string;
            method: string;
            receipt_no: string;
        }>;
        virtualAccounts: Array<{
            bank: string;
            va_number: string;
            account_name: string;
        }>;
        summary: {
            total_unpaid_formatted: string;
            unpaid_count: number;
            latest_payment_date: string;
        };
    }>(),
    {
        isIntegrated: false,
        unitName: '',
    },
);

const activeTab = ref<'bills' | 'history'>('bills');
const isPayModalOpen = ref(false);
const selectedBill = ref<ActiveBill | null>(null);
const selectedBankIndex = ref(0);
const copiedVa = ref(false);

const openPay = (bill?: ActiveBill) => {
    selectedBill.value = bill || null;
    isPayModalOpen.value = true;
    copiedVa.value = false;
};

const copyVa = (text: string) => {
    navigator.clipboard.writeText(text);
    copiedVa.value = true;
    setTimeout(() => {
        copiedVa.value = false;
    }, 2000);
};
</script>

<template>
    <Head title="Keuangan & SPP" />

    <div class="p-4 space-y-3.5">
        <!-- Hero Tagihan Ala sans-hrd -->
        <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59] text-white p-5 shadow-lg space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Total Tagihan Aktif</span>
                <Wallet class="w-4 h-4 text-emerald-100" />
            </div>
            <div class="text-2xl font-extrabold font-mono leading-tight">{{ summary.total_unpaid_formatted }}</div>
            <div class="flex items-center justify-between text-[11px] text-emerald-100 pt-2 border-t border-white/15">
                <span>{{ summary.unpaid_count }} tagihan belum lunas</span>
                <button
                    v-if="virtualAccounts.length > 0"
                    type="button"
                    @click="openPay()"
                    class="px-3 py-1 rounded-full bg-white text-[#007a38] font-extrabold text-[11px] cursor-pointer"
                >
                    Lihat No. VA
                </button>
            </div>
        </section>

        <!-- Segmented Tab -->
        <div class="grid grid-cols-2 gap-1 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <button type="button" @click="activeTab = 'bills'" class="py-2 rounded-xl text-xs font-bold cursor-pointer" :class="activeTab === 'bills' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300'">
                Tagihan ({{ activeBills.length }})
            </button>
            <button type="button" @click="activeTab = 'history'" class="py-2 rounded-xl text-xs font-bold cursor-pointer" :class="activeTab === 'history' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300'">
                Riwayat Lunas ({{ paidHistory.length }})
            </button>
        </div>

        <!-- Daftar Tagihan -->
        <section v-if="activeTab === 'bills'" class="space-y-2.5">
            <div
                v-for="bill in activeBills"
                :key="bill.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2.5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 text-[9.5px] font-bold uppercase">
                            {{ bill.category }}
                        </span>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ bill.title }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">Jatuh tempo: {{ bill.due_date }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-black font-mono text-slate-900 dark:text-white">{{ bill.amount_formatted }}</div>
                        <span class="text-[10px] font-bold text-amber-600">{{ bill.status_label }}</span>
                    </div>
                </div>
                <button
                    type="button"
                    @click="openPay(bill)"
                    class="w-full h-9 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer"
                >
                    <CreditCard class="w-3.5 h-3.5" />
                    <span>Cara Bayar / Virtual Account</span>
                </button>
            </div>

            <div v-if="activeBills.length === 0" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-1.5">
                <CheckCircle2 class="w-8 h-8 text-[#009846] mx-auto" />
                <p class="text-xs font-bold text-slate-700 dark:text-zinc-200">
                    {{ isIntegrated ? 'Tidak ada tagihan aktif saat ini.' : 'Sistem keuangan unit belum terhubung.' }}
                </p>
                <p v-if="!isIntegrated" class="text-[11px] text-slate-500 dark:text-zinc-400">
                    Silakan hubungi bagian Keuangan / Tata Usaha {{ unitName || 'unit sekolah' }} untuk info tagihan terbaru.
                </p>
            </div>
        </section>

        <!-- Riwayat Lunas -->
        <section v-else class="space-y-2.5">
            <div
                v-for="item in paidHistory"
                :key="item.id"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs flex items-center justify-between gap-3"
            >
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ item.title }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ item.paid_at }} &bull; {{ item.method }}</p>
                    <p class="text-[10px] font-mono text-slate-400">{{ item.receipt_no }}</p>
                </div>
                <div class="text-right shrink-0 space-y-1">
                    <div class="text-xs font-black font-mono text-[#009846] dark:text-emerald-400">{{ item.amount_formatted }}</div>
                    <a
                        :href="`/finance/receipt/${item.id}`"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 text-[10.5px] font-bold text-slate-700 dark:text-zinc-200"
                    >
                        <ArrowDownToLine class="w-3 h-3" />
                        <span>Kuitansi</span>
                    </a>
                </div>
            </div>
            <div v-if="paidHistory.length === 0" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center space-y-1.5">
                <Wallet class="w-7 h-7 text-slate-300 dark:text-zinc-600 mx-auto" />
                <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Belum ada riwayat transaksi pembayaran.</p>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div v-if="isPayModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end justify-center overscroll-contain" @click.self="isPayModalOpen = false">
            <div class="bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 rounded-t-3xl w-full max-w-xl p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] space-y-4 shadow-2xl max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 duration-200">
                <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-3">
                    <h2 class="text-sm font-extrabold">Pembayaran Virtual Account</h2>
                    <button type="button" @click="isPayModalOpen = false" class="p-1 text-slate-400"><X class="w-5 h-5" /></button>
                </div>

                <div v-if="selectedBill" class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex justify-between items-center text-xs">
                    <span class="font-bold">{{ selectedBill.title }}</span>
                    <span class="font-mono font-extrabold text-[#009846]">{{ selectedBill.amount_formatted }}</span>
                </div>

                <div v-if="virtualAccounts.length > 0" class="space-y-3">
                    <div class="flex gap-1.5 overflow-x-auto no-scrollbar">
                        <button
                            v-for="(va, idx) in virtualAccounts"
                            :key="va.bank"
                            type="button"
                            @click="selectedBankIndex = idx"
                            class="px-3 py-1.5 rounded-full text-xs font-bold shrink-0 cursor-pointer"
                            :class="selectedBankIndex === idx ? 'bg-[#009846] text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'"
                        >
                            {{ va.bank }}
                        </button>
                    </div>
                    <div class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/35 border border-emerald-200 dark:border-emerald-900 space-y-2">
                        <div class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">Nomor Virtual Account {{ virtualAccounts[selectedBankIndex]?.bank }}</div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-lg font-black font-mono tracking-wide text-slate-900 dark:text-white">
                                {{ virtualAccounts[selectedBankIndex]?.va_number }}
                            </span>
                            <button
                                type="button"
                                @click="copyVa(virtualAccounts[selectedBankIndex]?.va_number || '')"
                                class="px-3 py-1.5 rounded-xl bg-[#009846] text-white text-xs font-bold flex items-center gap-1 cursor-pointer"
                            >
                                <Copy class="w-3.5 h-3.5" />
                                <span>{{ copiedVa ? 'Disalin' : 'Salin' }}</span>
                            </button>
                        </div>
                        <div class="text-[11px] text-slate-500 dark:text-zinc-400">a.n. {{ virtualAccounts[selectedBankIndex]?.account_name }}</div>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
