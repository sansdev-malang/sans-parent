<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    QrCode,
    ShieldCheck,
    Clock,
    UserCheck,
    Car,
    Phone,
    Plus,
    X,
    Maximize2,
    Share2,
    Calendar,
    AlertCircle,
    CheckCircle2,
    Info,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kartu Jemputan Digital',
                href: '/pickup',
            },
        ],
    },
});

type PassData = {
    code: string;
    student_name: string;
    nis: string;
    unit: string;
    unit_label: string;
    classroom: string;
    parent_name: string;
    parent_phone: string;
    valid_date: string;
    is_active: boolean;
    security_level: string;
    gate_notice: string;
};

type Delegate = {
    id: number;
    name: string;
    relation: string;
    phone: string;
    vehicle_plate: string;
    status: string;
    valid_until: string;
};

type GateLog = {
    id: number;
    date: string;
    time: string;
    gate: string;
    officer: string;
    picked_by: string;
    status: string;
    note: string;
};

type Props = {
    passData: PassData;
    delegates: Delegate[];
    gateLogs: GateLog[];
};

const props = defineProps<Props>();
const page = usePage();

// Modal states
const isFullscreenQr = ref(false);
const isAddDelegateOpen = ref(false);

// Delegate form
const form = useForm({
    name: '',
    relation: '',
    phone: '',
    vehicle_plate: '',
    valid_until: '31 Desember 2026',
});

const submitDelegate = () => {
    form.post('/pickup/delegate', {
        preserveScroll: true,
        onSuccess: () => {
            isAddDelegateOpen.value = false;
            form.reset();
        },
    });
};

const shareViaWhatsapp = () => {
    const text = encodeURIComponent(
        `*KARTU JEMPUTAN RESMI (SMART PASS) - SEKOLAH ANAK SALEH*\n\n` +
        `Nama Siswa: ${props.passData.student_name}\n` +
        `Kelas: ${props.passData.classroom}\n` +
        `NIS: ${props.passData.nis}\n` +
        `Kode Pass: ${props.passData.code}\n` +
        `Wali Terdaftar: ${props.passData.parent_name}\n` +
        `Berlaku: ${props.passData.valid_date}\n\n` +
        `_Tunjukkan pesan ini atau scan QR Pass kepada Satpam Pos Keamanan di Gerbang Penjemputan._`
    );
    window.open(`https://wa.me/?text=${text}`, '_blank');
};
</script>

<template>
    <Head title="Kartu Jemputan Digital & Keamanan Gerbang - Portal Wali Murid" />

    <div class="flex-1 space-y-5 p-4 sm:p-5 lg:p-6 max-w-6xl mx-auto w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                    Kartu Jemputan Digital (Smart Pass)
                </h1>
                <p class="text-xs sm:text-sm text-muted-foreground mt-0.5">
                    Otorisasi penjemputan anak berbasis QR Code terverifikasi demi keamanan ananda di gerbang sekolah.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    class="h-9 px-3 text-xs font-medium cursor-pointer"
                    @click="shareViaWhatsapp"
                >
                    <Share2 class="w-3.5 h-3.5 mr-1.5" />
                    Kirim ke Supir/Keluarga
                </Button>

                <Button
                    size="sm"
                    class="h-9 px-3 text-xs font-medium cursor-pointer"
                    @click="isFullscreenQr = true"
                >
                    <Maximize2 class="w-3.5 h-3.5 mr-1.5" />
                    Tampilkan QR Penuh
                </Button>
            </div>
        </div>

        <!-- Success Flash Alert -->
        <div
            v-if="page.props.flash && (page.props.flash as any).success"
            class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300 flex items-center gap-2.5"
        >
            <CheckCircle2 class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
            <span>{{ (page.props.flash as any).success }}</span>
        </div>

        <!-- Grid: Pass Digital Card (Left) & Security Info / Delegates (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left: Digital Smart Pass Card (5 Cols) -->
            <div class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl border border-border/80 bg-linear-to-b from-card via-card to-muted/20 p-5 shadow-sm relative overflow-hidden">
                    <!-- Subtle Top Brand Bar -->
                    <div class="flex items-center justify-between pb-3.5 border-b border-border/60">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                AS
                            </div>
                            <div>
                                <div class="text-[10px] font-bold tracking-wider uppercase text-muted-foreground">
                                    {{ props.passData.unit_label }}
                                </div>
                                <div class="text-xs font-semibold text-foreground">
                                    Smart Pick-up Pass
                                </div>
                            </div>
                        </div>

                        <!-- Status Dot -->
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-emerald-600 dark:text-emerald-400">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Terverifikasi
                        </div>
                    </div>

                    <!-- Pass Content -->
                    <div class="py-5 text-center space-y-3.5">
                        <!-- QR Code Container -->
                        <div
                            class="bg-white p-3.5 rounded-2xl inline-block shadow-md border border-neutral-200 cursor-pointer group hover:scale-[1.02] transition-transform"
                            title="Klik untuk memperbesar tampilan QR"
                            @click="isFullscreenQr = true"
                        >
                            <!-- High Contrast SVG QR Code -->
                            <svg class="w-44 h-44 mx-auto text-black" viewBox="0 0 120 120" fill="currentColor">
                                <rect width="120" height="120" fill="#ffffff"/>
                                <!-- Top-Left Target -->
                                <rect x="8" y="8" width="32" height="32" fill="#000000"/>
                                <rect x="12" y="12" width="24" height="24" fill="#ffffff"/>
                                <rect x="16" y="16" width="16" height="16" fill="#000000"/>
                                <!-- Top-Right Target -->
                                <rect x="80" y="8" width="32" height="32" fill="#000000"/>
                                <rect x="84" y="12" width="24" height="24" fill="#ffffff"/>
                                <rect x="88" y="16" width="16" height="16" fill="#000000"/>
                                <!-- Bottom-Left Target -->
                                <rect x="8" y="80" width="32" height="32" fill="#000000"/>
                                <rect x="12" y="84" width="24" height="24" fill="#ffffff"/>
                                <rect x="16" y="88" width="16" height="16" fill="#000000"/>
                                <!-- Inner Matrix Pattern -->
                                <rect x="46" y="10" width="8" height="8" fill="#000000"/>
                                <rect x="58" y="10" width="14" height="8" fill="#000000"/>
                                <rect x="46" y="24" width="16" height="6" fill="#000000"/>
                                <rect x="68" y="22" width="6" height="16" fill="#000000"/>
                                <rect x="10" y="48" width="16" height="6" fill="#000000"/>
                                <rect x="10" y="60" width="8" height="12" fill="#000000"/>
                                <rect x="24" y="60" width="16" height="6" fill="#000000"/>
                                <rect x="44" y="44" width="32" height="32" fill="#000000"/>
                                <rect x="50" y="50" width="20" height="20" fill="#ffffff"/>
                                <rect x="56" y="56" width="8" height="8" fill="#000000"/>
                                <rect x="82" y="46" width="14" height="8" fill="#000000"/>
                                <rect x="100" y="46" width="10" height="8" fill="#000000"/>
                                <rect x="82" y="60" width="14" height="14" fill="#000000"/>
                                <rect x="100" y="62" width="10" height="12" fill="#000000"/>
                                <rect x="46" y="82" width="16" height="8" fill="#000000"/>
                                <rect x="68" y="82" width="8" height="14" fill="#000000"/>
                                <rect x="46" y="96" width="8" height="16" fill="#000000"/>
                                <rect x="60" y="102" width="16" height="10" fill="#000000"/>
                                <rect x="82" y="84" width="28" height="8" fill="#000000"/>
                                <rect x="82" y="98" width="14" height="14" fill="#000000"/>
                                <rect x="102" y="98" width="8" height="14" fill="#000000"/>
                            </svg>
                        </div>

                        <!-- Child Name & Classroom -->
                        <div>
                            <div class="text-base sm:text-lg font-bold text-foreground">
                                {{ props.passData.student_name }}
                            </div>
                            <div class="text-xs text-muted-foreground font-medium">
                                {{ props.passData.classroom }} • NIS: {{ props.passData.nis }}
                            </div>
                        </div>

                        <!-- Pass Code Monospace -->
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-muted font-mono text-xs font-semibold text-foreground">
                            <ShieldCheck class="w-3.5 h-3.5 text-primary" />
                            {{ props.passData.code }}
                        </div>
                    </div>

                    <!-- Pass Card Footer -->
                    <div class="pt-3 border-t border-border/60 space-y-1.5 text-xs">
                        <div class="flex items-center justify-between text-muted-foreground">
                            <span>Wali Resmi Penanggung Jawab:</span>
                            <span class="font-medium text-foreground">{{ props.passData.parent_name }}</span>
                        </div>
                        <div class="flex items-center justify-between text-muted-foreground">
                            <span>Masa Berlaku Kartu:</span>
                            <span class="font-medium text-foreground">{{ props.passData.valid_date }}</span>
                        </div>
                    </div>
                </div>

                <!-- Info Guide -->
                <div class="rounded-xl border border-border/80 bg-muted/20 p-3.5 text-xs text-muted-foreground flex items-start gap-2.5">
                    <Info class="w-4 h-4 text-primary shrink-0 mt-0.5" />
                    <p class="leading-relaxed">
                        Tunjukkan kartu QR di atas ke kamera tablet petugas satpam di gerbang penjemputan sekolah saat menjemput ananda. Status otomatis tercatat di sistem keamanan.
                    </p>
                </div>
            </div>

            <!-- Right: Delegated Pick-up & Gate Logs (7 Cols) -->
            <div class="lg:col-span-7 space-y-5">
                <!-- Section 1: Delegasi Penjemput Tambahan -->
                <div class="rounded-xl border border-border/80 bg-card overflow-hidden">
                    <div class="p-4 sm:px-5 py-3.5 border-b border-border/80 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-foreground">
                                Penjemput Dikuasakan (Keluarga / Supir / Ojek)
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Pihak terdaftar yang diberi izin menjemput ananda bila wali murid berhalangan.
                            </p>
                        </div>

                        <Button
                            size="sm"
                            variant="outline"
                            class="h-8 px-3 text-xs cursor-pointer border-border/80"
                            @click="isAddDelegateOpen = true"
                        >
                            <Plus class="w-3.5 h-3.5 mr-1" />
                            Tambah Kuasa
                        </Button>
                    </div>

                    <div class="divide-y divide-border/60">
                        <div
                            v-for="delegate in props.delegates"
                            :key="delegate.id"
                            class="p-4 sm:px-5 flex items-start justify-between gap-3 hover:bg-muted/30 transition-colors"
                        >
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <h3 class="text-xs sm:text-sm font-bold text-foreground">
                                        {{ delegate.name }}
                                    </h3>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ delegate.relation }}
                                </p>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground pt-0.5">
                                    <span class="flex items-center gap-1">
                                        <Phone class="w-3.5 h-3.5" />
                                        {{ delegate.phone }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <Car class="w-3.5 h-3.5" />
                                        Nopol: {{ delegate.vehicle_plate }}
                                    </span>
                                </div>
                            </div>

                            <div class="text-right text-[11px] text-muted-foreground whitespace-nowrap">
                                <div class="font-medium text-emerald-600 dark:text-emerald-400">
                                    {{ delegate.status }}
                                </div>
                                <div>s/d {{ delegate.valid_until }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Gate Log History -->
                <div class="rounded-xl border border-border/80 bg-card overflow-hidden">
                    <div class="p-4 sm:px-5 py-3.5 border-b border-border/80 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-foreground">
                                Riwayat Tapping Gerbang (Gate Audit Log)
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Catatan waktu keluar ananda dari pos keamanan gerbang sekolah.
                            </p>
                        </div>
                        <Clock class="w-4 h-4 text-muted-foreground" />
                    </div>

                    <!-- Desktop View: Table -->
                    <div class="hidden sm:block overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-border/80 bg-muted/40 text-muted-foreground">
                                    <th class="py-2.5 px-4 font-semibold">Tanggal & Waktu</th>
                                    <th class="py-2.5 px-4 font-semibold">Pos Gerbang</th>
                                    <th class="py-2.5 px-4 font-semibold">Penjemput</th>
                                    <th class="py-2.5 px-4 font-semibold">Petugas Bertugas</th>
                                    <th class="py-2.5 px-4 font-semibold text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/60">
                                <tr
                                    v-for="log in props.gateLogs"
                                    :key="log.id"
                                    class="hover:bg-muted/30 transition-colors"
                                >
                                    <td class="py-2.5 px-4 whitespace-nowrap">
                                        <div class="font-semibold text-foreground">{{ log.time }}</div>
                                        <div class="text-[11px] text-muted-foreground">{{ log.date }}</div>
                                    </td>
                                    <td class="py-2.5 px-4 text-foreground">
                                        {{ log.gate }}
                                    </td>
                                    <td class="py-2.5 px-4 text-foreground">
                                        {{ log.picked_by }}
                                    </td>
                                    <td class="py-2.5 px-4 text-muted-foreground whitespace-nowrap">
                                        {{ log.officer }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 font-medium text-emerald-600 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ log.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile View: Gate Log Cards -->
                    <div class="sm:hidden divide-y divide-border/60">
                        <div
                            v-for="log in props.gateLogs"
                            :key="log.id"
                            class="p-4 space-y-1.5 hover:bg-muted/20 transition-colors"
                        >
                            <div class="flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-foreground">{{ log.time }}</span>
                                    <span class="text-[11px] text-muted-foreground ml-1.5">{{ log.date }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-600 dark:text-emerald-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    {{ log.status }}
                                </span>
                            </div>

                            <div class="text-xs text-foreground font-medium">
                                Penjemput: {{ log.picked_by }}
                            </div>

                            <div class="flex items-center justify-between text-[11px] text-muted-foreground pt-0.5 border-t border-border/40">
                                <span>{{ log.gate }}</span>
                                <span>{{ log.officer }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Fullscreen QR -->
    <div
        v-if="isFullscreenQr"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-in fade-in duration-200"
        @click.self="isFullscreenQr = false"
    >
        <div class="bg-card border border-border w-full max-w-sm rounded-2xl p-6 text-center shadow-2xl relative space-y-4">
            <button
                class="absolute top-3.5 right-3.5 p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                @click="isFullscreenQr = false"
            >
                <X class="w-5 h-5" />
            </button>

            <div>
                <h3 class="text-base font-bold text-foreground">
                    Scan Kartu Jemputan Gerbang
                </h3>
                <p class="text-xs text-muted-foreground mt-0.5">
                    Arahkan layar ini ke scanner tablet petugas satpam.
                </p>
            </div>

            <div class="bg-white p-5 rounded-2xl shadow-inner border border-neutral-200 inline-block">
                <svg class="w-60 h-60 mx-auto text-black" viewBox="0 0 120 120" fill="currentColor">
                    <rect width="120" height="120" fill="#ffffff"/>
                    <rect x="8" y="8" width="32" height="32" fill="#000000"/>
                    <rect x="12" y="12" width="24" height="24" fill="#ffffff"/>
                    <rect x="16" y="16" width="16" height="16" fill="#000000"/>
                    <rect x="80" y="8" width="32" height="32" fill="#000000"/>
                    <rect x="84" y="12" width="24" height="24" fill="#ffffff"/>
                    <rect x="88" y="16" width="16" height="16" fill="#000000"/>
                    <rect x="8" y="80" width="32" height="32" fill="#000000"/>
                    <rect x="12" y="84" width="24" height="24" fill="#ffffff"/>
                    <rect x="16" y="88" width="16" height="16" fill="#000000"/>
                    <rect x="46" y="10" width="8" height="8" fill="#000000"/>
                    <rect x="58" y="10" width="14" height="8" fill="#000000"/>
                    <rect x="46" y="24" width="16" height="6" fill="#000000"/>
                    <rect x="68" y="22" width="6" height="16" fill="#000000"/>
                    <rect x="10" y="48" width="16" height="6" fill="#000000"/>
                    <rect x="10" y="60" width="8" height="12" fill="#000000"/>
                    <rect x="24" y="60" width="16" height="6" fill="#000000"/>
                    <rect x="44" y="44" width="32" height="32" fill="#000000"/>
                    <rect x="50" y="50" width="20" height="20" fill="#ffffff"/>
                    <rect x="56" y="56" width="8" height="8" fill="#000000"/>
                    <rect x="82" y="46" width="14" height="8" fill="#000000"/>
                    <rect x="100" y="46" width="10" height="8" fill="#000000"/>
                    <rect x="82" y="60" width="14" height="14" fill="#000000"/>
                    <rect x="100" y="62" width="10" height="12" fill="#000000"/>
                    <rect x="46" y="82" width="16" height="8" fill="#000000"/>
                    <rect x="68" y="82" width="8" height="14" fill="#000000"/>
                    <rect x="46" y="96" width="8" height="16" fill="#000000"/>
                    <rect x="60" y="102" width="16" height="10" fill="#000000"/>
                    <rect x="82" y="84" width="28" height="8" fill="#000000"/>
                    <rect x="82" y="98" width="14" height="14" fill="#000000"/>
                    <rect x="102" y="98" width="8" height="14" fill="#000000"/>
                </svg>
            </div>

            <div>
                <div class="text-sm font-bold text-foreground">{{ props.passData.student_name }}</div>
                <div class="text-xs text-muted-foreground">{{ props.passData.classroom }}</div>
                <div class="text-[11px] font-mono text-muted-foreground mt-1">{{ props.passData.code }}</div>
            </div>

            <Button
                size="sm"
                variant="outline"
                class="w-full text-xs h-8 cursor-pointer"
                @click="isFullscreenQr = false"
            >
                Tutup Tampilan Penuh
            </Button>
        </div>
    </div>

    <!-- Modal Tambah Kuasa Penjemput (Bottom-Sheet on Mobile) -->
    <div
        v-if="isAddDelegateOpen"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200"
        @click.self="isAddDelegateOpen = false"
    >
        <div class="bg-card border-t sm:border border-border w-full max-w-md rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200 max-h-[90vh] flex flex-col">
            <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto mt-2.5"></div>
            <div class="p-4 sm:px-5 py-3.5 border-b border-border flex items-center justify-between bg-muted/30">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-foreground">
                        Tambah Kuasa Penjemput
                    </h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Otorisasi darurat untuk keluarga, supir, atau ojek.
                    </p>
                </div>
                <button
                    class="p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                    @click="isAddDelegateOpen = false"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <form @submit.prevent="submitDelegate" class="p-4 sm:p-5 space-y-3.5 text-xs">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-semibold">Nama Lengkap Penjemput *</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="Contoh: Pak Joko Susilo / Ojek Grab Pak Hendra"
                        class="h-8.5 text-xs"
                        required
                    />
                </div>

                <div class="space-y-1.5">
                    <Label for="relation" class="text-xs font-semibold">Hubungan / Status Kuasa *</Label>
                    <Input
                        id="relation"
                        v-model="form.relation"
                        placeholder="Contoh: Paman / Kakek / Supir Antar-Jemput Pribadi"
                        class="h-8.5 text-xs"
                        required
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <Label for="phone" class="text-xs font-semibold">Nomor HP / WA *</Label>
                        <Input
                            id="phone"
                            v-model="form.phone"
                            placeholder="0812-xxxx-xxxx"
                            class="h-8.5 text-xs"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle_plate" class="text-xs font-semibold">Plat Nomor Kendaraan</Label>
                        <Input
                            id="vehicle_plate"
                            v-model="form.vehicle_plate"
                            placeholder="Contoh: N 1234 AB"
                            class="h-8.5 text-xs"
                        />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="valid_until" class="text-xs font-semibold">Masa Berlaku Kuasa</Label>
                    <Input
                        id="valid_until"
                        v-model="form.valid_until"
                        placeholder="Contoh: 31 Desember 2026 atau Hari ini saja"
                        class="h-8.5 text-xs"
                    />
                </div>

                <div class="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/20 text-[11px] text-amber-800 dark:text-amber-300">
                    Petugas satpam akan memverifikasi kartu identitas (KTP/SIM) atau nomor telepon penjemput saat proses penjemputan.
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-border">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 px-3 text-xs cursor-pointer"
                        @click="isAddDelegateOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        size="sm"
                        class="h-8 px-4 text-xs cursor-pointer"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan & Daftarkan' }}
                    </Button>
                </div>
            </form>
        </div>
    </div>
</template>

