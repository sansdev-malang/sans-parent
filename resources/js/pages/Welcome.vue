<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    Lock,
    LogIn,
    MessageCircle,
    School,
    ShieldCheck,
    Sparkles,
} from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

defineProps<{
    status?: string;
    canResetPassword?: boolean;
}>();

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
const schoolUnits = computed(() => (page.props as any).schoolUnits || []);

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

const fillDemoAccount = () => {
    form.email = 'ahmad.fauzi@example.com';
    form.password = 'password';
};
</script>

<template>
    <Head :title="'Masuk - ' + (settings.app_name || 'SANS Parent Portal')" />

    <div class="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12 bg-background text-foreground font-sans selection:bg-foreground selection:text-background">
        <!-- Sisi Kiri: Visual Branding & Ekosistem SANS (Desktop / Layar Lebar) -->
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
                class="absolute inset-0 bg-slate-950 pointer-events-none transition-opacity"
                :style="{ opacity: (settings.login_bg_overlay_opacity ?? 60) / 100 }"
            ></div>

            <!-- Top Brand -->
            <div class="relative z-10 flex items-center gap-3">
                <div class="h-11 w-11 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-white shadow-sm overflow-hidden shrink-0">
                    <img v-if="settings.app_logo" :src="settings.app_logo" :alt="settings.app_name" class="w-full h-full object-contain p-1" />
                    <span v-else class="font-black text-sm tracking-wider text-emerald-400">{{ settings.app_logo_text || 'AS' }}</span>
                </div>
                <div>
                    <span class="text-base font-bold tracking-tight block">{{ settings.app_name || 'SANS Parent Portal' }}</span>
                    <span class="text-xs text-emerald-200/80 block">{{ settings.foundation_name || 'Yayasan Pendidikan Anak Saleh Malang' }}</span>
                </div>
            </div>

            <!-- Center Content -->
            <div class="relative z-10 space-y-8 my-auto max-w-lg">
                <div class="space-y-4">
                    <h1 class="text-4xl xl:text-5xl font-extrabold tracking-tight leading-[1.15] text-white">
                        {{ settings.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.' }}
                    </h1>
                    <p class="text-base text-slate-300 font-normal leading-relaxed">
                        {{ settings.login_hero_subtitle || settings.app_tagline || 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.' }}
                    </p>
                </div>

                <!-- Units Minimalist Ticker Dinamis -->
                <div class="pt-2 border-t border-white/10 space-y-3">
                    <p class="text-xs text-emerald-300/80 font-medium uppercase tracking-wider">
                        Terhubung ke Seluruh Jenjang Pendidikan
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div
                            v-for="u in schoolUnits"
                            :key="u.slug"
                            class="p-3 rounded-xl bg-white/5 border border-white/10 backdrop-blur-xs"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 block mb-1.5"></span>
                            <p class="font-semibold text-white">{{ u.short_name }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ u.level || 'Lembaga Pendidikan' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Left Quote -->
            <div class="relative z-10 flex flex-col sm:flex-row items-start sm:items-center justify-between text-xs text-slate-400 border-t border-white/10 pt-6 gap-2">
                <span>{{ settings.foundation_legal || 'Pendidikan Karakter & Qurani' }}</span>
                <span class="truncate">{{ settings.foundation_address || 'Malang, Jawa Timur' }}</span>
            </div>
        </div>

        <!-- Sisi Kanan: Formulir Login Langsung (Split Screen Desktop) & Body Mobile -->
        <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between relative bg-background min-h-screen lg:min-h-0">
            <!-- Header Minimalis Hero Modern (Khusus Tampilan Mobile / Layar Kecil) -->
            <div class="block lg:hidden relative overflow-hidden bg-slate-950 text-white rounded-b-3xl shadow-md border-b border-white/10">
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
                    class="absolute inset-0 bg-slate-950 pointer-events-none transition-opacity"
                    :style="{ opacity: (settings.login_bg_overlay_opacity ?? 60) / 100 }"
                ></div>

                <!-- Konten Header Hero Mobile -->
                <div class="relative z-10 p-5 sm:p-6 space-y-4">
                    <!-- Top Bar: Logo & Theme Toggle -->
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="h-9 w-9 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center font-bold text-xs overflow-hidden shrink-0 shadow-sm">
                                <img v-if="settings.app_logo" :src="settings.app_logo" :alt="settings.app_name" class="w-full h-full object-contain p-0.5" />
                                <span v-else class="text-emerald-400 font-black">{{ settings.app_logo_text || 'SAANS' }}</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-sm font-extrabold tracking-tight text-white block truncate">{{ settings.app_name || 'SAANS Parent' }}</span>
                                <span class="text-[10px] text-emerald-200/90 block truncate">{{ settings.foundation_name || 'Sekolah Alam Anak Saleh' }}</span>
                            </div>
                        </div>

                        <!-- Theme Toggle with Glassmorphism -->
                        <div class="p-0.5 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 shrink-0">
                            <ThemeToggle />
                        </div>
                    </div>

                    <!-- Teks Hero Minimalis Modern -->
                    <div class="space-y-1 pt-0.5">
                        <div class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-[10px] font-semibold text-emerald-300">
                            <Sparkles class="size-3" />
                            <span>Portal Akademik & Wali Murid</span>
                        </div>
                        <h1 class="text-base sm:text-lg font-extrabold text-white leading-snug drop-shadow-xs line-clamp-2">
                            {{ settings.login_hero_title || 'Mendampingi tumbuh kembang & prestasi ananda.' }}
                        </h1>
                        <p class="text-[11px] text-slate-200/90 font-normal leading-relaxed line-clamp-2">
                            {{ settings.login_hero_subtitle || 'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.' }}
                        </p>
                    </div>

                    <!-- Chips Jenjang Unit Sekolah (Horizontal Scroll) -->
                    <div class="pt-2 border-t border-white/15 flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                        <div
                            v-for="u in schoolUnits"
                            :key="u.slug"
                            class="px-2.5 py-1 rounded-lg bg-white/10 backdrop-blur-md border border-white/15 text-[10px] font-medium text-slate-200 shrink-0 flex items-center gap-1.5 shadow-2xs"
                        >
                            <span class="size-1.5 rounded-full bg-emerald-400"></span>
                            <span>{{ u.short_name }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Right Theme Toggle (Khusus Desktop / Layar Lebar) -->
            <div class="hidden lg:flex items-center justify-end p-6 lg:p-12 pb-0 w-full">
                <ThemeToggle />
            </div>

            <!-- Login Box Container -->
            <div class="w-full max-w-sm mx-auto my-auto px-6 py-4 sm:py-6 space-y-6">
                <!-- Session Status Flash Alert -->
                <div
                    v-if="status"
                    class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-700 dark:text-emerald-400 font-semibold text-center"
                >
                    {{ status }}
                </div>

                <!-- Heading -->
                <div class="space-y-1.5 text-left">
                    <h2 class="text-2xl font-bold tracking-tight text-foreground">
                        Masuk ke Portal
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Silakan masukkan akun wali murid atau admin yang terdaftar.
                    </p>
                </div>

                <!-- Formulir Login -->
                <form @submit.prevent="submit" class="space-y-4">
                    <!-- Email / No Akun -->
                    <div class="space-y-1.5">
                        <Label for="email" class="text-xs font-semibold">Email / Akun Terdaftar</Label>
                        <Input
                            id="email"
                            type="email"
                            v-model="form.email"
                            required
                            autofocus
                            placeholder="nama@email.com"
                            class="h-11 rounded-xl bg-card border-border/80"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <!-- Password -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <Label for="password" class="text-xs font-semibold">Kata Sandi</Label>
                            <Link
                                href="/forgot-password"
                                class="text-xs text-muted-foreground hover:text-foreground transition-colors"
                            >
                                Lupa sandi?
                            </Link>
                        </div>
                        <PasswordInput
                            id="password"
                            v-model="form.password"
                            required
                            placeholder="••••••••"
                            class="h-11 rounded-xl bg-card border-border/80"
                        />
                        <InputError :message="form.errors.password" />
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center space-x-2 pt-1">
                        <Checkbox id="remember" v-model="form.remember" />
                        <Label for="remember" class="text-xs text-muted-foreground cursor-pointer font-normal">
                            Ingat saya di perangkat ini
                        </Label>
                    </div>

                    <!-- Submit Button -->
                    <Button
                        type="submit"
                        class="w-full h-11 rounded-xl font-semibold gap-2 shadow-xs cursor-pointer"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        <span v-else>Masuk ke Portal</span>
                        <ArrowRight v-if="!form.processing" class="h-4 w-4" />
                    </Button>
                </form>

                <!-- Shortcut Akun Demo / Uji Coba -->
                <div class="p-3 rounded-xl bg-muted/40 border border-border/60 text-xs text-muted-foreground flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-medium text-foreground truncate">Akun Uji Coba Wali:</p>
                        <p class="text-[11px] truncate text-muted-foreground">ahmad.fauzi@example.com (password)</p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="fillDemoAccount"
                        class="h-8 rounded-lg text-[11px] font-medium shrink-0"
                    >
                        Gunakan
                    </Button>
                </div>

                <!-- Bantuan WhatsApp & Layanan -->
                <div class="pt-4 border-t border-border/60 space-y-3 text-center">
                    <p class="text-xs text-muted-foreground">
                        Kendala login atau ganti nomor WhatsApp?
                    </p>
                    <a
                        :href="'https://wa.me/' + (settings.helpdesk_whatsapp ? settings.helpdesk_whatsapp.replace(/[^0-9]/g, '') : '6281234567890') + '?text=Halo%20Admin%20Sekolah%20Anak%20Saleh,%20saya%20butuh%20bantuan%20terkait%20akun%20Portal%20Wali%20Murid'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline"
                    >
                        <MessageCircle class="h-3.5 w-3.5" />
                        <span>Hubungi Helpdesk Layanan ({{ settings.helpdesk_whatsapp || '081234567890' }})</span>
                    </a>
                </div>
            </div>

            <!-- Footer Bawah Sisi Kanan -->
            <div class="text-center text-[11px] text-muted-foreground p-6 pt-2">
                {{ settings.copyright_text || '© 2026 Yayasan Pendidikan Anak Saleh Malang' }}
            </div>
        </div>
    </div>
</template>
