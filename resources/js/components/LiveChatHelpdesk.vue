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
    GraduationCap,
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
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';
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
const { isAiChatOpen, openAiChat, closeAiChat, toggleAiChat } =
    useAiAssistant();

const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent || null,
);
const userName = computed(() => page.props.auth?.user?.name || 'Wali Murid');
const settings = computed(() => (page.props as any).systemSettings || {});
const helpdeskContacts = computed<HelpdeskContactItem[]>(
    () => (page.props as any).helpdeskContacts || [],
);

const activeWhatsappContact = computed(() => {
    const unit = (activeStudent.value?.unit || '').toLowerCase();
    const list = helpdeskContacts.value.filter(
        (c) => c.is_active && c.whatsapp,
    );
    const unitContact =
        list.find((c) => c.unit === unit) ||
        list.find((c) => c.unit === 'all') ||
        list[0];
    if (unitContact) {
        return {
            name: unitContact.name,
            phone: unitContact.whatsapp,
            hours:
                unitContact.service_hours ||
                settings.value.helpdesk_hours ||
                'Senin - Jumat, 07.00 - 15.30 WIB',
            url: buildWhatsappUrl(
                unitContact.whatsapp,
                `Halo ${unitContact.name}, saya butuh bantuan terkait portal wali murid.`,
            ),
        };
    }

    if (settings.value.helpdesk_whatsapp) {
        return {
            name: 'Helpdesk Layanan Sekolah',
            phone: settings.value.helpdesk_whatsapp,
            hours:
                settings.value.helpdesk_hours ||
                'Senin - Jumat, 07.00 - 15.30 WIB',
            url: buildWhatsappUrl(
                settings.value.helpdesk_whatsapp,
                'Halo Admin Sekolah Anak Saleh, saya butuh bantuan terkait portal wali murid.',
            ),
        };
    }

    return null;
});

const showGreetingBubble = ref(true);
const inputMessage = ref('');
const isTyping = ref(false);
const chatContainer = ref<HTMLElement | null>(null);

const getTimeString = () => {
    return new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
};

const getInitialGreeting = (): ChatMessage => {
    const studentName =
        activeStudent.value?.nickname || activeStudent.value?.name || 'siswa';
    const unitName =
        activeStudent.value?.unit_label || 'Sekolah Alam Anak Saleh';

    return {
        id: 'init-1',
        sender: 'bot',
        timestamp: getTimeString(),
        text: `Assalamu'alaikum Ayah/Bunda **${userName.value}**! 👋\n\nSelamat datang di **Live Chat Helpdesk ${unitName}**.\nAda yang bisa kami bantu terkait informasi **${studentName}**, presensi harian, rapor, atau layanan sekolah hari ini?`,
    };
};

const messages = ref<ChatMessage[]>([getInitialGreeting()]);

// Quick suggestions chips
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
        label: 'Ajukan surat izin',
        icon: FileText,
        prompt: 'Bagaimana cara mengajukan surat izin sakit online?',
    },
    {
        label: 'Tips hafalan tahfidz',
        icon: BookOpen,
        prompt: "Bagaimana tips mendampingi ananda menghafal Al-Qur'an di rumah?",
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
const generateBotResponse = (
    query: string,
): { text: string; links?: ChatLink[]; isWhatsApp?: boolean } => {
    const lower = query.toLowerCase();
    const studentName =
        activeStudent.value?.nickname || activeStudent.value?.name || 'ananda';
    const classroom = activeStudent.value?.classroom || 'Kelas';
    const unit = activeStudent.value?.unit_label || 'Sekolah Alam Anak Saleh';
    const waContact = activeWhatsappContact.value;

    // 1. WhatsApp Escalation
    if (
        lower.includes('whatsapp') ||
        lower.includes('wa') ||
        lower.includes('staf') ||
        lower.includes('petugas') ||
        lower.includes('admin langsung') ||
        lower.includes('hubungkan')
    ) {
        if (!waContact?.url) {
            return {
                text: 'Nomor WhatsApp helpdesk belum dikonfigurasi oleh admin. Silakan hubungi kantor Tata Usaha sekolah secara langsung.',
                isWhatsApp: true,
            };
        }

        return {
            text: `Tentu Ayah/Bunda! Jika membutuhkan penanganan khusus atau ingin berkonsultasi langsung dengan **${waContact.name}**, silakan klik tombol WhatsApp di bawah ini:\n\n• **Nomor WhatsApp**: ${waContact.phone}\n• **Jam Layanan**: ${waContact.hours}`,
            links: [{ label: `Chat ${waContact.name}`, href: waContact.url }],
            isWhatsApp: true,
        };
    }

    // 2. Presensi / Kehadiran
    if (
        lower.includes('presensi') ||
        lower.includes('absen') ||
        lower.includes('kehadiran') ||
        lower.includes('datang')
    ) {
        return {
            text: `Untuk melihat data kehadiran riil ananda **${studentName}** di ${classroom} (${unit}) sesuai catatan wali kelas, silakan buka menu **Presensi & Kehadiran**.`,
            links: [{ label: 'Lihat Presensi Lengkap', href: '/attendance' }],
        };
    }

    // 3. Rapor Digital
    if (
        lower.includes('rapor') ||
        lower.includes('unduh') ||
        lower.includes('pdf') ||
        lower.includes('nilai')
    ) {
        return {
            text: `Dokumen e-Rapor resmi ananda **${studentName}** dapat dilihat dan diunduh di menu **Rapor Digital** apabila sudah diverifikasi serta diterbitkan oleh unit sekolah.`,
            links: [{ label: 'Buka Rapor Digital', href: '/reports' }],
        };
    }

    // 4. SPP / Keuangan
    if (
        lower.includes('spp') ||
        lower.includes('tagihan') ||
        lower.includes('bayar') ||
        lower.includes('keuangan') ||
        lower.includes('bsi') ||
        lower.includes('qris')
    ) {
        return {
            text: `Informasi administrasi keuangan ananda **${studentName}** tersedia di menu **Tagihan & SPP**, atau Ayah/Bunda dapat menghubungi tim Tata Usaha / Keuangan unit ${unit}.`,
            links: [{ label: 'Buka Menu Keuangan', href: '/finance' }],
        };
    }

    // 5. Smart Pick-up Pass Penjemputan
    if (
        lower.includes('jemput') ||
        lower.includes('smart pass') ||
        lower.includes('gerbang') ||
        lower.includes('qr') ||
        lower.includes('delegasi')
    ) {
        return {
            text:
                `Sistem Keamanan Gerbang **Smart Pick-up Pass** ananda **${studentName}**:\n\n` +
                `1. Tunjukkan kode QR dinamis di aplikasi ke scanner pos gerbang.\n` +
                `2. Nama ananda otomatis diumumkan lewat pengeras suara kelas & TV lobi.\n` +
                `3. Jika berhalangan, daftarkan nama & foto penjemput pengganti di menu Kartu Jemputan demi keamanan ananda.`,
            links: [{ label: 'Buka Smart Pass & Delegasi', href: '/pickup' }],
        };
    }

    // 6. Surat Izin Sakit / Keperluan
    if (
        lower.includes('izin') ||
        lower.includes('sakit') ||
        lower.includes('surat dokter') ||
        lower.includes('tidak masuk')
    ) {
        return {
            text:
                `Jika ananda **${studentName}** berhalangan hadir ke sekolah:\n\n` +
                `1. Buka menu **Surat Izin Digital** di portal ini.\n` +
                `2. Pilih kategori (Sakit / Izin Keluarga / Lomba).\n` +
                `3. Tentukan tanggal dan unggah foto surat keterangan jika sakit > 2 hari.\n` +
                `4. Pengajuan otomatis terkirim ke Wali Kelas ${classroom} dan terdata resmi di presensi sekolah.`,
            links: [{ label: 'Ajukan Surat Izin Digital', href: '/permits' }],
        };
    }

    // 7. DDTK Tumbuh Kembang
    if (
        lower.includes('ddtk') ||
        lower.includes('tinggi') ||
        lower.includes('berat') ||
        lower.includes('tumbuh') ||
        lower.includes('gizi')
    ) {
        return {
            text: `Data pemeriksaan berkala DDTK ananda **${studentName}** dari database unit PAUD tersedia lengkap pada menu **Tumbuh Kembang**.`,
            links: [{ label: 'Lihat Data DDTK Lengkap', href: '/growth/ddtk' }],
        };
    }

    // 8. Jurnal Belajar
    if (
        lower.includes('jurnal') ||
        lower.includes('belajar') ||
        lower.includes('kegiatan') ||
        lower.includes('tugas')
    ) {
        return {
            text: `Catatan aktivitas belajar ananda **${studentName}** di kelas ${classroom} tersimpan sesuai input guru pada menu **Jurnal Belajar** (PAUD) atau **Nilai CBT** (SD/SMP).`,
            links: [
                {
                    label: 'Buka Jurnal Belajar Kelas',
                    href: '/academics/journal',
                },
            ],
        };
    }

    // Default Response
    return {
        text:
            `Terima kasih atas pertanyaannya Ayah/Bunda **${userName.value}**.\n\n` +
            `Terkait *"**${query}**"*, Ayah/Bunda dapat mengecek langsung melalui menu navigasi di portal (Presensi, Surat Izin, Penjemputan, Jurnal/Nilai, atau Rapor).\n\n` +
            `Jika membutuhkan bantuan lebih lanjut, tim Helpdesk Layanan ${unit} siap melayani.`,
        links: waContact?.url
            ? [{ label: `Chat ${waContact.name}`, href: waContact.url }]
            : undefined,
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
        class="pointer-events-none fixed right-4 bottom-20 z-40 flex flex-col items-end select-none sm:right-6 sm:bottom-6"
    >
        <!-- Floating Trigger Helpdesk (Hanya Ikon Melayang Tanpa Badge Kotak) -->
        <button
            type="button"
            @click="handleOpenChat"
            class="group pointer-events-auto relative flex size-11 cursor-pointer items-center justify-center rounded-full border border-border/80 bg-card/95 text-emerald-600 shadow-lg backdrop-blur-xs transition-all duration-200 hover:scale-110 hover:bg-card hover:text-emerald-700 active:scale-95 dark:text-emerald-400 dark:hover:text-emerald-300"
            aria-label="Buka Live Chat Helpdesk"
            title="Pusat Bantuan & Layanan Sekolah"
        >
            <MessageCircle
                class="size-5 transition-transform group-hover:scale-110"
            />
            <!-- Online Pulse Dot -->
            <span class="absolute top-0 right-0 flex size-2.5">
                <span
                    class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"
                ></span>
                <span
                    class="relative inline-flex size-2.5 rounded-full bg-emerald-500"
                ></span>
            </span>
        </button>
    </div>

    <!-- 2. KONDISI TERBUKA: FLOATING LIVE CHAT WINDOW (Ala Intercom / Crisp Chatbot) -->
    <div
        v-else
        class="fixed right-4 bottom-20 z-50 flex h-[520px] max-h-[85vh] w-[calc(100vw-2rem)] animate-in flex-col overflow-hidden rounded-3xl border border-border/80 bg-background shadow-2xl duration-200 slide-in-from-bottom-5 fade-in sm:right-6 sm:bottom-6 sm:h-[560px] sm:w-[380px]"
    >
        <!-- Header Live Chat -->
        <div
            class="flex shrink-0 items-center justify-between border-b border-white/10 bg-slate-950 p-3.5 text-white sm:p-4"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <div
                    class="relative flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs"
                >
                    <Headphones class="size-4.5" />
                    <span
                        class="absolute -top-0.5 -right-0.5 size-2 rounded-full bg-emerald-400 ring-2 ring-slate-950"
                    ></span>
                </div>
                <div class="min-w-0">
                    <div
                        class="flex items-center gap-1.5 truncate text-xs leading-tight font-bold text-white sm:text-sm"
                    >
                        <span>Helpdesk Layanan Sekolah</span>
                    </div>
                    <div
                        class="mt-0.5 flex items-center gap-1 text-[10px] text-emerald-300/90"
                    >
                        <span
                            class="size-1.5 rounded-full bg-emerald-400"
                        ></span>
                        <span>Online • Bantuan & Informasi</span>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1">
                <button
                    type="button"
                    @click="resetChat"
                    class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-white/10 hover:text-white"
                    title="Mulai Ulang Percakapan"
                >
                    <RotateCcw class="size-3.5" />
                </button>
                <button
                    type="button"
                    @click="closeAiChat"
                    class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-white/10 hover:text-white"
                    title="Tutup / Kecilkan Chat"
                >
                    <Minus class="size-4" />
                </button>
            </div>
        </div>

        <!-- Body Percakapan Live Chat -->
        <div
            ref="chatContainer"
            class="flex-1 space-y-3.5 overflow-y-auto bg-muted/15 p-3.5 text-xs"
        >
            <!-- Bubble Messages -->
            <div
                v-for="msg in messages"
                :key="msg.id"
                :class="[
                    'flex gap-2.5',
                    msg.sender === 'user' ? 'justify-end' : 'justify-start',
                ]"
            >
                <!-- Bot Avatar -->
                <div
                    v-if="msg.sender === 'bot'"
                    class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-2xs"
                >
                    <Headphones class="size-3.5" />
                </div>

                <!-- Message Box -->
                <div
                    :class="[
                        'max-w-[85%] space-y-2 rounded-2xl p-3 leading-relaxed shadow-2xs',
                        msg.sender === 'user'
                            ? 'rounded-br-xs bg-primary text-primary-foreground'
                            : 'rounded-bl-xs border border-border/80 bg-card text-foreground',
                    ]"
                >
                    <!-- Text Formatting -->
                    <div class="text-xs font-normal whitespace-pre-line">
                        {{ msg.text }}
                    </div>

                    <!-- Action Links (Jika ada rekomendasi menu) -->
                    <div
                        v-if="msg.links && msg.links.length > 0"
                        class="space-y-1 pt-1.5"
                    >
                        <template v-for="(lnk, idx) in msg.links" :key="idx">
                            <!-- External Link (misal WhatsApp) -->
                            <a
                                v-if="lnk.href.startsWith('http')"
                                :href="lnk.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-between gap-1.5 rounded-lg border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 transition-colors hover:bg-emerald-500/20 dark:text-emerald-400"
                            >
                                <span class="flex items-center gap-1.5">
                                    <MessageCircle
                                        class="size-3 text-emerald-600"
                                    />
                                    <span>{{ lnk.label }}</span>
                                </span>
                                <ExternalLink class="size-3" />
                            </a>

                            <!-- Internal Page Link -->
                            <Link
                                v-else
                                :href="lnk.href"
                                @click="closeAiChat"
                                class="inline-flex w-full items-center justify-between gap-1.5 rounded-lg border border-primary/20 bg-primary/10 px-2.5 py-1 text-[11px] font-semibold text-primary transition-colors hover:bg-primary/15"
                            >
                                <span>{{ lnk.label }}</span>
                                <ArrowRight class="size-3" />
                            </Link>
                        </template>
                    </div>

                    <div
                        :class="[
                            'pt-0.5 text-right text-[9px]',
                            msg.sender === 'user'
                                ? 'text-primary-foreground/70'
                                : 'text-muted-foreground',
                        ]"
                    >
                        {{ msg.timestamp }}
                    </div>
                </div>
            </div>

            <!-- Typing Indicator Animation -->
            <div
                v-if="isTyping"
                class="flex items-center gap-2 text-muted-foreground"
            >
                <div
                    class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-2xs"
                >
                    <Headphones class="size-3.5" />
                </div>
                <div
                    class="flex items-center gap-1 rounded-xl border border-border/80 bg-card p-2.5 shadow-2xs"
                >
                    <span
                        class="size-1.5 animate-bounce rounded-full bg-emerald-500"
                    ></span>
                    <span
                        class="size-1.5 animate-bounce rounded-full bg-emerald-500 delay-100"
                    ></span>
                    <span
                        class="size-1.5 animate-bounce rounded-full bg-emerald-500 delay-200"
                    ></span>
                </div>
            </div>
        </div>

        <!-- Footer Input & WhatsApp Escalation -->
        <div class="shrink-0 space-y-2 border-t border-border/80 bg-card p-3">
            <form
                @submit.prevent="sendMessage()"
                class="flex items-center gap-1.5"
            >
                <input
                    type="text"
                    v-model="inputMessage"
                    placeholder="Ketik pertanyaan atau kendala..."
                    class="h-9 flex-1 rounded-xl border border-border/80 bg-background px-3 text-xs font-medium focus:ring-1 focus:ring-primary focus:outline-none"
                    :disabled="isTyping"
                />
                <button
                    type="submit"
                    :disabled="!inputMessage.trim() || isTyping"
                    class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-xs transition-all hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-40"
                    title="Kirim Pesan"
                >
                    <Send class="size-4" />
                </button>
            </form>

            <!-- Quick WhatsApp Link Escalation -->
            <div
                v-if="activeWhatsappContact?.url"
                class="flex items-center justify-between border-t border-border/40 px-0.5 pt-0.5 text-[10px] text-muted-foreground"
            >
                <span>Butuh bicara langsung dengan staf?</span>
                <a
                    :href="activeWhatsappContact.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center gap-1 font-bold text-emerald-600 hover:underline dark:text-emerald-400"
                >
                    <MessageCircle class="size-3" />
                    <span>WhatsApp Helpdesk</span>
                </a>
            </div>
        </div>
    </div>
</template>
