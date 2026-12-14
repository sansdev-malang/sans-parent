<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    UtensilsCrossed,
    CreditCard,
    Plus,
    Settings,
    AlertTriangle,
    CheckCircle2,
    Clock,
    Apple,
    ShieldCheck,
    TrendingDown,
    X,
    Wallet,
    Info,
    Store,
    Sparkles,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kantin Sehat & Saku',
                href: '/canteen',
            },
        ],
    },
});

type CardInfo = {
    card_number: string;
    balance: number;
    balance_formatted: string;
    daily_limit: number;
    daily_limit_formatted: string;
    today_spent: number;
    today_spent_formatted: string;
    status: string;
    allergies: string;
    last_used: string;
};

type Transaction = {
    id: number;
    datetime: string;
    outlet: string;
    items: string;
    category: string;
    amount: number;
    amount_formatted: string;
    balance_after: string;
    status: string;
};

type Summary = {
    month_spent: string;
    transaction_count: number;
    avg_daily_spent: string;
    healthy_score: string;
};

type Student = {
    id: number;
    name: string;
    classroom: string;
    unit: string;
    nis: string;
};

type Props = {
    cardInfo: CardInfo;
    transactions: Transaction[];
    summary: Summary;
    student: Student;
};

const props = defineProps<Props>();
const page = usePage();

// Modals state
const isTopUpModalOpen = ref(false);
const isSettingsModalOpen = ref(false);
const showDevNoticeModal = ref(true);

// Top Up form
const topUpForm = useForm({
    amount: 50000,
});

const submitTopUp = () => {
    topUpForm.post('/canteen/topup', {
        preserveScroll: true,
        onSuccess: () => {
            isTopUpModalOpen.value = false;
        },
    });
};

// Settings form (daily limit & allergies)
const settingsForm = useForm({
    daily_limit: props.cardInfo.daily_limit,
    allergies: props.cardInfo.allergies,
});

const submitSettings = () => {
    settingsForm.post('/canteen/limit', {
        preserveScroll: true,
        onSuccess: () => {
            isSettingsModalOpen.value = false;
        },
    });
};

const remainingToday = props.cardInfo.daily_limit - props.cardInfo.today_spent;
const remainingTodayFormatted = 'Rp ' + Math.max(0, remainingToday).toLocaleString('id-ID');
</script>

<template>
    <Head title="Kantin Sehat & SANS Pay" />

    <div class="flex-1 space-y-5 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Kantin Sehat & Dompet Saku (SANS Pay)
                </h1>
                <p class="text-xs sm:text-sm text-muted-foreground mt-0.5">
                    Pantau asupan gizi jajanan siswa di sekolah, kendalikan batas saku harian, dan catat pantangan alergi.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    class="h-9 px-3 text-xs font-medium cursor-pointer"
                    @click="isSettingsModalOpen = true"
                >
                    <Settings class="w-3.5 h-3.5 mr-1.5" />
                    Atur Batas & Alergi
                </Button>

                <Button
                    size="sm"
                    class="h-9 px-3.5 text-xs font-medium cursor-pointer"
                    @click="isTopUpModalOpen = true"
                >
                    <Plus class="w-3.5 h-3.5 mr-1.5" />
                    Isi Saldo Kartu
                </Button>
            </div>
        </div>

        <!-- POPUP OTOMATIS: TAHAP PENGEMBANGAN -->
        <Teleport to="body">
            <div
                v-if="showDevNoticeModal"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/60 backdrop-blur-xs overscroll-contain"
                @click.self="showDevNoticeModal = false"
            >
                <div class="bg-card text-card-foreground border-t sm:border border-border rounded-t-3xl sm:rounded-3xl max-w-lg w-full p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 shadow-2xl relative animate-in slide-in-from-bottom-8 sm:fade-in sm:zoom-in-95 duration-200 max-h-[90dvh] overflow-y-auto">
                    <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mb-3"></div>
                    <button
                        type="button"
                        @click="showDevNoticeModal = false"
                        class="absolute top-4 right-4 p-1.5 rounded-full text-muted-foreground hover:text-foreground hover:bg-muted transition-colors cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>

                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <Store class="w-6 h-6" />
                        </div>
                        <div>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-500/20 text-amber-700 dark:text-amber-300 mb-1">
                                <Sparkles class="w-3 h-3" />
                                Tahap Pengembangan
                            </div>
                            <h3 class="text-base sm:text-lg font-black text-foreground leading-tight">
                                Kantin Sehat & Dompet Saku (SANS Pay)
                            </h3>
                        </div>
                    </div>

                    <div class="space-y-3 text-xs text-muted-foreground leading-relaxed">
                        <p>
                            Fitur <strong>Kantin Sehat & SANS Pay</strong> saat ini sedang dalam <strong>tahap integrasi dan uji coba</strong> dengan sistem mesin kasir pintar (POS) dan kartu nirsentuh (RFID) di kantin sekolah.
                        </p>
                        <div class="rounded-2xl bg-muted/60 p-3.5 border border-border/70 space-y-2">
                            <div class="font-bold text-foreground text-xs flex items-center gap-1.5">
                                <ShieldCheck class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                                <span>Fitur yang Akan Hadir:</span>
                            </div>
                            <ul class="list-disc list-inside space-y-1 text-[11.5px] text-muted-foreground pl-1">
                                <li>Top up saldo saku digital siswa secara instan via VA / QRIS.</li>
                                <li>Pembatasan jajan harian dan proteksi otomatis untuk makanan alergen siswa.</li>
                                <li>Laporan gizi transparan: pantau menu makanan yang dibeli ananda setiap hari.</li>
                            </ul>
                        </div>
                        <p class="text-[11px] text-muted-foreground italic">
                            *Data saldo, kartu, dan transaksi yang tampil pada halaman ini saat ini merupakan simulasi antarmuka.
                        </p>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <Button
                            type="button"
                            class="rounded-xl px-5 h-9 text-xs font-bold cursor-pointer"
                            @click="showDevNoticeModal = false"
                        >
                            Saya Mengerti
                        </Button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- BANNER PERINGATAN PENGEMBANGAN -->
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-xs text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0 mt-0.5">
                    <Store class="w-4 h-4" />
                </div>
                <div>
                    <div class="font-bold text-xs flex items-center gap-2">
                        <span>Fitur Tahap Integrasi & Pengembangan</span>
                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wide bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30">
                            Pilot Project
                        </span>
                    </div>
                    <p class="text-[11.5px] text-amber-800/80 dark:text-amber-300/80 mt-0.5 leading-relaxed">
                        Layanan dompet saku dan kantin sehat sedang disinkronisasikan dengan sistem kasir kantin fisik sekolah. Seluruh angka saldo dan riwayat transaksi di bawah ini masih bersifat simulasi.
                    </p>
                </div>
            </div>
            <Button
                size="sm"
                variant="outline"
                @click="showDevNoticeModal = true"
                class="self-start sm:self-auto h-8 px-3 text-xs font-semibold border-amber-500/40 text-amber-900 dark:text-amber-200 hover:bg-amber-500/15 cursor-pointer shrink-0"
            >
                Pelajari Info
            </Button>
        </div>

        <!-- Flash Alert -->
        <div
            v-if="page.props.flash && (page.props.flash as any).success"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300 flex items-center gap-2.5"
        >
            <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
            <span>{{ (page.props.flash as any).success }}</span>
        </div>

        <!-- Grid: Smart RFID Card (Left) & Metrics / Allergy Alerts (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Digital Smart Canteen Card (5 Cols) -->
            <div class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl border border-border/80 bg-linear-to-br from-slate-900 via-slate-800 to-emerald-950 text-white p-5 shadow-md relative overflow-hidden flex flex-col justify-between h-56 sm:h-60">
                    <!-- Subtle Glow -->
                    <div class="absolute -top-12 -right-12 w-40 h-40 bg-emerald-500/20 rounded-full blur-2xl pointer-events-none"></div>

                    <!-- Top Bar: Logo & Status -->
                    <div class="flex items-center justify-between z-10">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-emerald-500 text-slate-950 flex items-center justify-center font-bold text-xs">
                                SP
                            </div>
                            <div>
                                <div class="text-[10px] tracking-wider uppercase font-semibold text-emerald-400">
                                    SANS Smart Canteen
                                </div>
                                <div class="text-xs font-bold text-white">
                                    Sekolah Anak Saleh
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 text-[10px] font-medium bg-emerald-500/20 text-emerald-300 px-2.5 py-0.5 rounded-full border border-emerald-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            {{ props.cardInfo.status }}
                        </div>
                    </div>

                    <!-- Center: Card Number & Chip Simulation -->
                    <div class="z-10 py-1">
                        <div class="flex items-center gap-2 mb-1.5 opacity-80">
                            <!-- Simulated Smart Chip -->
                            <div class="w-8 h-6 rounded bg-amber-400/80 border border-amber-300 flex items-center justify-center">
                                <div class="w-5 h-3 border border-amber-600/60 rounded-xs"></div>
                            </div>
                            <span class="text-[10px] tracking-widest text-emerald-200">CONTACTLESS NFC / RFID</span>
                        </div>
                        <div class="font-mono text-sm sm:text-base font-semibold tracking-wider text-slate-200">
                            {{ props.cardInfo.card_number }}
                        </div>
                    </div>

                    <!-- Bottom Bar: Balance & Student Name -->
                    <div class="flex items-end justify-between z-10 pt-2 border-t border-white/10">
                        <div>
                            <div class="text-[10px] text-slate-400 uppercase tracking-wider">
                                Saldo Kartu Saku
                            </div>
                            <div class="text-xl sm:text-2xl font-extrabold text-white">
                                {{ props.cardInfo.balance_formatted }}
                            </div>
                        </div>

                        <div class="text-right">
                            <div class="text-xs font-bold text-white truncate max-w-[140px]">
                                {{ props.student.name }}
                            </div>
                            <div class="text-[10px] text-slate-300">
                                {{ props.student.classroom }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Allergy Warning Banner -->
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs text-amber-900 dark:text-amber-300 flex items-start gap-2.5">
                    <AlertTriangle class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                    <div class="space-y-0.5">
                        <div class="font-bold text-amber-950 dark:text-amber-200">
                            Pantauan Alergi di Layar Kasir:
                        </div>
                        <div class="leading-relaxed">
                            {{ props.cardInfo.allergies || 'Tidak ada pantangan alergi tercatat.' }}
                        </div>
                        <p class="text-[10px] text-amber-800/80 dark:text-amber-300/80 pt-0.5">
                            Peringatan ini otomatis berkedip di monitor kasir kantin saat kartu siswa di-tap.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Spending Analytics & Rules (7 Cols) -->
            <div class="lg:col-span-7 space-y-4">
                <!-- 3 Metric Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl border border-border/80 bg-card p-3.5 space-y-1">
                        <div class="text-[11px] text-muted-foreground flex items-center justify-between">
                            <span>Sisa Kuota Hari Ini</span>
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        </div>
                        <div class="text-lg sm:text-xl font-bold text-foreground">
                            {{ remainingTodayFormatted }}
                        </div>
                        <p class="text-[10px] text-muted-foreground">
                            Terpakai: {{ props.cardInfo.today_spent_formatted }} dari maks {{ props.cardInfo.daily_limit_formatted }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-border/80 bg-card p-3.5 space-y-1">
                        <div class="text-[11px] text-muted-foreground">
                            Total Jajan Bulan Ini
                        </div>
                        <div class="text-lg sm:text-xl font-bold text-foreground">
                            {{ props.summary.month_spent }}
                        </div>
                        <p class="text-[10px] text-muted-foreground">
                            {{ props.summary.transaction_count }} kali jajan sehat
                        </p>
                    </div>

                    <div class="rounded-xl border border-border/80 bg-card p-3.5 space-y-1">
                        <div class="text-[11px] text-muted-foreground">
                            Rata-rata Harian
                        </div>
                        <div class="text-lg sm:text-xl font-bold text-foreground">
                            {{ props.summary.avg_daily_spent }}
                        </div>
                        <p class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium">
                            Terkendali & hemat
                        </p>
                    </div>
                </div>

                <!-- Canteen Quality Assurance Card -->
                <div class="rounded-xl border border-border/80 bg-muted/20 p-4 text-xs space-y-2">
                    <div class="flex items-center gap-2 text-foreground font-semibold">
                        <Apple class="w-4 h-4 text-emerald-500" />
                        <span>Kantin Sehat Sekolah Berstandar Halal & Thayyib</span>
                    </div>
                    <p class="text-muted-foreground leading-relaxed text-[11px]">
                        Seluruh menu yang tersedia di kantin terpadu Yayasan Anak Saleh dikurasi tanpa pengawet sintesis, tanpa pewarna tekstil, dan tanpa MSG berlebih. Anak tidak perlu membawa uang tunai fisik yang rawan hilang.
                    </p>
                </div>
            </div>
        </div>

        <!-- Riwayat Transaksi Jajan Sehat -->
        <div class="rounded-xl border border-border/80 bg-card overflow-hidden">
            <div class="p-4 sm:px-5 py-3.5 border-b border-border/80 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Riwayat Transaksi Jajan & Top Up
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Rincian menu yang dibeli di setiap sesi istirahat sekolah.
                    </p>
                </div>
                <Store class="w-4 h-4 text-muted-foreground" />
            </div>

            <!-- Desktop View: Table -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-border/80 bg-muted/40 text-muted-foreground">
                            <th class="py-2.5 px-4 font-semibold">Waktu & Tanggal</th>
                            <th class="py-2.5 px-4 font-semibold">Stan / Outlet</th>
                            <th class="py-2.5 px-4 font-semibold">Menu & Item</th>
                            <th class="py-2.5 px-4 font-semibold">Kategori</th>
                            <th class="py-2.5 px-4 font-semibold text-right">Nominal</th>
                            <th class="py-2.5 px-4 font-semibold text-right">Sisa Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="tx in props.transactions"
                            :key="tx.id"
                            class="hover:bg-muted/30 transition-colors"
                        >
                            <td class="py-2.5 px-4 whitespace-nowrap text-muted-foreground">
                                {{ tx.datetime }}
                            </td>
                            <td class="py-2.5 px-4 font-medium text-foreground whitespace-nowrap">
                                {{ tx.outlet }}
                            </td>
                            <td class="py-2.5 px-4 text-foreground">
                                {{ tx.items }}
                            </td>
                            <td class="py-2.5 px-4 whitespace-nowrap text-muted-foreground">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="tx.amount < 0 ? 'bg-primary' : 'bg-emerald-500'"></span>
                                    {{ tx.category }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 text-right font-bold whitespace-nowrap" :class="tx.amount < 0 ? 'text-primary' : 'text-foreground'">
                                {{ tx.amount_formatted }}
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono text-muted-foreground whitespace-nowrap">
                                {{ tx.balance_after }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View: Native Transaction Cards -->
            <div class="sm:hidden divide-y divide-border/60">
                <div
                    v-for="tx in props.transactions"
                    :key="tx.id"
                    class="p-4 space-y-1.5 hover:bg-muted/20 transition-colors"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-foreground truncate max-w-[200px]">{{ tx.outlet }}</span>
                        <span class="font-bold text-sm" :class="tx.amount < 0 ? 'text-primary' : 'text-foreground'">
                            {{ tx.amount_formatted }}
                        </span>
                    </div>

                    <div class="text-xs text-muted-foreground leading-snug">
                        {{ tx.items }}
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-muted-foreground pt-1 border-t border-border/40">
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full" :class="tx.amount < 0 ? 'bg-primary' : 'bg-emerald-500'"></span>
                            {{ tx.category }} &bull; {{ tx.datetime.split(',')[0] }}
                        </span>
                        <span class="font-mono text-[10px]">Sisa: {{ tx.balance_after }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Isi Saldo Kartu (Top Up - Bottom Sheet on Mobile) -->
    <Teleport to="body">
        <div
            v-if="isTopUpModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200 overscroll-contain"
            @click.self="isTopUpModalOpen = false"
        >
        <div class="bg-card border-t sm:border border-border w-full max-w-md rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200 max-h-[90vh] flex flex-col">
            <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mt-2.5"></div>
            <div class="p-4 sm:px-5 py-3.5 border-b border-border flex items-center justify-between bg-muted/30">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-foreground">
                        Isi Ulang Saldo Kartu Kantin
                    </h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Saldo masuk secara instan ke kartu RFID siswa.
                    </p>
                </div>
                <button
                    class="p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                    @click="isTopUpModalOpen = false"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <form @submit.prevent="submitTopUp" class="p-4 sm:p-5 space-y-4 text-xs">
                <div class="rounded-xl bg-muted/50 p-3 flex items-center justify-between border border-border/60">
                    <span class="text-muted-foreground">Saldo saat ini:</span>
                    <strong class="text-foreground text-sm">{{ props.cardInfo.balance_formatted }}</strong>
                </div>

                <div class="space-y-2">
                    <Label class="text-xs font-semibold">Pilih Nominal Pengisian:</Label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            v-for="amt in [25000, 50000, 100000, 200000]"
                            :key="amt"
                            type="button"
                            class="p-2.5 rounded-lg border text-center transition-all cursor-pointer font-bold text-xs"
                            :class="[
                                topUpForm.amount === amt
                                    ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary'
                                    : 'border-border/80 hover:bg-muted/40 text-foreground'
                            ]"
                            @click="topUpForm.amount = amt"
                        >
                            Rp {{ amt.toLocaleString('id-ID') }}
                        </button>
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-[11px] text-emerald-800 dark:text-emerald-300">
                    Simulasi: Saldo langsung bertambah tanpa biaya administrasi transfer bank.
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-border">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 px-3 text-xs cursor-pointer"
                        @click="isTopUpModalOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        size="sm"
                        class="h-8 px-4 text-xs cursor-pointer"
                        :disabled="topUpForm.processing"
                    >
                        {{ topUpForm.processing ? 'Memproses...' : 'Konfirmasi Isi Saldo' }}
                    </Button>
                </div>
            </form>
        </div>
        </div>
    </Teleport>

    <!-- Modal Atur Batas Harian & Catatan Alergi (Bottom Sheet on Mobile) -->
    <Teleport to="body">
        <div
            v-if="isSettingsModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200 overscroll-contain"
            @click.self="isSettingsModalOpen = false"
        >
        <div class="bg-card border-t sm:border border-border w-full max-w-md rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200 max-h-[90vh] flex flex-col">
            <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mt-2.5"></div>
            <div class="p-4 sm:px-5 py-3.5 border-b border-border flex items-center justify-between bg-muted/30">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-foreground">
                        Pengaturan Batas & Catatan Alergi
                    </h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Kontrol keamanan pengeluaran dan kesehatan siswa.
                    </p>
                </div>
                <button
                    class="p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                    @click="isSettingsModalOpen = false"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <form @submit.prevent="submitSettings" class="p-4 sm:p-5 space-y-3.5 text-xs">
                <div class="space-y-1.5">
                    <Label for="daily_limit" class="text-xs font-semibold">Batas Belanja Maksimal Per Hari (Rp)</Label>
                    <Input
                        id="daily_limit"
                        type="number"
                        min="5000"
                        max="100000"
                        step="5000"
                        v-model="settingsForm.daily_limit"
                        class="h-8.5 text-xs font-mono"
                        required
                    />
                    <p class="text-[10px] text-muted-foreground">
                        Jika transaksi melebihi batas ini dalam sehari, kasir kantin akan menolak transaksi secara otomatis.
                    </p>
                </div>

                <div class="space-y-1.5">
                    <Label for="allergies" class="text-xs font-semibold">Catatan Pantangan Alergi / Makanan</Label>
                    <Input
                        id="allergies"
                        v-model="settingsForm.allergies"
                        placeholder="Contoh: Alergi kacang tanah, seafood, cokelat pekat..."
                        class="h-8.5 text-xs"
                    />
                    <p class="text-[10px] text-muted-foreground">
                        Tercatat di monitor POS kasir setiap stan kantin saat melakukan pembayaran.
                    </p>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-border">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 px-3 text-xs cursor-pointer"
                        @click="isSettingsModalOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        size="sm"
                        class="h-8 px-4 text-xs cursor-pointer"
                        :disabled="settingsForm.processing"
                    >
                        {{ settingsForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </Button>
                </div>
            </form>
        </div>
        </div>
    </Teleport>
</template>

