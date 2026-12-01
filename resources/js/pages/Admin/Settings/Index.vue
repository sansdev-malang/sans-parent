<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Sliders,
    ShieldCheck,
    CheckCircle2,
    Building2,
    GraduationCap,
    CalendarCheck,
    FileText,
    UtensilsCrossed,
    QrCode,
    BookOpen,
    FileSpreadsheet,
    HeartPulse,
    Bell,
    AlertTriangle,
    Save,
    Lock,
    Sparkles,
    PhoneCall,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface UnitOption {
    value: string;
    label: string;
    short_name?: string;
    badge?: string;
}

interface SettingData {
    id: number;
    unit: string;
    features: Record<string, boolean>;
    is_maintenance: boolean;
}

interface Props {
    isSuperAdmin: boolean;
    userRole: string;
    userUnit?: string | null;
    selectedUnit: string;
    selectedUnitName: string;
    availableUnits: UnitOption[];
    setting: SettingData;
    showDemoAccounts: boolean;
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/dashboard' },
            { title: 'Pengaturan Modul Portal', href: '/admin/settings' },
        ],
    },
});

const allFeatureCatalog = [
    { key: 'reports', label: 'Rapor Digital Resmi', desc: 'Akses dokumen e-Rapor resmi & unduh PDF per semester', icon: GraduationCap, color: 'text-purple-600 bg-purple-500/10', scope: 'all' },
    { key: 'attendance', label: 'Presensi & Kehadiran', desc: 'Monitoring kehadiran harian & rekap bulanan siswa', icon: CalendarCheck, color: 'text-teal-600 bg-teal-500/10', scope: 'all' },
    { key: 'permits', label: 'Surat Izin Digital', desc: 'Pengajuan surat izin sakit / keperluan online oleh wali murid', icon: FileText, color: 'text-amber-600 bg-amber-500/10', scope: 'all' },
    { key: 'canteen', label: 'Kantin Sehat & Saku', desc: 'Pantauan saldo saku, batas jajan harian & riwayat kantin', icon: UtensilsCrossed, color: 'text-pink-600 bg-pink-500/10', scope: 'all' },
    { key: 'pickup', label: 'Digital Pickup & Penjemputan', desc: 'Antrean jemput pulang live & delegasi penjemput', icon: QrCode, color: 'text-cyan-600 bg-cyan-500/10', scope: 'all' },
    { key: 'dossier', label: 'Buku Induk Siswa (2-Arah)', desc: 'Pembaruan data pokok murid yang tersinkron ke unit sekolah', icon: FileText, color: 'text-emerald-600 bg-emerald-500/10', scope: 'all' },
    { key: 'announcements', label: 'Pengumuman Sekolah', desc: 'Siaran pengumuman unit dan rombel kelas untuk wali murid', icon: Bell, color: 'text-amber-600 bg-amber-500/10', scope: 'all' },
    { key: 'journal', label: 'Jurnal Belajar & Feedback', desc: 'Aktivitas belajar sentra harian & feedback mingguan khusus PAUD', icon: BookOpen, color: 'text-blue-600 bg-blue-500/10', scope: 'paud' },
    { key: 'ddtk', label: 'Tumbuh Kembang (DDTK)', desc: 'Pengukuran tinggi, berat, lingkar kepala & skrining PAUD', icon: HeartPulse, color: 'text-rose-600 bg-rose-500/10', scope: 'paud' },
    { key: 'cbt', label: 'Evaluasi & Nilai CBT', desc: 'Hasil asesmen formatif & sumatif berbasis komputer SD/SMP', icon: FileSpreadsheet, color: 'text-indigo-600 bg-indigo-500/10', scope: 'non_paud' },
] as const;

const isSelectedPaud = computed(() => props.selectedUnit.toLowerCase() === 'paud');

const featureList = computed(() => {
    return allFeatureCatalog.filter((feat) => {
        if (feat.scope === 'all') return true;
        if (feat.scope === 'paud') return isSelectedPaud.value;
        if (feat.scope === 'non_paud') return !isSelectedPaud.value;
        return true;
    });
});

const buildFeatureState = (features?: Record<string, boolean>) => {
    const state: Record<string, boolean> = {};
    featureList.value.forEach((f) => {
        state[f.key] = features?.[f.key] ?? true;
    });
    return state;
};

const form = useForm({
    features: buildFeatureState(props.setting.features),
    is_maintenance: props.setting.is_maintenance ?? false,
    show_demo_accounts: props.showDemoAccounts ?? true,
});

watch(
    () => [props.selectedUnit, props.setting, props.showDemoAccounts],
    () => {
        form.features = buildFeatureState(props.setting.features);
        form.is_maintenance = props.setting.is_maintenance ?? false;
        form.show_demo_accounts = props.showDemoAccounts ?? true;
    },
);

const selectUnit = (unit: string) => {
    if (!props.isSuperAdmin && props.userUnit !== unit) return;
    router.get('/admin/settings', { unit }, { preserveState: false, preserveScroll: true });
};

const submitSettings = () => {
    form.put(`/admin/settings/${props.selectedUnit}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Pengaturan Modul Portal - Panel Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                        <Sliders class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Pengaturan Modul Portal Wali Murid
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Atur modul aktif per unit sekolah, mode pemeliharaan, dan opsi login.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <Link
                    href="/admin/helpdesk-contacts"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-semibold text-foreground transition-colors"
                >
                    <PhoneCall class="size-3.5 text-emerald-600" />
                    <span>Kelola Kontak & Helpdesk</span>
                </Link>

                <div
                    v-if="isSuperAdmin"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-700 dark:text-purple-300 text-xs font-bold"
                >
                    <ShieldCheck class="size-4" />
                    Super Admin Yayasan
                </div>
                <div
                    v-else
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-700 dark:text-blue-300 text-xs font-bold"
                >
                    <Lock class="size-3.5" />
                    Admin {{ selectedUnitName }}
                </div>
            </div>
        </div>

        <!-- Pemilih Unit Dinamis sesuai Master Unit Sekolah -->
        <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                    <Building2 class="size-4 text-primary" />
                    Pilih Unit yang Dikelola ({{ availableUnits.length }} Unit Aktif):
                </span>
                <span v-if="!isSuperAdmin" class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold flex items-center gap-1">
                    <Lock class="size-3" />
                    Hak akses Anda dibatasi khusus untuk unit {{ selectedUnitName }}.
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <button
                    v-for="u in availableUnits"
                    :key="u.value"
                    type="button"
                    @click="selectUnit(u.value)"
                    :disabled="!isSuperAdmin && u.value !== userUnit"
                    :class="[
                        'relative p-3.5 rounded-xl border text-left transition-all flex items-center justify-between',
                        selectedUnit === u.value
                            ? 'border-primary bg-primary/5 ring-2 ring-primary/20 shadow-xs'
                            : 'border-border/70 hover:border-border hover:bg-muted/40 opacity-75 hover:opacity-100',
                        !isSuperAdmin && u.value !== userUnit ? 'cursor-not-allowed opacity-40 bg-muted/20' : 'cursor-pointer'
                    ]"
                >
                    <div class="space-y-0.5 min-w-0 pr-2">
                        <div class="text-sm font-bold text-foreground truncate">{{ u.label }}</div>
                        <div class="text-[11px] text-muted-foreground truncate">{{ u.badge || 'Unit Sekolah' }}</div>
                    </div>
                    <div v-if="selectedUnit === u.value" class="w-6 h-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center shrink-0">
                        <CheckCircle2 class="size-3.5" />
                    </div>
                </button>
            </div>
        </div>

        <!-- Form Konfigurasi Unit Aktif -->
        <form @submit.prevent="submitSettings" class="space-y-6">
            <!-- 1. Modul & Layanan Aktif -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <Sliders class="size-4 text-primary" />
                        Konfigurasi Modul Aktif Portal ({{ selectedUnitName }})
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Menu dan halaman yang tidak dicentang akan otomatis disembunyikan dari sidebar, mobile nav, dashboard, dan akses rute wali murid unit {{ selectedUnitName }}.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 pt-2">
                    <label
                        v-for="feat in featureList"
                        :key="feat.key"
                        :class="[
                            'flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer select-none',
                            form.features[feat.key]
                                ? 'border-primary/40 bg-card shadow-2xs hover:border-primary'
                                : 'border-border/60 bg-muted/20 opacity-60 hover:opacity-80'
                        ]"
                    >
                        <div :class="['w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5', feat.color]">
                            <component :is="feat.icon" class="size-4" />
                        </div>
                        <div class="flex-1 space-y-0.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-foreground">{{ feat.label }}</span>
                                <input
                                    type="checkbox"
                                    v-model="form.features[feat.key]"
                                    class="size-4 rounded text-primary focus:ring-primary/20 cursor-pointer"
                                />
                            </div>
                            <p class="text-[11px] text-muted-foreground line-clamp-2">{{ feat.desc }}</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. Status Pemeliharaan (Maintenance Mode) -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-3">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <AlertTriangle class="size-4 text-amber-600" />
                        Mode Pemeliharaan ({{ selectedUnitName }})
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Tampilkan informasi perawatan sistem sementara pada beranda portal wali murid unit {{ selectedUnitName }}.
                    </p>
                </div>

                <label class="flex items-center justify-between p-3.5 rounded-xl border border-amber-500/30 bg-amber-500/5 cursor-pointer select-none">
                    <div class="space-y-0.5">
                        <span class="text-xs font-bold text-foreground">Status Pemeliharaan (Maintenance Mode)</span>
                        <p class="text-[11px] text-muted-foreground">
                            Jika diaktifkan, beranda wali murid unit ini akan menampilkan pemberitahuan status pemeliharaan sistem sementara.
                        </p>
                    </div>
                    <input
                        type="checkbox"
                        v-model="form.is_maintenance"
                        class="size-4 rounded text-amber-600 focus:ring-amber-500/20 cursor-pointer shrink-0 ml-4"
                    />
                </label>
            </div>

            <!-- 3. Opsi Halaman Login (Khusus Super Admin) -->
            <div v-if="isSuperAdmin" class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-3">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <Sparkles class="size-4 text-purple-600" />
                        Opsi Pengujian di Halaman Login (Global)
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Kontrol visibilitas kotak shortcut akun uji coba pada halaman login agar mudah ditampilkan saat testing maupun disembunyikan saat rilis.
                    </p>
                </div>

                <label class="flex items-center justify-between p-3.5 rounded-xl border border-purple-500/25 bg-purple-500/5 cursor-pointer select-none">
                    <div class="space-y-0.5">
                        <span class="text-xs font-bold text-foreground">Tampilkan Kotak "Uji Coba Cepat (Akun Riil Wali Murid)" di Halaman Login</span>
                        <p class="text-[11px] text-muted-foreground">
                            Jika dicentang, kartu pilihan akun contoh wali murid tampil di bawah form masuk pada halaman login.
                        </p>
                    </div>
                    <input
                        type="checkbox"
                        v-model="form.show_demo_accounts"
                        class="size-4 rounded text-purple-600 focus:ring-purple-500/20 cursor-pointer shrink-0 ml-4"
                    />
                </label>
            </div>

            <!-- Tombol Simpan -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 px-5 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <Save class="size-3.5" />
                    <span>{{ form.processing ? 'Menyimpan Pengaturan...' : `Simpan Pengaturan ${selectedUnitName}` }}</span>
                </Button>
            </div>
        </form>
    </div>
</template>
