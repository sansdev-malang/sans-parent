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
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent);

// Mode Form: Apakah form sedang terbuka untuk input/edit
const isFormOpen = ref(!props.todayPickup || props.todayPickup.status === 'cancelled');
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
        router.post(`/pickup/${pickupId}/cancel`, {}, {
            preserveScroll: true,
            onSuccess: () => {
                isFormOpen.value = true;
            },
        });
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

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Identitas Halaman -->
        <div class="flex flex-col md:flex-row md:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary font-black text-lg shrink-0 shadow-2xs">
                    <Car class="size-6" />
                </div>
                <div class="space-y-0.5">
                    <h1 class="text-xl font-bold tracking-tight text-foreground">
                        Digital Pickup
                    </h1>
                    <p class="text-xs text-muted-foreground flex items-center gap-2 flex-wrap">
                        <strong class="text-foreground font-semibold">{{ activeStudent?.name }}</strong>
                        <span>&bull;</span>
                        <span>NIS: <strong class="text-foreground font-semibold">{{ activeStudent?.nis }}</strong></span>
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
                class="rounded-xl h-9 text-xs font-semibold gap-1.5 border-border/80 cursor-pointer self-start md:self-auto"
            >
                <QrCode class="size-4 text-primary" />
                <span>Kartu Pass Cadangan</span>
            </Button>
        </div>

        <!-- STATUS PENJEMPUTAN HARI INI -->
        <div v-if="props.todayPickup" class="space-y-4">
            <!-- Banner Status Realtime -->
            <div
                class="rounded-3xl border p-5 sm:p-6 shadow-sm transition-all relative overflow-hidden"
                :class="[
                    props.todayPickup.status === 'called'
                        ? 'border-amber-500/50 bg-linear-to-br from-amber-500/15 via-orange-500/10 to-amber-500/5 ring-2 ring-amber-500/20'
                        : props.todayPickup.status === 'completed'
                          ? 'border-emerald-500/50 bg-linear-to-br from-emerald-500/15 via-teal-500/10 to-emerald-500/5'
                          : 'border-blue-500/40 bg-linear-to-br from-blue-500/10 via-indigo-500/5 to-blue-500/5'
                ]"
            >
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <!-- Icon Status -->
                        <div
                            class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 shadow-sm text-white"
                            :class="[
                                props.todayPickup.status === 'called'
                                    ? 'bg-amber-500 animate-pulse'
                                    : props.todayPickup.status === 'completed'
                                      ? 'bg-emerald-600'
                                      : props.todayPickup.status === 'cancelled'
                                        ? 'bg-rose-500'
                                        : 'bg-blue-600'
                            ]"
                        >
                            <Volume2 v-if="props.todayPickup.status === 'called'" class="size-6 animate-bounce" />
                            <CheckCircle2 v-else-if="props.todayPickup.status === 'completed'" class="size-6" />
                            <X v-else-if="props.todayPickup.status === 'cancelled'" class="size-6" />
                            <Clock v-else class="size-6" />
                        </div>

                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs uppercase font-extrabold tracking-wider px-2.5 py-0.5 rounded-full"
                                    :class="[
                                        props.todayPickup.status === 'called'
                                            ? 'bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-500/30'
                                            : props.todayPickup.status === 'completed'
                                              ? 'bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border border-emerald-500/30'
                                              : props.todayPickup.status === 'cancelled'
                                                ? 'bg-rose-500/20 text-rose-800 dark:text-rose-300 border border-rose-500/30'
                                                : 'bg-blue-500/20 text-blue-800 dark:text-blue-300 border border-blue-500/30'
                                    ]"
                                >
                                    {{ props.todayPickup.status_label }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    Batas / Estimasi Jam: <strong class="text-foreground">{{ props.todayPickup.pickup_time_limit || '-' }} WIB</strong>
                                </span>
                            </div>

                            <h2 class="text-lg sm:text-xl font-black text-foreground">
                                <span v-if="props.todayPickup.status === 'called'">
                                    📢 Sedang Dipanggil di Speaker Sekolah!
                                </span>
                                <span v-else-if="props.todayPickup.status === 'completed'">
                                    Penjemputan Telah Selesai
                                </span>
                                <span v-else-if="props.todayPickup.status === 'cancelled'">
                                    Permintaan Penjemputan Dibatalkan
                                </span>
                                <span v-else>
                                    Menunggu di Zona Penjemputan
                                </span>
                            </h2>

                            <p class="text-xs text-muted-foreground max-w-2xl leading-relaxed">
                                <span v-if="props.todayPickup.status === 'called'">
                                    Petugas piket (<strong>{{ props.todayPickup.called_by || 'Petugas' }}</strong>) telah menyiarkan panggilan kepulangan siswa melalui pengeras suara sekolah pada pukul <strong>{{ props.todayPickup.called_at }}</strong>.
                                </span>
                                <span v-else-if="props.todayPickup.status === 'completed'">
                                    Siswa telah dijemput secara aman pada pukul <strong>{{ props.todayPickup.completed_at }}</strong> dan dikonfirmasi langsung oleh <strong>{{ props.todayPickup.confirmed_by || 'Wali Kelas / Petugas Piket' }}</strong>.
                                </span>
                                <span v-else-if="props.todayPickup.status === 'cancelled'">
                                    Permintaan penjemputan ini telah dibatalkan. Anda dapat mengajukan ulang kapan saja jika ananda dijemput kembali hari ini.
                                </span>
                                <span v-else>
                                    Permintaan penjemputan aktif telah diterima sistem. Petugas piket atau wali kelas dapat memanggil siswa atau mengonfirmasi langsung saat penjemput tiba.
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Tombol Aksi Penjemputan Aktif -->
                    <div class="flex items-center gap-2 self-start md:self-auto shrink-0 pt-2 md:pt-0">
                        <Button
                            v-if="['pending', 'called'].includes(props.todayPickup.status)"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="toggleEditForm"
                            class="rounded-xl h-9 text-xs font-semibold cursor-pointer border-emerald-500/30 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500/10"
                        >
                            {{ isFormOpen ? 'Tutup Formulir' : '✏️ Ubah Data' }}
                        </Button>
                        <Button
                            v-if="['pending', 'called'].includes(props.todayPickup.status)"
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="cancelPickup(props.todayPickup.id)"
                            class="rounded-xl h-9 text-xs font-semibold text-rose-600 hover:bg-rose-500/10 cursor-pointer"
                        >
                            ✕ Batalkan
                        </Button>
                        <Button
                            v-if="props.todayPickup.status === 'cancelled'"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="isFormOpen = true"
                            class="rounded-xl h-9 text-xs font-semibold text-emerald-600 border-emerald-500/30 hover:bg-emerald-500/10 cursor-pointer"
                        >
                            + Ajukan Ulang
                        </Button>
                    </div>
                </div>

                <!-- Detail Ringkas Penjemput -->
                <div class="mt-4 pt-4 border-t border-border/50 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div>
                        <span class="text-muted-foreground text-[10px] uppercase font-bold">Metode:</span>
                        <p class="font-bold text-foreground mt-0.5">{{ props.todayPickup.method_label }}</p>
                    </div>
                    <div>
                        <span class="text-muted-foreground text-[10px] uppercase font-bold">Nama Penjemput:</span>
                        <p class="font-bold text-foreground mt-0.5">{{ props.todayPickup.picker_name || user?.name }}</p>
                    </div>
                    <div>
                        <span class="text-muted-foreground text-[10px] uppercase font-bold">No. Kendaraan:</span>
                        <p class="font-bold text-foreground mt-0.5">{{ props.todayPickup.vehicle_plate || '-' }}</p>
                    </div>
                    <div>
                        <span class="text-muted-foreground text-[10px] uppercase font-bold">Catatan Khusus:</span>
                        <p class="font-semibold text-foreground mt-0.5 truncate">{{ props.todayPickup.notes || '-' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- FORMULIR INPUT DIGITAL PICKUP (Aktif jika belum ada atau ingin mengubah) -->
        <div v-if="isFormOpen" class="rounded-3xl border border-border/80 bg-card p-5 sm:p-6 shadow-sm space-y-5">
            <div class="pb-3 border-b border-border/60 flex items-center justify-between">
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-foreground">
                        Atur Rencana Penjemputan Siswa
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        Pilih metode penjemputan, waktu tiba, dan catatan untuk petugas piket & wali kelas
                    </p>
                </div>
            </div>

            <form @submit.prevent="submitPickup" class="space-y-5">
                <!-- 1. Pilihan Metode Penjemputan (Radio Card Grid) -->
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-foreground">Pilih Metode Penjemputan *</Label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <button
                            v-for="opt in methodOptions"
                            :key="opt.id"
                            type="button"
                            @click="form.pickup_method = opt.id as any"
                            :class="[
                                'p-3.5 rounded-2xl border text-left transition-all flex flex-col justify-between gap-3 cursor-pointer',
                                form.pickup_method === opt.id
                                    ? 'border-primary ring-2 ring-primary/20 bg-primary/5 shadow-2xs'
                                    : 'border-border/70 hover:border-border hover:bg-muted/30'
                            ]"
                        >
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="opt.color">
                                    <component :is="opt.icon" class="size-4.5" />
                                </div>
                                <span v-if="form.pickup_method === opt.id" class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-foreground">{{ opt.label }}</h4>
                                <p class="text-[11px] text-muted-foreground mt-0.5 leading-snug">{{ opt.desc }}</p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- 2. Waktu & Batas Penjemputan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="pickup_date" class="text-xs font-bold text-foreground">Tanggal Penjemputan *</Label>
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
                        <Label for="pickup_time_limit" class="text-xs font-bold text-foreground flex items-center justify-between">
                            <span>Batas Waktu / Jam Estimasi Tiba *</span>
                            <span class="text-[10px] text-muted-foreground font-normal">Contoh: 14:00</span>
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
                <div v-if="['ojol', 'other', 'shuttle'].includes(form.pickup_method)" class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-muted/20 border border-border/60">
                    <div class="space-y-1.5">
                        <Label for="picker_name" class="text-xs font-bold text-foreground">
                            {{ form.pickup_method === 'ojol' ? 'Nama Driver Ojol *' : 'Nama Lengkap Penjemput *' }}
                        </Label>
                        <Input
                            id="picker_name"
                            type="text"
                            v-model="form.picker_name"
                            :placeholder="form.pickup_method === 'ojol' ? 'cth: Pak Joko (Gojek)' : 'cth: Kakek / Paman Budi'"
                            required
                            class="h-10 rounded-xl text-xs"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="vehicle_plate" class="text-xs font-bold text-foreground">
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
                    <Label for="pickup_notes" class="text-xs font-bold text-foreground flex items-center justify-between">
                        <span>Catatan Tambahan untuk Wali Kelas & Petugas Piket (Opsional)</span>
                    </Label>
                    <textarea
                        id="pickup_notes"
                        v-model="form.notes"
                        rows="2"
                        placeholder="Contoh: Menunggu di depan gerbang utara dekat pos satpam. Siswa membawa tas bekal kuning."
                        class="w-full rounded-xl border border-border/80 bg-background p-3 text-xs text-foreground focus:outline-none focus:ring-1 focus:ring-ring"
                    ></textarea>
                </div>

                <!-- Tombol Submit -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="h-10 px-6 rounded-xl text-xs font-bold gap-2 shadow-xs bg-primary text-primary-foreground hover:bg-primary/90 cursor-pointer"
                    >
                        <CheckCircle2 class="size-4" />
                        <span>{{ form.processing ? 'Mengirim Data...' : 'Kirim Informasi Penjemputan' }}</span>
                    </Button>
                </div>
            </form>
        </div>

        <!-- RIWAYAT PENJEMPUTAN -->
        <div class="rounded-3xl border border-border/80 bg-card p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-border/60">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-muted flex items-center justify-center text-muted-foreground">
                        <History class="size-4" />
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-foreground">
                            Riwayat Penjemputan Siswa
                        </h3>
                        <p class="text-[11px] text-muted-foreground">
                            Rekam log penjemputan sebelumnya beserta petugas yang memverifikasi
                        </p>
                    </div>
                </div>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-border/60 bg-muted/20 text-muted-foreground font-semibold text-[11px]">
                            <th class="py-2.5 px-3">Tanggal</th>
                            <th class="py-2.5 px-3">Metode</th>
                            <th class="py-2.5 px-3">Penjemput</th>
                            <th class="py-2.5 px-3">Batas Waktu</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Waktu Selesai</th>
                            <th class="py-2.5 px-3">Petugas Konfirmasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/50 text-foreground">
                        <tr v-for="item in history" :key="item.id" class="hover:bg-muted/15 transition-colors">
                            <td class="py-3 px-3 font-semibold whitespace-nowrap">
                                {{ item.date }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span class="font-medium">{{ item.method }}</span>
                                <span v-if="item.vehicle_plate" class="text-[10px] text-muted-foreground block font-mono">
                                    {{ item.vehicle_plate }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-medium">{{ item.picker_name || '-' }}</span>
                                <span v-if="item.notes" class="text-[10px] text-muted-foreground block truncate max-w-xs">
                                    {{ item.notes }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-muted-foreground whitespace-nowrap">
                                {{ item.pickup_time_limit ? item.pickup_time_limit + ' WIB' : '-' }}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="[
                                        item.status === 'completed'
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20'
                                            : item.status === 'called'
                                              ? 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/20'
                                              : 'bg-muted text-muted-foreground border border-border'
                                    ]"
                                >
                                    {{ item.status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-mono text-muted-foreground whitespace-nowrap">
                                {{ item.completed_at || '-' }}
                            </td>
                            <td class="py-3 px-3 text-muted-foreground whitespace-nowrap">
                                {{ item.confirmed_by || '-' }}
                            </td>
                        </tr>
                        <tr v-if="history.length === 0">
                            <td colspan="7" class="py-6 text-center text-xs text-muted-foreground">
                                Belum ada data riwayat penjemputan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="sm:hidden divide-y divide-border/50">
                <div
                    v-for="item in history"
                    :key="`mob-pick-${item.id}`"
                    class="p-4 space-y-2 hover:bg-muted/15 transition-colors"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-foreground">{{ item.date }}</p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ item.method }}
                                <span v-if="item.vehicle_plate" class="font-mono text-foreground font-semibold"> &bull; {{ item.vehicle_plate }}</span>
                            </p>
                        </div>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                            :class="[
                                item.status === 'completed'
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20'
                                    : item.status === 'called'
                                      ? 'bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/20'
                                      : 'bg-muted text-muted-foreground border border-border'
                            ]"
                        >
                            {{ item.status_label }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1.5 border-t border-border/40 text-[11px]">
                        <div>
                            <span class="block text-[10px] text-muted-foreground">Penjemput</span>
                            <span class="font-semibold text-foreground">{{ item.picker_name || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] text-muted-foreground">Selesai / Batas</span>
                            <span class="font-mono font-semibold text-foreground">{{ item.completed_at || (item.pickup_time_limit ? item.pickup_time_limit + ' WIB' : '-') }}</span>
                        </div>
                    </div>
                    <p v-if="item.confirmed_by" class="text-[10.5px] text-muted-foreground">
                        Konfirmasi: <strong class="text-foreground font-semibold">{{ item.confirmed_by }}</strong>
                    </p>
                </div>
                <div v-if="history.length === 0" class="py-8 px-4 text-center text-xs text-muted-foreground">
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
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/60 backdrop-blur-xs transition-opacity overscroll-contain"
            @click.self="showQrModal = false"
        >
        <div class="relative w-full max-w-sm rounded-t-3xl sm:rounded-3xl bg-card border-t sm:border border-border/80 p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6 shadow-2xl space-y-4 text-center max-h-[90dvh] overflow-y-auto animate-in slide-in-from-bottom-8 sm:zoom-in-95 duration-200">
            <div class="sm:hidden w-10 h-1 bg-muted-foreground/30 rounded-full mx-auto -mt-1"></div>
            <div class="flex items-center justify-between pb-2 border-b border-border/60">
                <div class="flex items-center gap-2">
                    <QrCode class="size-5 text-primary" />
                    <h3 class="text-sm font-bold text-foreground">Kartu Pass Cadangan</h3>
                </div>
                <button
                    type="button"
                    @click="showQrModal = false"
                    class="p-1 rounded-lg text-muted-foreground hover:text-foreground cursor-pointer"
                >
                    <X class="size-4" />
                </button>
            </div>

            <!-- Simulated QR Card -->
            <div class="p-5 rounded-2xl bg-white text-slate-900 border border-slate-200 shadow-inner space-y-3">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 border-b pb-2">
                    <span>SANS SMART PASS</span>
                    <span>{{ passData.unit }}</span>
                </div>

                <div class="w-40 h-40 mx-auto bg-slate-100 rounded-xl border border-slate-300 flex items-center justify-center relative p-2 shadow-xs">
                    <!-- SVG QR Code Visual -->
                    <svg viewBox="0 0 100 100" class="w-full h-full text-slate-900 fill-current">
                        <rect x="5" y="5" width="25" height="25" rx="3" fill="none" stroke="currentColor" stroke-width="6"/>
                        <rect x="12" y="12" width="11" height="11" />
                        <rect x="70" y="5" width="25" height="25" rx="3" fill="none" stroke="currentColor" stroke-width="6"/>
                        <rect x="77" y="12" width="11" height="11" />
                        <rect x="5" y="70" width="25" height="25" rx="3" fill="none" stroke="currentColor" stroke-width="6"/>
                        <rect x="12" y="77" width="11" height="11" />
                        <circle cx="50" cy="50" r="8" />
                        <rect x="45" y="15" width="10" height="20" />
                        <rect x="70" y="45" width="20" height="10" />
                        <rect x="45" y="70" width="10" height="20" />
                        <rect x="15" y="45" width="20" height="10" />
                    </svg>
                </div>

                <div>
                    <h4 class="font-extrabold text-sm text-slate-950">{{ passData.student_name }}</h4>
                    <p class="text-[11px] text-slate-600">{{ passData.classroom }} &bull; NIS: {{ passData.nis }}</p>
                </div>
                <div class="text-[10px] font-mono text-slate-500 bg-slate-50 p-1 rounded border">
                    {{ passData.code }}
                </div>
            </div>

            <p class="text-[11px] text-muted-foreground leading-relaxed">
                Dapat ditunjukkan ke satpam gerbang jika diperlukan verifikasi visual. Namun penjemputan reguler dapat dikonfirmasi langsung oleh wali kelas / piket.
            </p>

            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="showQrModal = false"
                class="w-full rounded-xl text-xs font-semibold cursor-pointer"
            >
                Tutup
            </Button>
        </div>
        </div>
    </Teleport>
</template>
