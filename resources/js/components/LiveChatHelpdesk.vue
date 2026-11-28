<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    CalendarCheck,
    CheckCircle2,
    CreditCard,
    ExternalLink,
    FileText,
    Headphones,
    HeartPulse,
    MessageCircle,
    Minus,
    QrCode,
    RotateCcw,
    Send,
    Sparkles,
    UtensilsCrossed,
    X,
} from '@lucide/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useAiAssistant } from '@/composables/useAiAssistant';
import type { Auth, Student } from '@/types';

interface ChatLink {
    label: string;
    href: string;
}

interface ChatMessage {
    id: string;
    sender: 'user' | 'bot';
    text: string;
    timestamp: string;
    links?: ChatLink[];
    isWhatsApp?: boolean;
}

const page = usePage<{ auth: Auth }>();
const { isAiChatOpen, openAiChat, closeAiChat, toggleAiChat } = useAiAssistant();

const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent || null);
const userName = computed(() => page.props.auth?.user?.name || 'Wali Murid');
const settings = computed(() => (page.props as any).systemSettings || {});

const showGreetingBubble = ref(true);
const inputMessage = ref('');
const isTyping = ref(false);
const chatContainer = ref<HTMLElement | null>(null);

const getTimeString = () => {
    return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

const getInitialGreeting = (): ChatMessage => {
    const studentName = activeStudent.value?.nickname || activeStudent.value?.name || 'ananda';
    const unitName = activeStudent.value?.unit_label || 'Sekolah Alam Anak Saleh';

    return {
        id: 'init-1',
        sender: 'bot',
        timestamp: getTimeString(),
        text: `Assalamu'alaikum Ayah/Bunda **${userName.value}**! 👋\n\nSelamat datang di **Live Chat Helpdesk ${unitName}**.\nAda yang bisa kami bantu terkait informasi ananda **${studentName}**, presensi harian, SPP, kantin, atau layanan sekolah hari ini?`,
    };
};

const messages = ref<ChatMessage[]>([getInitialGreeting()]);

// Quick suggestions chips
const quickSuggestions = [
    {
        label: 'Presensi hari ini',
        icon: CalendarCheck,
        prompt: 'Bagaimana status presensi ananda hari ini?',
    },
    {
        label: 'Status tagihan SPP',
        icon: CreditCard,
        prompt: 'Bagaimana status tagihan SPP dan riwayat pembayaran?',
    },
    {
        label: 'Saldo saku kantin',
        icon: UtensilsCrossed,
        prompt: 'Berapa saldo kantin ananda dan apakah ada peringatan alergi?',
    },
    {
        label: 'Smart Pass penjemputan',
        icon: QrCode,
        prompt: 'Bagaimana cara menggunakan Smart Pick-up Pass di gerbang sekolah?',
    },
    {
        label: 'Ajukan surat izin',
        icon: FileText,
        prompt: 'Bagaimana cara mengajukan surat izin sakit online?',
    },
    {
        label: 'Tips hafalan tahfidz',
        icon: BookOpen,
        prompt: 'Bagaimana tips mendampingi ananda menghafal Al-Qur\'an di rumah?',
    },
    {
        label: 'Chat WhatsApp CS',
        icon: MessageCircle,
        prompt: 'Hubungkan saya dengan staf helpdesk via WhatsApp',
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

// Response logic based on student and school context
const generateBotResponse = (query: string): { text: string; links?: ChatLink[]; isWhatsApp?: boolean } => {
    const lower = query.toLowerCase();
    const studentName = activeStudent.value?.nickname || activeStudent.value?.name || 'ananda';
    const classroom = activeStudent.value?.classroom || 'Kelas';
    const unit = activeStudent.value?.unit_label || 'Sekolah Alam Anak Saleh';
    const waNumber = settings.value.helpdesk_whatsapp ? settings.value.helpdesk_whatsapp.replace(/[^0-9]/g, '') : '6281234567890';

    // 1. WhatsApp Escalation
    if (lower.includes('whatsapp') || lower.includes('wa') || lower.includes('staf') || lower.includes('petugas') || lower.includes('admin langsung') || lower.includes('hubungkan')) {
        return {
            text: `Tentu Ayah/Bunda! Jika membutuhkan penanganan khusus atau ingin berkonsultasi langsung dengan tim Helpdesk Layanan Sekolah, silakan klik tombol WhatsApp di bawah ini:\n\n• **Nomor WhatsApp**: +${waNumber}\n• **Jam Layanan**: Senin - Jumat, 07.00 - 15.30 WIB`,
            links: [
                { label: 'Buka Chat WhatsApp Layanan', href: `https://wa.me/${waNumber}?text=Halo%20Admin%20Sekolah%20Anak%20Saleh,%20saya%20butuh%20bantuan%20terkait%20portal%20wali%20murid` },
            ],
            isWhatsApp: true,
        };
    }

    // 2. Presensi / Kehadiran
    if (lower.includes('presensi') || lower.includes('absen') || lower.includes('kehadiran') || lower.includes('datang')) {
        return {
            text: `Alhamdulillah, ananda **${studentName}** tercatat **Hadir Tepat Waktu** hari ini di gerbang ${unit}:\n\n` +
                  `• **Waktu Presensi**: 06:48 WIB\n` +
                  `• **Keterangan**: Hadir dengan suhu tubuh normal (36.4°C)\n` +
                  `• **Disiplin Bulan Ini**: 100% tepat waktu tanpa keterlambatan.`,
            links: [
                { label: 'Lihat Presensi Lengkap', href: '/attendance' },
            ],
        };
    }

    // 3. SPP / Keuangan
    if (lower.includes('spp') || lower.includes('tagihan') || lower.includes('bayar') || lower.includes('keuangan') || lower.includes('bsi') || lower.includes('qris')) {
        return {
            text: `Berikut status administrasi keuangan ananda **${studentName}**:\n\n` +
                  `• **Bulan Berjalan**: **LUNAS** (Diverifikasi otomatis via Virtual Account)\n` +
                  `• **Tagihan Menunggak**: **Rp 0** (Tidak ada tunggakan)\n` +
                  `• **Kuitansi Digital**: Ayah/Bunda dapat mengunduh bukti tanda terima berstempel resmi yayasan dari menu Keuangan.`,
            links: [
                { label: 'Buka Menu Keuangan & Kuitansi', href: '/finance' },
            ],
        };
    }

    // 4. Kantin Sehat & Saldo SANS Pay
    if (lower.includes('kantin') || lower.includes('saldo') || lower.includes('jajan') || lower.includes('alergi') || lower.includes('makan')) {
        return {
            text: `Informasi dompet saku & pantauan gizi ananda **${studentName}** di Kantin Sehat:\n\n` +
                  `• **Sisa Saldo Saku**: **Rp 45.000**\n` +
                  `• **Batas Belanja Harian**: **Rp 15.000 / hari**\n` +
                  `• **Peringatan Alergi Aktif**: ⚠️ **Alergi Kacang Tanah (Peanut)** — Kasir kantin otomatis mendapat notifikasi merah saat ananda tap kartu RFID.`,
            links: [
                { label: 'Atur Batas & Saldo Kantin', href: '/canteen' },
            ],
        };
    }

    // 5. Smart Pick-up Pass Penjemputan
    if (lower.includes('jemput') || lower.includes('smart pass') || lower.includes('gerbang') || lower.includes('qr') || lower.includes('delegasi')) {
        return {
            text: `Sistem Keamanan Gerbang **Smart Pick-up Pass** ananda **${studentName}**:\n\n` +
                  `1. Tunjukkan kode QR dinamis di aplikasi ke scanner pos gerbang.\n` +
                  `2. Nama ananda otomatis diumumkan lewat pengeras suara kelas & TV lobi.\n` +
                  `3. Jika berhalangan, daftarkan nama & foto penjemput pengganti di menu Kartu Jemputan demi keamanan ananda.`,
            links: [
                { label: 'Buka Smart Pass & Delegasi', href: '/pickup' },
            ],
        };
    }

    // 6. Surat Izin Sakit / Keperluan
    if (lower.includes('izin') || lower.includes('sakit') || lower.includes('surat dokter') || lower.includes('tidak masuk')) {
        return {
            text: `Jika ananda **${studentName}** berhalangan hadir ke sekolah:\n\n` +
                  `1. Buka menu **Surat Izin Digital** di portal ini.\n` +
                  `2. Pilih kategori (Sakit / Izin Keluarga / Lomba).\n` +
                  `3. Tentukan tanggal dan unggah foto surat keterangan jika sakit > 2 hari.\n` +
                  `4. Pengajuan otomatis terkirim ke Wali Kelas ${classroom} dan terdata resmi di presensi sekolah.`,
            links: [
                { label: 'Ajukan Surat Izin Digital', href: '/permits' },
            ],
        };
    }

    // 7. DDTK Tumbuh Kembang
    if (lower.includes('ddtk') || lower.includes('tinggi') || lower.includes('berat') || lower.includes('tumbuh') || lower.includes('gizi')) {
        return {
            text: `Hasil pemeriksaan berkala DDTK ananda **${studentName}**:\n\n` +
                  `• **Tinggi Badan**: 104.0 cm (Normal)\n` +
                  `• **Berat Badan**: 17.5 kg (Gizi Baik)\n` +
                  `• **IMT / WHO**: Ideal sesuai standar kurva pertumbuhan WHO.`,
            links: [
                { label: 'Lihat Grafik DDTK Lengkap', href: '/growth/ddtk' },
            ],
        };
    }

    // 8. Jurnal Belajar
    if (lower.includes('jurnal') || lower.includes('belajar') || lower.includes('kegiatan') || lower.includes('tugas')) {
        return {
            text: `Catatan aktivitas harian ananda **${studentName}** di kelas ${classroom}:\n\n` +
                  `• **Pembiasaan**: Sholat Dhuha berjamaah & muroja'ah hafalan surat harian.\n` +
                  `• **Materi**: Eksplorasi sains bahan alam & pengenalan ekosistem tanaman.\n` +
                  `• **Catatan Guru**: Ananda sangat mandiri dan ceria dalam sesi kerja kelompok.`,
            links: [
                { label: 'Buka Jurnal Belajar Kelas', href: '/academics/journal' },
            ],
        };
    }

    // Default Response
    return {
        text: `Terima kasih atas pertanyaannya Ayah/Bunda **${userName.value}**.\n\n` +
              `Terkait *"**${query}**"*, Ayah/Bunda dapat mengecek langsung melalui menu navigasi di portal (Presensi, SPP, Jurnal, Rapor, atau Kantin).\n\n` +
              `Jika membutuhkan bantuan lebih lanjut, tim Helpdesk Layanan ${unit} siap melayani di jam kerja (07.00 - 15.30 WIB).`,
        links: [
            { label: 'Chat WhatsApp Petugas', href: `https://wa.me/${waNumber}?text=Halo%20Admin%20Sekolah%20Anak%20Saleh,%20saya%20butuh%20bantuan%20terkait%20portal%20wali%20murid` },
        ],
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

    // Response delay simulation
    setTimeout(() => {
        const response = generateBotResponse(text);
        messages.value.push({
            id: 'bot-' + Date.now(),
            sender: 'bot',
            text: response.text,
            timestamp: getTimeString(),
            links: response.links,
            isWhatsApp: response.isWhatsApp,
        });
        isTyping.value = false;
        scrollToBottom();
    }, 450);
};

const handleChipClick = (prompt: string) => {
    sendMessage(prompt);
};

const handleOpenChat = () => {
    showGreetingBubble.value = false;
    openAiChat();
};

watch(isAiChatOpen, (isOpen) => {
    if (isOpen) {
        scrollToBottom();
    }
});
</script>

<template>
    <!-- 1. KONDISI TERTUTUP: FLOATING BUBBLE BUTTON "Helpdesk" -->
    <div
        v-if="!isAiChatOpen"
        class="fixed bottom-20 right-4 sm:bottom-6 sm:right-6 z-40 flex flex-col items-end select-none pointer-events-none"
    >
        <!-- Mini Greeting Speech Bubble -->
        <div
            v-if="showGreetingBubble"
            class="pointer-events-auto mb-2 max-w-[210px] sm:max-w-[230px] rounded-2xl bg-card border border-border shadow-xl p-2.5 animate-in fade-in slide-in-from-bottom-2 duration-300 relative group"
        >
            <div class="flex items-start gap-2">
                <span class="text-sm">👋</span>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-bold text-foreground leading-tight">
                        Butuh Bantuan?
                    </p>
                    <p class="text-[10px] text-muted-foreground leading-snug mt-0.5">
                        Tanyakan info presensi, SPP, atau bantuan ke Helpdesk.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showGreetingBubble = false"
                    class="p-0.5 rounded-full hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                    title="Tutup pesan"
                >
                    <X class="w-3 h-3" />
                </button>
            </div>
            <!-- Bubble pointer -->
            <div class="absolute -bottom-1.5 right-6 w-3 h-3 bg-card border-r border-b border-border rotate-45"></div>
        </div>

        <!-- Floating Action Button (FAB) Helpdesk -->
        <button
            type="button"
            @click="handleOpenChat"
            class="pointer-events-auto group relative flex items-center gap-2 px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white shadow-xl hover:shadow-2xl hover:shadow-emerald-600/30 ring-2 ring-white/20 transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer"
            aria-label="Buka Live Chat Helpdesk"
        >
            <div class="relative flex items-center justify-center shrink-0">
                <Headphones class="size-4.5" />
                <!-- Online Pulse Dot -->
                <span class="absolute -top-1 -right-1 flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-300 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-300"></span>
                </span>
            </div>

            <span class="text-xs font-bold tracking-tight">Helpdesk</span>
        </button>
    </div>

    <!-- 2. KONDISI TERBUKA: FLOATING LIVE CHAT WINDOW (Ala Intercom / Crisp Chatbot) -->
    <div
        v-else
        class="fixed bottom-20 right-4 sm:bottom-6 sm:right-6 z-50 w-[calc(100vw-2rem)] sm:w-[380px] h-[520px] sm:h-[560px] max-h-[85vh] rounded-3xl shadow-2xl border border-border/80 bg-background overflow-hidden flex flex-col animate-in fade-in slide-in-from-bottom-5 duration-200"
    >
        <!-- Header Live Chat -->
        <div class="p-3.5 sm:p-4 bg-slate-950 text-white border-b border-white/10 shrink-0 flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="size-9 rounded-xl bg-emerald-600 flex items-center justify-center text-white shrink-0 shadow-xs relative">
                    <Headphones class="size-4.5" />
                    <span class="absolute -top-0.5 -right-0.5 size-2 rounded-full bg-emerald-400 ring-2 ring-slate-950"></span>
                </div>
                <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-bold text-white truncate flex items-center gap-1.5 leading-tight">
                        <span>Helpdesk Layanan Sekolah</span>
                    </div>
                    <div class="text-[10px] text-emerald-300/90 flex items-center gap-1 mt-0.5">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        <span>Online • Bantuan & Informasi</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <button
                    type="button"
                    @click="resetChat"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                    title="Mulai Ulang Percakapan"
                >
                    <RotateCcw class="size-3.5" />
                </button>
                <button
                    type="button"
                    @click="closeAiChat"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                    title="Tutup / Kecilkan Chat"
                >
                    <Minus class="size-4" />
                </button>
            </div>
        </div>

        <!-- Body Percakapan Live Chat -->
        <div ref="chatContainer" class="flex-1 overflow-y-auto p-3.5 space-y-3.5 text-xs bg-muted/15">
            <!-- Bubble Messages -->
            <div
                v-for="msg in messages"
                :key="msg.id"
                :class="['flex gap-2.5', msg.sender === 'user' ? 'justify-end' : 'justify-start']"
            >
                <!-- Bot Avatar -->
                <div
                    v-if="msg.sender === 'bot'"
                    class="size-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-2xs"
                >
                    <Headphones class="size-3.5" />
                </div>

                <!-- Message Box -->
                <div
                    :class="[
                        'rounded-2xl p-3 max-w-[85%] space-y-2 shadow-2xs leading-relaxed',
                        msg.sender === 'user'
                            ? 'bg-primary text-primary-foreground rounded-br-xs'
                            : 'bg-card border border-border/80 text-foreground rounded-bl-xs'
                    ]"
                >
                    <!-- Text Formatting -->
                    <div class="whitespace-pre-line text-xs font-normal">
                        {{ msg.text }}
                    </div>

                    <!-- Action Links (Jika ada rekomendasi menu) -->
                    <div v-if="msg.links && msg.links.length > 0" class="pt-1.5 space-y-1">
                        <template v-for="(lnk, idx) in msg.links" :key="idx">
                            <!-- External Link (misal WhatsApp) -->
                            <a
                                v-if="lnk.href.startsWith('http')"
                                :href="lnk.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 font-semibold text-[11px] border border-emerald-500/20 transition-colors w-full justify-between"
                            >
                                <span class="flex items-center gap-1.5">
                                    <MessageCircle class="size-3 text-emerald-600" />
                                    <span>{{ lnk.label }}</span>
                                </span>
                                <ExternalLink class="size-3" />
                            </a>

                            <!-- Internal Page Link -->
                            <Link
                                v-else
                                :href="lnk.href"
                                @click="closeAiChat"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-primary/10 hover:bg-primary/15 text-primary font-semibold text-[11px] border border-primary/20 transition-colors w-full justify-between"
                            >
                                <span>{{ lnk.label }}</span>
                                <ArrowRight class="size-3" />
                            </Link>
                        </template>
                    </div>

                    <div
                        :class="[
                            'text-[9px] text-right pt-0.5',
                            msg.sender === 'user' ? 'text-primary-foreground/70' : 'text-muted-foreground'
                        ]"
                    >
                        {{ msg.timestamp }}
                    </div>
                </div>
            </div>

            <!-- Typing Indicator Animation -->
            <div v-if="isTyping" class="flex items-center gap-2 text-muted-foreground">
                <div class="size-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
                    <Headphones class="size-3.5" />
                </div>
                <div class="p-2.5 rounded-xl bg-card border border-border/80 flex items-center gap-1 shadow-2xs">
                    <span class="size-1.5 rounded-full bg-emerald-500 animate-bounce"></span>
                    <span class="size-1.5 rounded-full bg-emerald-500 animate-bounce delay-100"></span>
                    <span class="size-1.5 rounded-full bg-emerald-500 animate-bounce delay-200"></span>
                </div>
            </div>

            <!-- Quick Action Chips (Muncul di awal percakapan) -->
            <div v-if="messages.length <= 2 && !isTyping" class="pt-2 space-y-1.5">
                <div class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider px-1">
                    Topik Bantuan Populer:
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="(chip, index) in quickSuggestions"
                        :key="index"
                        type="button"
                        @click="handleChipClick(chip.prompt)"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-card hover:bg-muted border border-border/80 text-[11px] font-medium text-foreground transition-colors cursor-pointer shadow-2xs"
                    >
                        <component :is="chip.icon" class="size-3 text-emerald-600 shrink-0" />
                        <span>{{ chip.label }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer Input & WhatsApp Escalation -->
        <div class="p-3 border-t border-border/80 bg-card space-y-2 shrink-0">
            <form @submit.prevent="sendMessage()" class="flex items-center gap-1.5">
                <input
                    type="text"
                    v-model="inputMessage"
                    placeholder="Ketik pertanyaan atau kendala..."
                    class="flex-1 h-9 px-3 rounded-xl border border-border/80 bg-background text-xs font-medium focus:ring-1 focus:ring-primary focus:outline-none"
                    :disabled="isTyping"
                />
                <button
                    type="submit"
                    :disabled="!inputMessage.trim() || isTyping"
                    class="h-9 w-9 rounded-xl bg-primary hover:bg-primary/90 text-primary-foreground flex items-center justify-center transition-all disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer shrink-0 shadow-xs"
                    title="Kirim Pesan"
                >
                    <Send class="size-4" />
                </button>
            </form>

            <!-- Quick WhatsApp Link Escalation -->
            <div class="flex items-center justify-between text-[10px] text-muted-foreground px-0.5 pt-0.5 border-t border-border/40">
                <span>Butuh bicara langsung dengan staf?</span>
                <a
                    :href="'https://wa.me/' + (settings.helpdesk_whatsapp ? settings.helpdesk_whatsapp.replace(/[^0-9]/g, '') : '6281234567890') + '?text=Halo%20Admin%20Sekolah%20Anak%20Saleh,%20saya%20butuh%20bantuan%20terkait%20portal%20wali%20murid'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-bold text-emerald-600 dark:text-emerald-400 hover:underline flex items-center gap-1"
                >
                    <MessageCircle class="size-3" />
                    <span>WhatsApp Helpdesk</span>
                </a>
            </div>
        </div>
    </div>
</template>
