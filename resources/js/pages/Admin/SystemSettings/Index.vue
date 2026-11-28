<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Settings,
    ShieldCheck,
    Save,
    Image as ImageIcon,
    Building2,
    PhoneCall,
    Mail,
    Globe,
    FileText,
    Sparkles,
    Palette,
    CheckCircle2,
    Upload,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';

interface SystemSettingsData {
    id: number;
    app_name: string;
    app_short_name: string;
    app_tagline: string;
    app_logo?: string | null;
    app_logo_text: string;
    app_favicon?: string | null;
    copyright_text: string;
    foundation_name: string;
    foundation_legal?: string | null;
    foundation_address?: string | null;
    foundation_phone?: string | null;
    foundation_email?: string | null;
    foundation_website?: string | null;
    foundation_logo?: string | null;
    helpdesk_whatsapp?: string | null;
    helpdesk_hours?: string | null;
}

interface Props {
    settings: SystemSettingsData;
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/settings' },
            { title: 'Branding & Yayasan', href: '/admin/system-settings' },
        ],
    },
});

const form = useForm({
    app_name: props.settings.app_name || '',
    app_short_name: props.settings.app_short_name || '',
    app_tagline: props.settings.app_tagline || '',
    app_logo_text: props.settings.app_logo_text || '',
    copyright_text: props.settings.copyright_text || '',
    foundation_name: props.settings.foundation_name || '',
    foundation_legal: props.settings.foundation_legal || '',
    foundation_address: props.settings.foundation_address || '',
    foundation_phone: props.settings.foundation_phone || '',
    foundation_email: props.settings.foundation_email || '',
    foundation_website: props.settings.foundation_website || '',
    helpdesk_whatsapp: props.settings.helpdesk_whatsapp || '',
    helpdesk_hours: props.settings.helpdesk_hours || '',
    app_logo: null as File | null,
    foundation_logo: null as File | null,
    app_favicon: null as File | null,
});

const appLogoPreview = ref<string | null>(props.settings.app_logo || null);
const foundationLogoPreview = ref<string | null>(props.settings.foundation_logo || null);

const onAppLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.app_logo = file;
        appLogoPreview.value = URL.createObjectURL(file);
    }
};

const onFoundationLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.foundation_logo = file;
        foundationLogoPreview.value = URL.createObjectURL(file);
    }
};

const submitSettings = () => {
    form.post('/admin/system-settings', {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Pengaturan Identitas & Yayasan - Super Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 max-w-5xl mx-auto w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                        <Palette class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Identitas Aplikasi, Branding & Yayasan
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Atur nama aplikasi, logo, data legalitas yayasan, dan copyright yang tampil dinamis di seluruh sistem.
                </p>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-700 dark:text-purple-300 text-xs font-bold shrink-0">
                <ShieldCheck class="size-4" />
                Khusus Super Admin Yayasan
            </div>
        </div>

        <form @submit.prevent="submitSettings" class="space-y-6">
            <!-- 1. Identitas & Branding Aplikasi -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <Sparkles class="size-4 text-primary" />
                        Identitas & Logo Aplikasi
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Nama dan logo ini akan menggantikan seluruh teks statis di halaman login, sidebar, header, dan tab browser.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Lengkap Aplikasi</label>
                        <input
                            type="text"
                            v-model="form.app_name"
                            placeholder="Contoh: SANS Parent Portal"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Singkatan / Inisial Logo</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input
                                type="text"
                                v-model="form.app_short_name"
                                placeholder="Contoh: SANS"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <input
                                type="text"
                                v-model="form.app_logo_text"
                                placeholder="Inisial: AS"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Tagline / Slogan Aplikasi</label>
                        <input
                            type="text"
                            v-model="form.app_tagline"
                            placeholder="Contoh: Portal Resmi Wali Murid Sekolah Anak Saleh"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <!-- Upload Logo Aplikasi -->
                    <div class="sm:col-span-2 p-4 rounded-xl border border-dashed border-border/80 bg-muted/20 flex flex-col sm:flex-row items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-card border border-border flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                            <img v-if="appLogoPreview" :src="appLogoPreview" alt="App Logo" class="w-full h-full object-contain p-1" />
                            <span v-else class="text-base font-black text-primary">{{ form.app_logo_text || 'AS' }}</span>
                        </div>
                        <div class="flex-1 text-center sm:text-left space-y-1">
                            <div class="text-xs font-bold text-foreground">Logo Resmi Aplikasi (PNG transparan disarankan)</div>
                            <div class="text-[11px] text-muted-foreground">Maksimal 2 MB. Jika dikosongkan, logo akan menggunakan badge inisial otomatis.</div>
                        </div>
                        <label class="h-9 px-3.5 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-bold flex items-center gap-2 cursor-pointer shadow-2xs">
                            <Upload class="size-3.5" />
                            <span>Pilih File</span>
                            <input type="file" accept="image/*" @change="onAppLogoChange" class="sr-only" />
                        </label>
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Teks Copyright & Hak Cipta</label>
                        <input
                            type="text"
                            v-model="form.copyright_text"
                            placeholder="Contoh: © 2026 Yayasan Pendidikan Anak Saleh Malang. All rights reserved."
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>
                </div>
            </div>

            <!-- 2. Data Legalitas & Lembaga Yayasan -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <Building2 class="size-4 text-emerald-600" />
                        Data Induk Yayasan
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Identitas lembaga yayasan yang menaungi seluruh unit sekolah (PAUD, SD, SMP).
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Resmi Yayasan</label>
                        <input
                            type="text"
                            v-model="form.foundation_name"
                            placeholder="Contoh: Yayasan Pendidikan Anak Saleh Malang"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Legalitas / SK Kemenkumham (AHU)</label>
                        <input
                            type="text"
                            v-model="form.foundation_legal"
                            placeholder="Contoh: KEMENKUMHAM RI AHU-0011983.AH.01.04.Tahun 2016"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Alamat Kantor Pusat Yayasan</label>
                        <textarea
                            v-model="form.foundation_address"
                            rows="2"
                            placeholder="Jl. Arumba No. 31, Tunggulwulung, Lowokwaru, Kota Malang..."
                            class="w-full rounded-xl border border-border/80 bg-background p-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <PhoneCall class="size-3.5 text-muted-foreground" />
                            Telepon Kantor Yayasan
                        </label>
                        <input
                            type="text"
                            v-model="form.foundation_phone"
                            placeholder="(0341) 487088"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Mail class="size-3.5 text-muted-foreground" />
                            Email Resmi Yayasan
                        </label>
                        <input
                            type="email"
                            v-model="form.foundation_email"
                            placeholder="yayasan@sekolahanaksaleh.sch.id"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Globe class="size-3.5 text-muted-foreground" />
                            Website Resmi Yayasan
                        </label>
                        <input
                            type="url"
                            v-model="form.foundation_website"
                            placeholder="https://sekolahanaksaleh.sch.id"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                </div>
            </div>

            <!-- 3. Layanan Bantuan / Helpdesk -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                        <PhoneCall class="size-4 text-blue-600" />
                        Layanan Helpdesk Pusat
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Kontak yang tampil pada halaman login bagi wali murid yang mengalami kendala akses akun.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">WhatsApp Call Center / Tata Usaha</label>
                        <input
                            type="text"
                            v-model="form.helpdesk_whatsapp"
                            placeholder="Contoh: 081234567890"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Jam Operasional Pelayanan</label>
                        <input
                            type="text"
                            v-model="form.helpdesk_hours"
                            placeholder="Contoh: Senin - Jumat: 07.00 - 15.30 WIB"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 px-6 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <Save class="size-4" />
                    <span>{{ form.processing ? 'Menyimpan Perubahan...' : 'Simpan Semua Perubahan' }}</span>
                </Button>
            </div>
        </form>
    </div>
</template>
