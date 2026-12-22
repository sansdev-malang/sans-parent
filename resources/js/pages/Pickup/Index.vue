<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Bell,
    Bike,
    Calendar,
    Car,
    CheckCircle2,
    Clock,
    FileText,
    History,
    Info,
    Megaphone,
    QrCode,
    RefreshCw,
    ShieldCheck,
    Trash2,
    User,
    UserCheck,
    Users,
    Volume2,
    X,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Auth, Student } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Digital Pickup',
                href: '/pickup',
            },
        ],
    },
});

type TodayPickup = {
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
    called_by?: string | null;
    call_count?: number;
    completed_at?: string | null;
    confirmed_by?: string | null;
    created_at?: string | null;
};

type HistoryItem = {
    id: number;
    date: string;
    pickup_time_limit?: string | null;
    method: string;
    method_key: string;
    picker_name?: string | null;
    vehicle_plate?: string | null;
    notes?: string | null;
    status: string;
    status_label: string;
    called_at?: string | null;
    called_by?: string | null;
    completed_at?: string | null;
    confirmed_by?: string | null;
};

type PassData = {
    code: string;
    student_name: string;
    nis: string;
    unit: string;
    classroom: string;
    parent_name: string;
    parent_phone: string;
    valid_date: string;
    is_active: boolean;
};

type Props = {
    todayPickup: TodayPickup | null;
    history: HistoryItem[];
    passData: PassData;
    todayDate: string;
};

const props = defineProps<Props>();

const page = usePage<{ auth: Auth }>();
const user = computed(() => page.props.auth?.user);
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent,
);

// Mode Form: Apakah form sedang terbuka untuk input/edit
const isFormOpen = ref(
    !props.todayPickup || props.todayPickup.status === 'cancelled',
);
const showQrModal = ref(false);

// Form Request Pickup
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

const toggleEditForm = () => {
    if (props.todayPickup) {
        form.pickup_method = (props.todayPickup.pickup_method as any) || 'self';
        form.pickup_date = props.todayPickup.pickup_date || props.todayDate;
        form.pickup_time_limit = props.todayPickup.pickup_time_limit || '14:00';
        form.picker_name = props.todayPickup.picker_name || '';
        form.vehicle_plate = props.todayPickup.vehicle_plate || '';
        form.notes = props.todayPickup.notes || '';
    }
    isFormOpen.value = !isFormOpen.value;
};

const cancelPickup = (pickupId: number) => {
    if (confirm('Yakin ingin membatalkan rencana penjemputan ini?')) {
        router.post(
            `/pickup/${pickupId}/cancel`,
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

let pollInterval: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    // Sinkronisasi status penjemputan secara realtime tiap 5 detik
    pollInterval = setInterval(() => {
        if (document.visibilityState === 'visible') {
            router.reload({
                only: ['todayPickup', 'history'],
            });
        }
    }, 5000);
});

onUnmounted(() => {
    if (pollInterval) {
        clearInterval(pollInterval);
        pollInterval = null;
    }
});

const methodOptions = [
    {
        id: 'self',
        label: 'Dijemput Sendiri',
        desc: 'Orang tua / wali murid resmi',
        icon: UserCheck,
        color: 'border-emerald-500/30 bg-emerald-500/5 text-emerald-700 dark:text-emerald-300',
    },
    {
        id: 'ojol',
        label: 'Ojek Online',
        desc: 'Gojek, Grab, Maxim, dll',
        icon: Bike,
        color: 'border-blue-500/30 bg-blue-500/5 text-blue-700 dark:text-blue-300',
    },
    {
        id: 'shuttle',
        label: 'Antar Jemput',
        desc: 'Mobil jemputan sekolah / langganan',
        icon: Car,
        color: 'border-purple-500/30 bg-purple-500/5 text-purple-700 dark:text-purple-300',
    },
    {
        id: 'other',
        label: 'Lainnya',
        desc: 'Keluarga, kakek/nenek, tetangga',
        icon: Users,
        color: 'border-amber-500/30 bg-amber-500/5 text-amber-700 dark:text-amber-300',
    },
];
</script>

<template>
    <Head title="Digital Pickup" />

    <div class="w-full flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header Identitas Halaman -->
        <div
            class="flex flex-col justify-between gap-4 border-b border-border/60 pb-4 md:flex-row md:items-center"
        >
            <div class="flex items-start gap-3.5">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-primary/20 bg-primary/10 text-lg font-black text-primary shadow-2xs"
                >
                    <Car class="size-6" />
                </div>
                <div class="space-y-0.5">
                    <h1
                        class="text-xl font-bold tracking-tight text-foreground"
                    >
                        Digital Pickup
                    </h1>
                    <p
                        class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                    >
                        <strong class="font-semibold text-foreground">{{
                            activeStudent?.name
                        }}</strong>
                        <span>&bull;</span>
                        <span
                            >NIS:
                            <strong class="font-semibold text-foreground">{{
                                activeStudent?.nis
                            }}</strong></span
                        >
                        <span>&bull;</span>
                        <span>{{ activeStudent?.classroom || 'Kelas' }}</span>
                    </p>
                </div>
            </div>

            <!-- Tombol Buka QR Pass Cadangan (Jika butuh dicek satpam) -->
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="showQrModal = true"
                class="h-9 cursor-pointer gap-1.5 self-start rounded-xl border-border/80 text-xs font-semibold md:self-auto"
            >
                <QrCode class="size-4 text-primary" />
                <span>Kartu Pass Cadangan</span>
            </Button>
        </div>

        <!-- STATUS PENJEMPUTAN HARI INI -->
        <div v-if="props.todayPickup" class="space-y-4">
            <!-- Banner Status Realtime -->
            <div
                class="relative overflow-hidden rounded-3xl border p-5 shadow-sm transition-all sm:p-6"
                :class="[
                    props.todayPickup.status === 'called'
                        ? 'border-amber-500/50 bg-linear-to-br from-amber-500/15 via-orange-500/10 to-amber-500/5 ring-2 ring-amber-500/20'
                        : props.todayPickup.status === 'completed'
                          ? 'border-emerald-500/50 bg-linear-to-br from-emerald-500/15 via-teal-500/10 to-emerald-500/5'
                          : 'border-blue-500/40 bg-linear-to-br from-blue-500/10 via-indigo-500/5 to-blue-500/5',
                ]"
            >
                <div
                    class="flex flex-col justify-between gap-4 md:flex-row md:items-center"
                >
                    <div class="flex items-start gap-4">
                        <!-- Icon Status -->
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-white shadow-sm"
                            :class="[
                                props.todayPickup.status === 'called'
                                    ? 'animate-pulse bg-amber-500'
                                    : props.todayPickup.status === 'completed'
                                      ? 'bg-emerald-600'
                                      : props.todayPickup.status === 'cancelled'
                                        ? 'bg-rose-500'
                                        : 'bg-blue-600',
                            ]"
                        >
                            <Volume2
                                v-if="props.todayPickup.status === 'called'"
                                class="size-6 animate-bounce"
                            />
                            <CheckCircle2
                                v-else-if="
                                    props.todayPickup.status === 'completed'
                                "
                                class="size-6"
                            />
                            <X
                                v-else-if="
                                    props.todayPickup.status === 'cancelled'
                                "
                                class="size-6"
                            />
                            <Clock v-else class="size-6" />
                        </div>

                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-extrabold tracking-wider uppercase"
                                    :class="[
                                        props.todayPickup.status === 'called'
                                            ? 'border border-amber-500/30 bg-amber-500/20 text-amber-800 dark:text-amber-300'
                                            : props.todayPickup.status ===
                                                'completed'
                                              ? 'border border-emerald-500/30 bg-emerald-500/20 text-emerald-800 dark:text-emerald-300'
                                              : props.todayPickup.status ===
                                                  'cancelled'
                                                ? 'border border-rose-500/30 bg-rose-500/20 text-rose-800 dark:text-rose-300'
                                                : 'border border-blue-500/30 bg-blue-500/20 text-blue-800 dark:text-blue-300',
                                    ]"
                                >
                                    {{ props.todayPickup.status_label }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    Batas / Estimasi Jam:
                                    <strong class="text-foreground"
                                        >{{
                                            props.todayPickup
                                                .pickup_time_limit || '-'
                                        }}
                                        WIB</strong
                                    >
                                </span>
                            </div>

                            <h2
                                class="text-lg font-black text-foreground sm:text-xl"
                            >
                                <span
                                    v-if="props.todayPickup.status === 'called'"
                                >
                                    📢 Sedang Dipanggil di Speaker Sekolah!
                                </span>
                                <span
                                    v-else-if="
                                        props.todayPickup.status === 'completed'
                                    "
                                >
                                    Penjemputan Telah Selesai
                                </span>
                                <span
                                    v-else-if="
                                        props.todayPickup.status === 'cancelled'
                                    "
                                >
                                    Permintaan Penjemputan Dibatalkan
                                </span>
                                <span v-else>
                                    Menunggu di Zona Penjemputan
                                </span>
                            </h2>

                            <p
                                class="max-w-2xl text-xs leading-relaxed text-muted-foreground"
                            >
                                <span
                                    v-if="props.todayPickup.status === 'called'"
                                >
                                    Petugas piket (<strong>{{
                                        props.todayPickup.called_by || 'Petugas'
                                    }}</strong
                                    >) telah menyiarkan panggilan kepulangan
                                    siswa melalui pengeras suara sekolah pada
                                    pukul
                                    <strong>{{
                                        props.todayPickup.called_at
                                    }}</strong
                                    >.
                                </span>
                                <span
                                    v-else-if="
                                        props.todayPickup.status === 'completed'
                                    "
                                >
                                    Siswa telah dijemput secara aman pada pukul
                                    <strong>{{
                                        props.todayPickup.completed_at
                                    }}</strong>
                                    dan dikonfirmasi langsung oleh
                                    <strong>{{
                                        props.todayPickup.confirmed_by ||
                                        'Wali Kelas / Petugas Piket'
                                    }}</strong
                                    >.
                                </span>
                                <span
                                    v-else-if="
                                        props.todayPickup.status === 'cancelled'
                                    "
                                >
                                    Permintaan penjemputan ini telah dibatalkan.
                                    Anda dapat mengajukan ulang kapan saja jika
                                    ananda dijemput kembali hari ini.
                                </span>
                                <span v-else>
                                    Permintaan penjemputan aktif telah diterima
                                    sistem. Petugas piket atau wali kelas dapat
                                    memanggil siswa atau mengonfirmasi langsung
                                    saat penjemput tiba.
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Tombol Aksi Penjemputan Aktif -->
                    <div
                        class="flex shrink-0 items-center gap-2 self-start pt-2 md:self-auto md:pt-0"
                    >
                        <Button
                            v-if="
                                ['pending', 'called'].includes(
                                    props.todayPickup.status,
                                )
                            "
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="toggleEditForm"
                            class="h-9 cursor-pointer rounded-xl border-emerald-500/30 text-xs font-semibold text-emerald-700 hover:bg-emerald-500/10 dark:text-emerald-400"
                        >
                            {{ isFormOpen ? 'Tutup Formulir' : '✏️ Ubah Data' }}
                        </Button>
                        <Button
                            v-if="
                                ['pending', 'called'].includes(
                                    props.todayPickup.status,
                                )
                            "
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="cancelPickup(props.todayPickup.id)"
                            class="h-9 cursor-pointer rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-500/10"
                        >
                            ✕ Batalkan
                        </Button>
                        <Button
                            v-if="props.todayPickup.status === 'cancelled'"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="isFormOpen = true"
                            class="h-9 cursor-pointer rounded-xl border-emerald-500/30 text-xs font-semibold text-emerald-600 hover:bg-emerald-500/10"
                        >
                            + Ajukan Ulang
                        </Button>
                    </div>
                </div>

                <!-- Detail Ringkas Penjemput -->
                <div
                    class="mt-4 grid grid-cols-2 gap-3 border-t border-border/50 pt-4 text-xs sm:grid-cols-4"
                >
                    <div>
                        <span
                            class="text-[10px] font-bold text-muted-foreground uppercase"
                            >Metode:</span
                        >
                        <p class="mt-0.5 font-bold text-foreground">
                            {{ props.todayPickup.method_label }}
                        </p>
                    </div>
                    <div>
                        <span
                            class="text-[10px] font-bold text-muted-foreground uppercase"
                            >Nama Penjemput:</span
                        >
                        <p class="mt-0.5 font-bold text-foreground">
                            {{ props.todayPickup.picker_name || user?.name }}
                        </p>
                    </div>
                    <div>
                        <span
                            class="text-[10px] font-bold text-muted-foreground uppercase"
                            >No. Kendaraan:</span
                        >
                        <p class="mt-0.5 font-bold text-foreground">
                            {{ props.todayPickup.vehicle_plate || '-' }}
                        </p>
                    </div>
                    <div>
                        <span
                            class="text-[10px] font-bold text-muted-foreground uppercase"
                            >Catatan Khusus:</span
                        >
                        <p
                            class="mt-0.5 truncate font-semibold text-foreground"
                        >
                            {{ props.todayPickup.notes || '-' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- FORMULIR INPUT DIGITAL PICKUP (Aktif jika belum ada atau ingin mengubah) -->
        <div
            v-if="isFormOpen"
            class="space-y-5 rounded-3xl border border-border/80 bg-card p-5 shadow-sm sm:p-6"
        >
            <div
                class="flex items-center justify-between border-b border-border/60 pb-3"
            >
                <div>
                    <h2 class="text-base font-bold text-foreground sm:text-lg">
                        Atur Rencana Penjemputan Siswa
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Pilih metode penjemputan, waktu tiba, dan catatan untuk
                        petugas piket & wali kelas
                    </p>
                </div>
            </div>

            <form @submit.prevent="submitPickup" class="space-y-5">
                <!-- 1. Pilihan Metode Penjemputan (Radio Card Grid) -->
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-foreground"
                        >Pilih Metode Penjemputan *</Label
                    >
                    <div
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <button
                            v-for="opt in methodOptions"
                            :key="opt.id"
                            type="button"
                            @click="form.pickup_method = opt.id as any"
                            :class="[
                                'flex cursor-pointer flex-col justify-between gap-3 rounded-2xl border p-3.5 text-left transition-all',
                                form.pickup_method === opt.id
                                    ? 'border-primary bg-primary/5 shadow-2xs ring-2 ring-primary/20'
                                    : 'border-border/70 hover:border-border hover:bg-muted/30',
                            ]"
                        >
                            <div class="flex items-center justify-between">
                                <div
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                                    :class="opt.color"
                                >
                                    <component
                                        :is="opt.icon"
                                        class="size-4.5"
                                    />
                                </div>
                                <span
                                    v-if="form.pickup_method === opt.id"
                                    class="h-2.5 w-2.5 rounded-full bg-primary"
                                ></span>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-foreground">
                                    {{ opt.label }}
                                </h4>
                                <p
                                    class="mt-0.5 text-[11px] leading-snug text-muted-foreground"
                                >
                                    {{ opt.desc }}
                                </p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- 2. Waktu & Batas Penjemputan -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label
                            for="pickup_date"
                            class="text-xs font-bold text-foreground"
                            >Tanggal Penjemputan *</Label
                        >
                        <div class="relative">
                            <Input
                                id="pickup_date"
                                type="date"
                                v-model="form.pickup_date"
                                required
                                class="h-10 rounded-xl text-xs font-medium"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label
                            for="pickup_time_limit"
                            class="flex items-center justify-between text-xs font-bold text-foreground"
                        >
                            <span>Batas Waktu / Jam Estimasi Tiba *</span>
                            <span
                                class="text-[10px] font-normal text-muted-foreground"
                                >Contoh: 14:00</span
                            >
                        </Label>
                        <Input
                            id="pickup_time_limit"
                            type="time"
                            v-model="form.pickup_time_limit"
                            required
                            class="h-10 rounded-xl text-xs font-medium"
                        />
                    </div>
                </div>

                <!-- 3. Detail Tambahan Berdasarkan Metode -->
                <div
                    v-if="
                        ['ojol', 'other', 'shuttle'].includes(
                            form.pickup_method,
                        )
                    "
                    class="grid grid-cols-1 gap-4 rounded-2xl border border-border/60 bg-muted/20 p-4 sm:grid-cols-2"
                >
                    <div class="space-y-1.5">
                        <Label
                            for="picker_name"
                            class="text-xs font-bold text-foreground"
                        >
                            {{
                                form.pickup_method === 'ojol'
                                    ? 'Nama Driver Ojol *'
                                    : 'Nama Lengkap Penjemput *'
                            }}
                        </Label>
                        <Input
                            id="picker_name"
                            type="text"
                            v-model="form.picker_name"
                            :placeholder="
                                form.pickup_method === 'ojol'
                                    ? 'cth: Pak Joko (Gojek)'
                                    : 'cth: Kakek / Paman Budi'
                            "
                            required
                            class="h-10 rounded-xl text-xs"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label
                            for="vehicle_plate"
                            class="text-xs font-bold text-foreground"
                        >
                            Nomor Plat Kendaraan (Opsional)
                        </Label>
                        <Input
                            id="vehicle_plate"
                            type="text"
                            v-model="form.vehicle_plate"
                            placeholder="cth: N 1234 AB (Motor Vario Merah)"
                            class="h-10 rounded-xl text-xs"
                        />
                    </div>
                </div>

                <!-- 4. Catatan Tambahan (Opsional) -->
                <div class="space-y-1.5">
                    <Label
                        for="pickup_notes"
                        class="flex items-center justify-between text-xs font-bold text-foreground"
                    >
                        <span
                            >Catatan Tambahan untuk Wali Kelas & Petugas Piket
                            (Opsional)</span
                        >
                    </Label>
                    <textarea
                        id="pickup_notes"
                        v-model="form.notes"
                        rows="2"
                        placeholder="Contoh: Menunggu di depan gerbang utara dekat pos satpam. Siswa membawa tas bekal kuning."
                        class="w-full rounded-xl border border-border/80 bg-background p-3 text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                    ></textarea>
                </div>

                <!-- Tombol Submit -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="h-10 cursor-pointer gap-2 rounded-xl bg-primary px-6 text-xs font-bold text-primary-foreground shadow-xs hover:bg-primary/90"
                    >
                        <CheckCircle2 class="size-4" />
                        <span>{{
                            form.processing
                                ? 'Mengirim Data...'
                                : 'Kirim Informasi Penjemputan'
                        }}</span>
                    </Button>
                </div>
            </form>
        </div>

        <!-- RIWAYAT PENJEMPUTAN -->
        <div
            class="space-y-4 rounded-3xl border border-border/80 bg-card p-5 shadow-sm sm:p-6"
        >
            <div
                class="flex items-center justify-between border-b border-border/60 pb-3"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                    >
                        <History class="size-4" />
                    </div>
                    <div>
                        <h3
                            class="text-sm font-bold text-foreground sm:text-base"
                        >
                            Riwayat Penjemputan Siswa
                        </h3>
                        <p class="text-[11px] text-muted-foreground">
                            Rekam log penjemputan sebelumnya beserta petugas
                            yang memverifikasi
                        </p>
                    </div>
                </div>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr
                            class="border-b border-border/60 bg-muted/20 text-[11px] font-semibold text-muted-foreground"
                        >
                            <th class="px-3 py-2.5">Tanggal</th>
                            <th class="px-3 py-2.5">Metode</th>
                            <th class="px-3 py-2.5">Penjemput</th>
                            <th class="px-3 py-2.5">Batas Waktu</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5">Waktu Selesai</th>
                            <th class="px-3 py-2.5">Petugas Konfirmasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/50 text-foreground">
                        <tr
                            v-for="item in history"
                            :key="item.id"
                            class="transition-colors hover:bg-muted/15"
                        >
                            <td
                                class="px-3 py-3 font-semibold whitespace-nowrap"
                            >
                                {{ item.date }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span class="font-medium">{{
                                    item.method
                                }}</span>
                                <span
                                    v-if="item.vehicle_plate"
                                    class="block font-mono text-[10px] text-muted-foreground"
                                >
                                    {{ item.vehicle_plate }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="font-medium">{{
                                    item.picker_name || '-'
                                }}</span>
                                <span
                                    v-if="item.notes"
                                    class="block max-w-xs truncate text-[10px] text-muted-foreground"
                                >
                                    {{ item.notes }}
                                </span>
                            </td>
                            <td
                                class="px-3 py-3 whitespace-nowrap text-muted-foreground"
                            >
                                {{
                                    item.pickup_time_limit
                                        ? item.pickup_time_limit + ' WIB'
                                        : '-'
                                }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                    :class="[
                                        item.status === 'completed'
                                            ? 'border border-emerald-500/20 bg-emerald-500/15 text-emerald-700 dark:text-emerald-400'
                                            : item.status === 'called'
                                              ? 'border border-amber-500/20 bg-amber-500/15 text-amber-700 dark:text-amber-400'
                                              : 'border border-border bg-muted text-muted-foreground',
                                    ]"
                                >
                                    {{ item.status_label }}
                                </span>
                            </td>
                            <td
                                class="px-3 py-3 font-mono whitespace-nowrap text-muted-foreground"
                            >
                                {{ item.completed_at || '-' }}
                            </td>
                            <td
                                class="px-3 py-3 whitespace-nowrap text-muted-foreground"
                            >
                                {{ item.confirmed_by || '-' }}
                            </td>
                        </tr>
                        <tr v-if="history.length === 0">
                            <td
                                colspan="7"
                                class="py-6 text-center text-xs text-muted-foreground"
                            >
                                Belum ada data riwayat penjemputan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="divide-y divide-border/50 sm:hidden">
                <div
                    v-for="item in history"
                    :key="`mob-pick-${item.id}`"
                    class="space-y-2 p-4 transition-colors hover:bg-muted/15"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-foreground">
                                {{ item.date }}
                            </p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ item.method }}
                                <span
                                    v-if="item.vehicle_plate"
                                    class="font-mono font-semibold text-foreground"
                                >
                                    &bull; {{ item.vehicle_plate }}</span
                                >
                            </p>
                        </div>
                        <span
                            class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                            :class="[
                                item.status === 'completed'
                                    ? 'border border-emerald-500/20 bg-emerald-500/15 text-emerald-700 dark:text-emerald-400'
                                    : item.status === 'called'
                                      ? 'border border-amber-500/20 bg-amber-500/15 text-amber-700 dark:text-amber-400'
                                      : 'border border-border bg-muted text-muted-foreground',
                            ]"
                        >
                            {{ item.status_label }}
                        </span>
                    </div>
                    <div
                        class="grid grid-cols-2 gap-2 border-t border-border/40 pt-1.5 text-[11px]"
                    >
                        <div>
                            <span
                                class="block text-[10px] text-muted-foreground"
                                >Penjemput</span
                            >
                            <span class="font-semibold text-foreground">{{
                                item.picker_name || '-'
                            }}</span>
                        </div>
                        <div>
                            <span
                                class="block text-[10px] text-muted-foreground"
                                >Selesai / Batas</span
                            >
                            <span
                                class="font-mono font-semibold text-foreground"
                                >{{
                                    item.completed_at ||
                                    (item.pickup_time_limit
                                        ? item.pickup_time_limit + ' WIB'
                                        : '-')
                                }}</span
                            >
                        </div>
                    </div>
                    <p
                        v-if="item.confirmed_by"
                        class="text-[10.5px] text-muted-foreground"
                    >
                        Konfirmasi:
                        <strong class="font-semibold text-foreground">{{
                            item.confirmed_by
                        }}</strong>
                    </p>
                </div>
                <div
                    v-if="history.length === 0"
                    class="px-4 py-8 text-center text-xs text-muted-foreground"
                >
                    Belum ada data riwayat penjemputan.
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL POPUP QR CODE PASS CADANGAN -->
    <Teleport to="body">
        <div
            v-if="showQrModal"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 p-0 backdrop-blur-xs transition-opacity sm:items-center sm:p-4"
            @click.self="showQrModal = false"
        >
            <div
                class="relative max-h-[90dvh] w-full max-w-sm animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-border/80 bg-card p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-center shadow-2xl duration-200 slide-in-from-bottom-8 sm:rounded-3xl sm:border sm:p-6 sm:pb-6 sm:zoom-in-95"
            >
                <div
                    class="mx-auto -mt-1 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-border/60 pb-2"
                >
                    <div class="flex items-center gap-2">
                        <QrCode class="size-5 text-primary" />
                        <h3 class="text-sm font-bold text-foreground">
                            Kartu Pass Cadangan
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="showQrModal = false"
                        class="cursor-pointer rounded-lg p-1 text-muted-foreground hover:text-foreground"
                    >
                        <X class="size-4" />
                    </button>
                </div>

                <!-- Simulated QR Card -->
                <div
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 text-slate-900 shadow-inner"
                >
                    <div
                        class="flex items-center justify-between border-b pb-2 text-[11px] font-bold text-slate-600"
                    >
                        <span>SANS SMART PASS</span>
                        <span>{{ passData.unit }}</span>
                    </div>

                    <div
                        class="relative mx-auto flex h-40 w-40 items-center justify-center rounded-xl border border-slate-300 bg-slate-100 p-2 shadow-xs"
                    >
                        <!-- SVG QR Code Visual -->
                        <svg
                            viewBox="0 0 100 100"
                            class="h-full w-full fill-current text-slate-900"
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
                            <rect x="45" y="15" width="10" height="20" />
                            <rect x="70" y="45" width="20" height="10" />
                            <rect x="45" y="70" width="10" height="20" />
                            <rect x="15" y="45" width="20" height="10" />
                        </svg>
                    </div>

                    <div>
                        <h4 class="text-sm font-extrabold text-slate-950">
                            {{ passData.student_name }}
                        </h4>
                        <p class="text-[11px] text-slate-600">
                            {{ passData.classroom }} &bull; NIS:
                            {{ passData.nis }}
                        </p>
                    </div>
                    <div
                        class="rounded border bg-slate-50 p-1 font-mono text-[10px] text-slate-500"
                    >
                        {{ passData.code }}
                    </div>
                </div>

                <p class="text-[11px] leading-relaxed text-muted-foreground">
                    Dapat ditunjukkan ke satpam gerbang jika diperlukan
                    verifikasi visual. Namun penjemputan reguler dapat
                    dikonfirmasi langsung oleh wali kelas / piket.
                </p>

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="showQrModal = false"
                    class="w-full cursor-pointer rounded-xl text-xs font-semibold"
                >
                    Tutup
                </Button>
            </div>
        </div>
    </Teleport>
</template>
