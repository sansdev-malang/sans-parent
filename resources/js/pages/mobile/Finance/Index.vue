<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    ArrowDownToLine,
    CheckCircle2,
    Copy,
    CreditCard,
    Wallet,
    X,
} from '@lucide/vue';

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

    <div class="space-y-3.5 p-4">
        <!-- Hero Tagihan Ala sans-hrd -->
        <section
            class="relative space-y-3 overflow-hidden rounded-3xl bg-linear-to-br from-[#009846] via-emerald-600 to-teal-700 p-5 text-white shadow-lg dark:from-[#064e3b] dark:via-[#065f46] dark:to-[#115e59]"
        >
            <div class="flex items-center justify-between">
                <span
                    class="text-[10px] font-bold tracking-wider text-emerald-100 uppercase"
                    >Total Tagihan Aktif</span
                >
                <Wallet class="h-4 w-4 text-emerald-100" />
            </div>
            <div class="font-mono text-2xl leading-tight font-extrabold">
                {{ summary.total_unpaid_formatted }}
            </div>
            <div
                class="flex items-center justify-between border-t border-white/15 pt-2 text-[11px] text-emerald-100"
            >
                <span>{{ summary.unpaid_count }} tagihan belum lunas</span>
                <button
                    v-if="virtualAccounts.length > 0"
                    type="button"
                    @click="openPay()"
                    class="cursor-pointer rounded-full bg-white px-3 py-1 text-[11px] font-extrabold text-[#007a38]"
                >
                    Lihat No. VA
                </button>
            </div>
        </section>

        <!-- Segmented Tab -->
        <div
            class="grid grid-cols-2 gap-1 rounded-2xl border border-slate-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <button
                type="button"
                @click="activeTab = 'bills'"
                class="cursor-pointer rounded-xl py-2 text-xs font-bold"
                :class="
                    activeTab === 'bills'
                        ? 'bg-[#009846] text-white'
                        : 'text-slate-600 dark:text-zinc-300'
                "
            >
                Tagihan ({{ activeBills.length }})
            </button>
            <button
                type="button"
                @click="activeTab = 'history'"
                class="cursor-pointer rounded-xl py-2 text-xs font-bold"
                :class="
                    activeTab === 'history'
                        ? 'bg-[#009846] text-white'
                        : 'text-slate-600 dark:text-zinc-300'
                "
            >
                Riwayat Lunas ({{ paidHistory.length }})
            </button>
        </div>

        <!-- Daftar Tagihan -->
        <section v-if="activeTab === 'bills'" class="space-y-2.5">
            <div
                v-for="bill in activeBills"
                :key="bill.id"
                class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span
                            class="rounded-md bg-amber-50 px-2 py-0.5 text-[9.5px] font-bold text-amber-700 uppercase dark:bg-amber-950/60 dark:text-amber-300"
                        >
                            {{ bill.category }}
                        </span>
                        <h3
                            class="mt-1 text-sm font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ bill.title }}
                        </h3>
                        <p
                            class="text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            Jatuh tempo: {{ bill.due_date }}
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <div
                            class="font-mono text-sm font-black text-slate-900 dark:text-white"
                        >
                            {{ bill.amount_formatted }}
                        </div>
                        <span class="text-[10px] font-bold text-amber-600">{{
                            bill.status_label
                        }}</span>
                    </div>
                </div>
                <button
                    type="button"
                    @click="openPay(bill)"
                    class="flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                >
                    <CreditCard class="h-3.5 w-3.5" />
                    <span>Cara Bayar / Virtual Account</span>
                </button>
            </div>

            <div
                v-if="activeBills.length === 0"
                class="space-y-1.5 rounded-3xl border border-slate-200/80 bg-white p-8 text-center dark:border-zinc-800 dark:bg-zinc-900"
            >
                <CheckCircle2 class="mx-auto h-8 w-8 text-[#009846]" />
                <p class="text-xs font-bold text-slate-700 dark:text-zinc-200">
                    {{
                        isIntegrated
                            ? 'Tidak ada tagihan aktif saat ini.'
                            : 'Sistem keuangan unit belum terhubung.'
                    }}
                </p>
                <p
                    v-if="!isIntegrated"
                    class="text-[11px] text-slate-500 dark:text-zinc-400"
                >
                    Silakan hubungi bagian Keuangan / Tata Usaha
                    {{ unitName || 'unit sekolah' }} untuk info tagihan terbaru.
                </p>
            </div>
        </section>

        <!-- Riwayat Lunas -->
        <section v-else class="space-y-2.5">
            <div
                v-for="item in paidHistory"
                :key="item.id"
                class="flex items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="min-w-0">
                    <h3
                        class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                    >
                        {{ item.title }}
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                        {{ item.paid_at }} &bull; {{ item.method }}
                    </p>
                    <p class="font-mono text-[10px] text-slate-400">
                        {{ item.receipt_no }}
                    </p>
                </div>
                <div class="shrink-0 space-y-1 text-right">
                    <div
                        class="font-mono text-xs font-black text-[#009846] dark:text-emerald-400"
                    >
                        {{ item.amount_formatted }}
                    </div>
                    <a
                        :href="`/finance/receipt/${item.id}`"
                        class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-2.5 py-1 text-[10.5px] font-bold text-slate-700 dark:bg-zinc-800 dark:text-zinc-200"
                    >
                        <ArrowDownToLine class="h-3 w-3" />
                        <span>Kuitansi</span>
                    </a>
                </div>
            </div>
            <div
                v-if="paidHistory.length === 0"
                class="space-y-1.5 rounded-3xl border border-slate-200/80 bg-white p-8 text-center dark:border-zinc-800 dark:bg-zinc-900"
            >
                <Wallet
                    class="mx-auto h-7 w-7 text-slate-300 dark:text-zinc-600"
                />
                <p
                    class="text-xs font-semibold text-slate-500 dark:text-zinc-400"
                >
                    Belum ada riwayat transaksi pembayaran.
                </p>
            </div>
        </section>
    </div>

    <Teleport to="body">
        <div
            v-if="isPayModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isPayModalOpen = false"
        >
            <div
                class="max-h-[90dvh] w-full max-w-xl animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-zinc-800"
                >
                    <h2 class="text-sm font-extrabold">
                        Pembayaran Virtual Account
                    </h2>
                    <button
                        type="button"
                        @click="isPayModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div
                    v-if="selectedBill"
                    class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-3 text-xs dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <span class="font-bold">{{ selectedBill.title }}</span>
                    <span class="font-mono font-extrabold text-[#009846]">{{
                        selectedBill.amount_formatted
                    }}</span>
                </div>

                <div v-if="virtualAccounts.length > 0" class="space-y-3">
                    <div class="no-scrollbar flex gap-1.5 overflow-x-auto">
                        <button
                            v-for="(va, idx) in virtualAccounts"
                            :key="va.bank"
                            type="button"
                            @click="selectedBankIndex = idx"
                            class="shrink-0 cursor-pointer rounded-full px-3 py-1.5 text-xs font-bold"
                            :class="
                                selectedBankIndex === idx
                                    ? 'bg-[#009846] text-white'
                                    : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
                            "
                        >
                            {{ va.bank }}
                        </button>
                    </div>
                    <div
                        class="space-y-2 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-900 dark:bg-emerald-950/35"
                    >
                        <div
                            class="text-[11px] font-bold text-slate-500 dark:text-zinc-400"
                        >
                            Nomor Virtual Account
                            {{ virtualAccounts[selectedBankIndex]?.bank }}
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="font-mono text-lg font-black tracking-wide text-slate-900 dark:text-white"
                            >
                                {{
                                    virtualAccounts[selectedBankIndex]
                                        ?.va_number
                                }}
                            </span>
                            <button
                                type="button"
                                @click="
                                    copyVa(
                                        virtualAccounts[selectedBankIndex]
                                            ?.va_number || '',
                                    )
                                "
                                class="flex cursor-pointer items-center gap-1 rounded-xl bg-[#009846] px-3 py-1.5 text-xs font-bold text-white"
                            >
                                <Copy class="h-3.5 w-3.5" />
                                <span>{{
                                    copiedVa ? 'Disalin' : 'Salin'
                                }}</span>
                            </button>
                        </div>
                        <div
                            class="text-[11px] text-slate-500 dark:text-zinc-400"
                        >
                            a.n.
                            {{
                                virtualAccounts[selectedBankIndex]?.account_name
                            }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
