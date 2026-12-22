<script setup lang="ts">
import { ref, computed, nextTick, watch } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import {
    Bot,
    Send,
    Sparkles,
    RotateCcw,
    CalendarCheck,
    CreditCard,
    UtensilsCrossed,
    QrCode,
    FileText,
    GraduationCap,
    HeartPulse,
    BookOpen,
    ArrowRight,
    ExternalLink,
} from '@lucide/vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useAiAssistant } from '@/composables/useAiAssistant';
import type { Auth, Student } from '@/types';

interface ChatLink {
    label: string;
    href: string;
}

interface ChatMessage {
    id: string;
    sender: 'user' | 'ai';
    text: string;
    timestamp: string;
    links?: ChatLink[];
}

const page = usePage<{ auth: Auth }>();
const { isAiChatOpen, closeAiChat } = useAiAssistant();

const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent || null,
);
const userName = computed(() => page.props.auth?.user?.name || 'Wali Murid');

const inputMessage = ref('');
const isTyping = ref(false);
const chatContainer = ref<HTMLElement | null>(null);

const getTimeString = () => {
    const now = new Date();
    return now.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
};

const getInitialGreeting = (): ChatMessage => {
    const studentName =
        activeStudent.value?.nickname || activeStudent.value?.name || 'siswa';
    const unitName = activeStudent.value?.unit_label || 'Sekolah Anak Saleh';

    return {
        id: 'init-1',
        sender: 'ai',
        timestamp: getTimeString(),
        text: `Assalamu'alaikum Ayah/Bunda **${userName.value}**! 👋\n\nSaya **SANS AI**, asisten digital Yayasan Pendidikan Anak Saleh Malang. Saya siap membantu Ayah/Bunda memantau perkembangan **${studentName}** (${unitName}), mengakses informasi presensi, rapor digital, penjemputan, maupun panduan parenting islami. Ada yang bisa saya bantu hari ini?`,
    };
};

const messages = ref<ChatMessage[]>([getInitialGreeting()]);

// Suggested chips for quick answers
const quickSuggestions = [
    {
        label: 'Presensi hari ini',
        icon: CalendarCheck,
        prompt: 'Bagaimana status presensi siswa hari ini?',
    },
    {
        label: 'Dokumen Rapor Digital',
        icon: GraduationCap,
        prompt: 'Bagaimana cara melihat dan mengunduh rapor digital?',
    },
    {
        label: 'Smart Pass penjemputan',
        icon: QrCode,
        prompt: 'Bagaimana cara menggunakan Smart Pick-up Pass di gerbang sekolah?',
    },
    {
        label: 'Cara ajukan izin sakit',
        icon: FileText,
        prompt: 'Bagaimana cara mengajukan surat izin sakit online?',
    },
    {
        label: 'Tips mendampingi tahfidz',
        icon: BookOpen,
        prompt: "Bagaimana tips mendampingi anak menghafal Al-Qur'an di rumah sesuai metode Sekolah Anak Saleh?",
    },
];

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const resetChat = () => {
    messages.value = [getInitialGreeting()];
    inputMessage.value = '';
    isTyping.value = false;
};

// Natural language response generator based on student context
const generateAiResponse = (
    query: string,
): { text: string; links?: ChatLink[] } => {
    const lower = query.toLowerCase();
    const studentName =
        activeStudent.value?.nickname || activeStudent.value?.name || 'ananda';
    const classroom = activeStudent.value?.classroom || 'Kelas';
    const unit = activeStudent.value?.unit_label || 'Sekolah Anak Saleh';

    // 1. Presensi / Kehadiran
    if (
        lower.includes('presensi') ||
        lower.includes('absen') ||
        lower.includes('kehadiran') ||
        lower.includes('datang')
    ) {
        return {
            text:
                `Untuk memantau data presensi riil ananda **${studentName}** di ${classroom} (${unit}) yang dicatat langsung oleh wali kelas:\n\n` +
                `• Buka menu **Presensi & Kehadiran** untuk melihat catatan harian, nama wali kelas pencatat/verifikator, keterangan surat izin, dan rekap bulanan per tahun ajaran.`,
            links: [
                {
                    label: 'Lihat Presensi & Kehadiran Riil',
                    href: '/attendance',
                },
            ],
        };
    }

    // 2. Rapor Digital
    if (
        lower.includes('rapor') ||
        lower.includes('unduh') ||
        lower.includes('pdf') ||
        lower.includes('nilai')
    ) {
        return {
            text: `Dokumen e-Rapor resmi ananda **${studentName}** (termasuk Rapor Reguler, Rapor Mengaji, TPQ, dan Daycare sesuai unit) tersedia pada menu **Rapor Digital** setelah diverifikasi dan diterbitkan oleh wali kelas & kepala sekolah.`,
            links: [{ label: 'Buka Dokumen Rapor Digital', href: '/reports' }],
        };
    }

    // 3. Tagihan SPP / Keuangan
    if (
        lower.includes('spp') ||
        lower.includes('tagihan') ||
        lower.includes('bayar') ||
        lower.includes('keuangan') ||
        lower.includes('bsi') ||
        lower.includes('qris')
    ) {
        return {
            text: `Informasi administrasi & tagihan ananda **${studentName}** dapat dilihat melalui menu **Tagihan & SPP**, atau silakan hubungi bagian Keuangan / Tata Usaha unit ${unit} apabila memerlukan informasi rincian pembayaran terbaru.`,
            links: [{ label: 'Buka Menu Tagihan & SPP', href: '/finance' }],
        };
    }

    // 4. Smart Pick-up Pass
    if (
        lower.includes('jemput') ||
        lower.includes('smart pass') ||
        lower.includes('gerbang') ||
        lower.includes('qr') ||
        lower.includes('titip') ||
        lower.includes('delegasi')
    ) {
        return {
            text:
                `Sistem Keamanan Gerbang **Smart Pick-up Pass** ananda **${studentName}**:\n\n` +
                `1. **Kartu Digital Live**: Buka kartu jemputan di HP Ayah/Bunda dan tunjukkan kode QR dinamis ke tablet pos gerbang.\n` +
                `2. **Layar Panggilan Suara**: Saat kode QR terbaca, nama ananda otomatis diumumkan lewat pengeras suara kelas & TV lobi penjemputan.\n` +
                `3. **Pendelegasian Aman**: Jika Ayah/Bunda berhalangan, daftarkan foto KTP & nama penjemput pengganti (kakek/supir/kerabat) di menu Kartu Jemputan demi keamanan ananda.`,
            links: [
                {
                    label: 'Buka Smart Pass & Delegasi Penjemput',
                    href: '/pickup',
                },
            ],
        };
    }

    // 5. Surat Izin / Sakit
    if (
        lower.includes('izin') ||
        lower.includes('sakit') ||
        lower.includes('surat dokter') ||
        lower.includes('alpha') ||
        lower.includes('tidak masuk')
    ) {
        return {
            text:
                `Jika ananda **${studentName}** berhalangan hadir ke sekolah karena sakit atau keperluan keluarga:\n\n` +
                `1. Buka menu **Surat Izin Digital** di portal ini.\n` +
                `2. Pilih kategori: **Sakit**, **Izin Keperluan Keluarga**, atau **Tugas/Lomba**.\n` +
                `3. Masukkan rentang tanggal dan unggah foto surat keterangan dokter (jika sakit > 2 hari).\n` +
                `4. Pengajuan otomatis terkirim ke Wali Kelas ${classroom} dan status di presensi sekolah akan langsung disesuaikan tanpa perlu surat kertas manual.`,
            links: [
                {
                    label: 'Ajukan Surat Izin Digital Sekarang',
                    href: '/permits',
                },
            ],
        };
    }

    // 6. Tumbuh Kembang / DDTK
    if (
        lower.includes('ddtk') ||
        lower.includes('tinggi') ||
        lower.includes('berat') ||
        lower.includes('gizi') ||
        lower.includes('tumbuh')
    ) {
        return {
            text: `Hasil pemeriksaan berkala DDTK/SDIDTK ananda **${studentName}** (tinggi badan, berat badan, lingkar kepala, pemeriksaan fisik, dan riwayat pengukuran di unit PAUD) ditampilkan langsung dari database PAUD pada menu **Tumbuh Kembang**.`,
            links: [
                { label: 'Lihat Data Pertumbuhan DDTK', href: '/growth/ddtk' },
            ],
        };
    }

    // 7. Jurnal Belajar & Akademik
    if (
        lower.includes('jurnal') ||
        lower.includes('belajar') ||
        lower.includes('kegiatan') ||
        lower.includes('materi') ||
        lower.includes('tugas')
    ) {
        return {
            text: `Catatan aktivitas belajar harian dan umpan balik mingguan ananda **${studentName}** di kelas ${classroom} dicatat oleh guru pengampu pada database unit. Silakan buka menu **Jurnal Belajar** (PAUD) atau **Nilai CBT** (SD/SMP) untuk melihat data terbarunya.`,
            links: [
                {
                    label: 'Buka Jurnal Belajar Kelas',
                    href: '/academics/journal',
                },
            ],
        };
    }

    // 8. Parenting / Tahfidz / Karakter Anak Saleh
    if (
        lower.includes('tahfidz') ||
        lower.includes('hafalan') ||
        lower.includes('parenting') ||
        lower.includes('shalat') ||
        lower.includes('sholat') ||
        lower.includes('karakter') ||
        lower.includes('murojaah')
    ) {
        return {
            text:
                `Masya Allah, berikut panduan mendampingi ananda **${studentName}** menguatkan hafalan & karakter islami di rumah:\n\n` +
                `1. **Metode *Tikrar* Ceria**: Putarkan murottal surat hafalan ananda di waktu relaks (menjelang tidur atau saat sarapan pagi).\n` +
                `2. **Apresiasi Pelukan & Pujian**: Berikan apresiasi saat ananda berhasil melafalkan satu ayat dengan tartil, agar ananda merasa Al-Qur'an adalah teman yang menyenangkan.\n` +
                `3. **Keteladanan Orang Tua**: Ajak ananda sholat bersama tepat waktu. Anak Saleh meniru apa yang dilihat dari kebiasaan hangat ayah bundanya di rumah.\n\n` +
                `Yayasan Pendidikan Anak Saleh senantiasa mengedepankan pembiasaan 8 Karakter Anak Saleh: Religius, Jujur, Disiplin, Tanggung Jawab, Mandiri, Santun, Peduli, dan Kreatif.`,
        };
    }

    // Default / General Response
    return {
        text:
            `Terima kasih atas pertanyaannya Ayah/Bunda **${userName.value}**.\n\n` +
            `Terkait pertanyaan Ayah/Bunda tentang *"**${query}**"*, data ananda **${studentName}** di ${classroom} saat ini dalam pemantauan baik.\n\n` +
            `Ayah/Bunda dapat mengecek detail melalui menu navigasi di portal ini (Presensi, Surat Izin, Penjemputan, Jurnal/Nilai, atau Rapor). Jika Ayah/Bunda membutuhkan konsultasi khusus atau penanganan tatap muka, layanan tata usaha & kepala unit ${unit} siap melayani di jam operasional sekolah.`,
    };
};

const sendMessage = (textToSend?: string) => {
    const text = (textToSend || inputMessage.value).trim();
    if (!text || isTyping.value) return;

    // Push User message
    messages.value.push({
        id: 'msg-' + Date.now(),
        sender: 'user',
        text: text,
        timestamp: getTimeString(),
    });

    inputMessage.value = '';
    isTyping.value = true;
    scrollToBottom();

    // Simulate AI thinking delay
    setTimeout(() => {
        const response = generateAiResponse(text);
        messages.value.push({
            id: 'ai-' + Date.now(),
            sender: 'ai',
            text: response.text,
            timestamp: getTimeString(),
            links: response.links,
        });
        isTyping.value = false;
        scrollToBottom();
    }, 600);
};

const handleChipClick = (prompt: string) => {
    sendMessage(prompt);
};

watch(isAiChatOpen, (isOpen) => {
    if (isOpen) {
        scrollToBottom();
    }
});
</script>

<template>
    <Dialog
        :open="isAiChatOpen"
        @update:open="(val) => (val ? null : closeAiChat())"
    >
        <DialogContent
            class="flex h-[85vh] max-h-[90vh] flex-col gap-0 overflow-hidden rounded-3xl border border-indigo-500/20 p-0 shadow-2xl sm:h-[620px] sm:max-w-xl"
        >
            <!-- Modal Header -->
            <DialogHeader
                class="shrink-0 border-b border-border/80 bg-linear-to-r from-indigo-950 via-slate-900 to-emerald-950 p-4 text-white sm:p-4.5"
            >
                <div class="flex items-center justify-between pr-7">
                    <div class="flex items-center gap-3">
                        <div
                            class="h-10 w-10 shrink-0 rounded-2xl bg-linear-to-tr from-indigo-500 via-purple-500 to-emerald-400 p-0.5 shadow-md shadow-indigo-500/30"
                        >
                            <div
                                class="flex h-full w-full items-center justify-center rounded-[14px] bg-slate-950"
                            >
                                <Bot
                                    class="h-5 w-5 animate-pulse text-emerald-400"
                                />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <DialogTitle
                                    class="flex items-center gap-1.5 text-sm font-bold text-white sm:text-base"
                                >
                                    SANS AI Assistant
                                    <Sparkles
                                        class="h-3.5 w-3.5 fill-amber-400 text-amber-400"
                                    />
                                </DialogTitle>
                                <span
                                    class="flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-500/20 px-2 py-0.5 text-[9px] font-bold text-emerald-300"
                                >
                                    <span
                                        class="h-1.5 w-1.5 animate-ping rounded-full bg-emerald-400"
                                    ></span>
                                    Online 24/7
                                </span>
                            </div>
                            <DialogDescription class="text-xs text-slate-300">
                                Asisten Edukasi & Informasi Sekolah Anak Saleh
                                Malang
                            </DialogDescription>
                        </div>
                    </div>

                    <!-- Reset Chat Button -->
                    <button
                        type="button"
                        @click="resetChat"
                        title="Mulai Ulang Percakapan"
                        class="cursor-pointer rounded-xl p-2 text-slate-300 transition-colors hover:bg-white/10 hover:text-white"
                    >
                        <RotateCcw class="h-4 w-4" />
                    </button>
                </div>
            </DialogHeader>

            <!-- Chat Messages Container -->
            <div
                ref="chatContainer"
                class="flex-1 space-y-4 overflow-y-auto bg-muted/20 p-4 sm:p-5"
            >
                <!-- Message Loop -->
                <div
                    v-for="msg in messages"
                    :key="msg.id"
                    class="flex flex-col"
                    :class="[
                        msg.sender === 'user' ? 'items-end' : 'items-start',
                    ]"
                >
                    <!-- Sender Name / Label -->
                    <div
                        class="mb-1 flex items-center gap-1.5 px-1 text-[11px] font-medium text-muted-foreground"
                    >
                        <template v-if="msg.sender === 'ai'">
                            <span
                                class="flex items-center gap-1 font-bold text-indigo-600 dark:text-indigo-400"
                            >
                                <Bot class="h-3.5 w-3.5" />
                                SANS AI
                            </span>
                            <span>&bull; {{ msg.timestamp }}</span>
                        </template>
                        <template v-else>
                            <span>{{ userName }}</span>
                            <span>&bull; {{ msg.timestamp }}</span>
                        </template>
                    </div>

                    <!-- Bubble Container -->
                    <div
                        class="max-w-[88%] rounded-2xl px-4 py-3 text-xs leading-relaxed shadow-xs sm:max-w-[80%] sm:text-[13px]"
                        :class="[
                            msg.sender === 'user'
                                ? 'rounded-tr-xs bg-linear-to-r from-emerald-600 to-teal-700 text-white'
                                : 'rounded-tl-xs border border-border/80 bg-card whitespace-pre-line text-foreground',
                        ]"
                    >
                        <!-- Formatted text -->
                        <div>{{ msg.text }}</div>

                        <!-- Action Links attached to AI message -->
                        <div
                            v-if="msg.links && msg.links.length > 0"
                            class="mt-3 flex flex-col gap-1.5 border-t border-border/60 pt-2.5"
                        >
                            <Link
                                v-for="(link, lIdx) in msg.links"
                                :key="lIdx"
                                :href="link.href"
                                @click="closeAiChat"
                                class="inline-flex items-center justify-between rounded-xl bg-emerald-500/10 px-3 py-1.5 font-semibold text-emerald-800 transition-colors hover:bg-emerald-500/20 dark:text-emerald-300"
                            >
                                <span class="truncate">{{ link.label }}</span>
                                <ArrowRight
                                    class="ml-1.5 h-3.5 w-3.5 shrink-0"
                                />
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Typing Indicator Bubble -->
                <div
                    v-if="isTyping"
                    class="flex animate-in flex-col items-start duration-200 fade-in"
                >
                    <div
                        class="mb-1 flex items-center gap-1.5 px-1 text-[11px] font-medium text-muted-foreground"
                    >
                        <span
                            class="flex items-center gap-1 font-bold text-indigo-600 dark:text-indigo-400"
                        >
                            <Bot class="h-3.5 w-3.5" />
                            SANS AI
                        </span>
                        <span>sedang merangkum...</span>
                    </div>
                    <div
                        class="flex items-center gap-1.5 rounded-2xl rounded-tl-xs border border-border/80 bg-card px-4 py-3 shadow-xs"
                    >
                        <span
                            class="size-2 animate-bounce rounded-full bg-emerald-500"
                        ></span>
                        <span
                            class="size-2 animate-bounce rounded-full bg-emerald-500 [animation-delay:0.2s]"
                        ></span>
                        <span
                            class="size-2 animate-bounce rounded-full bg-emerald-500 [animation-delay:0.4s]"
                        ></span>
                    </div>
                </div>
            </div>

            <!-- Suggestion Chips Bar -->
            <div
                class="no-scrollbar flex shrink-0 items-center gap-1.5 overflow-x-auto border-t border-border/70 bg-card px-4 py-2"
            >
                <span
                    class="mr-1 flex shrink-0 items-center gap-1 text-[10px] font-bold tracking-wider text-muted-foreground uppercase"
                >
                    <Sparkles class="h-3 w-3 text-amber-500" />
                    Saran:
                </span>
                <button
                    v-for="(chip, idx) in quickSuggestions"
                    :key="idx"
                    type="button"
                    @click="handleChipClick(chip.prompt)"
                    :disabled="isTyping"
                    class="flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full border border-border/80 bg-muted/40 px-2.5 py-1 text-[11px] font-medium transition-colors hover:border-emerald-500/30 hover:bg-emerald-500/10 hover:text-emerald-700 disabled:opacity-50 dark:hover:text-emerald-300"
                >
                    <component
                        :is="chip.icon"
                        class="h-3 w-3 text-muted-foreground"
                    />
                    <span>{{ chip.label }}</span>
                </button>
            </div>

            <!-- Input Box Footer -->
            <div class="shrink-0 border-t border-border/80 bg-card p-3 sm:p-4">
                <form
                    @submit.prevent="sendMessage()"
                    class="flex items-center gap-2"
                >
                    <input
                        v-model="inputMessage"
                        type="text"
                        :disabled="isTyping"
                        placeholder="Tanyakan presensi, rapor, jemputan, atau parenting..."
                        class="flex-1 rounded-2xl border border-border/80 bg-muted/50 px-4 py-2.5 text-xs text-foreground transition-all placeholder:text-muted-foreground/60 focus:ring-2 focus:ring-emerald-500/50 focus:outline-hidden disabled:opacity-50 sm:text-sm"
                    />
                    <button
                        type="submit"
                        :disabled="!inputMessage.trim() || isTyping"
                        class="flex shrink-0 cursor-pointer items-center gap-1.5 rounded-2xl bg-linear-to-r from-emerald-600 via-teal-600 to-emerald-700 p-2.5 text-xs font-semibold text-white shadow-xs transition-all hover:shadow-md active:scale-95 disabled:cursor-not-allowed disabled:opacity-40 sm:px-4"
                    >
                        <Send class="h-4 w-4" />
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </form>
                <div class="mt-2 text-center">
                    <p class="text-[10px] text-muted-foreground/70">
                        SANS AI Assistant terhubung dengan basis data pendidikan
                        Sekolah Anak Saleh Malang.
                    </p>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
