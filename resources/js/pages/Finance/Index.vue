<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    CreditCard,
    ArrowDownToLine,
    Check,
    Copy,
    Building2,
    Calendar,
    AlertCircle,
    CheckCircle2,
    QrCode,
    Receipt,
    ExternalLink,
    HelpCircle,
    X,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tagihan & SPP',
                href: '/finance',
            },
        ],
    },
});

type ActiveBill = {
    id: number;
    title: string;
    category: string;
    amount: number;
    amount_formatted: string;
    due_date: string;
    status: string;
    status_label: string;
};

type PaidHistory = {
    id: number;
    title: string;
    amount_formatted: string;
    paid_at: string;
    method: string;
    receipt_no: string;
};

type VirtualAccount = {
    bank: string;
    va_number: string;
    account_name: string;
};

type Summary = {
    total_unpaid: number;
    total_unpaid_formatted: string;
    unpaid_count: number;
    latest_payment_date: string;
};

type Props = {
    isIntegrated?: boolean;
    unitName?: string;
    activeBills: ActiveBill[];
    paidHistory: PaidHistory[];
    virtualAccounts: VirtualAccount[];
    summary: Summary;
};

const props = withDefaults(defineProps<Props>(), {
    isIntegrated: false,
    unitName: '',
});

// Modal bayar state
const isPayModalOpen = ref(false);
const selectedBill = ref<ActiveBill | null>(null);
const selectedBankIndex = ref(0);
const copiedVa = ref(false);
const activeTab = ref<'va' | 'qris'>('va');

const openPaymentModal = (bill?: ActiveBill) => {
    selectedBill.value = bill || null;
    isPayModalOpen.value = true;
    copiedVa.value = false;
};

const closePaymentModal = () => {
    isPayModalOpen.value = false;
    selectedBill.value = null;
};

const copyToClipboard = (text: string) => {
    navigator.clipboard.writeText(text);
    copiedVa.value = true;
    setTimeout(() => {
        copiedVa.value = false;
    }, 2500);
};
</script>

<template>
    <Head title="Tagihan & SPP" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Keuangan & Tagihan SPP
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground sm:text-sm">
                    Informasi tagihan pendidikan, panduan transfer Virtual
                    Account resmi, dan arsip kuitansi digital.
                </p>
            </div>

            <Button
                v-if="props.summary.unpaid_count > 0"
                size="sm"
                class="h-9 cursor-pointer self-start px-4 text-xs font-medium sm:self-auto"
                @click="openPaymentModal()"
            >
                <CreditCard class="mr-1.5 h-3.5 w-3.5" />
                Bayar Semua ({{ props.summary.total_unpaid_formatted }})
            </Button>
        </div>

        <!-- Status Integrasi Keuangan Unit -->
        <div
            v-if="!props.isIntegrated"
            class="flex items-start gap-2.5 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs text-amber-800 sm:px-4 dark:text-amber-300"
        >
            <AlertCircle
                class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400"
            />
            <div>
                <p class="font-semibold">
                    Sistem Keuangan &amp; Tagihan SPP Unit
                    {{ props.unitName }} Belum Terhubung
                </p>
                <p class="mt-0.5 text-[11px] opacity-90">
                    Data tagihan riil akan otomatis tampil apabila modul
                    pembayaran unit telah terhubung. Untuk informasi tagihan
                    atau pembayaran terkini, silakan hubungi bagian Keuangan /
                    Tata Usaha sekolah.
                </p>
            </div>
        </div>

        <!-- Ringkasan Keuangan (Clean Metric Cards) -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div
                    class="mb-1.5 flex items-center justify-between text-xs text-muted-foreground"
                >
                    <span>Total Tagihan Aktif</span>
                    <span
                        class="inline-flex items-center gap-1.5 font-medium text-amber-600 dark:text-amber-400"
                    >
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="
                                props.summary.unpaid_count > 0
                                    ? 'animate-pulse bg-amber-500'
                                    : 'bg-emerald-500'
                            "
                        ></span>
                        {{ props.summary.unpaid_count }} Belum Lunas
                    </span>
                </div>
                <div class="text-2xl font-bold tracking-tight text-foreground">
                    {{ props.summary.total_unpaid_formatted }}
                </div>
                <p class="mt-1 text-[11px] text-muted-foreground">
                    {{
                        props.activeBills.length > 0
                            ? `Jatuh tempo terdekat: ${props.activeBills[0].due_date}`
                            : 'Belum ada tagihan tercatat'
                    }}
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div
                    class="mb-1.5 flex items-center justify-between text-xs text-muted-foreground"
                >
                    <span>Pembayaran Terakhir</span>
                    <span
                        class="inline-flex items-center gap-1.5 font-medium"
                        :class="
                            props.paidHistory.length > 0
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-muted-foreground'
                        "
                    >
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="
                                props.paidHistory.length > 0
                                    ? 'bg-emerald-500'
                                    : 'bg-muted-foreground/40'
                            "
                        ></span>
                        {{
                            props.paidHistory.length > 0
                                ? 'Terverifikasi'
                                : 'Belum ada'
                        }}
                    </span>
                </div>
                <div class="text-2xl font-bold tracking-tight text-foreground">
                    {{ props.summary.latest_payment_date }}
                </div>
                <p class="mt-1 text-[11px] text-muted-foreground">
                    {{
                        props.paidHistory.length > 0
                            ? `Via ${props.paidHistory[0].method}`
                            : 'Menunggu sinkronisasi transaksi'
                    }}
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div
                    class="mb-1.5 flex items-center justify-between text-xs text-muted-foreground"
                >
                    <span>Kanal Pembayaran</span>
                    <span class="text-[11px] text-muted-foreground">{{
                        props.isIntegrated ? 'Aktif' : 'Informasi Unit'
                    }}</span>
                </div>
                <div
                    class="mt-1 flex items-center gap-2 text-sm font-semibold text-foreground"
                >
                    <Building2 class="h-4 w-4 text-primary" />
                    Tata Usaha / Keuangan {{ props.unitName }}
                </div>
                <p class="mt-1.5 text-[11px] text-muted-foreground">
                    Hubungi petugas keuangan sekolah apabila membutuhkan rekap
                    tagihan manual.
                </p>
            </div>
        </div>

        <!-- Tagihan Menunggu Pembayaran -->
        <div class="overflow-hidden rounded-xl border border-border/80 bg-card">
            <div
                class="flex items-center justify-between border-b border-border/80 p-4 py-3.5 sm:px-5"
            >
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Daftar Tagihan Berjalan
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Tagihan biaya pendidikan ananda yang perlu diselesaikan.
                    </p>
                </div>
                <span class="text-xs text-muted-foreground">
                    {{ props.activeBills.length }} item
                </span>
            </div>

            <div v-if="props.activeBills.length === 0" class="p-8 text-center">
                <CheckCircle2 class="mx-auto mb-2 h-8 w-8 text-emerald-500" />
                <p class="text-sm font-medium text-foreground">
                    Alhamdulillah, tidak ada tagihan tertunggak.
                </p>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Semua kewajiban administrasi pendidikan ananda telah lunas.
                </p>
            </div>

            <div v-else class="divide-y divide-border/60">
                <div
                    v-for="bill in props.activeBills"
                    :key="bill.id"
                    class="flex flex-col gap-3 p-4 transition-colors hover:bg-muted/30 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span
                                class="h-2 w-2 rounded-full bg-amber-500"
                            ></span>
                            <span
                                class="text-xs font-medium text-muted-foreground"
                                >{{ bill.category }}</span
                            >
                        </div>
                        <h3 class="text-sm font-semibold text-foreground">
                            {{ bill.title }}
                        </h3>
                        <div
                            class="flex items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span class="flex items-center gap-1">
                                <Calendar class="h-3.5 w-3.5" />
                                Jatuh tempo: {{ bill.due_date }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between gap-4 border-t border-border/40 pt-2 sm:justify-end sm:border-t-0 sm:pt-0"
                    >
                        <div class="text-left sm:text-right">
                            <div class="text-base font-bold text-foreground">
                                {{ bill.amount_formatted }}
                            </div>
                            <div
                                class="text-[11px] font-medium text-amber-600 dark:text-amber-400"
                            >
                                {{ bill.status_label }}
                            </div>
                        </div>

                        <Button
                            size="sm"
                            variant="outline"
                            class="h-8 cursor-pointer border-border/80 px-3 text-xs"
                            @click="openPaymentModal(bill)"
                        >
                            Bayar Sekarang
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Pembayaran & Kuitansi Digital -->
        <div
            class="overflow-hidden rounded-2xl border border-border/80 bg-card shadow-xs"
        >
            <div
                class="flex items-center justify-between border-b border-border/80 p-4 py-3.5 sm:px-5"
            >
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Riwayat Pembayaran & Kuitansi Resmi
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Arsip bukti pembayaran sah yang dapat diunduh kapan
                        saja.
                    </p>
                </div>
                <Receipt class="h-4 w-4 text-muted-foreground" />
            </div>

            <!-- Desktop View: Table -->
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr
                            class="border-b border-border/80 bg-muted/40 text-muted-foreground"
                        >
                            <th class="px-4 py-2.5 font-semibold">
                                No. Kuitansi
                            </th>
                            <th class="px-4 py-2.5 font-semibold">
                                Uraian Tagihan
                            </th>
                            <th class="px-4 py-2.5 font-semibold">
                                Waktu Bayar
                            </th>
                            <th class="px-4 py-2.5 font-semibold">
                                Kanal Transfer
                            </th>
                            <th class="px-4 py-2.5 text-right font-semibold">
                                Nominal
                            </th>
                            <th class="px-4 py-2.5 text-center font-semibold">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="item in props.paidHistory"
                            :key="item.id"
                            class="transition-colors hover:bg-muted/30"
                        >
                            <td
                                class="px-4 py-2.5 font-mono font-medium text-foreground"
                            >
                                {{ item.receipt_no }}
                            </td>
                            <td class="px-4 py-2.5 font-medium text-foreground">
                                {{ item.title }}
                            </td>
                            <td
                                class="px-4 py-2.5 whitespace-nowrap text-muted-foreground"
                            >
                                {{ item.paid_at }}
                            </td>
                            <td
                                class="px-4 py-2.5 whitespace-nowrap text-muted-foreground"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <span
                                        class="h-1.5 w-1.5 rounded-full bg-emerald-500"
                                    ></span>
                                    {{ item.method }}
                                </span>
                            </td>
                            <td
                                class="px-4 py-2.5 text-right font-bold whitespace-nowrap text-foreground"
                            >
                                {{ item.amount_formatted }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-center whitespace-nowrap"
                            >
                                <a
                                    :href="`/finance/receipt/${item.id}`"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                                >
                                    <ArrowDownToLine class="h-3.5 w-3.5" />
                                    Unduh Kuitansi
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile App View: Native Receipt Cards -->
            <div class="divide-y divide-border/60 sm:hidden">
                <div
                    v-for="item in props.paidHistory"
                    :key="item.id"
                    class="space-y-2 p-4 transition-colors hover:bg-muted/20"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span
                            class="font-mono text-[11px] text-muted-foreground"
                            >{{ item.receipt_no }}</span
                        >
                        <span class="text-sm font-bold text-foreground">{{
                            item.amount_formatted
                        }}</span>
                    </div>

                    <div class="text-xs font-medium text-foreground">
                        {{ item.title }}
                    </div>

                    <div
                        class="flex items-center justify-between pt-1 text-[11px] text-muted-foreground"
                    >
                        <span class="flex items-center gap-1.5">
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-emerald-500"
                            ></span>
                            {{ item.method }} &bull;
                            {{ item.paid_at.split(',')[0] }}
                        </span>

                        <a
                            :href="`/finance/receipt/${item.id}`"
                            target="_blank"
                            class="inline-flex items-center gap-1 font-semibold text-primary"
                        >
                            <ArrowDownToLine class="h-3 w-3" />
                            Unduh PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Catatan Tambahan Administrasi Keuangan -->
        <div
            class="flex items-start gap-3 rounded-xl border border-border/80 bg-muted/20 p-4 text-xs text-muted-foreground"
        >
            <HelpCircle class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
            <div class="space-y-1">
                <p class="font-medium text-foreground">
                    Informasi Pembayaran Administrasi Sekolah
                </p>
                <p class="leading-relaxed">
                    Setiap pembayaran yang dilakukan melalui nomor Virtual
                    Account di atas akan diverifikasi dan disahkan oleh sistem
                    keuangan Yayasan Anak Saleh dalam hitungan detik. Jika Anda
                    memiliki kendala perbankan atau membutuhkan keringanan
                    komite, hubungi bagian tata usaha di jam kerja: (0341)
                    567890 atau loket administrasi masing-masing unit.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Panduan Bayar / Virtual Account (Bottom-Sheet on Mobile) -->
    <Teleport to="body">
        <div
            v-if="isPayModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex animate-in items-end justify-center overscroll-contain bg-black/60 p-0 backdrop-blur-xs duration-200 fade-in sm:items-center sm:p-4"
            @click.self="closePaymentModal"
        >
            <div
                class="flex max-h-[90vh] w-full max-w-lg animate-in flex-col overflow-hidden rounded-t-3xl border-t border-border bg-card shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:zoom-in-95"
            >
                <!-- Mobile pull bar -->
                <div
                    class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                ></div>

                <!-- Modal Header -->
                <div
                    class="flex items-center justify-between border-b border-border bg-muted/30 p-4 py-3.5 sm:px-5"
                >
                    <div>
                        <h3
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Instruksi Pembayaran Tagihan
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{
                                selectedBill
                                    ? selectedBill.title
                                    : 'Pembayaran Seluruh Tagihan Aktif'
                            }}
                        </p>
                    </div>
                    <button
                        class="cursor-pointer rounded-lg p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        @click="closePaymentModal"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div
                    class="max-h-[80vh] space-y-4 overflow-y-auto p-4 text-xs sm:p-5"
                >
                    <!-- Nominal yang harus dibayar -->
                    <div
                        class="flex items-center justify-between rounded-xl border border-border/60 bg-muted/40 p-3.5"
                    >
                        <div>
                            <div class="text-[11px] text-muted-foreground">
                                Total yang harus ditransfer:
                            </div>
                            <div
                                class="mt-0.5 text-xl font-extrabold text-foreground"
                            >
                                {{
                                    selectedBill
                                        ? selectedBill.amount_formatted
                                        : props.summary.total_unpaid_formatted
                                }}
                            </div>
                        </div>
                        <span
                            class="flex items-center gap-1 text-[11px] font-medium text-emerald-600 dark:text-emerald-400"
                        >
                            <span
                                class="h-2 w-2 rounded-full bg-emerald-500"
                            ></span>
                            Otomatis Terverifikasi
                        </span>
                    </div>

                    <!-- Tab Kanal (Virtual Account vs QRIS) -->
                    <div
                        class="flex items-center gap-1 rounded-lg bg-muted p-1 text-xs"
                    >
                        <button
                            class="flex-1 cursor-pointer rounded-md py-1.5 text-center font-medium transition-all"
                            :class="[
                                activeTab === 'va'
                                    ? 'bg-card text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground',
                            ]"
                            @click="activeTab = 'va'"
                        >
                            Virtual Account Bank
                        </button>
                        <button
                            class="flex-1 cursor-pointer rounded-md py-1.5 text-center font-medium transition-all"
                            :class="[
                                activeTab === 'qris'
                                    ? 'bg-card text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground',
                            ]"
                            @click="activeTab = 'qris'"
                        >
                            Scan QRIS Nasional
                        </button>
                    </div>

                    <!-- Tab 1: Virtual Account -->
                    <div v-if="activeTab === 'va'" class="space-y-3">
                        <div
                            class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Pilih Bank Tujuan:
                        </div>

                        <!-- Bank Options -->
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                v-for="(va, idx) in props.virtualAccounts"
                                :key="va.bank"
                                class="flex h-16 cursor-pointer flex-col justify-between rounded-lg border p-2.5 text-left transition-all"
                                :class="[
                                    selectedBankIndex === idx
                                        ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                        : 'border-border/80 text-muted-foreground hover:bg-muted/40',
                                ]"
                                @click="selectedBankIndex = idx"
                            >
                                <span class="text-xs leading-tight font-bold">
                                    {{
                                        va.bank.includes('BSI')
                                            ? 'BSI Syariah'
                                            : va.bank.includes('Mandiri')
                                              ? 'Mandiri'
                                              : 'BCA'
                                    }}
                                </span>
                                <span class="text-[10px] text-muted-foreground"
                                    >VA Otomatis</span
                                >
                            </button>
                        </div>

                        <!-- Nomor VA Card -->
                        <div
                            class="space-y-2.5 rounded-xl border border-border bg-card p-4"
                        >
                            <div
                                class="flex items-center justify-between text-[11px] text-muted-foreground"
                            >
                                <span
                                    >Nomor Virtual Account
                                    {{
                                        props.virtualAccounts[selectedBankIndex]
                                            ?.bank
                                    }}</span
                                >
                                <span
                                    class="font-medium text-emerald-600 dark:text-emerald-400"
                                    >Bebas Biaya Admin</span
                                >
                            </div>

                            <div
                                class="flex items-center justify-between gap-2 rounded-lg bg-muted/50 p-2.5"
                            >
                                <span
                                    class="font-mono text-base font-bold tracking-wider text-foreground select-all sm:text-lg"
                                >
                                    {{
                                        props.virtualAccounts[selectedBankIndex]
                                            ?.va_number
                                    }}
                                </span>

                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="h-8 cursor-pointer px-2.5 text-xs font-medium"
                                    @click="
                                        copyToClipboard(
                                            props.virtualAccounts[
                                                selectedBankIndex
                                            ]?.va_number || '',
                                        )
                                    "
                                >
                                    <Check
                                        v-if="copiedVa"
                                        class="mr-1 h-3.5 w-3.5 text-emerald-500"
                                    />
                                    <Copy v-else class="mr-1 h-3.5 w-3.5" />
                                    {{ copiedVa ? 'Tersalin!' : 'Salin' }}
                                </Button>
                            </div>

                            <div class="text-[11px] text-muted-foreground">
                                Nama Penerima:
                                <strong class="text-foreground">{{
                                    props.virtualAccounts[selectedBankIndex]
                                        ?.account_name
                                }}</strong>
                            </div>
                        </div>

                        <!-- Langkah Pembayaran -->
                        <div
                            class="space-y-1.5 pt-1 text-[11px] text-muted-foreground"
                        >
                            <p class="font-semibold text-foreground">
                                Panduan Transfer Mobile Banking:
                            </p>
                            <ol class="list-inside list-decimal space-y-1 pl-1">
                                <li>
                                    Buka aplikasi m-Banking bank pilihan Anda.
                                </li>
                                <li>
                                    Pilih menu
                                    <strong
                                        >Bayar / Pembayaran &gt; Virtual
                                        Account</strong
                                    >.
                                </li>
                                <li>
                                    Masukkan nomor VA di atas, lalu konfirmasi
                                    nominal dan nama siswa.
                                </li>
                                <li>
                                    Setelah transaksi berhasil, status tagihan
                                    otomatis lunas dalam hitungan detik.
                                </li>
                            </ol>
                        </div>
                    </div>

                    <!-- Tab 2: QRIS -->
                    <div v-else class="space-y-3 py-2 text-center">
                        <div
                            class="inline-block rounded-xl border border-border/80 bg-white p-4 shadow-xs"
                        >
                            <!-- Simulated QR Code SVG -->
                            <svg
                                class="mx-auto h-44 w-44 text-black"
                                viewBox="0 0 120 120"
                                fill="currentColor"
                            >
                                <rect width="120" height="120" fill="#ffffff" />
                                <!-- Corner 1 -->
                                <rect
                                    x="10"
                                    y="10"
                                    width="30"
                                    height="30"
                                    fill="#000000"
                                />
                                <rect
                                    x="14"
                                    y="14"
                                    width="22"
                                    height="22"
                                    fill="#ffffff"
                                />
                                <rect
                                    x="18"
                                    y="18"
                                    width="14"
                                    height="14"
                                    fill="#000000"
                                />
                                <!-- Corner 2 -->
                                <rect
                                    x="80"
                                    y="10"
                                    width="30"
                                    height="30"
                                    fill="#000000"
                                />
                                <rect
                                    x="84"
                                    y="14"
                                    width="22"
                                    height="22"
                                    fill="#ffffff"
                                />
                                <rect
                                    x="88"
                                    y="18"
                                    width="14"
                                    height="14"
                                    fill="#000000"
                                />
                                <!-- Corner 3 -->
                                <rect
                                    x="10"
                                    y="80"
                                    width="30"
                                    height="30"
                                    fill="#000000"
                                />
                                <rect
                                    x="14"
                                    y="84"
                                    width="22"
                                    height="22"
                                    fill="#ffffff"
                                />
                                <rect
                                    x="18"
                                    y="88"
                                    width="14"
                                    height="14"
                                    fill="#000000"
                                />
                                <!-- Random data dots -->
                                <rect
                                    x="46"
                                    y="12"
                                    width="6"
                                    height="6"
                                    fill="#000000"
                                />
                                <rect
                                    x="58"
                                    y="12"
                                    width="14"
                                    height="6"
                                    fill="#000000"
                                />
                                <rect
                                    x="46"
                                    y="24"
                                    width="10"
                                    height="8"
                                    fill="#000000"
                                />
                                <rect
                                    x="62"
                                    y="24"
                                    width="8"
                                    height="14"
                                    fill="#000000"
                                />
                                <rect
                                    x="12"
                                    y="48"
                                    width="18"
                                    height="6"
                                    fill="#000000"
                                />
                                <rect
                                    x="12"
                                    y="60"
                                    width="8"
                                    height="12"
                                    fill="#000000"
                                />
                                <rect
                                    x="26"
                                    y="60"
                                    width="14"
                                    height="6"
                                    fill="#000000"
                                />
                                <rect
                                    x="46"
                                    y="46"
                                    width="28"
                                    height="28"
                                    fill="#000000"
                                />
                                <rect
                                    x="52"
                                    y="52"
                                    width="16"
                                    height="16"
                                    fill="#ffffff"
                                />
                                <rect
                                    x="56"
                                    y="56"
                                    width="8"
                                    height="8"
                                    fill="#000000"
                                />
                                <rect
                                    x="80"
                                    y="46"
                                    width="12"
                                    height="12"
                                    fill="#000000"
                                />
                                <rect
                                    x="98"
                                    y="46"
                                    width="12"
                                    height="6"
                                    fill="#000000"
                                />
                                <rect
                                    x="98"
                                    y="58"
                                    width="12"
                                    height="16"
                                    fill="#000000"
                                />
                                <rect
                                    x="80"
                                    y="64"
                                    width="12"
                                    height="10"
                                    fill="#000000"
                                />
                                <rect
                                    x="48"
                                    y="80"
                                    width="14"
                                    height="8"
                                    fill="#000000"
                                />
                                <rect
                                    x="68"
                                    y="80"
                                    width="10"
                                    height="14"
                                    fill="#000000"
                                />
                                <rect
                                    x="48"
                                    y="94"
                                    width="8"
                                    height="16"
                                    fill="#000000"
                                />
                                <rect
                                    x="62"
                                    y="100"
                                    width="16"
                                    height="10"
                                    fill="#000000"
                                />
                                <rect
                                    x="84"
                                    y="84"
                                    width="26"
                                    height="6"
                                    fill="#000000"
                                />
                                <rect
                                    x="84"
                                    y="96"
                                    width="12"
                                    height="14"
                                    fill="#000000"
                                />
                                <rect
                                    x="102"
                                    y="96"
                                    width="8"
                                    height="14"
                                    fill="#000000"
                                />
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-foreground">
                            QRIS Standar Pembayaran Nasional
                        </p>
                        <p
                            class="mx-auto max-w-xs text-[11px] text-muted-foreground"
                        >
                            Buka aplikasi e-Wallet (GoPay, OVO, ShopeePay, Dana)
                            atau Mobile Banking apa saja, lalu arahkan kamera ke
                            kode QR di atas.
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="flex items-center justify-end border-t border-border bg-muted/20 p-3.5 sm:px-5"
                >
                    <Button
                        size="sm"
                        variant="outline"
                        class="h-8 cursor-pointer px-4 text-xs"
                        @click="closePaymentModal"
                    >
                        Tutup
                    </Button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
