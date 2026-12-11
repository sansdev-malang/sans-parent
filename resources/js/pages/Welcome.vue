<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Download,
    Eye,
    EyeOff,
    Lock,
    MessageCircle,
    UserCheck,
} from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PwaInstallPrompt from '@/components/PwaInstallPrompt.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';

defineProps<{
    status?: string;
}>();

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
const schoolUnits = computed(() => (page.props as any).schoolUnits || []);
const helpdeskContacts = computed<HelpdeskContactItem[]>(() => (page.props as any).helpdeskContacts || []);

const loginHelpdeskContacts = computed(() => {
    const selected = helpdeskContacts.value.filter((c) => c.show_on_login && c.is_active && c.whatsapp);
    if (selected.length > 0) {
        return selected.map((c) => ({
            id: c.id,
            label: `${c.name}: ${c.whatsapp}`,
            href: buildWhatsappUrl(c.whatsapp, `Halo ${c.name}, saya butuh bantuan terkait akun Portal Wali Murid.`),
        }));
    }

    if (settings.value.helpdesk_whatsapp) {
        return [
            {
                id: 'primary',
                label: `WhatsApp Helpdesk: ${settings.value.helpdesk_whatsapp}`,
                href: buildWhatsappUrl(
                    settings.value.helpdesk_whatsapp,
                    'Halo Admin Sekolah Anak Saleh, saya butuh bantuan terkait akun Portal Wali Murid.',
                ),
            },
        ];
    }

    return [];
});

const gradientMap: Record<string, { classes: string; glow1: string; glow2: string }> = {
    emerald: {
        classes: 'from-emerald-950 via-teal-900 to-slate-950',
        glow1: 'bg-emerald-500',
        glow2: 'bg-teal-400',
    },
    blue: {
        classes: 'from-blue-950 via-indigo-900 to-slate-950',
        glow1: 'bg-blue-500',
        glow2: 'bg-sky-400',
    },
    violet: {
        classes: 'from-purple-950 via-violet-900 to-slate-950',
        glow1: 'bg-purple-500',
        glow2: 'bg-pink-400',
    },
    sunset: {
        classes: 'from-rose-950 via-amber-900 to-slate-950',
        glow1: 'bg-amber-500',
        glow2: 'bg-rose-400',
    },
    teal: {
        classes: 'from-teal-950 via-cyan-900 to-slate-950',
        glow1: 'bg-teal-500',
        glow2: 'bg-cyan-400',
    },
    rose: {
        classes: 'from-rose-950 via-pink-900 to-slate-950',
        glow1: 'bg-rose-500',
        glow2: 'bg-pink-400',
    },
    slate: {
        classes: 'from-slate-900 via-zinc-800 to-slate-950',
        glow1: 'bg-slate-400',
        glow2: 'bg-zinc-500',
    },
};

const activeGradient = computed(() => {
    const key = (settings.value.login_bg_gradient || 'emerald') as string;
    return gradientMap[key] || gradientMap.emerald;
});

const showPassword = ref(false);

const isStandalonePwa = computed(() => {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
});

const pwaIconUrl = computed(() => {
    const raw = settings.value.app_favicon || settings.value.app_logo || '';
    const ver = encodeURIComponent(String(settings.value.updated_at || raw || '1'));
    return `/pwa-icon/192?v=${ver}`;
});

const triggerPwaInstall = () => {
    const fn = (window as any).__saansShowPwaInstall;
    if (typeof fn === 'function') {
        void fn();
    } else {
        window.dispatchEvent(new CustomEvent('saans-show-pwa-install'));
    }
};

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk" />

    <div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12 bg-background text-foreground font-sans selection:bg-foreground selection:text-background">
        <!-- Sisi Kiri: Visual Branding & Ekosistem SAANS (Desktop / Layar Lebar) -->
        <div class="hidden lg:flex lg:col-span-6 xl:col-span-7 flex-col justify-between p-12 lg:p-16 relative overflow-hidden bg-slate-950 text-white">
            <!-- Dynamic Background: Video / Gambar / Gradient -->
            <!-- 1. Video Background (Looping, Muted & Autoplay) -->
            <video
                v-if="settings.login_bg_type === 'video' && settings.login_bg_video"
                :src="settings.login_bg_video"
                autoplay
                loop
                muted
                playsinline
                class="absolute inset-0 w-full h-full object-cover pointer-events-none"
            ></video>

            <!-- 2. Image Background (Wallpaper Kampus) -->
            <img
                v-else-if="settings.login_bg_type === 'image' && settings.login_bg_image"
                :src="settings.login_bg_image"
                alt="Background Sekolah"
                class="absolute inset-0 w-full h-full object-cover pointer-events-none"
            />

            <!-- 3. Gradient Elegan Dinamis -->
            <div v-else :class="['absolute inset-0 bg-gradient-to-br pointer-events-none', activeGradient.classes]"></div>

            <!-- Ambient Glow Pattern (Sesuai Pilihan Warna Gradient) -->
            <div v-if="!settings.login_bg_type || settings.login_bg_type === 'gradient'" class="absolute inset-0 pointer-events-none opacity-35">
                <div :class="['absolute -top-24 -left-24 w-96 h-96 rounded-full blur-[120px]', activeGradient.glow1]"></div>
                <div :class="['absolute -bottom-24 -right-24 w-96 h-96 rounded-full blur-[120px]', activeGradient.glow2]"></div>
            </div>

            <!-- Dark Overlay Dimmer Dinamis (Sesuai Slider Super Admin) -->
            <div
                class="absolute inset-0 bg-slate-950 pointer-events-none transition-opacity duration-200"
                :style="{ opacity: (settings.login_bg_overlay_opacity ?? 60) / 100 }"
            ></div>

            <!-- Top Brand (Logo Bersih Alami Tanpa Kotak Badge) -->
            <div class="relative z-10 flex items-center gap-4">
                <img
                    v-if="settings.login_logo || settings.app_logo"
                    :src="settings.login_logo || settings.app_logo"
                    :alt="settings.app_name"
                    class="h-12 lg:h-14 w-auto max-w-[190px] object-contain drop-shadow-md select-none shrink-0"
                />
                <div v-else class="text-2xl font-black tracking-wider text-emerald-400 drop-shadow-sm shrink-0">
                    {{ settings.app_logo_text || 'SAANS' }}
                </div>
                <div class="border-l border-white/25 pl-4">
                    <span class="text-lg font-extrabold tracking-tight text-white block drop-shadow-sm leading-tight">
                        {{ settings.app_name || 'SAANS Parent Portal' }}
                    </span>
                    <span class="text-xs text-emerald-200/90 font-medium block mt-0.5">
                        {{ settings.foundation_name || 'Yayasan Pendidikan Anak Saleh Malang' }}
                    </span>
                </div>
            </div>

            <!-- Center Content (Tipografi Elegan Tanpa Pill Clutter) -->
            <div class="relative z-10 space-y-8 my-auto max-w-lg">
                <div class="space-y-4">
                    <h1 class="text-4xl xl:text-5xl font-extrabold tracking-tight leading-[1.18] text-white drop-shadow-md">
                        {{ settings.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.' }}
                    </h1>
                    <p class="text-base text-slate-200/90 font-normal leading-relaxed drop-shadow-sm">
                        {{ settings.login_hero_subtitle || settings.app_tagline || 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.' }}
                    </p>
                </div>

                <!-- Units Grid Cards (Kotak Badge / Pill Elegan Dinamis) -->
                <div class="pt-6 border-t border-white/15 space-y-3">
                    <p class="text-[11px] text-emerald-300 font-semibold tracking-wider uppercase">
                        Jenjang Pendidikan Terpadu:
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div
                            v-for="u in schoolUnits"
                            :key="u.slug"
                            class="p-3 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 backdrop-blur-md shadow-xs transition-colors"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 block mb-1.5"></span>
                            <p class="font-bold text-white text-sm">{{ u.short_name || u.name }}</p>
                            <p class="text-[11px] text-slate-300 truncate">{{ u.level || u.name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Left Quote -->
            <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between text-xs text-slate-300/80 border-t border-white/15 pt-6 gap-2">
                <span class="font-medium">{{ settings.foundation_legal || 'Pendidikan Karakter & Qurani' }}</span>
                <span class="truncate">{{ settings.foundation_address || 'Malang, Jawa Timur' }}</span>
            </div>
        </div>

        <!-- Sisi Kanan: Formulir Login Modern (Split Screen Desktop & Mobile) -->
        <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between relative overflow-hidden bg-gradient-to-b from-slate-50/70 via-background to-emerald-50/40 dark:from-background dark:via-background dark:to-emerald-950/15 min-h-dvh lg:min-h-0">
            <!-- Latar Belakang Emboss & Watermark SAANS / Logo Sekolah -->
            <div class="pointer-events-none select-none absolute inset-0 overflow-hidden z-0" aria-hidden="true">
                <!-- Soft Ambient Radial Tint -->
                <div class="absolute -top-28 -right-28 w-80 h-80 rounded-full bg-emerald-500/[0.06] dark:bg-emerald-500/[0.08] blur-3xl"></div>
                <div class="absolute -bottom-32 -left-24 w-80 h-80 rounded-full bg-teal-500/[0.06] dark:bg-teal-500/[0.07] blur-3xl"></div>

                <!-- Fine Dot Grid Texture -->
                <div
                    class="absolute inset-0 opacity-[0.35] dark:opacity-[0.14]"
                    style="background-image: radial-gradient(circle, rgba(16, 185, 129, 0.14) 1px, transparent 1px); background-size: 24px 24px;"
                ></div>

                <!-- Large Watermark Logo (dari Branding / Sidebar) di Sudut Kanan Bawah -->
                <div class="absolute -right-12 -bottom-12 sm:-right-10 sm:-bottom-10 w-72 h-72 sm:w-80 sm:h-80 flex items-center justify-center opacity-[0.055] dark:opacity-[0.065] -rotate-12">
                    <img
                        v-if="settings.app_favicon || settings.app_logo || settings.login_logo"
                        :src="settings.app_favicon || settings.app_logo || settings.login_logo"
                        alt=""
                        class="w-full h-full object-contain grayscale contrast-125"
                    />
                    <div
                        v-else
                        class="w-60 h-60 rounded-[3rem] border-[6px] border-emerald-700/60 dark:border-emerald-300/60 flex items-center justify-center text-7xl font-black tracking-tighter text-emerald-800 dark:text-emerald-200"
                    >
                        {{ (settings.app_logo_text || settings.app_short_name || 'SA').substring(0, 2).toUpperCase() }}
                    </div>
                </div>

                <!-- Diagonal Emboss Typography "SAANS" -->
                <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 flex flex-col items-center justify-center gap-6 -rotate-12 opacity-100">
                    <span
                        class="text-[5.5rem] sm:text-[6.5rem] font-black tracking-[0.22em] leading-none text-slate-900/[0.032] dark:text-white/[0.035] drop-shadow-[0_1px_0_rgba(255,255,255,0.85)] dark:drop-shadow-none"
                    >
                        {{ settings.app_logo_text || settings.app_short_name || 'SAANS' }}
                    </span>
                </div>
            </div>
            <!-- Header Minimalis Hero Modern (Khusus Tampilan Mobile / Layar Kecil) -->
            <div class="block lg:hidden relative overflow-hidden bg-slate-950 text-white rounded-b-3xl shadow-lg border-b border-white/10">
                <!-- Dynamic Background: Video / Gambar / Gradient -->
                <video
                    v-if="settings.login_bg_type === 'video' && settings.login_bg_video"
                    :src="settings.login_bg_video"
                    autoplay
                    loop
                    muted
                    playsinline
                    class="absolute inset-0 w-full h-full object-cover pointer-events-none"
                ></video>
                <img
                    v-else-if="settings.login_bg_type === 'image' && settings.login_bg_image"
                    :src="settings.login_bg_image"
                    alt="Background Mobile"
                    class="absolute inset-0 w-full h-full object-cover pointer-events-none"
                />
                <div v-else :class="['absolute inset-0 bg-gradient-to-br pointer-events-none', activeGradient.classes]"></div>

                <!-- Ambient Glow Pattern -->
                <div v-if="!settings.login_bg_type || settings.login_bg_type === 'gradient'" class="absolute inset-0 pointer-events-none opacity-40">
                    <div :class="['absolute -top-16 -left-16 w-60 h-60 rounded-full blur-[80px]', activeGradient.glow1]"></div>
                    <div :class="['absolute -bottom-16 -right-16 w-60 h-60 rounded-full blur-[80px]', activeGradient.glow2]"></div>
                </div>

                <!-- Dark Overlay Dimmer Dinamis Sesuai Slider -->
                <div
                    class="absolute inset-0 bg-slate-950 pointer-events-none transition-opacity duration-200"
                    :style="{ opacity: (settings.login_bg_overlay_opacity ?? 60) / 100 }"
                ></div>

                <!-- Konten Header Hero Mobile -->
                <div class="relative z-10 p-5 sm:p-6 space-y-3.5">
                    <!-- Top Bar: Logo Bersih (Tanpa Badge) & Theme Toggle -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img
                                v-if="settings.login_logo || settings.app_logo"
                                :src="settings.login_logo || settings.app_logo"
                                :alt="settings.app_name"
                                class="h-9 w-auto max-w-[130px] object-contain drop-shadow-md shrink-0 select-none"
                            />
                            <span v-else class="text-emerald-400 font-black text-lg shrink-0">
                                {{ settings.app_logo_text || 'SAANS' }}
                            </span>
                            <div class="border-l border-white/20 pl-2.5 min-w-0">
                                <span class="text-sm font-extrabold tracking-tight text-white block truncate leading-tight">
                                    {{ settings.app_name || 'SAANS Parent' }}
                                </span>
                                <span class="text-[10px] text-emerald-200/90 block truncate">
                                    {{ settings.foundation_name || 'Sekolah Alam Anak Saleh' }}
                                </span>
                            </div>
                        </div>

                        <!-- Theme Toggle Button -->
                        <div class="shrink-0">
                            <ThemeToggle />
                        </div>
                    </div>

                    <!-- Teks Hero Minimalis Modern -->
                    <div class="space-y-1 pt-1">
                        <h1 class="text-base sm:text-lg font-extrabold text-white leading-snug drop-shadow-xs line-clamp-2">
                            {{ settings.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.' }}
                        </h1>
                        <p class="text-[11px] text-slate-200/90 font-normal leading-relaxed line-clamp-2">
                            {{ settings.login_hero_subtitle || 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.' }}
                        </p>
                    </div>

                    <!-- Chips Jenjang Unit Sekolah (Horizontal Scroll Pill Badges) -->
                    <div class="pt-2 border-t border-white/15 flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                        <div
                            v-for="u in schoolUnits"
                            :key="u.slug"
                            class="px-2.5 py-1 rounded-lg bg-white/15 backdrop-blur-md border border-white/20 text-[10px] font-semibold text-white shrink-0 flex items-center gap-1.5 shadow-2xs"
                        >
                            <span class="size-1.5 rounded-full bg-emerald-400"></span>
                            <span>{{ u.short_name }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Right Theme Toggle (Khusus Desktop / Layar Lebar) -->
            <div class="relative z-10 hidden lg:flex items-center justify-end p-8 lg:p-12 pb-0 w-full">
                <ThemeToggle />
            </div>

            <!-- Login Box Container: Desain Sleek, Modern & Elegan -->
            <div class="relative z-10 w-full max-w-md mx-auto my-auto px-5 sm:px-6 py-6 sm:py-10 space-y-5 sm:space-y-7">
                <!-- Session Status Flash Alert -->
                <div
                    v-if="status"
                    class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-700 dark:text-emerald-400 font-semibold text-center shadow-xs"
                >
                    {{ status }}
                </div>

                <!-- Form Header -->
                <div class="space-y-1.5 text-left">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-foreground">
                        Masuk ke Akun
                    </h2>
                    <p class="text-xs sm:text-sm text-muted-foreground leading-relaxed">
                        Akses satu pintu untuk wali murid Sekolah Alam Anak Saleh.
                    </p>
                </div>

                <!-- Formulir Login -->
                <form @submit.prevent="submit" class="space-y-4">
                    <!-- NIS / NISN / Email Input -->
                    <div class="space-y-1.5">
                        <Label for="email" class="text-xs font-semibold text-foreground">
                            NIS / NISN atau Email
                        </Label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-muted-foreground/70">
                                <UserCheck class="size-4" />
                            </div>
                            <Input
                                id="email"
                                type="text"
                                v-model="form.email"
                                required
                                autofocus
                                placeholder="Masukkan NIS / NISN atau email"
                                class="h-12 pl-10 pr-4 rounded-xl bg-card border-border/80 text-sm font-medium focus-visible:ring-2 focus-visible:ring-primary shadow-2xs transition-all"
                            />
                        </div>
                        <InputError :message="form.errors.email" />
                    </div>

                    <!-- Password Input with Show/Hide Toggle -->
                    <div class="space-y-1.5">
                        <Label for="password" class="text-xs font-semibold text-foreground">
                            Kata Sandi
                        </Label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-muted-foreground/70">
                                <Lock class="size-4" />
                            </div>
                            <Input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                v-model="form.password"
                                required
                                placeholder="Tanggal lahir anak (DDMMYYYY)"
                                class="h-12 pl-10 pr-11 rounded-xl bg-card border-border/80 text-sm font-medium focus-visible:ring-2 focus-visible:ring-primary shadow-2xs transition-all"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                                tabindex="-1"
                                :title="showPassword ? 'Sembunyikan sandi' : 'Tampilkan sandi'"
                            >
                                <EyeOff v-if="showPassword" class="size-4" />
                                <Eye v-else class="size-4" />
                            </button>
                        </div>
                        <InputError :message="form.errors.password" />
                    </div>

                    <!-- Remember Me Checkbox -->
                    <div class="flex items-center space-x-2.5 pt-0.5">
                        <Checkbox id="remember" v-model="form.remember" />
                        <Label for="remember" class="text-xs text-muted-foreground cursor-pointer font-medium select-none">
                            Ingat saya di perangkat ini
                        </Label>
                    </div>

                    <!-- High-Impact Submit Button -->
                    <Button
                        type="submit"
                        class="w-full h-12 rounded-xl text-sm font-bold bg-primary text-primary-foreground shadow-md hover:shadow-lg hover:brightness-105 active:scale-[0.99] transition-all flex items-center justify-center gap-2 group cursor-pointer"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        <template v-else>
                            <span>Masuk Sekarang</span>
                            <ArrowRight class="size-4 group-hover:translate-x-1 transition-transform" />
                        </template>
                    </Button>
                </form>

                <!-- Kartu Install Aplikasi (Play Store Style - Mobile Browser Only) -->
                <div
                    v-if="!isStandalonePwa"
                    class="flex lg:hidden items-center justify-between gap-3 p-3 rounded-2xl bg-emerald-500/10 border border-emerald-500/20"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img
                            :src="pwaIconUrl"
                            :alt="settings.app_name || 'SAANS Parent'"
                            class="w-9 h-9 rounded-xl object-contain bg-white border border-border/70 p-1 shrink-0"
                        />
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-foreground truncate">
                                Pasang {{ settings.app_name || 'SAANS Parent' }}
                            </p>
                            <p class="text-[10.5px] text-muted-foreground truncate">
                                Akses lebih cepat dari layar utama HP
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        @click="triggerPwaInstall"
                        class="h-8 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shrink-0 cursor-pointer"
                    >
                        <Download class="size-3.5 mr-1" />
                        <span>Install</span>
                    </Button>
                </div>

                <!-- Bantuan Layanan & WhatsApp Helpdesk -->
                <div v-if="loginHelpdeskContacts.length > 0" class="pt-4 border-t border-border/60 text-center space-y-2.5">
                    <p class="text-xs text-muted-foreground">
                        Butuh bantuan akses akun?
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <a
                            v-for="contact in loginHelpdeskContacts"
                            :key="contact.id"
                            :href="contact.href || '#'"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/15 border border-emerald-500/20 text-xs font-semibold text-emerald-700 dark:text-emerald-400 transition-colors"
                        >
                            <MessageCircle class="size-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                            <span>{{ contact.label }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Footer Bawah Sisi Kanan -->
            <div class="relative z-10 text-center text-[11px] text-muted-foreground p-6 pt-2">
                {{ settings.copyright_text || '© 2026 Yayasan Pendidikan Anak Saleh Malang' }}
            </div>
        </div>
    </div>
    <PwaInstallPrompt />
</template>
