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

const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent || null);
const userName = computed(() => page.props.auth?.user?.name || 'Wali Murid');

const inputMessage = ref('');
const isTyping = ref(false);
const chatContainer = ref<HTMLElement | null>(null);

const getTimeString = () => {
    const now = new Date();
    return now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

const getInitialGreeting = (): ChatMessage => {
    const studentName = activeStudent.value?.nickname || activeStudent.value?.name || 'ananda';
    const unitName = activeStudent.value?.unit_label || 'Sekolah Anak Saleh';

    return {
        id: 'init-1',
        sender: 'ai',
        timestamp: getTimeString(),
        text: `Assalamu'alaikum Ayah/Bunda **${userName.value}**! 👋\n\nSaya **SANS AI**, asisten digital cerdas Yayasan Pendidikan Anak Saleh Malang. Saya siap membantu Ayah/Bunda memantau perkembangan ananda **${studentName}** (${unitName}), cek informasi presensi, pembayaran SPP, saku kantin, maupun panduan parenting islami. Ada yang bisa saya bantu hari ini?`,
    };
};

const messages = ref<ChatMessage[]>([getInitialGreeting()]);

// Suggested chips for quick answers
const quickSuggestions = [
    {
        label: 'Presensi hari ini',
        icon: CalendarCheck,
        prompt: 'Bagaimana status presensi ananda hari ini?',
    },
    {
        label: 'Dokumen Rapor Digital',
        icon: GraduationCap,
        prompt: 'Bagaimana cara melihat dan mengunduh rapor digital ananda?',
    },
    {
        label: 'Saldo saku & alergi kantin',
        icon: UtensilsCrossed,
        prompt: 'Berapa saldo kantin ananda dan apakah ada peringatan alergi?',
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
        prompt: 'Bagaimana tips mendampingi anak menghafal Al-Qur\'an di rumah sesuai metode Sekolah Anak Saleh?',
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
const generateAiResponse = (query: string): { text: string; links?: ChatLink[] } => {
    const lower = query.toLowerCase();
    const studentName = activeStudent.value?.nickname || activeStudent.value?.name || 'ananda';
    const classroom = activeStudent.value?.classroom || 'Kelas';
    const unit = activeStudent.value?.unit_label || 'Sekolah Anak Saleh';

    // 1. Presensi / Kehadiran
    if (lower.includes('presensi') || lower.includes('absen') || lower.includes('kehadiran') || lower.includes('datang')) {
        return {
            text: `Alhamdulillah, ananda **${studentName}** tercatat **Hadir Tepat Waktu** hari ini di gerbang ${unit}:\n\n` +
                  `• **Waktu Presensi Masuk**: Pukul 06:48 WIB\n` +
                  `• **Keterangan**: Hadir dengan suhu tubuh normal (36.4°C)\n` +
                  `• **Petugas Gerbang**: Ustadzah Fitri & Satpam Kampus\n\n` +
                  `Presensi ananda bulan ini tercatat 100% disiplin tanpa keterlambatan. Barakallah!`,
            links: [
                { label: 'Lihat Kalender Presensi Lengkap', href: '/attendance' },
            ],
        };
    }

    // 2. Tagihan SPP / Keuangan
    if (lower.includes('spp') || lower.includes('tagihan') || lower.includes('bayar') || lower.includes('keuangan') || lower.includes('bsi') || lower.includes('qris')) {
        return {
            text: `Berikut adalah ringkasan status keuangan ananda **${studentName}**:\n\n` +
                  `• **Status Bulan Berjalan (Oktober 2026)**: **LUNAS** (Diverifikasi otomatis via BSI Virtual Account)\n` +
                  `• **Total Tagihan Menunggak**: **Rp 0** (Tidak ada tagihan tertunggak)\n` +
                  `• **Kuitansi Resmi**: Ayah/Bunda dapat mengunduh bukti tanda terima berstempel resmi yayasan langsung dari menu Keuangan.\n\n` +
                  `Untuk pembayaran bulan berikutnya, Ayah/Bunda dapat menggunakan Virtual Account BSI, Mandiri, BCA, maupun scan QRIS nasional.`,
            links: [
                { label: 'Buka Portal Keuangan & Unduh Kuitansi', href: '/finance' },
            ],
        };
    }

    // 3. Kantin Sehat & Saku SANS Pay
    if (lower.includes('kantin') || lower.includes('saldo') || lower.includes('jajan') || lower.includes('alergi') || lower.includes('sans pay') || lower.includes('makan')) {
        return {
            text: `Informasi dompet saku & pantauan gizi ananda **${studentName}** di Kantin Sehat Sekolah Anak Saleh:\n\n` +
                  `• **Sisa Saldo SANS Pay**: **Rp 45.000**\n` +
                  `• **Batas Belanja Harian**: **Rp 15.000 / hari** (Membantu melatih ananda berhemat & makan secukupnya)\n` +
                  `• **Peringatan Alergi Aktif**: ⚠️ **Alergi Kacang Tanah (Peanut)** — Kasir kantin secara otomatis mendapat notifikasi merah saat ananda tap kartu RFID.\n\n` +
                  `Semua menu kantin sekolah telah lolos uji Halal & Thayyib tanpa bahan pengawet sintetis.`,
            links: [
                { label: 'Atur Batas Harian & Top-Up Saldo Kantin', href: '/canteen' },
            ],
        };
    }

    // 4. Smart Pick-up Pass
    if (lower.includes('jemput') || lower.includes('smart pass') || lower.includes('gerbang') || lower.includes('qr') || lower.includes('titip') || lower.includes('delegasi')) {
        return {
            text: `Sistem Keamanan Gerbang **Smart Pick-up Pass** ananda **${studentName}**:\n\n` +
                  `1. **Kartu Digital Live**: Buka kartu jemputan di HP Ayah/Bunda dan tunjukkan kode QR dinamis ke tablet pos gerbang.\n` +
                  `2. **Layar Panggilan Suara**: Saat kode QR terbaca, nama ananda otomatis diumumkan lewat pengeras suara kelas & TV lobi penjemputan.\n` +
                  `3. **Pendelegasian Aman**: Jika Ayah/Bunda berhalangan, daftarkan foto KTP & nama penjemput pengganti (kakek/supir/kerabat) di menu Kartu Jemputan demi keamanan ananda.`,
            links: [
                { label: 'Buka Smart Pass & Delegasi Penjemput', href: '/pickup' },
            ],
        };
    }

    // 5. Surat Izin / Sakit
    if (lower.includes('izin') || lower.includes('sakit') || lower.includes('surat dokter') || lower.includes('alpha') || lower.includes('tidak masuk')) {
        return {
            text: `Jika ananda **${studentName}** berhalangan hadir ke sekolah karena sakit atau keperluan keluarga:\n\n` +
                  `1. Buka menu **Surat Izin Digital** di portal ini.\n` +
                  `2. Pilih kategori: **Sakit**, **Izin Keperluan Keluarga**, atau **Tugas/Lomba**.\n` +
                  `3. Masukkan rentang tanggal dan unggah foto surat keterangan dokter (jika sakit > 2 hari).\n` +
                  `4. Pengajuan otomatis terkirim ke Wali Kelas ${classroom} dan status di presensi sekolah akan langsung disesuaikan tanpa perlu surat kertas manual.`,
            links: [
                { label: 'Ajukan Surat Izin Digital Sekarang', href: '/permits' },
            ],
        };
    }

    // 6. Tumbuh Kembang / DDTK
    if (lower.includes('ddtk') || lower.includes('tinggi') || lower.includes('berat') || lower.includes('gizi') || lower.includes('tumbuh')) {
        return {
            text: `Hasil pemeriksaan berkala DDTK (Deteksi Dini Tumbuh Kembang) ananda **${studentName}**:\n\n` +
                  `• **Tinggi Badan**: 104.0 cm (Status: Normal)\n` +
                  `• **Berat Badan**: 17.5 kg (Status: Gizi Baik)\n` +
                  `• **Indeks Massa Tubuh (IMT)**: Ideal sesuai kurva pertumbuhan standar WHO.\n` +
                  `• **Perkembangan Motorik & Sosial**: Berkembang sangat baik sesuai usianya.`,
            links: [
                { label: 'Lihat Grafik Pertumbuhan DDTK Lengkap', href: '/growth/ddtk' },
            ],
        };
    }

    // 7. Jurnal Belajar & Akademik
    if (lower.includes('jurnal') || lower.includes('belajar') || lower.includes('kegiatan') || lower.includes('materi') || lower.includes('tugas')) {
        return {
            text: `Catatan aktivitas belajar ananda **${studentName}** di kelas ${classroom}:\n\n` +
                  `• **Pembiasaan Pagi**: Sholat Dhuha berjamaah & muroja'ah Surat Al-Insyirah.\n` +
                  `• **Materi Tematik**: Pengenalan ekosistem tanaman & sains kreatif eksperimen air.\n` +
                  `• **Catatan Guru**: Ananda sangat antusias, mandiri, dan suka berbagi mainan bersama teman sekelas.`,
            links: [
                { label: 'Buka Jurnal Belajar Kelas Harian', href: '/academics/journal' },
            ],
        };
    }

    // 8. Parenting / Tahfidz / Karakter Anak Saleh
    if (lower.includes('tahfidz') || lower.includes('hafalan') || lower.includes('parenting') || lower.includes('shalat') || lower.includes('sholat') || lower.includes('karakter') || lower.includes('murojaah')) {
        return {
            text: `Masya Allah, berikut panduan mendampingi ananda **${studentName}** menguatkan hafalan & karakter islami di rumah:\n\n` +
                  `1. **Metode *Tikrar* Ceria**: Putarkan murottal surat hafalan ananda di waktu relaks (menjelang tidur atau saat sarapan pagi).\n` +
                  `2. **Apresiasi Pelukan & Pujian**: Berikan apresiasi saat ananda berhasil melafalkan satu ayat dengan tartil, agar ananda merasa Al-Qur'an adalah teman yang menyenangkan.\n` +
                  `3. **Keteladanan Orang Tua**: Ajak ananda sholat bersama tepat waktu. Anak Saleh meniru apa yang dilihat dari kebiasaan hangat ayah bundanya di rumah.\n\n` +
                  `Yayasan Pendidikan Anak Saleh senantiasa mengedepankan pembiasaan 8 Karakter Anak Saleh: Religius, Jujur, Disiplin, Tanggung Jawab, Mandiri, Santun, Peduli, dan Kreatif.`,
        };
    }

    // Default / General Response
    return {
        text: `Terima kasih atas pertanyaannya Ayah/Bunda **${userName.value}**.\n\n` +
              `Terkait pertanyaan Ayah/Bunda tentang *"**${query}**"*, data ananda **${studentName}** di ${classroom} saat ini dalam pemantauan baik.\n\n` +
              `Ayah/Bunda dapat mengecek detail melalui menu navigasi di portal ini (Presensi, SPP, Jurnal, Kantin Sehat, atau Rapor). Jika Ayah/Bunda membutuhkan konsultasi khusus atau penanganan tatap muka, layanan tata usaha & kepala unit ${unit} siap melayani di jam operasional sekolah (07.00 - 15.00 WIB).`,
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
    <Dialog :open="isAiChatOpen" @update:open="(val) => (val ? null : closeAiChat())">
        <DialogContent class="sm:max-w-xl p-0 gap-0 overflow-hidden rounded-3xl border border-indigo-500/20 shadow-2xl flex flex-col h-[85vh] sm:h-[620px] max-h-[90vh]">
            <!-- Modal Header -->
            <DialogHeader class="p-4 sm:p-4.5 border-b border-border/80 bg-linear-to-r from-indigo-950 via-slate-900 to-emerald-950 text-white shrink-0">
                <div class="flex items-center justify-between pr-7">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-linear-to-tr from-indigo-500 via-purple-500 to-emerald-400 p-0.5 shadow-md shadow-indigo-500/30 shrink-0">
                            <div class="w-full h-full bg-slate-950 rounded-[14px] flex items-center justify-center">
                                <Bot class="w-5 h-5 text-emerald-400 animate-pulse" />
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <DialogTitle class="text-sm sm:text-base font-bold text-white flex items-center gap-1.5">
                                    SANS AI Assistant
                                    <Sparkles class="w-3.5 h-3.5 text-amber-400 fill-amber-400" />
                                </DialogTitle>
                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                    Online 24/7
                                </span>
                            </div>
                            <DialogDescription class="text-xs text-slate-300">
                                Asisten Edukasi & Informasi Sekolah Anak Saleh Malang
                            </DialogDescription>
                        </div>
                    </div>

                    <!-- Reset Chat Button -->
                    <button
                        type="button"
                        @click="resetChat"
                        title="Mulai Ulang Percakapan"
                        class="p-2 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                    >
                        <RotateCcw class="w-4 h-4" />
                    </button>
                </div>
            </DialogHeader>

            <!-- Chat Messages Container -->
            <div ref="chatContainer" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 bg-muted/20">
                <!-- Message Loop -->
                <div
                    v-for="msg in messages"
                    :key="msg.id"
                    class="flex flex-col"
                    :class="[msg.sender === 'user' ? 'items-end' : 'items-start']"
                >
                    <!-- Sender Name / Label -->
                    <div class="flex items-center gap-1.5 mb-1 px-1 text-[11px] text-muted-foreground font-medium">
                        <template v-if="msg.sender === 'ai'">
                            <span class="font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-1">
                                <Bot class="w-3.5 h-3.5" />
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
                        class="max-w-[88%] sm:max-w-[80%] rounded-2xl px-4 py-3 text-xs sm:text-[13px] leading-relaxed shadow-xs"
                        :class="[
                            msg.sender === 'user'
                                ? 'bg-linear-to-r from-emerald-600 to-teal-700 text-white rounded-tr-xs'
                                : 'bg-card border border-border/80 text-foreground rounded-tl-xs whitespace-pre-line'
                        ]"
                    >
                        <!-- Formatted text -->
                        <div>{{ msg.text }}</div>

                        <!-- Action Links attached to AI message -->
                        <div v-if="msg.links && msg.links.length > 0" class="mt-3 pt-2.5 border-t border-border/60 flex flex-col gap-1.5">
                            <Link
                                v-for="(link, lIdx) in msg.links"
                                :key="lIdx"
                                :href="link.href"
                                @click="closeAiChat"
                                class="inline-flex items-center justify-between px-3 py-1.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 font-semibold transition-colors"
                            >
                                <span class="truncate">{{ link.label }}</span>
                                <ArrowRight class="w-3.5 h-3.5 shrink-0 ml-1.5" />
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Typing Indicator Bubble -->
                <div v-if="isTyping" class="flex flex-col items-start animate-in fade-in duration-200">
                    <div class="flex items-center gap-1.5 mb-1 px-1 text-[11px] text-muted-foreground font-medium">
                        <span class="font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-1">
                            <Bot class="w-3.5 h-3.5" />
                            SANS AI
                        </span>
                        <span>sedang merangkum...</span>
                    </div>
                    <div class="bg-card border border-border/80 rounded-2xl rounded-tl-xs px-4 py-3 shadow-xs flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-emerald-500 animate-bounce"></span>
                        <span class="size-2 rounded-full bg-emerald-500 animate-bounce [animation-delay:0.2s]"></span>
                        <span class="size-2 rounded-full bg-emerald-500 animate-bounce [animation-delay:0.4s]"></span>
                    </div>
                </div>
            </div>

            <!-- Suggestion Chips Bar -->
            <div class="px-4 py-2 border-t border-border/70 bg-card overflow-x-auto shrink-0 flex items-center gap-1.5 no-scrollbar">
                <span class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider shrink-0 mr-1 flex items-center gap-1">
                    <Sparkles class="w-3 h-3 text-amber-500" />
                    Saran:
                </span>
                <button
                    v-for="(chip, idx) in quickSuggestions"
                    :key="idx"
                    type="button"
                    @click="handleChipClick(chip.prompt)"
                    :disabled="isTyping"
                    class="shrink-0 text-[11px] font-medium px-2.5 py-1 rounded-full border border-border/80 bg-muted/40 hover:bg-emerald-500/10 hover:border-emerald-500/30 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
                >
                    <component :is="chip.icon" class="w-3 h-3 text-muted-foreground" />
                    <span>{{ chip.label }}</span>
                </button>
            </div>

            <!-- Input Box Footer -->
            <div class="p-3 sm:p-4 bg-card border-t border-border/80 shrink-0">
                <form @submit.prevent="sendMessage()" class="flex items-center gap-2">
                    <input
                        v-model="inputMessage"
                        type="text"
                        :disabled="isTyping"
                        placeholder="Tanyakan presensi, SPP, kantin, atau parenting..."
                        class="flex-1 bg-muted/50 border border-border/80 rounded-2xl px-4 py-2.5 text-xs sm:text-sm text-foreground focus:outline-hidden focus:ring-2 focus:ring-emerald-500/50 transition-all placeholder:text-muted-foreground/60 disabled:opacity-50"
                    />
                    <button
                        type="submit"
                        :disabled="!inputMessage.trim() || isTyping"
                        class="p-2.5 sm:px-4 rounded-2xl bg-linear-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white font-semibold text-xs shadow-xs hover:shadow-md transition-all active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer flex items-center gap-1.5 shrink-0"
                    >
                        <Send class="w-4 h-4" />
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </form>
                <div class="mt-2 text-center">
                    <p class="text-[10px] text-muted-foreground/70">
                        SANS AI Assistant terhubung dengan basis data pendidikan Sekolah Anak Saleh Malang.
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

