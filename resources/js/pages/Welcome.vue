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
const helpdeskContacts = computed<HelpdeskContactItem[]>(
    () => (page.props as any).helpdeskContacts || [],
);

const loginHelpdeskContacts = computed(() => {
    const selected = helpdeskContacts.value.filter(
        (c) => c.show_on_login && c.is_active && c.whatsapp,
    );
    if (selected.length > 0) {
        return selected.map((c) => ({
            id: c.id,
            label: `${c.name}: ${c.whatsapp}`,
            href: buildWhatsappUrl(
                c.whatsapp,
                `Halo ${c.name}, saya butuh bantuan terkait akun Portal Wali Murid.`,
            ),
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

const gradientMap: Record<
    string,
    { classes: string; glow1: string; glow2: string }
> = {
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
    const ver = encodeURIComponent(
        String(settings.value.updated_at || raw || '1'),
    );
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

    <div
        class="grid min-h-screen w-full grid-cols-1 bg-background font-sans text-foreground selection:bg-foreground selection:text-background lg:grid-cols-12"
    >
        <!-- Sisi Kiri: Visual Branding & Ekosistem SAANS (Desktop / Layar Lebar) -->
        <div
            class="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-12 text-white lg:col-span-6 lg:flex lg:p-16 xl:col-span-7"
        >
            <!-- Dynamic Background: Video / Gambar / Gradient -->
            <!-- 1. Video Background (Looping, Muted & Autoplay) -->
            <video
                v-if="
                    settings.login_bg_type === 'video' &&
                    settings.login_bg_video
                "
                :src="settings.login_bg_video"
                autoplay
                loop
                muted
                playsinline
                class="pointer-events-none absolute inset-0 h-full w-full object-cover"
            ></video>

            <!-- 2. Image Background (Wallpaper Kampus) -->
            <img
                v-else-if="
                    settings.login_bg_type === 'image' &&
                    settings.login_bg_image
                "
                :src="settings.login_bg_image"
                alt="Background Sekolah"
                class="pointer-events-none absolute inset-0 h-full w-full object-cover"
            />

            <!-- 3. Gradient Elegan Dinamis -->
            <div
                v-else
                :class="[
                    'pointer-events-none absolute inset-0 bg-gradient-to-br',
                    activeGradient.classes,
                ]"
            ></div>

            <!-- Ambient Glow Pattern (Sesuai Pilihan Warna Gradient) -->
            <div
                v-if="
                    !settings.login_bg_type ||
                    settings.login_bg_type === 'gradient'
                "
                class="pointer-events-none absolute inset-0 opacity-35"
            >
                <div
                    :class="[
                        'absolute -top-24 -left-24 h-96 w-96 rounded-full blur-[120px]',
                        activeGradient.glow1,
                    ]"
                ></div>
                <div
                    :class="[
                        'absolute -right-24 -bottom-24 h-96 w-96 rounded-full blur-[120px]',
                        activeGradient.glow2,
                    ]"
                ></div>
            </div>

            <!-- Dark Overlay Dimmer Dinamis (Sesuai Slider Super Admin) -->
            <div
                class="pointer-events-none absolute inset-0 bg-slate-950 transition-opacity duration-200"
                :style="{
                    opacity: (settings.login_bg_overlay_opacity ?? 60) / 100,
                }"
            ></div>

            <!-- Top Brand (Logo Bersih Alami Tanpa Kotak Badge) -->
            <div class="relative z-10 flex items-center gap-4">
                <img
                    v-if="settings.login_logo || settings.app_logo"
                    :src="settings.login_logo || settings.app_logo"
                    :alt="settings.app_name"
                    class="h-12 w-auto max-w-[190px] shrink-0 object-contain drop-shadow-md select-none lg:h-14"
                />
                <div
                    v-else
                    class="shrink-0 text-2xl font-black tracking-wider text-emerald-400 drop-shadow-sm"
                >
                    {{ settings.app_logo_text || 'SAANS' }}
                </div>
                <div class="border-l border-white/25 pl-4">
                    <span
                        class="block text-lg leading-tight font-extrabold tracking-tight text-white drop-shadow-sm"
                    >
                        {{ settings.app_name || 'SAANS Parent Portal' }}
                    </span>
                    <span
                        class="mt-0.5 block text-xs font-medium text-emerald-200/90"
                    >
                        {{
                            settings.foundation_name ||
                            'Yayasan Pendidikan Anak Saleh Malang'
                        }}
                    </span>
                </div>
            </div>

            <!-- Center Content (Tipografi Elegan Tanpa Pill Clutter) -->
            <div class="relative z-10 my-auto max-w-lg space-y-8">
                <div class="space-y-4">
                    <h1
                        class="text-4xl leading-[1.18] font-extrabold tracking-tight text-white drop-shadow-md xl:text-5xl"
                    >
                        {{
                            settings.login_hero_title ||
                            'Mendampingi tumbuh kembang & prestasi ananda.'
                        }}
                    </h1>
                    <p
                        class="text-base leading-relaxed font-normal text-slate-200/90 drop-shadow-sm"
                    >
                        {{
                            settings.login_hero_subtitle ||
                            settings.app_tagline ||
                            'Satu pintu terintegrasi untuk memantau presensi harian, materi pembelajaran kelas, rekam kesehatan DDTK, hingga rapor digital resmi sekolah.'
                        }}
                    </p>
                </div>

                <!-- Units Grid Cards (Kotak Badge / Pill Elegan Dinamis) -->
                <div class="space-y-3 border-t border-white/15 pt-6">
                    <p
                        class="text-[11px] font-semibold tracking-wider text-emerald-300 uppercase"
                    >
                        Jenjang Pendidikan Terpadu:
                    </p>
                    <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
                        <div
                            v-for="u in schoolUnits"
                            :key="u.slug"
                            class="rounded-xl border border-white/15 bg-white/10 p-3 shadow-xs backdrop-blur-md transition-colors hover:bg-white/15"
                        >
                            <span
                                class="mb-1.5 block h-1.5 w-1.5 rounded-full bg-emerald-400"
                            ></span>
                            <p class="text-sm font-bold text-white">
                                {{ u.short_name || u.name }}
                            </p>
                            <p class="truncate text-[11px] text-slate-300">
                                {{ u.level || u.name }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Left Info -->
            <div
                v-if="settings.foundation_legal || settings.foundation_address"
                class="relative z-10 flex flex-col items-start justify-between gap-2 border-t border-white/15 pt-6 text-xs text-slate-300/80 sm:flex-row sm:items-center"
            >
                <span class="font-medium">{{
                    settings.foundation_legal || ''
                }}</span>
                <span v-if="settings.foundation_address" class="truncate">{{
                    settings.foundation_address
                }}</span>
            </div>
        </div>

        <!-- Sisi Kanan: Formulir Login Modern (Split Screen Desktop & Mobile) -->
        <div
            class="relative flex min-h-dvh flex-col justify-between overflow-hidden bg-gradient-to-b from-slate-50/70 via-background to-emerald-50/40 lg:col-span-6 lg:min-h-0 xl:col-span-5 dark:from-background dark:via-background dark:to-emerald-950/15"
        >
            <!-- Latar Belakang Emboss & Watermark SAANS / Logo Sekolah -->
            <div
                class="pointer-events-none absolute inset-0 z-0 overflow-hidden select-none"
                aria-hidden="true"
            >
                <!-- Soft Ambient Radial Tint -->
                <div
                    class="absolute -top-28 -right-28 h-80 w-80 rounded-full bg-emerald-500/[0.06] blur-3xl dark:bg-emerald-500/[0.08]"
                ></div>
                <div
                    class="absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-teal-500/[0.06] blur-3xl dark:bg-teal-500/[0.07]"
                ></div>

                <!-- Fine Dot Grid Texture -->
                <div
                    class="absolute inset-0 opacity-[0.35] dark:opacity-[0.14]"
                    style="
                        background-image: radial-gradient(
                            circle,
                            rgba(16, 185, 129, 0.14) 1px,
                            transparent 1px
                        );
                        background-size: 24px 24px;
                    "
                ></div>

                <!-- Large Watermark Logo (dari Branding / Sidebar) di Sudut Kanan Bawah -->
                <div
                    class="absolute -right-12 -bottom-12 flex h-72 w-72 -rotate-12 items-center justify-center opacity-[0.055] sm:-right-10 sm:-bottom-10 sm:h-80 sm:w-80 dark:opacity-[0.065]"
                >
                    <img
                        v-if="
                            settings.app_favicon ||
                            settings.app_logo ||
                            settings.login_logo
                        "
                        :src="
                            settings.app_favicon ||
                            settings.app_logo ||
                            settings.login_logo
                        "
                        alt=""
                        class="h-full w-full object-contain contrast-125 grayscale"
                    />
                    <div
                        v-else
                        class="flex h-60 w-60 items-center justify-center rounded-[3rem] border-[6px] border-emerald-700/60 text-7xl font-black tracking-tighter text-emerald-800 dark:border-emerald-300/60 dark:text-emerald-200"
                    >
                        {{
                            (
                                settings.app_logo_text ||
                                settings.app_short_name ||
                                'SA'
                            )
                                .substring(0, 2)
                                .toUpperCase()
                        }}
                    </div>
                </div>

                <!-- Diagonal Emboss Typography "SAANS" -->
                <div
                    class="absolute inset-x-0 top-1/2 flex -translate-y-1/2 -rotate-12 flex-col items-center justify-center gap-6 opacity-100"
                >
                    <span
                        class="text-[5.5rem] leading-none font-black tracking-[0.22em] text-slate-900/[0.032] drop-shadow-[0_1px_0_rgba(255,255,255,0.85)] sm:text-[6.5rem] dark:text-white/[0.035] dark:drop-shadow-none"
                    >
                        {{
                            settings.app_logo_text ||
                            settings.app_short_name ||
                            'SAANS'
                        }}
                    </span>
                </div>
            </div>
            <!-- Top Right Theme Toggle (Khusus Desktop / Layar Lebar) -->
            <div
                class="relative z-10 hidden w-full items-center justify-end p-8 pb-0 lg:flex lg:p-12"
            >
                <ThemeToggle />
            </div>

            <!-- Login Box Container: Desain Desktop & Mode Desktop -->
            <div
                class="relative z-10 mx-auto my-auto w-full max-w-md space-y-6 px-5 py-8 sm:px-6 sm:py-10"
            >
                <!-- Session Status Flash Alert -->
                <div
                    v-if="status"
                    class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-3.5 text-center text-xs font-semibold text-emerald-700 shadow-xs dark:text-emerald-400"
                >
                    {{ status }}
                </div>

                <!-- Form Header Desktop -->
                <div class="space-y-1.5 text-left">
                    <div
                        class="flex items-center justify-between gap-2 pb-2 lg:hidden"
                    >
                        <span class="text-sm font-extrabold text-foreground">{{
                            settings.app_name || 'SAANS Parent'
                        }}</span>
                        <ThemeToggle />
                    </div>
                    <h2
                        class="text-2xl font-extrabold tracking-tight text-foreground sm:text-3xl"
                    >
                        Masuk ke Akun
                    </h2>
                    <p
                        class="text-xs leading-relaxed text-muted-foreground sm:text-sm"
                    >
                        Akses satu pintu untuk wali murid Sekolah Alam Anak
                        Saleh.
                    </p>
                </div>

                <!-- Formulir Login -->
                <form @submit.prevent="submit" class="space-y-4">
                    <!-- NIS / NISN / Email Input -->
                    <div class="space-y-1.5">
                        <Label
                            for="email"
                            class="text-xs font-semibold text-foreground"
                        >
                            NIS / NISN atau Email
                        </Label>
                        <div class="relative">
                            <div
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground/70"
                            >
                                <UserCheck class="size-4" />
                            </div>
                            <Input
                                id="email"
                                type="text"
                                v-model="form.email"
                                required
                                autofocus
                                placeholder="Masukkan NIS / NISN atau email"
                                class="h-12 rounded-xl border-border/80 bg-card pr-4 pl-10 text-sm font-medium shadow-2xs transition-all focus-visible:ring-2 focus-visible:ring-primary"
                            />
                        </div>
                        <InputError :message="form.errors.email" />
                    </div>

                    <!-- Password Input with Show/Hide Toggle -->
                    <div class="space-y-1.5">
                        <Label
                            for="password"
                            class="text-xs font-semibold text-foreground"
                        >
                            Kata Sandi
                        </Label>
                        <div class="relative">
                            <div
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted-foreground/70"
                            >
                                <Lock class="size-4" />
                            </div>
                            <Input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                v-model="form.password"
                                required
                                placeholder="Masukkan kata sandi"
                                class="h-12 rounded-xl border-border/80 bg-card pr-11 pl-10 text-sm font-medium shadow-2xs transition-all focus-visible:ring-2 focus-visible:ring-primary"
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-muted-foreground transition-colors hover:text-foreground"
                                tabindex="-1"
                                :title="
                                    showPassword
                                        ? 'Sembunyikan sandi'
                                        : 'Tampilkan sandi'
                                "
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
                        <Label
                            for="remember"
                            class="cursor-pointer text-xs font-medium text-muted-foreground select-none"
                        >
                            Ingat saya di perangkat ini
                        </Label>
                    </div>

                    <!-- High-Impact Submit Button -->
                    <Button
                        type="submit"
                        class="group flex h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-primary text-sm font-bold text-primary-foreground shadow-md transition-all hover:shadow-lg hover:brightness-105 active:scale-[0.99]"
                        :disabled="form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        <template v-else>
                            <span>Masuk Sekarang</span>
                            <ArrowRight
                                class="size-4 transition-transform group-hover:translate-x-1"
                            />
                        </template>
                    </Button>
                </form>

                <!-- Kartu Install Aplikasi (Play Store Style - Mobile Browser Only) -->
                <div
                    v-if="!isStandalonePwa"
                    class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-500/20 bg-emerald-500/10 p-3 lg:hidden"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <img
                            :src="pwaIconUrl"
                            :alt="settings.app_name || 'SAANS Parent'"
                            class="h-9 w-9 shrink-0 rounded-xl border border-border/70 bg-white object-contain p-1"
                        />
                        <div class="min-w-0">
                            <p
                                class="truncate text-xs font-extrabold text-foreground"
                            >
                                Pasang {{ settings.app_name || 'SAANS Parent' }}
                            </p>
                            <p
                                class="truncate text-[10.5px] text-muted-foreground"
                            >
                                Akses lebih cepat dari layar utama HP
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        @click="triggerPwaInstall"
                        class="h-8 shrink-0 cursor-pointer rounded-xl bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-700"
                    >
                        <Download class="mr-1 size-3.5" />
                        <span>Install</span>
                    </Button>
                </div>

                <!-- Bantuan Layanan & WhatsApp Helpdesk -->
                <div
                    v-if="loginHelpdeskContacts.length > 0"
                    class="space-y-2.5 border-t border-border/60 pt-4 text-center"
                >
                    <p class="text-xs text-muted-foreground">
                        Butuh bantuan akses akun?
                    </p>
                    <div
                        class="flex flex-wrap items-center justify-center gap-2"
                    >
                        <a
                            v-for="contact in loginHelpdeskContacts"
                            :key="contact.id"
                            :href="contact.href || '#'"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-3.5 py-2 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-500/15 dark:text-emerald-400"
                        >
                            <MessageCircle
                                class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                            />
                            <span>{{ contact.label }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Footer Bawah Sisi Kanan -->
            <div
                class="relative z-10 space-y-1.5 p-6 pt-2 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-center text-[11px] text-muted-foreground"
            >
                <div>
                    {{
                        settings.copyright_text ||
                        '© 2026 Yayasan Pendidikan Anak Saleh Malang'
                    }}
                </div>
                <div>
                    <a
                        href="/ui-mode/mobile"
                        class="inline-flex items-center gap-1 font-semibold text-emerald-600 hover:underline dark:text-emerald-400"
                    >
                        Mode Mobile
                    </a>
                </div>
            </div>
        </div>
    </div>
    <PwaInstallPrompt />
</template>
