<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    Settings,
    ShieldCheck,
    Save,
    Image as ImageIcon,
    Video,
    Sparkles,
    Building2,
    PhoneCall,
    Mail,
    Globe,
    FileText,
    Palette,
    CheckCircle2,
    Upload,
    Sliders,
    Eye,
    School,
    Lock,
    ArrowRight,
    ExternalLink,
    Smartphone,
    Monitor,
    UserCheck,
    AlertCircle,
    RefreshCw,
    X,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { toast } from 'vue-sonner';

interface SystemSettingsData {
    id: number;
    app_name: string;
    app_short_name: string;
    app_tagline: string;
    login_hero_title?: string | null;
    login_hero_subtitle?: string | null;
    app_logo?: string | null;
    login_logo?: string | null;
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
    login_bg_type?: 'gradient' | 'image' | 'video';
    login_bg_gradient?: string | null;
    login_bg_image?: string | null;
    login_bg_video?: string | null;
    login_bg_overlay_opacity?: number;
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
    login_hero_title: props.settings.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.',
    login_hero_subtitle: props.settings.login_hero_subtitle || 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.',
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
    login_bg_type: (props.settings.login_bg_type || 'gradient') as 'gradient' | 'image' | 'video',
    login_bg_gradient: props.settings.login_bg_gradient || 'emerald',
    login_bg_overlay_opacity: props.settings.login_bg_overlay_opacity ?? 60,
    login_bg_image_url: props.settings.login_bg_image?.startsWith('http') ? props.settings.login_bg_image : '',
    login_bg_video_url: props.settings.login_bg_video?.startsWith('http') ? props.settings.login_bg_video : '',
    app_logo: null as File | null,
    login_logo: null as File | null,
    foundation_logo: null as File | null,
    app_favicon: null as File | null,
    login_bg_image: null as File | null,
    login_bg_video: null as File | null,
});

const appLogoPreview = ref<string | null>(props.settings.app_logo || null);
const loginLogoPreview = ref<string | null>(props.settings.login_logo || null);
const appFaviconPreview = ref<string | null>(props.settings.app_favicon || null);
const bgImagePreview = ref<string | null>(props.settings.login_bg_image || null);
const bgVideoPreview = ref<string | null>(props.settings.login_bg_video || null);
const previewDevice = ref<'desktop' | 'mobile'>('desktop');

const gradientPresets = [
    {
        id: 'emerald',
        name: 'Hijau Emerald (Sekolah Alam)',
        desc: 'Nuansa hijau dedaunan khas SAANS yang asri, sejuk & alami',
        classes: 'from-emerald-950 via-teal-900 to-slate-950',
        preview: 'bg-gradient-to-r from-emerald-600 via-teal-600 to-slate-900',
        glow1: 'bg-emerald-500',
        glow2: 'bg-teal-400',
    },
    {
        id: 'blue',
        name: 'Biru Samudera (Akademik)',
        desc: 'Nuansa biru profesional, terpercaya & cerdas prestisius',
        classes: 'from-blue-950 via-indigo-900 to-slate-950',
        preview: 'bg-gradient-to-r from-blue-600 via-indigo-600 to-slate-900',
        glow1: 'bg-blue-500',
        glow2: 'bg-sky-400',
    },
    {
        id: 'violet',
        name: 'Royal Violet (Inovatif)',
        desc: 'Nuansa ungu modern, kreatif, berwawasan luas & elegan',
        classes: 'from-purple-950 via-violet-900 to-slate-950',
        preview: 'bg-gradient-to-r from-purple-600 via-violet-600 to-slate-900',
        glow1: 'bg-purple-500',
        glow2: 'bg-pink-400',
    },
    {
        id: 'sunset',
        name: 'Sunset Warm (Semangat)',
        desc: 'Gradasi hangat jingga & keemasan yang ramah & penuh energi',
        classes: 'from-rose-950 via-amber-900 to-slate-950',
        preview: 'bg-gradient-to-r from-rose-600 via-amber-600 to-slate-900',
        glow1: 'bg-amber-500',
        glow2: 'bg-rose-400',
    },
    {
        id: 'teal',
        name: 'Toska Tropis (Segar)',
        desc: 'Kombinasi hijau toska dan biru laut yang menyegarkan mata',
        classes: 'from-teal-950 via-cyan-900 to-slate-950',
        preview: 'bg-gradient-to-r from-teal-600 via-cyan-600 to-slate-900',
        glow1: 'bg-teal-500',
        glow2: 'bg-cyan-400',
    },
    {
        id: 'rose',
        name: 'Crimson Rose (Kasih Sayang)',
        desc: 'Nuansa merah muda hangat & penuh kelembutan ramah anak',
        classes: 'from-rose-950 via-pink-900 to-slate-950',
        preview: 'bg-gradient-to-r from-rose-600 via-pink-600 to-slate-900',
        glow1: 'bg-rose-500',
        glow2: 'bg-pink-400',
    },
    {
        id: 'slate',
        name: 'Slate Minimalis (Modern)',
        desc: 'Gradasi monokrom abu-abu gelap kontemporer yang tenang & rapi',
        classes: 'from-slate-900 via-zinc-800 to-slate-950',
        preview: 'bg-gradient-to-r from-slate-600 via-zinc-700 to-slate-900',
        glow1: 'bg-slate-400',
        glow2: 'bg-zinc-500',
    },
];

const currentGradient = computed(() => {
    return gradientPresets.find(g => g.id === form.login_bg_gradient) || gradientPresets[0];
});

const page = usePage();
const schoolUnits = computed(() => (page.props as any).schoolUnits || []);

const onAppLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.app_logo = file;
        appLogoPreview.value = URL.createObjectURL(file);
    }
};

const onLoginLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.login_logo = file;
        loginLogoPreview.value = URL.createObjectURL(file);
    }
};

const onAppFaviconChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.app_favicon = file;
        appFaviconPreview.value = URL.createObjectURL(file);
    }
};

const onBgImageChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        // Validasi ukuran berkas di browser (maks 10 MB)
        const maxBytes = 10 * 1024 * 1024;
        if (file.size > maxBytes) {
            toast.error(`Ukuran gambar (${(file.size / (1024 * 1024)).toFixed(1)} MB) melebihi batas maksimal 10 MB. Silakan gunakan gambar yang lebih ringkas.`);
            (e.target as HTMLInputElement).value = '';
            return;
        }

        form.login_bg_image = file;
        bgImagePreview.value = URL.createObjectURL(file);
        toast.info(`Gambar "${file.name}" siap diunggah. Klik tombol simpan untuk menerapkan.`);
    }
};

const clearBgImageFile = () => {
    form.login_bg_image = null;
    bgImagePreview.value = props.settings.login_bg_image || null;
};

const onBgVideoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        // Validasi ukuran berkas di browser (maks 50 MB)
        const maxBytes = 50 * 1024 * 1024;
        if (file.size > maxBytes) {
            toast.error(`Ukuran video (${(file.size / (1024 * 1024)).toFixed(1)} MB) melebihi batas maksimal 50 MB. Silakan kompres berkas video terlebih dahulu.`);
            (e.target as HTMLInputElement).value = '';
            return;
        }

        // Validasi ekstensi berkas
        const allowedExts = ['mp4', 'webm', 'ogg', 'mov'];
        const ext = file.name.split('.').pop()?.toLowerCase();
        if (!ext || !allowedExts.includes(ext)) {
            toast.error(`Format berkas .${ext} tidak didukung. Harap pilih video berekstensi MP4, WebM, OGG, atau MOV.`);
            (e.target as HTMLInputElement).value = '';
            return;
        }

        form.login_bg_video = file;
        bgVideoPreview.value = URL.createObjectURL(file);
        toast.info(`Berkas "${file.name}" siap diunggah (${(file.size / (1024 * 1024)).toFixed(1)} MB). Klik "Simpan Semua Pengaturan" di bagian bawah untuk menyimpan.`);
    }
};

const clearBgVideoFile = () => {
    form.login_bg_video = null;
    bgVideoPreview.value = props.settings.login_bg_video || null;
};

const activeBgMediaUrl = computed(() => {
    if (form.login_bg_type === 'image') {
        return bgImagePreview.value || form.login_bg_image_url || null;
    }
    if (form.login_bg_type === 'video') {
        return bgVideoPreview.value || form.login_bg_video_url || null;
    }
    return null;
});

const submitSettings = () => {
    form.post('/admin/system-settings', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            toast.success('Pengaturan identitas, background login, dan data yayasan berhasil disimpan!');
        },
        onError: (errors) => {
            const errorMsgs = Object.values(errors);
            if (errorMsgs.length > 0) {
                toast.error(`Gagal menyimpan: ${errorMsgs[0]}`);
            } else {
                toast.error('Terjadi kesalahan saat menyimpan formulir. Mohon periksa kembali input Anda.');
            }
        },
    });
};
</script>

<template>
    <Head title="Pengaturan Identitas, Background & Yayasan - Super Admin" />

    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8 w-full font-sans">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-border/60 gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                        <Palette class="size-5" />
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-foreground">
                        Identitas Aplikasi, Background Login & Yayasan
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-muted-foreground">
                    Atur nama aplikasi, logo, background gambar/video login, data legalitas yayasan, dan copyright dinamis.
                </p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-700 dark:text-purple-300 text-xs font-bold">
                    <ShieldCheck class="size-4" />
                    Khusus Super Admin
                </div>

                <Button
                    type="button"
                    @click="submitSettings"
                    :disabled="form.processing"
                    class="h-9 px-4 rounded-xl bg-primary text-primary-foreground font-bold text-xs flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <RefreshCw v-if="form.processing" class="size-3.5 animate-spin" />
                    <Save v-else class="size-3.5" />
                    <span>{{ form.processing ? (form.progress ? `Mengunggah (${form.progress.percentage}%)...` : 'Menyimpan...') : 'Simpan Perubahan' }}</span>
                </Button>
            </div>
        </div>

        <!-- Banner Peringatan jika Terjadi Error Validasi -->
        <div v-if="Object.keys(form.errors).length > 0" class="p-3.5 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-700 dark:text-red-300 text-xs flex items-start gap-2.5">
            <AlertCircle class="size-4 shrink-0 mt-0.5" />
            <div class="space-y-1">
                <div class="font-bold">Gagal Menyimpan Perubahan:</div>
                <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                    <li v-for="(err, key) in form.errors" :key="key">{{ err }}</li>
                </ul>
            </div>
        </div>

        <form @submit.prevent="submitSettings" class="space-y-6">
            <!-- 1. KUSTOMISASI BACKGROUND HALAMAN LOGIN (GAMBAR / VIDEO / GRADIENT) -->
            <div class="rounded-2xl border border-border/80 bg-card p-4 sm:p-6 shadow-2xs space-y-4">
                <div class="border-b border-border/60 pb-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <h2 class="text-base font-bold text-foreground flex items-center gap-2">
                                <Video class="size-4 text-primary" />
                                Kustomisasi Background Halaman Login (Gambar / Video)
                            </h2>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                Pilih tampilan latar belakang layar masuk/login untuk memikat wali murid (Gradient, Foto Kampus, atau Video Bergerak).
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full">
                            <Sparkles class="size-3" />
                            Fitur Dinamis Aktif
                        </span>
                    </div>
                </div>

                <!-- Pilihan Tipe Background -->
                <div class="space-y-3 pt-2">
                    <label class="text-xs font-bold text-foreground block">Pilih Tipe Latar Belakang Login:</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label
                            :class="[
                                'relative p-3.5 rounded-xl border cursor-pointer select-none transition-all flex items-start gap-3',
                                form.login_bg_type === 'gradient'
                                    ? 'border-primary bg-primary/5 ring-2 ring-primary/20 shadow-xs'
                                    : 'border-border/70 hover:border-border hover:bg-muted/40'
                            ]"
                        >
                            <input type="radio" value="gradient" v-model="form.login_bg_type" class="sr-only" />
                            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-950 flex items-center justify-center shrink-0 border border-white/20">
                                <Sparkles class="size-4 text-emerald-400" />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-xs font-bold text-foreground">Gradient Elegan</div>
                                <div class="text-[10px] text-muted-foreground">Warna tema default (Hijau Emerald & Slate).</div>
                            </div>
                        </label>

                        <label
                            :class="[
                                'relative p-3.5 rounded-xl border cursor-pointer select-none transition-all flex items-start gap-3',
                                form.login_bg_type === 'image'
                                    ? 'border-primary bg-primary/5 ring-2 ring-primary/20 shadow-xs'
                                    : 'border-border/70 hover:border-border hover:bg-muted/40'
                            ]"
                        >
                            <input type="radio" value="image" v-model="form.login_bg_type" class="sr-only" />
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 flex items-center justify-center shrink-0">
                                <ImageIcon class="size-4" />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-xs font-bold text-foreground">Gambar / Foto Kampus</div>
                                <div class="text-[10px] text-muted-foreground">Wallpaper foto gedung / aktivitas siswa.</div>
                            </div>
                        </label>

                        <label
                            :class="[
                                'relative p-3.5 rounded-xl border cursor-pointer select-none transition-all flex items-start gap-3',
                                form.login_bg_type === 'video'
                                    ? 'border-primary bg-primary/5 ring-2 ring-primary/20 shadow-xs'
                                    : 'border-border/70 hover:border-border hover:bg-muted/40'
                            ]"
                        >
                            <input type="radio" value="video" v-model="form.login_bg_type" class="sr-only" />
                            <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-600 flex items-center justify-center shrink-0">
                                <Video class="size-4" />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-xs font-bold text-foreground">Video Sinematik (Loop)</div>
                                <div class="text-[10px] text-muted-foreground">Video bergerak latar belakang otomatis memutar.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Pilihan Tema Warna Gradient (Jika Tipe Gradient Dipilih) -->
                <div v-if="form.login_bg_type === 'gradient'" class="space-y-3 p-4 rounded-xl border border-border/80 bg-muted/20">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Palette class="size-4 text-emerald-600" />
                            Pilih Tema Warna Gradient Elegan:
                        </span>
                        <span class="text-[11px] text-muted-foreground">Tersedia 7 pilihan warna gradasi modern</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <label
                            v-for="grad in gradientPresets"
                            :key="grad.id"
                            :class="[
                                'relative p-3 rounded-xl border cursor-pointer select-none transition-all flex items-center gap-3',
                                form.login_bg_gradient === grad.id
                                    ? 'border-primary bg-primary/10 ring-2 ring-primary/30 shadow-xs'
                                    : 'border-border/70 hover:border-border hover:bg-card'
                            ]"
                        >
                            <input type="radio" :value="grad.id" v-model="form.login_bg_gradient" class="sr-only" />
                            <div :class="['w-9 h-9 rounded-lg shadow-sm shrink-0 border border-white/20', grad.preview]"></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold text-foreground truncate flex items-center gap-1.5">
                                    <span>{{ grad.name }}</span>
                                    <span v-if="form.login_bg_gradient === grad.id" class="text-primary text-[10px]">✓</span>
                                </div>
                                <div class="text-[10px] text-muted-foreground line-clamp-1">{{ grad.desc }}</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Input Khusus Gambar (Jika Tipe Image Dipilih) -->
                <div v-if="form.login_bg_type === 'image'" class="space-y-3 p-4 rounded-xl border border-border/80 bg-muted/20">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <ImageIcon class="size-4 text-blue-600" />
                            Upload atau Tautkan Gambar Background Login
                        </span>
                        <span class="text-[11px] text-muted-foreground">Format: JPG, PNG, WebP (Maks. 10 MB)</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-muted-foreground">Upload Berkas Gambar</label>
                            <label class="w-full h-10 px-3 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-medium flex items-center gap-2 cursor-pointer shadow-2xs">
                                <Upload class="size-3.5 text-primary shrink-0" />
                                <span class="truncate flex-1">{{ form.login_bg_image ? `${form.login_bg_image.name} (${(form.login_bg_image.size / (1024 * 1024)).toFixed(1)} MB)` : 'Pilih Berkas Gambar Komputer...' }}</span>
                                <input type="file" accept="image/*" @change="onBgImageChange" class="sr-only" />
                            </label>
                            <div v-if="form.login_bg_image" class="flex items-center justify-between text-[11px] text-muted-foreground pt-0.5">
                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">✓ Berkas terpilih</span>
                                <button type="button" @click="clearBgImageFile" class="text-red-500 hover:underline flex items-center gap-0.5 cursor-pointer">
                                    <X class="size-3" />
                                    <span>Batal</span>
                                </button>
                            </div>
                            <div v-if="form.errors.login_bg_image" class="text-xs text-red-500 font-semibold flex items-center gap-1.5 pt-1">
                                <AlertCircle class="size-3.5 shrink-0" />
                                <span>{{ form.errors.login_bg_image }}</span>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-muted-foreground">Atau Masukkan URL Gambar Eksternal</label>
                            <input
                                type="url"
                                v-model="form.login_bg_image_url"
                                placeholder="https://example.com/kampus-anak-saleh.jpg"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <div v-if="form.errors.login_bg_image_url" class="text-xs text-red-500 font-semibold flex items-center gap-1.5 pt-1">
                                <AlertCircle class="size-3.5 shrink-0" />
                                <span>{{ form.errors.login_bg_image_url }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input Khusus Video (Jika Tipe Video Dipilih) -->
                <div v-if="form.login_bg_type === 'video'" class="space-y-3 p-4 rounded-xl border border-border/80 bg-muted/20">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Video class="size-4 text-purple-600" />
                            Upload atau Tautkan Video Background Login
                        </span>
                        <span class="text-[11px] text-muted-foreground">Format: MP4, WebM (Maks. 50 MB, Otomatis Muted & Looping)</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-muted-foreground">Upload Berkas Video</label>
                            <label class="w-full h-10 px-3 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-medium flex items-center gap-2 cursor-pointer shadow-2xs">
                                <Upload class="size-3.5 text-purple-600 shrink-0" />
                                <span class="truncate flex-1">{{ form.login_bg_video ? `${form.login_bg_video.name} (${(form.login_bg_video.size / (1024 * 1024)).toFixed(1)} MB)` : 'Pilih Berkas Video MP4/WebM...' }}</span>
                                <input type="file" accept="video/mp4,video/webm,video/ogg,video/quicktime" @change="onBgVideoChange" class="sr-only" />
                            </label>
                            <div v-if="form.login_bg_video" class="flex items-center justify-between text-[11px] text-muted-foreground pt-0.5">
                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">✓ Berkas terpilih</span>
                                <button type="button" @click="clearBgVideoFile" class="text-red-500 hover:underline flex items-center gap-0.5 cursor-pointer">
                                    <X class="size-3" />
                                    <span>Batal</span>
                                </button>
                            </div>
                            <div v-if="form.errors.login_bg_video" class="text-xs text-red-500 font-semibold flex items-center gap-1.5 pt-1">
                                <AlertCircle class="size-3.5 shrink-0" />
                                <span>{{ form.errors.login_bg_video }}</span>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[11px] font-semibold text-muted-foreground">Atau Masukkan URL Video Loop Langsung</label>
                            <input
                                type="url"
                                v-model="form.login_bg_video_url"
                                placeholder="https://example.com/video-profil-sekolah.mp4"
                                class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <div v-if="form.errors.login_bg_video_url" class="text-xs text-red-500 font-semibold flex items-center gap-1.5 pt-1">
                                <AlertCircle class="size-3.5 shrink-0" />
                                <span>{{ form.errors.login_bg_video_url }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Slider Intensitas Overlay Gelap dengan Indikator Progress Nyata -->
                <div class="p-4 rounded-xl border border-border/80 bg-background space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Sliders class="size-3.5 text-primary" />
                            Lapisan Redup / Kegelapan Overlay:
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-primary/10 text-primary font-black text-xs border border-primary/20">
                                {{ form.login_bg_overlay_opacity }}%
                            </span>
                        </label>
                        <span class="text-[11px] text-muted-foreground hidden sm:inline">
                            Geser ke kiri untuk lebih terang, geser ke kanan untuk lebih pekat.
                        </span>
                    </div>

                    <!-- Custom Range Slider with Distinct Progress Fill -->
                    <div class="space-y-1.5 pt-1">
                        <div class="relative w-full h-4 flex items-center select-none">
                            <!-- Background Track (Belum Digeser / Unfilled) -->
                            <div class="absolute inset-x-0 h-2.5 rounded-full bg-muted border border-border/60"></div>
                            <!-- Active Progress Fill (Sudah Digeser / Filled Primary) -->
                            <div
                                class="absolute left-0 h-2.5 rounded-full bg-primary transition-all duration-75 shadow-xs"
                                :style="{ width: `${((form.login_bg_overlay_opacity - 10) / (90 - 10)) * 100}%` }"
                            ></div>
                            <!-- Range Input with Transparent Background -->
                            <input
                                type="range"
                                min="10"
                                max="90"
                                step="5"
                                v-model.number="form.login_bg_overlay_opacity"
                                class="relative w-full h-4 bg-transparent appearance-none cursor-pointer accent-primary focus:outline-none z-10"
                            />
                        </div>

                        <!-- Milestone Labels -->
                        <div class="flex justify-between text-[10px] text-muted-foreground font-medium px-0.5 select-none">
                            <span :class="form.login_bg_overlay_opacity >= 10 ? 'text-primary font-bold' : ''">10% (Terang)</span>
                            <span :class="form.login_bg_overlay_opacity >= 30 ? 'text-primary font-bold' : ''">30%</span>
                            <span :class="form.login_bg_overlay_opacity >= 50 ? 'text-primary font-bold' : ''">50% (Seimbang)</span>
                            <span :class="form.login_bg_overlay_opacity >= 70 ? 'text-primary font-bold' : ''">70%</span>
                            <span :class="form.login_bg_overlay_opacity >= 90 ? 'text-primary font-bold' : ''">90% (Pekat)</span>
                        </div>
                    </div>
                </div>

                <!-- Input Teks Headline & Subtitle Hero Login -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 border-t border-border/60">
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-foreground">Teks Judul Utama Hero Login (Headline)</label>
                        <input
                            type="text"
                            v-model="form.login_hero_title"
                            placeholder="Contoh: Mendampingi tumbuh kembang & prestasi ananda."
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-foreground">Teks Deskripsi / Subtitle Hero Login</label>
                        <input
                            type="text"
                            v-model="form.login_hero_subtitle"
                            placeholder="Contoh: Satu pintu terintegrasi untuk memantau presensi harian..."
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Live Mini Preview Login Box (Split-Screen Hero + Form Login) -->
                <div class="space-y-2 pt-2">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-bold text-foreground flex items-center gap-1.5">
                            <Eye class="size-3.5 text-primary" />
                            Pratinjau Miniatur Layar Login (Hero Visual & Formulir Masuk):
                        </span>
                        <a
                            href="/login"
                            target="_blank"
                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline"
                        >
                            <ExternalLink class="size-3" />
                            Buka Halaman Login Asli (/login)
                        </a>
                    </div>

                    <!-- Mini Browser Mockup Frame -->
                    <div class="rounded-2xl border border-border/90 overflow-hidden shadow-lg bg-card transition-all">
                        <!-- Browser Window Header Bar with Device Switcher -->
                        <div class="bg-muted/70 px-3.5 py-2 border-b border-border/70 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="size-2 rounded-full bg-red-400 inline-block"></span>
                                <span class="size-2 rounded-full bg-amber-400 inline-block"></span>
                                <span class="size-2 rounded-full bg-emerald-400 inline-block"></span>
                            </div>

                            <!-- Address Pill -->
                            <div class="px-3 py-0.5 rounded-md bg-background/80 border border-border/60 text-[10px] text-muted-foreground font-mono flex items-center gap-1.5 select-none">
                                <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                https://sans-parent.test/login
                            </div>

                            <!-- Device Switcher Toggle Buttons -->
                            <div class="flex items-center gap-1 bg-background/90 p-0.5 rounded-lg border border-border/60">
                                <button
                                    type="button"
                                    @click="previewDevice = 'desktop'"
                                    :class="[
                                        'px-2 py-0.5 rounded text-[10px] font-semibold flex items-center gap-1 transition-colors cursor-pointer',
                                        previewDevice === 'desktop'
                                            ? 'bg-primary text-primary-foreground shadow-2xs'
                                            : 'text-muted-foreground hover:text-foreground'
                                    ]"
                                >
                                    <Monitor class="size-3" />
                                    <span>Desktop</span>
                                </button>
                                <button
                                    type="button"
                                    @click="previewDevice = 'mobile'"
                                    :class="[
                                        'px-2 py-0.5 rounded text-[10px] font-semibold flex items-center gap-1 transition-colors cursor-pointer',
                                        previewDevice === 'mobile'
                                            ? 'bg-primary text-primary-foreground shadow-2xs'
                                            : 'text-muted-foreground hover:text-foreground'
                                    ]"
                                >
                                    <Smartphone class="size-3" />
                                    <span>Mobile</span>
                                </button>
                            </div>
                        </div>

                        <!-- 1. TAMPILAN PRATINJAU DESKTOP (Split-Screen) -->
                        <div v-if="previewDevice === 'desktop'" class="grid grid-cols-1 md:grid-cols-12 min-h-[300px]">
                            <!-- SISI KIRI: Visual Branding & Hero Background (7 cols) -->
                            <div class="md:col-span-7 relative flex flex-col justify-between p-4 sm:p-5 text-white overflow-hidden min-h-[220px]">
                                <!-- Background Media Layer -->
                                <video
                                    v-if="form.login_bg_type === 'video' && activeBgMediaUrl"
                                    :src="activeBgMediaUrl"
                                    autoplay
                                    loop
                                    muted
                                    playsinline
                                    class="absolute inset-0 w-full h-full object-cover"
                                ></video>
                                <img
                                    v-else-if="form.login_bg_type === 'image' && activeBgMediaUrl"
                                    :src="activeBgMediaUrl"
                                    alt="Background Preview"
                                    class="absolute inset-0 w-full h-full object-cover"
                                />
                                <div v-else :class="['absolute inset-0 bg-gradient-to-br pointer-events-none', currentGradient.classes]"></div>

                                <!-- Ambient Glow Circles -->
                                <div v-if="form.login_bg_type === 'gradient'" class="absolute inset-0 pointer-events-none opacity-40">
                                    <div :class="['absolute -top-12 -left-12 w-48 h-48 rounded-full blur-[60px]', currentGradient.glow1]"></div>
                                    <div :class="['absolute -bottom-12 -right-12 w-48 h-48 rounded-full blur-[60px]', currentGradient.glow2]"></div>
                                </div>

                                <!-- Dynamic Dark Overlay Opacity Slider Layer -->
                                <div
                                    class="absolute inset-0 bg-slate-950 pointer-events-none transition-opacity duration-200"
                                    :style="{ opacity: form.login_bg_overlay_opacity / 100 }"
                                ></div>

                                <!-- Top Branding (Logo Bersih Alami Tanpa Badge) -->
                                <div class="relative z-10 flex items-center gap-2.5">
                                    <img v-if="loginLogoPreview || appLogoPreview" :src="loginLogoPreview || appLogoPreview!" alt="Logo" class="h-7 w-auto max-w-[90px] object-contain drop-shadow-md shrink-0 select-none" />
                                    <span v-else class="text-emerald-400 font-black text-xs shrink-0">{{ form.app_logo_text || 'SAANS' }}</span>
                                    <div class="border-l border-white/25 pl-2 min-w-0">
                                        <span class="text-xs font-bold tracking-tight text-white drop-shadow-sm truncate block leading-tight">
                                            {{ form.app_name || 'SAANS Parent Portal' }}
                                        </span>
                                        <span class="text-[9px] text-emerald-200/90 block truncate">
                                            {{ form.foundation_name || 'Yayasan Pendidikan Anak Saleh' }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Center Hero Headline & Subtitle -->
                                <div class="relative z-10 py-3 space-y-1.5 max-w-sm">
                                    <h3 class="text-xs sm:text-sm font-extrabold text-white leading-snug line-clamp-2 drop-shadow-sm">
                                        {{ form.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.' }}
                                    </h3>
                                    <p class="text-[10px] text-slate-200/90 leading-relaxed line-clamp-2 drop-shadow-sm">
                                        {{ form.login_hero_subtitle || 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.' }}
                                    </p>
                                </div>

                                <!-- Bottom Mini School Units (Kotak Pill / Badge) -->
                                <div class="relative z-10 flex items-center gap-1.5 flex-wrap">
                                    <div
                                        v-for="u in (schoolUnits.length ? schoolUnits : [{ slug: 'paud', short_name: 'PAUD Anak Saleh', level: 'PAUD / TK' }, { slug: 'sd', short_name: 'SD Anak Saleh', level: 'SD / MI' }, { slug: 'smp', short_name: 'SMP Anak Saleh', level: 'SMP / MTs' }])"
                                        :key="u.slug || u.id"
                                        class="px-2 py-1 rounded-lg bg-white/10 backdrop-blur-md border border-white/15 text-left shrink-0"
                                    >
                                        <div class="text-[9px] font-bold text-white leading-tight">{{ u.short_name || u.name }}</div>
                                        <div class="text-[8px] text-slate-300 leading-tight">{{ u.level || u.name }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- SISI KANAN: Mockup Formulir Login (5 cols) -->
                            <div class="md:col-span-5 bg-card border-t md:border-t-0 md:border-l border-border/80 flex flex-col justify-between p-4 sm:p-5 relative">
                                <div class="space-y-3">
                                    <!-- Header Form -->
                                    <div class="space-y-0.5">
                                        <div class="text-xs font-bold text-foreground flex items-center justify-between">
                                            <span>Masuk ke Akun</span>
                                            <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-semibold bg-emerald-500/10 px-1.5 py-0.5 rounded">Form Login</span>
                                        </div>
                                        <p class="text-[10px] text-muted-foreground">
                                            Akses wali murid atau admin sekolah.
                                        </p>
                                    </div>

                                    <!-- Mockup Inputs -->
                                    <div class="space-y-2">
                                        <div class="space-y-1">
                                            <div class="text-[9px] font-semibold text-muted-foreground">Email atau No. Handphone / WA</div>
                                            <div class="h-7 px-2 rounded-lg border border-border/80 bg-background text-[10px] text-muted-foreground flex items-center gap-1.5">
                                                <UserCheck class="size-3 text-muted-foreground/70" />
                                                <span class="truncate">nama@email.com / 081234567890</span>
                                            </div>
                                        </div>

                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between text-[9px]">
                                                <span class="font-semibold text-muted-foreground">Kata Sandi</span>
                                                <span class="text-muted-foreground text-[8px]">Lupa sandi?</span>
                                            </div>
                                            <div class="h-7 px-2 rounded-lg border border-border/80 bg-background text-[10px] text-muted-foreground flex items-center gap-1.5">
                                                <Lock class="size-3 text-muted-foreground/70" />
                                                <span>••••••••</span>
                                            </div>
                                        </div>

                                        <!-- Mockup Checkbox & Button -->
                                        <div class="flex items-center gap-1.5 pt-0.5">
                                            <div class="size-3 rounded border border-border/80 bg-background flex items-center justify-center text-primary text-[8px] font-bold">✓</div>
                                            <span class="text-[9px] text-muted-foreground">Ingat saya di perangkat ini</span>
                                        </div>

                                        <div class="w-full h-8 rounded-lg bg-primary text-primary-foreground font-bold text-[10px] flex items-center justify-center gap-1 shadow-xs cursor-default">
                                            <span>Masuk Sekarang</span>
                                            <ArrowRight class="size-3" />
                                        </div>
                                    </div>

                                    <!-- Mockup Demo Account Box -->
                                    <div class="p-2 rounded-lg bg-muted/40 border border-border/60 flex items-center justify-between gap-1 text-[9px]">
                                        <div class="truncate text-muted-foreground">
                                            <span class="font-bold text-foreground">Uji Coba:</span> Email / No. HP
                                        </div>
                                        <span class="px-1.5 py-0.5 rounded bg-background border border-border text-[8px] font-medium text-foreground shrink-0">
                                            Pilih Akun
                                        </span>
                                    </div>
                                </div>

                                <!-- Mockup Footer Link WhatsApp -->
                                <div class="pt-2 border-t border-border/60 text-center">
                                    <span class="text-[9px] text-muted-foreground">
                                        Kendala login? Hubungi WhatsApp Layanan
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- 2. TAMPILAN PRATINJAU MOBILE (Header Minimalis Modern + Form Login) -->
                        <div v-else class="bg-muted/20 p-4 flex justify-center">
                            <div class="w-full max-w-[320px] rounded-2xl border border-border/80 shadow-md bg-background overflow-hidden flex flex-col justify-between">
                                <!-- Curved Minimalist Mobile Hero Header -->
                                <div class="relative overflow-hidden bg-slate-950 text-white rounded-b-2xl shadow-sm p-4 space-y-3">
                                    <!-- Background Media -->
                                    <video
                                        v-if="form.login_bg_type === 'video' && activeBgMediaUrl"
                                        :src="activeBgMediaUrl"
                                        autoplay
                                        loop
                                        muted
                                        playsinline
                                        class="absolute inset-0 w-full h-full object-cover"
                                    ></video>
                                    <img
                                        v-else-if="form.login_bg_type === 'image' && activeBgMediaUrl"
                                        :src="activeBgMediaUrl"
                                        alt="Background Mobile Preview"
                                        class="absolute inset-0 w-full h-full object-cover"
                                    />
                                    <div v-else :class="['absolute inset-0 bg-gradient-to-br pointer-events-none', currentGradient.classes]"></div>

                                    <!-- Ambient Glow Circles -->
                                    <div v-if="form.login_bg_type === 'gradient'" class="absolute inset-0 pointer-events-none opacity-40">
                                        <div :class="['absolute -top-10 -left-10 w-36 h-36 rounded-full blur-[40px]', currentGradient.glow1]"></div>
                                        <div :class="['absolute -bottom-10 -right-10 w-36 h-36 rounded-full blur-[40px]', currentGradient.glow2]"></div>
                                    </div>

                                    <!-- Dark Overlay -->
                                    <div
                                        class="absolute inset-0 bg-slate-950 pointer-events-none transition-opacity duration-200"
                                        :style="{ opacity: form.login_bg_overlay_opacity / 100 }"
                                    ></div>

                                    <!-- Top Row Brand (Logo Bersih Tanpa Kotak Badge) -->
                                    <div class="relative z-10 flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <img v-if="loginLogoPreview || appLogoPreview" :src="loginLogoPreview || appLogoPreview!" alt="Logo" class="h-6 w-auto max-w-[70px] object-contain drop-shadow-sm shrink-0" />
                                            <span v-else class="text-emerald-400 font-black text-[10px] shrink-0">{{ form.app_logo_text || 'SAANS' }}</span>
                                            <span class="text-[10px] font-extrabold text-white truncate border-l border-white/20 pl-1.5 leading-tight">{{ form.app_name || 'SAANS Parent' }}</span>
                                        </div>
                                        <span class="text-[8px] px-1.5 py-0.5 rounded bg-white/15 text-emerald-300 font-semibold border border-white/20">Mobile</span>
                                    </div>

                                    <!-- Text Minimalist -->
                                    <div class="relative z-10 space-y-1">
                                        <div class="text-[11px] font-extrabold text-white leading-snug line-clamp-2 drop-shadow-xs">
                                            {{ form.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.' }}
                                        </div>
                                        <div class="text-[9px] text-slate-200/90 line-clamp-1 leading-relaxed">
                                            {{ form.login_hero_subtitle || 'Satu pintu terintegrasi untuk memantau presensi harian...' }}
                                        </div>
                                    </div>

                                    <!-- Badges Units -->
                                    <div class="relative z-10 flex items-center gap-1 pt-1 border-t border-white/15 overflow-x-auto no-scrollbar">
                                        <div
                                            v-for="u in (schoolUnits.length ? schoolUnits : [{ slug: 'paud', short_name: 'PAUD Anak Saleh', level: 'PAUD / TK' }, { slug: 'sd', short_name: 'SD Anak Saleh', level: 'SD / MI' }, { slug: 'smp', short_name: 'SMP Anak Saleh', level: 'SMP / MTs' }])"
                                            :key="u.slug || u.id"
                                            class="px-1.5 py-0.5 rounded bg-white/10 text-[8px] font-medium text-slate-200 shrink-0 border border-white/15 flex items-center gap-1"
                                        >
                                            <span class="font-bold text-white">{{ u.short_name || u.name }}</span>
                                            <span class="text-slate-300">({{ u.level || u.name }})</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Form Login Body Mobile Mockup -->
                                <div class="p-3.5 space-y-2.5">
                                    <div class="text-[11px] font-bold text-foreground">Masuk ke Akun</div>
                                    <div class="space-y-1.5">
                                        <div class="h-6 px-2 rounded-md border border-border/80 bg-background text-[9px] text-muted-foreground flex items-center gap-1">
                                            <UserCheck class="size-2.5" />
                                            <span class="truncate">Email / No. HP / WA</span>
                                        </div>
                                        <div class="h-6 px-2 rounded-md border border-border/80 bg-background text-[9px] text-muted-foreground flex items-center gap-1">
                                            <Lock class="size-2.5" />
                                            <span>••••••••</span>
                                        </div>
                                        <div class="w-full h-7 rounded-md bg-primary text-primary-foreground font-bold text-[9px] flex items-center justify-center gap-1 shadow-xs">
                                            <span>Masuk Sekarang</span>
                                            <ArrowRight class="size-2.5" />
                                        </div>
                                    </div>
                                    <div class="text-[8px] text-center text-muted-foreground pt-1">
                                        Kendala login? Hubungi WhatsApp Layanan
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Identitas & Branding Aplikasi -->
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

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Nama Lengkap Aplikasi</label>
                        <input
                            type="text"
                            v-model="form.app_name"
                            placeholder="Contoh: SAANS Parent Portal"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                            required
                        />
                        <p class="text-[10.5px] text-muted-foreground">Nama resmi yang tampil di header & judul tab browser.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Singkatan Nama Portal</label>
                        <input
                            type="text"
                            v-model="form.app_short_name"
                            placeholder="Contoh: SAANS"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <p class="text-[10.5px] text-muted-foreground">Singkatan ringkas untuk mobile view & breadcrumb.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Inisial Huruf Logo (Fallback)</label>
                        <input
                            type="text"
                            v-model="form.app_logo_text"
                            placeholder="Contoh: AS"
                            maxlength="6"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <p class="text-[10.5px] text-muted-foreground">Avatar huruf otomatis jika file gambar logo belum diunggah.</p>
                    </div>

                    <div class="sm:col-span-3 space-y-1.5">
                        <label class="text-xs font-bold text-foreground">Tagline / Slogan Aplikasi</label>
                        <input
                            type="text"
                            v-model="form.app_tagline"
                            placeholder="Contoh: Portal Resmi Wali Murid Sekolah Alam Anak Saleh"
                            class="w-full h-10 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <!-- 1. Upload Logo Halaman Login -->
                    <div class="sm:col-span-3 p-4 rounded-xl border border-dashed border-border/80 bg-muted/20 flex flex-col sm:flex-row items-center gap-4">
                        <div class="w-16 h-14 rounded-2xl bg-card border border-border flex items-center justify-center shrink-0 overflow-hidden shadow-xs relative">
                            <img v-if="loginLogoPreview || appLogoPreview" :src="loginLogoPreview || appLogoPreview!" alt="Login Logo" class="w-full h-full object-contain p-1" />
                            <span v-else class="text-base font-black text-primary">{{ form.app_logo_text || 'AS' }}</span>
                        </div>
                        <div class="flex-1 text-center sm:text-left space-y-1">
                            <div class="text-xs font-bold text-foreground flex items-center justify-center sm:justify-start gap-1.5">
                                <span>Logo Khusus Halaman Login (Layar Depan)</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-purple-500/10 text-purple-600 font-semibold">Layar Depan / Hero</span>
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Ditampilkan di halaman depan saat wali murid masuk. Disarankan versi landscape/kontras yang serasi dengan latar belakang hero. (Jika dikosongkan, otomatis memakai logo portal).
                            </div>
                        </div>
                        <label class="h-9 px-3.5 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-bold flex items-center gap-2 cursor-pointer shadow-2xs">
                            <Upload class="size-3.5" />
                            <span>Pilih Logo Login</span>
                            <input type="file" accept="image/*" @change="onLoginLogoChange" class="sr-only" />
                        </label>
                    </div>

                    <!-- 2. Upload Logo Portal & Sidebar -->
                    <div class="sm:col-span-3 p-4 rounded-xl border border-dashed border-border/80 bg-muted/20 flex flex-col sm:flex-row items-center gap-4">
                        <div class="w-16 h-14 rounded-2xl bg-card border border-border flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                            <img v-if="appLogoPreview" :src="appLogoPreview" alt="Portal Logo" class="w-full h-full object-contain p-1" />
                            <span v-else class="text-base font-black text-primary">{{ form.app_logo_text || 'AS' }}</span>
                        </div>
                        <div class="flex-1 text-center sm:text-left space-y-1">
                            <div class="text-xs font-bold text-foreground flex items-center justify-center sm:justify-start gap-1.5">
                                <span>Logo Portal & Sidebar (Halaman Dalam)</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 font-semibold">Sidebar Portal</span>
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Ditampilkan di bilah navigasi samping (sidebar) dan header setelah login. Mendukung logo landscape banner atau lambang emblem sekolah.
                            </div>
                        </div>
                        <label class="h-9 px-3.5 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-bold flex items-center gap-2 cursor-pointer shadow-2xs">
                            <Upload class="size-3.5" />
                            <span>Pilih Logo Portal</span>
                            <input type="file" accept="image/*" @change="onAppLogoChange" class="sr-only" />
                        </label>
                    </div>

                    <!-- 3. Upload Favicon Aplikasi -->
                    <div class="sm:col-span-3 p-4 rounded-xl border border-dashed border-border/80 bg-muted/20 flex flex-col sm:flex-row items-center gap-4">
                        <div class="size-14 rounded-2xl bg-card border border-border flex items-center justify-center shrink-0 overflow-hidden shadow-xs relative">
                            <img v-if="appFaviconPreview" :src="appFaviconPreview" alt="Favicon Preview" class="size-8 object-contain" />
                            <div v-else class="flex flex-col items-center justify-center text-muted-foreground">
                                <Globe class="size-5 text-emerald-600" />
                                <span class="text-[9px] font-bold mt-0.5">32x32</span>
                            </div>
                        </div>
                        <div class="flex-1 text-center sm:text-left space-y-1">
                            <div class="text-xs font-bold text-foreground flex items-center justify-center sm:justify-start gap-1.5">
                                <span>Favicon Tab Browser & Icon Mini</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-blue-500/10 text-blue-600 font-semibold">Rasio 1:1</span>
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Ikon kecil yang muncul di tab browser web dan saat sidebar diminimalkan. Format .ico, .png, atau .svg (Rekomendasi: 32x32, 64x64, atau 128x128 px, maks 2 MB).
                            </div>
                        </div>
                        <label class="h-9 px-3.5 rounded-xl border border-border/80 bg-card hover:bg-muted text-xs font-bold flex items-center gap-2 cursor-pointer shadow-2xs">
                            <Upload class="size-3.5" />
                            <span>Pilih Favicon</span>
                            <input type="file" accept=".ico,.png,.svg,.jpg,.webp" @change="onAppFaviconChange" class="sr-only" />
                        </label>
                    </div>

                    <div class="sm:col-span-3 space-y-1.5">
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

            <!-- 3. Data Legalitas & Lembaga Yayasan -->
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

            <!-- 4. Layanan Bantuan / Helpdesk -->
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
                    <RefreshCw v-if="form.processing" class="size-4 animate-spin" />
                    <Save v-else class="size-4" />
                    <span>{{ form.processing ? (form.progress ? `Mengunggah (${form.progress.percentage}%)...` : 'Menyimpan Perubahan...') : 'Simpan Semua Pengaturan & Background' }}</span>
                </Button>
            </div>
        </form>
    </div>
</template>
