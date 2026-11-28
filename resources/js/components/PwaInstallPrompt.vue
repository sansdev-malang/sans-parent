<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Smartphone, Download, X, Share, PlusSquare } from '@lucide/vue';
import { Button } from '@/components/ui/button';

const deferredPrompt = ref<any>(null);
const isInstallable = ref(false);
const isIos = ref(false);
const showIosModal = ref(false);
const isDismissed = ref(false);

onMounted(() => {
    // Check if dismissed before
    if (localStorage.getItem('sans_pwa_dismissed') === 'true') {
        isDismissed.value = true;
        return;
    }

    // Check if already running in standalone mode (installed)
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || (window.navigator as any).standalone;
    if (isStandalone) {
        return;
    }

    // Android / Desktop Chrome PWA prompt
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt.value = e;
        isInstallable.value = true;
    });

    // Detect iOS Safari
    const ua = window.navigator.userAgent;
    const isIosDevice = /iPad|iPhone|iPod/.test(ua) && !(window as any).MSStream;
    const isSafari = /Safari/.test(ua) && !/Chrome|CriOS/.test(ua);
    if (isIosDevice && isSafari && !isStandalone) {
        isIos.value = true;
    }
});

const installApp = async () => {
    if (deferredPrompt.value) {
        deferredPrompt.value.prompt();
        const { outcome } = await deferredPrompt.value.userChoice;
        if (outcome === 'accepted') {
            isInstallable.value = false;
        }
        deferredPrompt.value = null;
    } else if (isIos.value) {
        showIosModal.value = true;
    }
};

const dismissPrompt = () => {
    isDismissed.value = true;
    localStorage.setItem('sans_pwa_dismissed', 'true');
};
</script>

<template>
    <!-- Discreet Installation Banner (Vibrant App-Store Style) -->
    <div
        v-if="(!isDismissed && (isInstallable || isIos))"
        class="rounded-2xl border border-emerald-500/30 bg-gradient-to-r from-emerald-500/10 via-teal-500/5 to-transparent p-3.5 sm:p-4 relative text-foreground transition-all duration-200 shadow-sm"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-md shadow-emerald-500/25">
                    <Smartphone class="w-5 h-5 stroke-[2.2]" />
                </div>
                <div class="space-y-0.5">
                    <h3 class="text-xs sm:text-sm font-bold text-foreground flex items-center gap-2">
                        <span>Pasang Aplikasi SANS Parent di HP</span>
                        <span class="inline-flex items-center px-1.5 py-0.2 rounded-md bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-semibold">Gratis & Instan</span>
                    </h3>
                    <p class="text-[11px] sm:text-xs text-muted-foreground leading-relaxed">
                        Akses kartu jemputan, presensi real-time, dan jurnal ananda langsung dari layar utama HP tanpa buka browser.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto shrink-0 pl-13 sm:pl-0">
                <Button
                    size="sm"
                    class="h-8.5 px-3.5 text-xs font-semibold cursor-pointer shadow-sm bg-emerald-600 hover:bg-emerald-700 text-white border-0"
                    @click="installApp"
                >
                    <Download class="w-3.5 h-3.5 mr-1.5" />
                    Pasang Sekarang
                </Button>
                <button
                    class="text-xs text-muted-foreground hover:text-foreground p-1.5 rounded-lg hover:bg-muted/60 cursor-pointer"
                    title="Nanti saja"
                    @click="dismissPrompt"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>
        </div>
    </div>

    <!-- iOS Installation Guide Modal -->
    <div
        v-if="showIosModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs animate-in fade-in duration-200"
        @click.self="showIosModal = false"
    >
        <div class="bg-card border border-border w-full max-w-sm rounded-2xl p-5 shadow-2xl relative space-y-3.5 text-xs">
            <button
                class="absolute top-3.5 right-3.5 p-1 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                @click="showIosModal = false"
            >
                <X class="w-4 h-4" />
            </button>

            <div class="space-y-1">
                <h3 class="text-sm font-bold text-foreground">
                    Cara Pasang di iPhone / iPad
                </h3>
                <p class="text-muted-foreground text-[11px]">
                    Ikuti 2 langkah mudah berikut di peramban Safari Anda:
                </p>
            </div>

            <div class="space-y-3 py-2 text-foreground">
                <div class="flex items-start gap-3 p-3 bg-muted/40 rounded-xl">
                    <div class="p-2 rounded-lg bg-card border border-border shrink-0">
                        <Share class="w-4 h-4 text-primary" />
                    </div>
                    <div>
                        <div class="font-semibold text-xs">1. Tekan tombol Bagikan (Share)</div>
                        <div class="text-[11px] text-muted-foreground mt-0.5">
                            Terletak di bilah navigasi bawah Safari iPhone Anda.
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3 bg-muted/40 rounded-xl">
                    <div class="p-2 rounded-lg bg-card border border-border shrink-0">
                        <PlusSquare class="w-4 h-4 text-primary" />
                    </div>
                    <div>
                        <div class="font-semibold text-xs">2. Pilih "Tambah ke Layar Utama"</div>
                        <div class="text-[11px] text-muted-foreground mt-0.5">
                            Gulir menu lalu ketuk <em>"Add to Home Screen"</em>.
                        </div>
                    </div>
                </div>
            </div>

            <Button
                size="sm"
                class="w-full text-xs h-8 cursor-pointer"
                @click="showIosModal = false"
            >
                Mengerti
            </Button>
        </div>
    </div>
</template>

