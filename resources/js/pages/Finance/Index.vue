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

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Keuangan & Tagihan SPP
                </h1>
                <p class="text-xs sm:text-sm text-muted-foreground mt-0.5">
                    Informasi tagihan pendidikan, panduan transfer Virtual Account resmi, dan arsip kuitansi digital.
                </p>
            </div>

            <Button
                v-if="props.summary.unpaid_count > 0"
                size="sm"
                class="h-9 px-4 text-xs font-medium self-start sm:self-auto cursor-pointer"
                @click="openPaymentModal()"
            >
                <CreditCard class="w-3.5 h-3.5 mr-1.5" />
                Bayar Semua ({{ props.summary.total_unpaid_formatted }})
            </Button>
        </div>

        <!-- Status Integrasi Keuangan Unit -->
        <div
            v-if="!props.isIntegrated"
            class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5 sm:px-4 flex items-start gap-2.5 text-xs text-amber-800 dark:text-amber-300"
        >
            <AlertCircle class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div>
                <p class="font-semibold">Sistem Keuangan &amp; Tagihan SPP Unit {{ props.unitName }} Belum Terhubung</p>
                <p class="text-[11px] opacity-90 mt-0.5">
                    Data tagihan riil akan otomatis tampil apabila modul pembayaran unit telah terhubung. Untuk informasi tagihan atau pembayaran terkini, silakan hubungi bagian Keuangan / Tata Usaha sekolah.
                </p>
            </div>
        </div>

        <!-- Ringkasan Keuangan (Clean Metric Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="flex items-center justify-between text-xs text-muted-foreground mb-1.5">
                    <span>Total Tagihan Aktif</span>
                    <span class="inline-flex items-center gap-1.5 font-medium text-amber-600 dark:text-amber-400">
                        <span class="w-2 h-2 rounded-full" :class="props.summary.unpaid_count > 0 ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500'"></span>
                        {{ props.summary.unpaid_count }} Belum Lunas
                    </span>
                </div>
                <div class="text-2xl font-bold tracking-tight text-foreground">
                    {{ props.summary.total_unpaid_formatted }}
                </div>
                <p class="text-[11px] text-muted-foreground mt-1">
                    {{ props.activeBills.length > 0 ? `Jatuh tempo terdekat: ${props.activeBills[0].due_date}` : 'Belum ada tagihan tercatat' }}
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="flex items-center justify-between text-xs text-muted-foreground mb-1.5">
                    <span>Pembayaran Terakhir</span>
                    <span class="inline-flex items-center gap-1.5 font-medium" :class="props.paidHistory.length > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground'">
                        <span class="w-2 h-2 rounded-full" :class="props.paidHistory.length > 0 ? 'bg-emerald-500' : 'bg-muted-foreground/40'"></span>
                        {{ props.paidHistory.length > 0 ? 'Terverifikasi' : 'Belum ada' }}
                    </span>
                </div>
                <div class="text-2xl font-bold tracking-tight text-foreground">
                    {{ props.summary.latest_payment_date }}
                </div>
                <p class="text-[11px] text-muted-foreground mt-1">
                    {{ props.paidHistory.length > 0 ? `Via ${props.paidHistory[0].method}` : 'Menunggu sinkronisasi transaksi' }}
                </p>
            </div>

            <div class="rounded-xl border border-border/80 bg-card p-4">
                <div class="flex items-center justify-between text-xs text-muted-foreground mb-1.5">
                    <span>Kanal Pembayaran</span>
                    <span class="text-muted-foreground text-[11px]">{{ props.isIntegrated ? 'Aktif' : 'Informasi Unit' }}</span>
                </div>
                <div class="text-sm font-semibold text-foreground flex items-center gap-2 mt-1">
                    <Building2 class="w-4 h-4 text-primary" />
                    Tata Usaha / Keuangan {{ props.unitName }}
                </div>
                <p class="text-[11px] text-muted-foreground mt-1.5">
                    Hubungi petugas keuangan sekolah apabila membutuhkan rekap tagihan manual.
                </p>
            </div>
        </div>

        <!-- Tagihan Menunggu Pembayaran -->
        <div class="rounded-xl border border-border/80 bg-card overflow-hidden">
            <div class="p-4 sm:px-5 py-3.5 border-b border-border/80 flex items-center justify-between">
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
                <CheckCircle2 class="w-8 h-8 text-emerald-500 mx-auto mb-2" />
                <p class="text-sm font-medium text-foreground">Alhamdulillah, tidak ada tagihan tertunggak.</p>
                <p class="text-xs text-muted-foreground mt-0.5">Semua kewajiban administrasi pendidikan ananda telah lunas.</p>
            </div>

            <div v-else class="divide-y divide-border/60">
                <div
                    v-for="bill in props.activeBills"
                    :key="bill.id"
                    class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-muted/30 transition-colors"
                >
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span class="text-xs font-medium text-muted-foreground">{{ bill.category }}</span>
                        </div>
                        <h3 class="text-sm font-semibold text-foreground">
                            {{ bill.title }}
                        </h3>
                        <div class="flex items-center gap-3 text-xs text-muted-foreground">
                            <span class="flex items-center gap-1">
                                <Calendar class="w-3.5 h-3.5" />
                                Jatuh tempo: {{ bill.due_date }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-4 pt-2 sm:pt-0 border-t sm:border-t-0 border-border/40">
                        <div class="text-left sm:text-right">
                            <div class="text-base font-bold text-foreground">
                                {{ bill.amount_formatted }}
                            </div>
                            <div class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">
                                {{ bill.status_label }}
                            </div>
                        </div>

                        <Button
                            size="sm"
                            variant="outline"
                            class="h-8 px-3 text-xs cursor-pointer border-border/80"
                            @click="openPaymentModal(bill)"
                        >
                            Bayar Sekarang
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Pembayaran & Kuitansi Digital -->
        <div class="rounded-2xl border border-border/80 bg-card overflow-hidden shadow-xs">
            <div class="p-4 sm:px-5 py-3.5 border-b border-border/80 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Riwayat Pembayaran & Kuitansi Resmi
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Arsip bukti pembayaran sah yang dapat diunduh kapan saja.
                    </p>
                </div>
                <Receipt class="w-4 h-4 text-muted-foreground" />
            </div>

            <!-- Desktop View: Table -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-border/80 bg-muted/40 text-muted-foreground">
                            <th class="py-2.5 px-4 font-semibold">No. Kuitansi</th>
                            <th class="py-2.5 px-4 font-semibold">Uraian Tagihan</th>
                            <th class="py-2.5 px-4 font-semibold">Waktu Bayar</th>
                            <th class="py-2.5 px-4 font-semibold">Kanal Transfer</th>
                            <th class="py-2.5 px-4 font-semibold text-right">Nominal</th>
                            <th class="py-2.5 px-4 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="item in props.paidHistory"
                            :key="item.id"
                            class="hover:bg-muted/30 transition-colors"
                        >
                            <td class="py-2.5 px-4 font-mono font-medium text-foreground">
                                {{ item.receipt_no }}
                            </td>
                            <td class="py-2.5 px-4 font-medium text-foreground">
                                {{ item.title }}
                            </td>
                            <td class="py-2.5 px-4 text-muted-foreground whitespace-nowrap">
                                {{ item.paid_at }}
                            </td>
                            <td class="py-2.5 px-4 text-muted-foreground whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    {{ item.method }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 font-bold text-right text-foreground whitespace-nowrap">
                                {{ item.amount_formatted }}
                            </td>
                            <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                <a
                                    :href="`/finance/receipt/${item.id}`"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                                >
                                    <ArrowDownToLine class="w-3.5 h-3.5" />
                                    Unduh Kuitansi
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile App View: Native Receipt Cards -->
            <div class="sm:hidden divide-y divide-border/60">
                <div
                    v-for="item in props.paidHistory"
                    :key="item.id"
                    class="p-4 space-y-2 hover:bg-muted/20 transition-colors"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono text-muted-foreground text-[11px]">{{ item.receipt_no }}</span>
                        <span class="font-bold text-foreground text-sm">{{ item.amount_formatted }}</span>
                    </div>

                    <div class="font-medium text-xs text-foreground">
                        {{ item.title }}
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-muted-foreground pt-1">
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ item.method }} &bull; {{ item.paid_at.split(',')[0] }}
                        </span>

                        <a
                            :href="`/finance/receipt/${item.id}`"
                            target="_blank"
                            class="inline-flex items-center gap-1 font-semibold text-primary"
                        >
                            <ArrowDownToLine class="w-3 h-3" />
                            Unduh PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Catatan Tambahan Administrasi Keuangan -->
        <div class="rounded-xl border border-border/80 bg-muted/20 p-4 text-xs text-muted-foreground flex items-start gap-3">
            <HelpCircle class="w-4 h-4 text-primary shrink-0 mt-0.5" />
            <div class="space-y-1">
                <p class="font-medium text-foreground">
                    Informasi Pembayaran Administrasi Sekolah
                </p>
                <p class="leading-relaxed">
                    Setiap pembayaran yang dilakukan melalui nomor Virtual Account di atas akan diverifikasi dan disahkan oleh sistem keuangan Yayasan Anak Saleh dalam hitungan detik. Jika Anda memiliki kendala perbankan atau membutuhkan keringanan komite, hubungi bagian tata usaha di jam kerja: (0341) 567890 atau loket administrasi masing-masing unit.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal Panduan Bayar / Virtual Account (Bottom-Sheet on Mobile) -->
    <Teleport to="body">
        <div
            v-if="isPayModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200 overscroll-contain"
            @click.self="closePaymentModal"
        >
        <div class="bg-card border-t sm:border border-border w-full max-w-lg rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200 max-h-[90vh] flex flex-col">
            <!-- Mobile pull bar -->
            <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mt-2.5"></div>

            <!-- Modal Header -->
            <div class="p-4 sm:px-5 py-3.5 border-b border-border flex items-center justify-between bg-muted/30">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-foreground">
                        Instruksi Pembayaran Tagihan
                    </h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        {{ selectedBill ? selectedBill.title : 'Pembayaran Seluruh Tagihan Aktif' }}
                    </p>
                </div>
                <button
                    class="p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                    @click="closePaymentModal"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-4 sm:p-5 space-y-4 max-h-[80vh] overflow-y-auto text-xs">
                <!-- Nominal yang harus dibayar -->
                <div class="rounded-xl bg-muted/40 border border-border/60 p-3.5 flex items-center justify-between">
                    <div>
                        <div class="text-[11px] text-muted-foreground">Total yang harus ditransfer:</div>
                        <div class="text-xl font-extrabold text-foreground mt-0.5">
                            {{ selectedBill ? selectedBill.amount_formatted : props.summary.total_unpaid_formatted }}
                        </div>
                    </div>
                    <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Otomatis Terverifikasi
                    </span>
                </div>

                <!-- Tab Kanal (Virtual Account vs QRIS) -->
                <div class="flex items-center gap-1 p-1 bg-muted rounded-lg text-xs">
                    <button
                        class="flex-1 py-1.5 rounded-md font-medium text-center transition-all cursor-pointer"
                        :class="[
                            activeTab === 'va'
                                ? 'bg-card text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                        @click="activeTab = 'va'"
                    >
                        Virtual Account Bank
                    </button>
                    <button
                        class="flex-1 py-1.5 rounded-md font-medium text-center transition-all cursor-pointer"
                        :class="[
                            activeTab === 'qris'
                                ? 'bg-card text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        ]"
                        @click="activeTab = 'qris'"
                    >
                        Scan QRIS Nasional
                    </button>
                </div>

                <!-- Tab 1: Virtual Account -->
                <div v-if="activeTab === 'va'" class="space-y-3">
                    <div class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">
                        Pilih Bank Tujuan:
                    </div>

                    <!-- Bank Options -->
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="(va, idx) in props.virtualAccounts"
                            :key="va.bank"
                            class="p-2.5 rounded-lg border text-left transition-all cursor-pointer flex flex-col justify-between h-16"
                            :class="[
                                selectedBankIndex === idx
                                    ? 'border-primary bg-primary/5 text-foreground ring-1 ring-primary'
                                    : 'border-border/80 hover:bg-muted/40 text-muted-foreground'
                            ]"
                            @click="selectedBankIndex = idx"
                        >
                            <span class="font-bold text-xs leading-tight">
                                {{ va.bank.includes('BSI') ? 'BSI Syariah' : (va.bank.includes('Mandiri') ? 'Mandiri' : 'BCA') }}
                            </span>
                            <span class="text-[10px] text-muted-foreground">VA Otomatis</span>
                        </button>
                    </div>

                    <!-- Nomor VA Card -->
                    <div class="rounded-xl border border-border bg-card p-4 space-y-2.5">
                        <div class="flex items-center justify-between text-muted-foreground text-[11px]">
                            <span>Nomor Virtual Account {{ props.virtualAccounts[selectedBankIndex]?.bank }}</span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Bebas Biaya Admin</span>
                        </div>

                        <div class="flex items-center justify-between gap-2 p-2.5 bg-muted/50 rounded-lg">
                            <span class="font-mono text-base sm:text-lg font-bold tracking-wider text-foreground select-all">
                                {{ props.virtualAccounts[selectedBankIndex]?.va_number }}
                            </span>

                            <Button
                                size="sm"
                                variant="outline"
                                class="h-8 px-2.5 text-xs font-medium cursor-pointer"
                                @click="copyToClipboard(props.virtualAccounts[selectedBankIndex]?.va_number || '')"
                            >
                                <Check v-if="copiedVa" class="w-3.5 h-3.5 mr-1 text-emerald-500" />
                                <Copy v-else class="w-3.5 h-3.5 mr-1" />
                                {{ copiedVa ? 'Tersalin!' : 'Salin' }}
                            </Button>
                        </div>

                        <div class="text-[11px] text-muted-foreground">
                            Nama Penerima: <strong class="text-foreground">{{ props.virtualAccounts[selectedBankIndex]?.account_name }}</strong>
                        </div>
                    </div>

                    <!-- Langkah Pembayaran -->
                    <div class="space-y-1.5 pt-1 text-[11px] text-muted-foreground">
                        <p class="font-semibold text-foreground">Panduan Transfer Mobile Banking:</p>
                        <ol class="list-decimal list-inside space-y-1 pl-1">
                            <li>Buka aplikasi m-Banking bank pilihan Anda.</li>
                            <li>Pilih menu <strong>Bayar / Pembayaran &gt; Virtual Account</strong>.</li>
                            <li>Masukkan nomor VA di atas, lalu konfirmasi nominal dan nama siswa.</li>
                            <li>Setelah transaksi berhasil, status tagihan otomatis lunas dalam hitungan detik.</li>
                        </ol>
                    </div>
                </div>

                <!-- Tab 2: QRIS -->
                <div v-else class="space-y-3 text-center py-2">
                    <div class="bg-white p-4 rounded-xl inline-block shadow-xs border border-border/80">
                        <!-- Simulated QR Code SVG -->
                        <svg class="w-44 h-44 mx-auto text-black" viewBox="0 0 120 120" fill="currentColor">
                            <rect width="120" height="120" fill="#ffffff"/>
                            <!-- Corner 1 -->
                            <rect x="10" y="10" width="30" height="30" fill="#000000"/>
                            <rect x="14" y="14" width="22" height="22" fill="#ffffff"/>
                            <rect x="18" y="18" width="14" height="14" fill="#000000"/>
                            <!-- Corner 2 -->
                            <rect x="80" y="10" width="30" height="30" fill="#000000"/>
                            <rect x="84" y="14" width="22" height="22" fill="#ffffff"/>
                            <rect x="88" y="18" width="14" height="14" fill="#000000"/>
                            <!-- Corner 3 -->
                            <rect x="10" y="80" width="30" height="30" fill="#000000"/>
                            <rect x="14" y="84" width="22" height="22" fill="#ffffff"/>
                            <rect x="18" y="88" width="14" height="14" fill="#000000"/>
                            <!-- Random data dots -->
                            <rect x="46" y="12" width="6" height="6" fill="#000000"/>
                            <rect x="58" y="12" width="14" height="6" fill="#000000"/>
                            <rect x="46" y="24" width="10" height="8" fill="#000000"/>
                            <rect x="62" y="24" width="8" height="14" fill="#000000"/>
                            <rect x="12" y="48" width="18" height="6" fill="#000000"/>
                            <rect x="12" y="60" width="8" height="12" fill="#000000"/>
                            <rect x="26" y="60" width="14" height="6" fill="#000000"/>
                            <rect x="46" y="46" width="28" height="28" fill="#000000"/>
                            <rect x="52" y="52" width="16" height="16" fill="#ffffff"/>
                            <rect x="56" y="56" width="8" height="8" fill="#000000"/>
                            <rect x="80" y="46" width="12" height="12" fill="#000000"/>
                            <rect x="98" y="46" width="12" height="6" fill="#000000"/>
                            <rect x="98" y="58" width="12" height="16" fill="#000000"/>
                            <rect x="80" y="64" width="12" height="10" fill="#000000"/>
                            <rect x="48" y="80" width="14" height="8" fill="#000000"/>
                            <rect x="68" y="80" width="10" height="14" fill="#000000"/>
                            <rect x="48" y="94" width="8" height="16" fill="#000000"/>
                            <rect x="62" y="100" width="16" height="10" fill="#000000"/>
                            <rect x="84" y="84" width="26" height="6" fill="#000000"/>
                            <rect x="84" y="96" width="12" height="14" fill="#000000"/>
                            <rect x="102" y="96" width="8" height="14" fill="#000000"/>
                        </svg>
                    </div>
                    <p class="font-bold text-foreground text-xs">
                        QRIS Standar Pembayaran Nasional
                    </p>
                    <p class="text-[11px] text-muted-foreground max-w-xs mx-auto">
                        Buka aplikasi e-Wallet (GoPay, OVO, ShopeePay, Dana) atau Mobile Banking apa saja, lalu arahkan kamera ke kode QR di atas.
                    </p>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-3.5 sm:px-5 border-t border-border flex items-center justify-end bg-muted/20">
                <Button
                    size="sm"
                    variant="outline"
                    class="h-8 px-4 text-xs cursor-pointer"
                    @click="closePaymentModal"
                >
                    Tutup
                </Button>
            </div>
        </div>
        </div>
    </Teleport>
</template>

