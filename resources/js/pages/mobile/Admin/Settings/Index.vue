<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bell,
    BookOpen,
    CalendarCheck,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    HeartPulse,
    PhoneCall,
    QrCode,
    Save,
    Sparkles,
    UtensilsCrossed,
} from '@lucide/vue';

interface UnitOption {
    value: string;
    label: string;
    short_name?: string;
    badge?: string;
}

const props = defineProps<{
    isSuperAdmin: boolean;
    userRole: string;
    userUnit?: string | null;
    selectedUnit: string;
    selectedUnitName: string;
    availableUnits: UnitOption[];
    setting: {
        id: number;
        unit: string;
        features: Record<string, boolean>;
        is_maintenance: boolean;
    };
    showDemoAccounts: boolean;
}>();

const allFeatureCatalog = [
    {
        key: 'reports',
        label: 'Rapor Digital Resmi',
        desc: 'Akses e-Rapor resmi & unduh PDF per semester',
        icon: GraduationCap,
        color: 'text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-950/50',
        scope: 'all',
    },
    {
        key: 'attendance',
        label: 'Presensi & Kehadiran',
        desc: 'Pantau kehadiran harian & rekap bulanan siswa',
        icon: CalendarCheck,
        color: 'text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50',
        scope: 'all',
    },
    {
        key: 'permits',
        label: 'Surat Izin Digital',
        desc: 'Pengajuan izin sakit & keperluan online',
        icon: FileText,
        color: 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50',
        scope: 'all',
    },
    {
        key: 'pickup',
        label: 'Digital Pickup',
        desc: 'Antrean jemput pulang live & delegasi penjemput',
        icon: QrCode,
        color: 'text-cyan-600 dark:text-cyan-400 bg-cyan-50 dark:bg-cyan-950/50',
        scope: 'all',
    },
    {
        key: 'dossier',
        label: 'Buku Induk Siswa',
        desc: 'Pembaruan data pokok murid terintegrasi',
        icon: FileText,
        color: 'text-[#009846] dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50',
        scope: 'all',
    },
    {
        key: 'announcements',
        label: 'Pengumuman Sekolah',
        desc: 'Siaran informasi resmi ke beranda wali',
        icon: Bell,
        color: 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50',
        scope: 'all',
    },
    {
        key: 'journal',
        label: 'Jurnal Belajar Kelas',
        desc: 'Aktivitas belajar sentra khusus PAUD',
        icon: BookOpen,
        color: 'text-sky-600 dark:text-sky-400 bg-sky-50 dark:bg-sky-950/50',
        scope: 'paud',
    },
    {
        key: 'ddtk',
        label: 'Tumbuh Kembang DDTK',
        desc: 'Antropometri & skrining khusus PAUD',
        icon: HeartPulse,
        color: 'text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/50',
        scope: 'paud',
    },
    {
        key: 'cbt',
        label: 'Evaluasi & Nilai CBT',
        desc: 'Hasil asesmen komputer SD & SMP',
        icon: FileSpreadsheet,
        color: 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/50',
        scope: 'non_paud',
    },
] as const;

const isSelectedPaud = computed(
    () => props.selectedUnit.toLowerCase() === 'paud',
);

const featureList = computed(() =>
    allFeatureCatalog.filter((feat) => {
        if (feat.scope === 'all') return true;
        if (feat.scope === 'paud') return isSelectedPaud.value;
        if (feat.scope === 'non_paud') return !isSelectedPaud.value;
        return true;
    }),
);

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
    router.get(
        '/admin/settings',
        { unit },
        { preserveState: false, preserveScroll: true },
    );
};

const submitSettings = () => {
    form.put(`/admin/settings/${props.selectedUnit}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Pengaturan Modul Portal" />

    <div class="space-y-4 p-4">
        <!-- Unit Switcher Pills + Helpdesk Link -->
        <section class="flex items-center justify-between gap-2">
            <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto">
                <button
                    v-for="u in availableUnits"
                    :key="u.value"
                    type="button"
                    @click="selectUnit(u.value)"
                    :disabled="!isSuperAdmin && u.value !== userUnit"
                    class="shrink-0 cursor-pointer rounded-full px-3.5 py-2 text-xs font-extrabold transition"
                    :class="
                        selectedUnit === u.value
                            ? 'bg-[#009846] text-white shadow-sm'
                            : 'border border-slate-200 bg-white text-slate-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300'
                    "
                >
                    {{ u.short_name || u.label }}
                </button>
            </div>
            <Link
                href="/admin/helpdesk-contacts"
                class="flex h-9 shrink-0 items-center gap-1.5 rounded-2xl border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-slate-200"
            >
                <PhoneCall class="h-3.5 w-3.5 text-[#009846]" />
                <span>Helpdesk</span>
            </Link>
        </section>

        <form @submit.prevent="submitSettings" class="space-y-4">
            <!-- Daftar Switch Modul -->
            <section
                class="divide-y divide-slate-100 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xs dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="bg-slate-50/80 px-4 py-3 dark:bg-zinc-950/60">
                    <h2
                        class="text-[11px] font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
                    >
                        Modul Aktif {{ selectedUnitName }}
                    </h2>
                </div>

                <label
                    v-for="feat in featureList"
                    :key="feat.key"
                    class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3.5 select-none active:bg-slate-50 dark:active:bg-zinc-800/50"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                            :class="feat.color"
                        >
                            <component :is="feat.icon" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <div
                                class="truncate text-xs font-extrabold text-slate-900 dark:text-white"
                            >
                                {{ feat.label }}
                            </div>
                            <p
                                class="line-clamp-1 text-[11px] text-slate-500 dark:text-zinc-400"
                            >
                                {{ feat.desc }}
                            </p>
                        </div>
                    </div>
                    <input
                        type="checkbox"
                        v-model="form.features[feat.key]"
                        class="h-5 w-5 shrink-0 cursor-pointer rounded-md accent-[#009846]"
                    />
                </label>
            </section>

            <!-- Opsi Maintenance & Demo -->
            <section
                class="divide-y divide-slate-100 overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xs dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <label
                    class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3.5"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400"
                        >
                            <AlertTriangle class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <div
                                class="text-xs font-extrabold text-slate-900 dark:text-white"
                            >
                                Mode Pemeliharaan
                            </div>
                            <p
                                class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                            >
                                Tampilkan banner maintenance ke wali unit ini
                            </p>
                        </div>
                    </div>
                    <input
                        type="checkbox"
                        v-model="form.is_maintenance"
                        class="h-5 w-5 shrink-0 rounded-md accent-amber-600"
                    />
                </label>

                <label
                    v-if="isSuperAdmin"
                    class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3.5"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400"
                        >
                            <Sparkles class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <div
                                class="text-xs font-extrabold text-slate-900 dark:text-white"
                            >
                                Shortcut Demo Login
                            </div>
                            <p
                                class="truncate text-[11px] text-slate-500 dark:text-zinc-400"
                            >
                                Opsi akun uji coba di halaman login
                            </p>
                        </div>
                    </div>
                    <input
                        type="checkbox"
                        v-model="form.show_demo_accounts"
                        class="h-5 w-5 shrink-0 rounded-md accent-[#009846]"
                    />
                </label>
            </section>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-2xl bg-[#009846] text-xs font-extrabold text-white shadow-md transition hover:bg-[#007a38] active:scale-[0.99] disabled:opacity-60"
            >
                <Save class="h-4 w-4" />
                <span>{{
                    form.processing
                        ? 'Menyimpan...'
                        : `Simpan Pengaturan ${selectedUnitName}`
                }}</span>
            </button>
        </form>
    </div>
</template>
