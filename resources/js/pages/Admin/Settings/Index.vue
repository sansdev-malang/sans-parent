<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Sliders,
    ShieldCheck,
    CheckCircle2,
    Building2,
    GraduationCap,
    CalendarCheck,
    FileText,
    CreditCard,
    UtensilsCrossed,
    QrCode,
    BookOpen,
    FileSpreadsheet,
    HeartPulse,
    PhoneCall,
    Mail,
    Megaphone,
    AlertTriangle,
    Save,
    Lock,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface UnitOption {
    value: string;
    label: string;
    badge?: string;
}

interface SettingData {
    id: number;
    unit: string;
    features: Record<string, boolean>;
    contact_whatsapp?: string | null;
    contact_email?: string | null;
    announcement_banner?: string | null;
    is_maintenance: boolean;
}

interface Props {
    isSuperAdmin: boolean;
    userRole: string;
    userUnit?: string | null;
    selectedUnit: string;
    availableUnits: UnitOption[];
    setting: SettingData;
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Pengaturan Portal', href: '/admin/settings' },
        ],
    },
});

const form = useForm({
    features: {
        reports: props.setting.features?.reports ?? true,
        attendance: props.setting.features?.attendance ?? true,
        permits: props.setting.features?.permits ?? true,
        finance: props.setting.features?.finance ?? true,
        canteen: props.setting.features?.canteen ?? true,
        pickup: props.setting.features?.pickup ?? true,
        journal: props.setting.features?.journal ?? true,
        cbt: props.setting.features?.cbt ?? true,
        ddtk: props.setting.features?.ddtk ?? true,
    },
    contact_whatsapp: props.setting.contact_whatsapp ?? '',
    contact_email: props.setting.contact_email ?? '',
    announcement_banner: props.setting.announcement_banner ?? '',
    is_maintenance: props.setting.is_maintenance ?? false,
});

const selectUnit = (unit: string) => {
    if (!props.isSuperAdmin && props.userUnit !== unit) return;
    router.get('/admin/settings', { unit }, { preserveState: false, preserveScroll: true });
};

const submitSettings = () => {
    form.put(`/admin/settings/${props.selectedUnit}`, {
        preserveScroll: true,
    });
};

const featureList = [
    { key: 'reports', label: 'Rapor Digital Resmi', desc: 'Akses cetak & telaah narasi kurikulum / nilai mengaji bilqolam', icon: GraduationCap, color: 'text-purple-600 bg-purple-500/10' },
    { key: 'attendance', label: 'Presensi & Kehadiran', desc: 'Monitoring jam masuk & rekap absensi harian ananda', icon: CalendarCheck, color: 'text-teal-600 bg-teal-500/10' },
    { key: 'permits', label: 'Surat Izin Digital', desc: 'Pengajuan surat izin sakit / keperluan online oleh wali murid', icon: FileText, color: 'text-amber-600 bg-amber-500/10' },
    { key: 'finance', label: 'Tagihan & SPP', desc: 'Informasi tagihan komite, SPP, dan riwayat pembayaran digital', icon: CreditCard, color: 'text-emerald-600 bg-emerald-500/10' },
    { key: 'canteen', label: 'Kantin Sehat & Saku', desc: 'Batasan limit harian belanja & topup saldo jajan anak', icon: UtensilsCrossed, color: 'text-pink-600 bg-pink-500/10' },
    { key: 'pickup', label: 'Penjemputan & Delegasi', desc: 'Barcode smart pass penjemputan & delegasi pihak keluarga', icon: QrCode, color: 'text-cyan-600 bg-cyan-500/10' },
    { key: 'journal', label: 'Jurnal Belajar Harian', desc: 'Aktivitas materi & catatan guru pendamping harian', icon: BookOpen, color: 'text-blue-600 bg-blue-500/10' },
    { key: 'cbt', label: 'Evaluasi & Nilai CBT', desc: 'Hasil evaluasi asesmen formatif & sumatif berbasis komputer', icon: FileSpreadsheet, color: 'text-indigo-600 bg-indigo-500/10' },
    { key: 'ddtk', label: 'Tumbuh Kembang (DDTK)', desc: 'Pengukuran tinggi, berat, lingkar kepala & skrining kesehatan', icon: HeartPulse, color: 'text-rose-600 bg-rose-500/10' },
];
</script>

<template>
    <Head title="Pengaturan Portal Wali Murid - Panel Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto w-full font-sans">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                        <Sliders class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Pengaturan Portal Wali Murid
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Kelola modul aktif, kanal komunikasi layanan, dan banner informasi pada portal orang tua.
                </p>
            </div>

            <!-- Role Status Badge -->
            <div class="shrink-0">
                <div
                    v-if="isSuperAdmin"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-700 dark:text-purple-300 text-xs font-bold"
                >
                    <ShieldCheck class="size-4" />
                    Super Admin Yayasan (Semua Unit)
                </div>
                <div
                    v-else
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-700 dark:text-blue-300 text-xs font-bold"
                >
                    <Lock class="size-3.5" />
                    Admin Unit: {{ (userUnit || '').toUpperCase() }} Anak Saleh
                </div>
            </div>
        </div>

        <!-- Pemilih Unit (Hanya Aktif untuk Super Admin) -->
        <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                    <Building2 class="size-4 text-primary" />
                    Pilih Unit yang Dikelola:
                </span>
                <span v-if="!isSuperAdmin" class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold flex items-center gap-1">
                    <Lock class="size-3" />
                    Hak akses Anda dibatasi khusus untuk unit {{ (userUnit || '').toUpperCase() }}.
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <button
                    v-for="u in (isSuperAdmin ? availableUnits : availableUnits)"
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
                    <div class="space-y-0.5">
                        <div class="text-sm font-bold text-foreground">{{ u.label }}</div>
                        <div class="text-[11px] text-muted-foreground">{{ u.badge || 'Unit Sekolah' }}</div>
                    </div>
                    <div v-if="selectedUnit === u.value" class="w-6 h-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center">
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
                        Konfigurasi Modul Aktif Portal (Unit: {{ selectedUnit.toUpperCase() }})
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Aktifkan atau nonaktifkan modul yang dapat diakses oleh wali murid unit {{ selectedUnit.toUpperCase() }}.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 pt-2">
                    <label
                        v-for="feat in featureList"
                        :key="feat.key"
                        :class="[
                            'flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer select-none',
                            form.features[feat.key as keyof typeof form.features]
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
                                    v-model="form.features[feat.key as keyof typeof form.features]"
                                    class="size-4 rounded text-primary focus:ring-primary/20 cursor-pointer"
                                />
                            </div>
                            <p class="text-[11px] text-muted-foreground line-clamp-2">{{ feat.desc }}</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. Kontak Bantuan & Helpdesk Unit -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <PhoneCall class="size-4 text-emerald-600" />
                        Kontak Helpdesk & Layanan Unit {{ selectedUnit.toUpperCase() }}
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Nomor dan email resmi admin unit yang akan ditampilkan di bantuan portal wali murid.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <PhoneCall class="size-3.5 text-emerald-600" />
                            WhatsApp Admin Unit
                        </label>
                        <input
                            type="text"
                            v-model="form.contact_whatsapp"
                            placeholder="Contoh: 081234567890"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Mail class="size-3.5 text-blue-600" />
                            Email Layanan Unit
                        </label>
                        <input
                            type="email"
                            v-model="form.contact_email"
                            placeholder="Contoh: layanan@sekolahanaksaleh.sch.id"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                </div>
            </div>

            <!-- 3. Banner Pengumuman & Mode Pemeliharaan -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <Megaphone class="size-4 text-amber-600" />
                        Pemberitahuan Banner Beranda Unit {{ selectedUnit.toUpperCase() }}
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Pesan pengumuman berjalan / sorotan di halaman dashboard portal wali murid.
                    </p>
                </div>

                <div class="space-y-4 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Isi Teks Banner (Opsional)</label>
                        <textarea
                            v-model="form.announcement_banner"
                            rows="2"
                            placeholder="Tuliskan pengumuman penting yang akan tampil di atas beranda wali murid..."
                            class="w-full rounded-xl border border-border/80 bg-background p-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-between p-3.5 rounded-xl border border-amber-500/30 bg-amber-500/5">
                        <div class="flex items-start gap-2.5">
                            <AlertTriangle class="size-4 text-amber-600 shrink-0 mt-0.5" />
                            <div class="space-y-0.5">
                                <span class="text-xs font-bold text-foreground">Status Pemeliharaan (Maintenance Mode)</span>
                                <p class="text-[11px] text-muted-foreground">
                                    Jika diaktifkan, portal wali murid unit ini akan menampilkan pesan informasi perawatan sistem sementara.
                                </p>
                            </div>
                        </div>
                        <input
                            type="checkbox"
                            v-model="form.is_maintenance"
                            class="size-4 rounded text-amber-600 focus:ring-amber-500/20 cursor-pointer shrink-0 ml-4"
                        />
                    </div>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 px-5 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <Save class="size-3.5" />
                    <span>{{ form.processing ? 'Menyimpan Pengaturan...' : `Simpan Pengaturan Unit ${selectedUnit.toUpperCase()}` }}</span>
                </Button>
            </div>
        </form>
    </div>
</template>
