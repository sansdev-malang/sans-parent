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
const remainingTodayFormatted =
    'Rp ' + Math.max(0, remainingToday).toLocaleString('id-ID');
</script>

<template>
    <Head title="Kantin Sehat & SANS Pay" />

    <div class="w-full flex-1 space-y-5 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                >
                    Kantin Sehat & Dompet Saku (SANS Pay)
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground sm:text-sm">
                    Pantau asupan gizi jajanan siswa di sekolah, kendalikan
                    batas saku harian, dan catat pantangan alergi.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    class="h-9 cursor-pointer px-3 text-xs font-medium"
                    @click="isSettingsModalOpen = true"
                >
                    <Settings class="mr-1.5 h-3.5 w-3.5" />
                    Atur Batas & Alergi
                </Button>

                <Button
                    size="sm"
                    class="h-9 cursor-pointer px-3.5 text-xs font-medium"
                    @click="isTopUpModalOpen = true"
                >
                    <Plus class="mr-1.5 h-3.5 w-3.5" />
                    Isi Saldo Kartu
                </Button>
            </div>
        </div>

        <!-- POPUP OTOMATIS: TAHAP PENGEMBANGAN -->
        <Teleport to="body">
            <div
                v-if="showDevNoticeModal"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-slate-950/60 p-0 backdrop-blur-xs sm:items-center sm:p-4"
                @click.self="showDevNoticeModal = false"
            >
                <div
                    class="relative max-h-[90dvh] w-full max-w-lg animate-in overflow-y-auto rounded-t-3xl border-t border-border bg-card p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-card-foreground shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-3xl sm:border sm:p-6 sm:pb-6 sm:zoom-in-95 sm:fade-in"
                >
                    <div
                        class="mx-auto mb-3 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                    ></div>
                    <button
                        type="button"
                        @click="showDevNoticeModal = false"
                        class="absolute top-4 right-4 cursor-pointer rounded-full p-1.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    >
                        <X class="h-4 w-4" />
                    </button>

                    <div class="mb-4 flex items-center gap-3">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400"
                        >
                            <Store class="h-6 w-6" />
                        </div>
                        <div>
                            <div
                                class="mb-1 inline-flex items-center gap-1.5 rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[10px] font-extrabold tracking-wider text-amber-700 uppercase dark:text-amber-300"
                            >
                                <Sparkles class="h-3 w-3" />
                                Tahap Pengembangan
                            </div>
                            <h3
                                class="text-base leading-tight font-black text-foreground sm:text-lg"
                            >
                                Kantin Sehat & Dompet Saku (SANS Pay)
                            </h3>
                        </div>
                    </div>

                    <div
                        class="space-y-3 text-xs leading-relaxed text-muted-foreground"
                    >
                        <p>
                            Fitur <strong>Kantin Sehat & SANS Pay</strong> saat
                            ini sedang dalam
                            <strong>tahap integrasi dan uji coba</strong> dengan
                            sistem mesin kasir pintar (POS) dan kartu nirsentuh
                            (RFID) di kantin sekolah.
                        </p>
                        <div
                            class="space-y-2 rounded-2xl border border-border/70 bg-muted/60 p-3.5"
                        >
                            <div
                                class="flex items-center gap-1.5 text-xs font-bold text-foreground"
                            >
                                <ShieldCheck
                                    class="h-4 w-4 text-emerald-600 dark:text-emerald-400"
                                />
                                <span>Fitur yang Akan Hadir:</span>
                            </div>
                            <ul
                                class="list-inside list-disc space-y-1 pl-1 text-[11.5px] text-muted-foreground"
                            >
                                <li>
                                    Top up saldo saku digital siswa secara
                                    instan via VA / QRIS.
                                </li>
                                <li>
                                    Pembatasan jajan harian dan proteksi
                                    otomatis untuk makanan alergen siswa.
                                </li>
                                <li>
                                    Laporan gizi transparan: pantau menu makanan
                                    yang dibeli ananda setiap hari.
                                </li>
                            </ul>
                        </div>
                        <p class="text-[11px] text-muted-foreground italic">
                            *Data saldo, kartu, dan transaksi yang tampil pada
                            halaman ini saat ini merupakan simulasi antarmuka.
                        </p>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <Button
                            type="button"
                            class="h-9 cursor-pointer rounded-xl px-5 text-xs font-bold"
                            @click="showDevNoticeModal = false"
                        >
                            Saya Mengerti
                        </Button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- BANNER PERINGATAN PENGEMBANGAN -->
        <div
            class="flex flex-col justify-between gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-xs text-amber-900 shadow-xs sm:flex-row sm:items-center dark:text-amber-200"
        >
            <div class="flex items-start gap-3">
                <div
                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300"
                >
                    <Store class="h-4 w-4" />
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold">
                        <span>Fitur Tahap Integrasi & Pengembangan</span>
                        <span
                            class="rounded-full border border-amber-500/30 bg-amber-500/20 px-2 py-0.5 text-[9.5px] font-extrabold tracking-wide text-amber-700 uppercase dark:text-amber-300"
                        >
                            Pilot Project
                        </span>
                    </div>
                    <p
                        class="mt-0.5 text-[11.5px] leading-relaxed text-amber-800/80 dark:text-amber-300/80"
                    >
                        Layanan dompet saku dan kantin sehat sedang
                        disinkronisasikan dengan sistem kasir kantin fisik
                        sekolah. Seluruh angka saldo dan riwayat transaksi di
                        bawah ini masih bersifat simulasi.
                    </p>
                </div>
            </div>
            <Button
                size="sm"
                variant="outline"
                @click="showDevNoticeModal = true"
                class="h-8 shrink-0 cursor-pointer self-start border-amber-500/40 px-3 text-xs font-semibold text-amber-900 hover:bg-amber-500/15 sm:self-auto dark:text-amber-200"
            >
                Pelajari Info
            </Button>
        </div>

        <!-- Flash Alert -->
        <div
            v-if="page.props.flash && (page.props.flash as any).success"
            class="flex items-center gap-2.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300"
        >
            <CheckCircle2
                class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400"
            />
            <span>{{ (page.props.flash as any).success }}</span>
        </div>

        <!-- Grid: Smart RFID Card (Left) & Metrics / Allergy Alerts (Right) -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <!-- Digital Smart Canteen Card (5 Cols) -->
            <div class="space-y-4 lg:col-span-5">
                <div
                    class="relative flex h-56 flex-col justify-between overflow-hidden rounded-2xl border border-border/80 bg-linear-to-br from-slate-900 via-slate-800 to-emerald-950 p-5 text-white shadow-md sm:h-60"
                >
                    <!-- Subtle Glow -->
                    <div
                        class="pointer-events-none absolute -top-12 -right-12 h-40 w-40 rounded-full bg-emerald-500/20 blur-2xl"
                    ></div>

                    <!-- Top Bar: Logo & Status -->
                    <div class="z-10 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div
                                class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-500 text-xs font-bold text-slate-950"
                            >
                                SP
                            </div>
                            <div>
                                <div
                                    class="text-[10px] font-semibold tracking-wider text-emerald-400 uppercase"
                                >
                                    SANS Smart Canteen
                                </div>
                                <div class="text-xs font-bold text-white">
                                    Sekolah Anak Saleh
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/20 px-2.5 py-0.5 text-[10px] font-medium text-emerald-300"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-emerald-400"
                            ></span>
                            {{ props.cardInfo.status }}
                        </div>
                    </div>

                    <!-- Center: Card Number & Chip Simulation -->
                    <div class="z-10 py-1">
                        <div class="mb-1.5 flex items-center gap-2 opacity-80">
                            <!-- Simulated Smart Chip -->
                            <div
                                class="flex h-6 w-8 items-center justify-center rounded border border-amber-300 bg-amber-400/80"
                            >
                                <div
                                    class="h-3 w-5 rounded-xs border border-amber-600/60"
                                ></div>
                            </div>
                            <span
                                class="text-[10px] tracking-widest text-emerald-200"
                                >CONTACTLESS NFC / RFID</span
                            >
                        </div>
                        <div
                            class="font-mono text-sm font-semibold tracking-wider text-slate-200 sm:text-base"
                        >
                            {{ props.cardInfo.card_number }}
                        </div>
                    </div>

                    <!-- Bottom Bar: Balance & Student Name -->
                    <div
                        class="z-10 flex items-end justify-between border-t border-white/10 pt-2"
                    >
                        <div>
                            <div
                                class="text-[10px] tracking-wider text-slate-400 uppercase"
                            >
                                Saldo Kartu Saku
                            </div>
                            <div
                                class="text-xl font-extrabold text-white sm:text-2xl"
                            >
                                {{ props.cardInfo.balance_formatted }}
                            </div>
                        </div>

                        <div class="text-right">
                            <div
                                class="max-w-[140px] truncate text-xs font-bold text-white"
                            >
                                {{ props.student.name }}
                            </div>
                            <div class="text-[10px] text-slate-300">
                                {{ props.student.classroom }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Allergy Warning Banner -->
                <div
                    class="flex items-start gap-2.5 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs text-amber-900 dark:text-amber-300"
                >
                    <AlertTriangle
                        class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400"
                    />
                    <div class="space-y-0.5">
                        <div
                            class="font-bold text-amber-950 dark:text-amber-200"
                        >
                            Pantauan Alergi di Layar Kasir:
                        </div>
                        <div class="leading-relaxed">
                            {{
                                props.cardInfo.allergies ||
                                'Tidak ada pantangan alergi tercatat.'
                            }}
                        </div>
                        <p
                            class="pt-0.5 text-[10px] text-amber-800/80 dark:text-amber-300/80"
                        >
                            Peringatan ini otomatis berkedip di monitor kasir
                            kantin saat kartu siswa di-tap.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Spending Analytics & Rules (7 Cols) -->
            <div class="space-y-4 lg:col-span-7">
                <!-- 3 Metric Cards -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div
                        class="space-y-1 rounded-xl border border-border/80 bg-card p-3.5"
                    >
                        <div
                            class="flex items-center justify-between text-[11px] text-muted-foreground"
                        >
                            <span>Sisa Kuota Hari Ini</span>
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-emerald-500"
                            ></span>
                        </div>
                        <div
                            class="text-lg font-bold text-foreground sm:text-xl"
                        >
                            {{ remainingTodayFormatted }}
                        </div>
                        <p class="text-[10px] text-muted-foreground">
                            Terpakai:
                            {{ props.cardInfo.today_spent_formatted }} dari maks
                            {{ props.cardInfo.daily_limit_formatted }}
                        </p>
                    </div>

                    <div
                        class="space-y-1 rounded-xl border border-border/80 bg-card p-3.5"
                    >
                        <div class="text-[11px] text-muted-foreground">
                            Total Jajan Bulan Ini
                        </div>
                        <div
                            class="text-lg font-bold text-foreground sm:text-xl"
                        >
                            {{ props.summary.month_spent }}
                        </div>
                        <p class="text-[10px] text-muted-foreground">
                            {{ props.summary.transaction_count }} kali jajan
                            sehat
                        </p>
                    </div>

                    <div
                        class="space-y-1 rounded-xl border border-border/80 bg-card p-3.5"
                    >
                        <div class="text-[11px] text-muted-foreground">
                            Rata-rata Harian
                        </div>
                        <div
                            class="text-lg font-bold text-foreground sm:text-xl"
                        >
                            {{ props.summary.avg_daily_spent }}
                        </div>
                        <p
                            class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400"
                        >
                            Terkendali & hemat
                        </p>
                    </div>
                </div>

                <!-- Canteen Quality Assurance Card -->
                <div
                    class="space-y-2 rounded-xl border border-border/80 bg-muted/20 p-4 text-xs"
                >
                    <div
                        class="flex items-center gap-2 font-semibold text-foreground"
                    >
                        <Apple class="h-4 w-4 text-emerald-500" />
                        <span
                            >Kantin Sehat Sekolah Berstandar Halal &
                            Thayyib</span
                        >
                    </div>
                    <p
                        class="text-[11px] leading-relaxed text-muted-foreground"
                    >
                        Seluruh menu yang tersedia di kantin terpadu Yayasan
                        Anak Saleh dikurasi tanpa pengawet sintesis, tanpa
                        pewarna tekstil, dan tanpa MSG berlebih. Anak tidak
                        perlu membawa uang tunai fisik yang rawan hilang.
                    </p>
                </div>
            </div>
        </div>

        <!-- Riwayat Transaksi Jajan Sehat -->
        <div class="overflow-hidden rounded-xl border border-border/80 bg-card">
            <div
                class="flex items-center justify-between border-b border-border/80 p-4 py-3.5 sm:px-5"
            >
                <div>
                    <h2 class="text-sm font-bold text-foreground">
                        Riwayat Transaksi Jajan & Top Up
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Rincian menu yang dibeli di setiap sesi istirahat
                        sekolah.
                    </p>
                </div>
                <Store class="h-4 w-4 text-muted-foreground" />
            </div>

            <!-- Desktop View: Table -->
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr
                            class="border-b border-border/80 bg-muted/40 text-muted-foreground"
                        >
                            <th class="px-4 py-2.5 font-semibold">
                                Waktu & Tanggal
                            </th>
                            <th class="px-4 py-2.5 font-semibold">
                                Stan / Outlet
                            </th>
                            <th class="px-4 py-2.5 font-semibold">
                                Menu & Item
                            </th>
                            <th class="px-4 py-2.5 font-semibold">Kategori</th>
                            <th class="px-4 py-2.5 text-right font-semibold">
                                Nominal
                            </th>
                            <th class="px-4 py-2.5 text-right font-semibold">
                                Sisa Saldo
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/60">
                        <tr
                            v-for="tx in props.transactions"
                            :key="tx.id"
                            class="transition-colors hover:bg-muted/30"
                        >
                            <td
                                class="px-4 py-2.5 whitespace-nowrap text-muted-foreground"
                            >
                                {{ tx.datetime }}
                            </td>
                            <td
                                class="px-4 py-2.5 font-medium whitespace-nowrap text-foreground"
                            >
                                {{ tx.outlet }}
                            </td>
                            <td class="px-4 py-2.5 text-foreground">
                                {{ tx.items }}
                            </td>
                            <td
                                class="px-4 py-2.5 whitespace-nowrap text-muted-foreground"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <span
                                        class="h-1.5 w-1.5 rounded-full"
                                        :class="
                                            tx.amount < 0
                                                ? 'bg-primary'
                                                : 'bg-emerald-500'
                                        "
                                    ></span>
                                    {{ tx.category }}
                                </span>
                            </td>
                            <td
                                class="px-4 py-2.5 text-right font-bold whitespace-nowrap"
                                :class="
                                    tx.amount < 0
                                        ? 'text-primary'
                                        : 'text-foreground'
                                "
                            >
                                {{ tx.amount_formatted }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-right font-mono whitespace-nowrap text-muted-foreground"
                            >
                                {{ tx.balance_after }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View: Native Transaction Cards -->
            <div class="divide-y divide-border/60 sm:hidden">
                <div
                    v-for="tx in props.transactions"
                    :key="tx.id"
                    class="space-y-1.5 p-4 transition-colors hover:bg-muted/20"
                >
                    <div class="flex items-center justify-between text-xs">
                        <span
                            class="max-w-[200px] truncate font-medium text-foreground"
                            >{{ tx.outlet }}</span
                        >
                        <span
                            class="text-sm font-bold"
                            :class="
                                tx.amount < 0
                                    ? 'text-primary'
                                    : 'text-foreground'
                            "
                        >
                            {{ tx.amount_formatted }}
                        </span>
                    </div>

                    <div class="text-xs leading-snug text-muted-foreground">
                        {{ tx.items }}
                    </div>

                    <div
                        class="flex items-center justify-between border-t border-border/40 pt-1 text-[11px] text-muted-foreground"
                    >
                        <span class="flex items-center gap-1.5">
                            <span
                                class="h-1.5 w-1.5 rounded-full"
                                :class="
                                    tx.amount < 0
                                        ? 'bg-primary'
                                        : 'bg-emerald-500'
                                "
                            ></span>
                            {{ tx.category }} &bull;
                            {{ tx.datetime.split(',')[0] }}
                        </span>
                        <span class="font-mono text-[10px]"
                            >Sisa: {{ tx.balance_after }}</span
                        >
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
            class="fixed inset-0 z-50 flex animate-in items-end justify-center overscroll-contain bg-black/60 p-0 backdrop-blur-xs duration-200 fade-in sm:items-center sm:p-4"
            @click.self="isTopUpModalOpen = false"
        >
            <div
                class="flex max-h-[90vh] w-full max-w-md animate-in flex-col overflow-hidden rounded-t-3xl border-t border-border bg-card shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:zoom-in-95"
            >
                <div
                    class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-border bg-muted/30 p-4 py-3.5 sm:px-5"
                >
                    <div>
                        <h3
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Isi Ulang Saldo Kartu Kantin
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Saldo masuk secara instan ke kartu RFID siswa.
                        </p>
                    </div>
                    <button
                        class="cursor-pointer rounded-lg p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="isTopUpModalOpen = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <form
                    @submit.prevent="submitTopUp"
                    class="space-y-4 p-4 text-xs sm:p-5"
                >
                    <div
                        class="flex items-center justify-between rounded-xl border border-border/60 bg-muted/50 p-3"
                    >
                        <span class="text-muted-foreground"
                            >Saldo saat ini:</span
                        >
                        <strong class="text-sm text-foreground">{{
                            props.cardInfo.balance_formatted
                        }}</strong>
                    </div>

                    <div class="space-y-2">
                        <Label class="text-xs font-semibold"
                            >Pilih Nominal Pengisian:</Label
                        >
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="amt in [25000, 50000, 100000, 200000]"
                                :key="amt"
                                type="button"
                                class="cursor-pointer rounded-lg border p-2.5 text-center text-xs font-bold transition-all"
                                :class="[
                                    topUpForm.amount === amt
                                        ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary'
                                        : 'border-border/80 text-foreground hover:bg-muted/40',
                                ]"
                                @click="topUpForm.amount = amt"
                            >
                                Rp {{ amt.toLocaleString('id-ID') }}
                            </button>
                        </div>
                    </div>

                    <div
                        class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-3 text-[11px] text-emerald-800 dark:text-emerald-300"
                    >
                        Simulasi: Saldo langsung bertambah tanpa biaya
                        administrasi transfer bank.
                    </div>

                    <div
                        class="flex items-center justify-end gap-2 border-t border-border pt-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 cursor-pointer px-3 text-xs"
                            @click="isTopUpModalOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            class="h-8 cursor-pointer px-4 text-xs"
                            :disabled="topUpForm.processing"
                        >
                            {{
                                topUpForm.processing
                                    ? 'Memproses...'
                                    : 'Konfirmasi Isi Saldo'
                            }}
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
            class="fixed inset-0 z-50 flex animate-in items-end justify-center overscroll-contain bg-black/60 p-0 backdrop-blur-xs duration-200 fade-in sm:items-center sm:p-4"
            @click.self="isSettingsModalOpen = false"
        >
            <div
                class="flex max-h-[90vh] w-full max-w-md animate-in flex-col overflow-hidden rounded-t-3xl border-t border-border bg-card shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:zoom-in-95"
            >
                <div
                    class="mx-auto mt-2.5 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-border bg-muted/30 p-4 py-3.5 sm:px-5"
                >
                    <div>
                        <h3
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Pengaturan Batas & Catatan Alergi
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Kontrol keamanan pengeluaran dan kesehatan siswa.
                        </p>
                    </div>
                    <button
                        class="cursor-pointer rounded-lg p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                        @click="isSettingsModalOpen = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <form
                    @submit.prevent="submitSettings"
                    class="space-y-3.5 p-4 text-xs sm:p-5"
                >
                    <div class="space-y-1.5">
                        <Label for="daily_limit" class="text-xs font-semibold"
                            >Batas Belanja Maksimal Per Hari (Rp)</Label
                        >
                        <Input
                            id="daily_limit"
                            type="number"
                            min="5000"
                            max="100000"
                            step="5000"
                            v-model="settingsForm.daily_limit"
                            class="h-8.5 font-mono text-xs"
                            required
                        />
                        <p class="text-[10px] text-muted-foreground">
                            Jika transaksi melebihi batas ini dalam sehari,
                            kasir kantin akan menolak transaksi secara otomatis.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="allergies" class="text-xs font-semibold"
                            >Catatan Pantangan Alergi / Makanan</Label
                        >
                        <Input
                            id="allergies"
                            v-model="settingsForm.allergies"
                            placeholder="Contoh: Alergi kacang tanah, seafood, cokelat pekat..."
                            class="h-8.5 text-xs"
                        />
                        <p class="text-[10px] text-muted-foreground">
                            Tercatat di monitor POS kasir setiap stan kantin
                            saat melakukan pembayaran.
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-end gap-2 border-t border-border pt-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 cursor-pointer px-3 text-xs"
                            @click="isSettingsModalOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            class="h-8 cursor-pointer px-4 text-xs"
                            :disabled="settingsForm.processing"
                        >
                            {{
                                settingsForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Pengaturan'
                            }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
