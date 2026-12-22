<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    PhoneCall,
    MessageCircle,
    Plus,
    Edit2,
    Trash2,
    Save,
    Clock,
    Building2,
    CheckCircle2,
    XCircle,
    ExternalLink,
    ShieldCheck,
    Lock,
    Search,
    X,
} from '@lucide/vue';
import ModernSelect from '@/components/ModernSelect.vue';
import { Button } from '@/components/ui/button';
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';

interface SchoolUnitOption {
    id: number;
    slug: string;
    name: string;
    short_name: string;
}

interface PrimaryHelpdesk {
    helpdesk_whatsapp?: string | null;
    helpdesk_hours?: string | null;
    foundation_phone?: string | null;
    foundation_email?: string | null;
}

interface PortalContact {
    unit: string;
    contact_whatsapp?: string | null;
    contact_email?: string | null;
}

interface Props {
    isSuperAdmin: boolean;
    userUnit?: string | null;
    contacts: HelpdeskContactItem[];
    schoolUnits: SchoolUnitOption[];
    primaryHelpdesk: PrimaryHelpdesk;
    portalContacts: Record<string, PortalContact>;
    unitFilter: string;
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Panel', href: '/admin/dashboard' },
            { title: 'Kontak & Helpdesk', href: '/admin/helpdesk-contacts' },
        ],
    },
});

const categoryOptions = [
    { value: 'helpdesk', label: 'Helpdesk Portal & Akun' },
    { value: 'tata_usaha', label: 'Tata Usaha / Admin Unit' },
    { value: 'keuangan', label: 'Keuangan & SPP' },
    { value: 'penjemputan', label: 'Penjemputan & Gerbang' },
    { value: 'lainnya', label: 'Layanan Lainnya' },
];

const categoryLabel = (val: string) =>
    categoryOptions.find((c) => c.value === val)?.label || val;

const unitLabel = (val: string) => {
    if (val === 'all') return 'Semua Unit';
    return val.toUpperCase();
};

// Form Kontak Utama (Helpdesk Pusat + Kontak Per Unit)
const unitContactsInitial: Record<
    string,
    { contact_whatsapp: string; contact_email: string }
> = {};
Object.entries(props.portalContacts || {}).forEach(([u, item]) => {
    unitContactsInitial[u] = {
        contact_whatsapp: item?.contact_whatsapp || '',
        contact_email: item?.contact_email || '',
    };
});

const currentUnitKey = (props.userUnit || 'sd').toLowerCase();
const primaryForm = useForm({
    helpdesk_whatsapp: props.primaryHelpdesk.helpdesk_whatsapp || '',
    helpdesk_hours: props.primaryHelpdesk.helpdesk_hours || '',
    foundation_phone: props.primaryHelpdesk.foundation_phone || '',
    foundation_email: props.primaryHelpdesk.foundation_email || '',
    unit_contacts: unitContactsInitial,
    contact_whatsapp:
        props.portalContacts[currentUnitKey]?.contact_whatsapp || '',
    contact_email: props.portalContacts[currentUnitKey]?.contact_email || '',
});

const savePrimaryContacts = () => {
    primaryForm.put('/admin/helpdesk-contacts/primary', {
        preserveScroll: true,
    });
};

// Filter tabel daftar kontak tambahan
const searchQuery = ref('');
const selectedUnitFilter = ref(props.unitFilter || 'all_filter');

const filteredContacts = computed(() => {
    const q = searchQuery.value.toLowerCase().trim();
    return props.contacts.filter((c) => {
        if (
            props.isSuperAdmin &&
            selectedUnitFilter.value !== 'all_filter' &&
            c.unit !== selectedUnitFilter.value
        ) {
            return false;
        }
        if (!q) return true;
        return (
            c.name.toLowerCase().includes(q) ||
            c.whatsapp.toLowerCase().includes(q) ||
            categoryLabel(c.category).toLowerCase().includes(q) ||
            (c.description && c.description.toLowerCase().includes(q))
        );
    });
});

// Modal CRUD Tambah / Edit Nomor Layanan
const isModalOpen = ref(false);
const editingContact = ref<HelpdeskContactItem | null>(null);

const contactForm = useForm({
    name: '',
    category: 'helpdesk',
    unit: props.isSuperAdmin ? 'all' : props.userUnit || 'sd',
    whatsapp: '',
    service_hours: '',
    description: '',
    show_on_login: false,
    is_active: true,
    order: 0,
});

const openCreateModal = () => {
    editingContact.value = null;
    contactForm.reset();
    contactForm.category = 'helpdesk';
    contactForm.unit = props.isSuperAdmin ? 'all' : props.userUnit || 'sd';
    contactForm.show_on_login = false;
    contactForm.is_active = true;
    contactForm.order = props.contacts.length + 1;
    isModalOpen.value = true;
};

const openEditModal = (item: HelpdeskContactItem) => {
    editingContact.value = item;
    contactForm.name = item.name;
    contactForm.category = item.category;
    contactForm.unit = item.unit;
    contactForm.whatsapp = item.whatsapp;
    contactForm.service_hours = item.service_hours || '';
    contactForm.description = item.description || '';
    contactForm.show_on_login = Boolean(item.show_on_login);
    contactForm.is_active = Boolean(item.is_active);
    contactForm.order = item.order ?? 0;
    isModalOpen.value = true;
};

const submitContact = () => {
    if (editingContact.value) {
        contactForm.put(`/admin/helpdesk-contacts/${editingContact.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    } else {
        contactForm.post('/admin/helpdesk-contacts', {
            preserveScroll: true,
            onSuccess: () => {
                isModalOpen.value = false;
                contactForm.reset();
            },
        });
    }
};

const deleteContact = (item: HelpdeskContactItem) => {
    if (confirm(`Hapus kontak layanan "${item.name}" (${item.whatsapp})?`)) {
        router.delete(`/admin/helpdesk-contacts/${item.id}`, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Kontak & Helpdesk Layanan" />

    <div class="w-full flex-1 space-y-6 p-4 font-sans sm:p-6 lg:p-8">
        <!-- Header -->
        <div
            class="flex flex-col justify-between gap-4 border-b border-border/60 pb-4 sm:flex-row sm:items-center"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600"
                    >
                        <PhoneCall class="size-5" />
                    </div>
                    <h1
                        class="text-xl font-bold tracking-tight text-foreground sm:text-2xl"
                    >
                        Kontak & Helpdesk Layanan
                    </h1>
                </div>
                <p class="text-xs text-muted-foreground sm:text-sm">
                    Kelola nomor WhatsApp helpdesk login, call center yayasan,
                    dan daftar nomor layanan setiap unit sekolah.
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2.5">
                <span
                    v-if="isSuperAdmin"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-purple-500/20 bg-purple-500/10 px-3 py-1.5 text-xs font-bold text-purple-700 dark:text-purple-300"
                >
                    <ShieldCheck class="size-3.5" />
                    Super Admin
                </span>
                <span
                    v-else
                    class="inline-flex items-center gap-1.5 rounded-xl border border-blue-500/20 bg-blue-500/10 px-3 py-1.5 text-xs font-bold text-blue-700 uppercase dark:text-blue-300"
                >
                    <Lock class="size-3.5" />
                    Admin {{ userUnit }}
                </span>

                <Button
                    type="button"
                    @click="openCreateModal"
                    class="flex h-9 cursor-pointer items-center gap-1.5 rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-xs"
                >
                    <Plus class="size-4" />
                    <span>Tambah Nomor Layanan</span>
                </Button>
            </div>
        </div>

        <!-- Bagian 1: Kontak Utama Pusat & Admin Unit -->
        <form
            @submit.prevent="savePrimaryContacts"
            class="space-y-5 rounded-2xl border border-border/80 bg-card p-5 shadow-2xs sm:p-6"
        >
            <div
                class="flex flex-col justify-between gap-2 border-b border-border/60 pb-3 sm:flex-row sm:items-center"
            >
                <div>
                    <h2
                        class="flex items-center gap-2 text-sm font-bold text-foreground sm:text-base"
                    >
                        <MessageCircle class="size-4 text-emerald-600" />
                        Nomor Utama Helpdesk & Layanan Unit
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Pengaturan langsung nomor utama yang dipakai halaman
                        Login, Live Chat Helpdesk, dan kontak resmi unit.
                    </p>
                </div>
                <Button
                    type="submit"
                    size="sm"
                    :disabled="primaryForm.processing"
                    class="flex h-9 cursor-pointer items-center gap-1.5 self-start rounded-xl px-4 text-xs font-bold sm:self-auto"
                >
                    <Save class="size-3.5" />
                    <span>{{
                        primaryForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan Nomor Utama'
                    }}</span>
                </Button>
            </div>

            <template v-if="isSuperAdmin">
                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground"
                            >WhatsApp Helpdesk Utama</label
                        >
                        <input
                            v-model="primaryForm.helpdesk_whatsapp"
                            type="text"
                            placeholder="cth: 081234567890"
                            class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 font-mono text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground"
                            >Jam Operasional Helpdesk</label
                        >
                        <input
                            v-model="primaryForm.helpdesk_hours"
                            type="text"
                            placeholder="cth: Senin - Jumat: 07.00 - 15.30 WIB"
                            class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground"
                            >Telepon Kantor Yayasan</label
                        >
                        <input
                            v-model="primaryForm.foundation_phone"
                            type="text"
                            placeholder="cth: (0341) 487088"
                            class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 font-mono text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground"
                            >Email Resmi Yayasan</label
                        >
                        <input
                            v-model="primaryForm.foundation_email"
                            type="email"
                            placeholder="cth: yayasan@sekolahanaksaleh.sch.id"
                            class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Kontak WhatsApp & Email per Unit -->
                <div
                    class="grid grid-cols-1 gap-3.5 border-t border-border/50 pt-2 md:grid-cols-3"
                >
                    <div
                        v-for="uKey in ['paud', 'sd', 'smp']"
                        :key="uKey"
                        class="space-y-2.5 rounded-xl border border-border/70 bg-muted/20 p-3.5"
                    >
                        <div
                            class="flex items-center gap-1.5 text-xs font-bold text-foreground uppercase"
                        >
                            <Building2 class="size-3.5 text-primary" />
                            <span>Kontak Unit {{ uKey }}</span>
                        </div>
                        <div class="space-y-1">
                            <label
                                class="text-[11px] font-medium text-muted-foreground"
                                >WhatsApp Admin {{ uKey.toUpperCase() }}</label
                            >
                            <input
                                v-model="
                                    primaryForm.unit_contacts[uKey]
                                        .contact_whatsapp
                                "
                                type="text"
                                placeholder="08..."
                                class="h-8 w-full rounded-lg border border-border/80 bg-background px-2.5 font-mono text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                        <div class="space-y-1">
                            <label
                                class="text-[11px] font-medium text-muted-foreground"
                                >Email Layanan {{ uKey.toUpperCase() }}</label
                            >
                            <input
                                v-model="
                                    primaryForm.unit_contacts[uKey]
                                        .contact_email
                                "
                                type="email"
                                placeholder="layanan@..."
                                class="h-8 w-full rounded-lg border border-border/80 bg-background px-2.5 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>
                    </div>
                </div>
            </template>

            <template v-else>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground"
                            >WhatsApp Admin Unit ({{
                                (userUnit || '').toUpperCase()
                            }})</label
                        >
                        <input
                            v-model="primaryForm.contact_whatsapp"
                            type="text"
                            placeholder="cth: 081234567890"
                            class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 font-mono text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground"
                            >Email Layanan Unit ({{
                                (userUnit || '').toUpperCase()
                            }})</label
                        >
                        <input
                            v-model="primaryForm.contact_email"
                            type="email"
                            placeholder="cth: layanan@sekolahanaksaleh.sch.id"
                            class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                    </div>
                </div>
            </template>
        </form>

        <!-- Bagian 2: CRUD Daftar Nomor Layanan & Helpdesk Tambahan -->
        <div class="space-y-3">
            <div
                class="flex flex-col justify-between gap-3 rounded-2xl border border-border/80 bg-card p-3 shadow-2xs sm:flex-row sm:items-center"
            >
                <div class="relative min-w-[200px] flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama layanan, nomor WhatsApp, atau kategori..."
                        class="h-9 w-full rounded-xl border border-border/80 bg-background pr-8 pl-9 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        @click="searchQuery = ''"
                        class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-muted-foreground hover:text-foreground"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>

                <ModernSelect
                    v-if="isSuperAdmin"
                    v-model="selectedUnitFilter"
                    :options="[
                        { value: 'all_filter', label: 'Semua Unit' },
                        { value: 'all', label: 'Global (Semua Unit)' },
                        { value: 'paud', label: 'Unit PAUD' },
                        { value: 'sd', label: 'Unit SD' },
                        { value: 'smp', label: 'Unit SMP' },
                    ]"
                    trigger-class="w-auto min-w-[170px] bg-background border-border/80 shrink-0"
                />
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-border/80 bg-card shadow-2xs"
            >
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-xs">
                        <thead
                            class="border-b border-border/60 bg-muted/50 text-[11px] font-bold tracking-wider text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="w-12 p-3.5 pl-4 text-center">#</th>
                                <th class="p-3.5">Nama Layanan / Kontak</th>
                                <th class="p-3.5">Unit & Kategori</th>
                                <th class="p-3.5">Nomor WhatsApp</th>
                                <th class="p-3.5">Tampil di Login</th>
                                <th class="p-3.5">Status</th>
                                <th class="p-3.5 pr-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="(item, idx) in filteredContacts"
                                :key="item.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td
                                    class="p-3.5 pl-4 text-center font-mono font-bold text-muted-foreground"
                                >
                                    {{ idx + 1 }}
                                </td>
                                <td class="p-3.5">
                                    <div class="font-bold text-foreground">
                                        {{ item.name }}
                                    </div>
                                    <div
                                        v-if="item.service_hours"
                                        class="mt-0.5 flex items-center gap-1 text-[11px] text-muted-foreground"
                                    >
                                        <Clock class="size-3 shrink-0" />
                                        <span>{{ item.service_hours }}</span>
                                    </div>
                                    <div
                                        v-if="item.description"
                                        class="mt-0.5 line-clamp-1 text-[11px] text-muted-foreground/80"
                                    >
                                        {{ item.description }}
                                    </div>
                                </td>
                                <td class="space-y-1 p-3.5">
                                    <div>
                                        <span
                                            class="rounded-md bg-primary/10 px-2 py-0.5 text-[10px] font-bold text-primary uppercase"
                                        >
                                            {{ unitLabel(item.unit) }}
                                        </span>
                                    </div>
                                    <div
                                        class="text-[11px] font-medium text-muted-foreground"
                                    >
                                        {{ categoryLabel(item.category) }}
                                    </div>
                                </td>
                                <td class="p-3.5">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-mono font-semibold text-foreground"
                                            >{{ item.whatsapp }}</span
                                        >
                                        <a
                                            v-if="
                                                buildWhatsappUrl(item.whatsapp)
                                            "
                                            :href="
                                                buildWhatsappUrl(
                                                    item.whatsapp,
                                                ) || '#'
                                            "
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-emerald-600 hover:text-emerald-700"
                                            title="Uji buka chat WhatsApp"
                                        >
                                            <ExternalLink class="size-3.5" />
                                        </a>
                                    </div>
                                </td>
                                <td class="p-3.5">
                                    <span
                                        v-if="item.show_on_login"
                                        class="inline-flex items-center rounded-full border border-blue-500/20 bg-blue-500/10 px-2 py-0.5 text-[10px] font-bold text-blue-600"
                                    >
                                        Tampil di Login
                                    </span>
                                    <span
                                        v-else
                                        class="text-[11px] text-muted-foreground"
                                        >Di Portal Saja</span
                                    >
                                </td>
                                <td class="p-3.5">
                                    <span
                                        v-if="item.is_active"
                                        class="inline-flex items-center gap-1 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-bold text-emerald-600"
                                    >
                                        <CheckCircle2 class="size-3" />
                                        Aktif
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-[10px] font-bold text-muted-foreground"
                                    >
                                        <XCircle class="size-3" />
                                        Nonaktif
                                    </span>
                                </td>
                                <td class="p-3.5 pr-4 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            @click="openEditModal(item)"
                                            class="h-8 w-8 cursor-pointer rounded-lg p-0 text-muted-foreground hover:text-foreground"
                                        >
                                            <Edit2 class="size-3.5" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            @click="deleteContact(item)"
                                            class="h-8 w-8 cursor-pointer rounded-lg p-0 text-red-500 hover:bg-red-500/10 hover:text-red-600"
                                        >
                                            <Trash2 class="size-3.5" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="filteredContacts.length === 0">
                                <td
                                    colspan="7"
                                    class="space-y-1 p-8 text-center text-muted-foreground"
                                >
                                    <p class="font-semibold">
                                        Belum ada nomor layanan tambahan.
                                    </p>
                                    <p class="text-[11px]">
                                        Klik tombol
                                        <strong>Tambah Nomor Layanan</strong>
                                        untuk menambahkan kontak seperti Tata
                                        Usaha unit, Keuangan/SPP, atau
                                        Penjemputan.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View (md:hidden) -->
                <div class="divide-y divide-border/60 md:hidden">
                    <div
                        v-for="item in filteredContacts"
                        :key="`mob-hc-${item.id}`"
                        class="space-y-2.5 p-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-0.5">
                                <div class="text-sm font-bold text-foreground">
                                    {{ item.name }}
                                </div>
                                <div
                                    v-if="item.service_hours"
                                    class="flex items-center gap-1 text-[11px] text-muted-foreground"
                                >
                                    <Clock class="size-3 shrink-0" />
                                    <span>{{ item.service_hours }}</span>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="openEditModal(item)"
                                    class="h-8 w-8 cursor-pointer rounded-lg p-0 text-muted-foreground hover:text-foreground"
                                >
                                    <Edit2 class="size-3.5" />
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="deleteContact(item)"
                                    class="h-8 w-8 cursor-pointer rounded-lg p-0 text-red-500 hover:bg-red-500/10 hover:text-red-600"
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </div>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-1.5 text-[10px]"
                        >
                            <span
                                class="rounded-md bg-primary/10 px-2 py-0.5 font-bold text-primary uppercase"
                            >
                                {{ unitLabel(item.unit) }}
                            </span>
                            <span
                                class="rounded-md bg-muted px-2 py-0.5 font-semibold text-muted-foreground"
                            >
                                {{ categoryLabel(item.category) }}
                            </span>
                            <span
                                v-if="item.show_on_login"
                                class="rounded-full border border-blue-500/20 bg-blue-500/10 px-2 py-0.5 font-bold text-blue-600"
                            >
                                Tampil di Login
                            </span>
                            <span
                                v-if="item.is_active"
                                class="inline-flex items-center gap-1 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 font-bold text-emerald-600"
                            >
                                <CheckCircle2 class="size-3" />
                                Aktif
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 font-bold text-muted-foreground"
                            >
                                <XCircle class="size-3" />
                                Nonaktif
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between border-t border-border/40 pt-1.5 text-xs"
                        >
                            <span
                                class="font-mono font-semibold text-foreground"
                                >{{ item.whatsapp }}</span
                            >
                            <a
                                v-if="buildWhatsappUrl(item.whatsapp)"
                                :href="buildWhatsappUrl(item.whatsapp) || '#'"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 hover:text-emerald-700"
                            >
                                <span>Uji Chat WA</span>
                                <ExternalLink class="size-3" />
                            </a>
                        </div>
                    </div>

                    <div
                        v-if="filteredContacts.length === 0"
                        class="space-y-1 p-8 text-center text-xs text-muted-foreground"
                    >
                        <p class="font-semibold">
                            Belum ada nomor layanan tambahan.
                        </p>
                        <p class="text-[11px]">
                            Klik tombol
                            <strong>Tambah Nomor Layanan</strong> untuk
                            menambahkan kontak baru.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah / Edit Kontak Layanan -->
        <Teleport to="body">
            <div
                v-if="isModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/50 p-0 backdrop-blur-xs sm:items-center sm:p-4"
                @click.self="isModalOpen = false"
            >
                <div
                    class="max-h-[90dvh] w-full max-w-md animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-border bg-card p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-xl duration-200 slide-in-from-bottom-8 sm:rounded-2xl sm:border sm:p-6 sm:pb-6 sm:zoom-in-95"
                >
                    <div
                        class="mx-auto -mt-1 h-1 w-10 rounded-full bg-muted-foreground/30 sm:hidden"
                    ></div>
                    <div
                        class="flex items-center justify-between border-b border-border/60 pb-3"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-bold text-foreground"
                        >
                            <PhoneCall class="size-4 text-emerald-600" />
                            <span>{{
                                editingContact
                                    ? 'Edit Nomor Layanan'
                                    : 'Tambah Nomor Layanan'
                            }}</span>
                        </h2>
                        <button
                            @click="isModalOpen = false"
                            class="cursor-pointer text-sm text-muted-foreground hover:text-foreground"
                        >
                            &times;
                        </button>
                    </div>

                    <form @submit.prevent="submitContact" class="space-y-3.5">
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground"
                                >Nama Layanan / Petugas</label
                            >
                            <input
                                v-model="contactForm.name"
                                type="text"
                                required
                                placeholder="cth: Tata Usaha SD Anak Saleh"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <div
                                v-if="contactForm.errors.name"
                                class="text-[11px] text-red-500"
                            >
                                {{ contactForm.errors.name }}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label
                                    class="text-xs font-semibold text-foreground"
                                    >Kategori</label
                                >
                                <select
                                    v-model="contactForm.category"
                                    class="h-9 w-full cursor-pointer rounded-xl border border-border/80 bg-background px-3 text-xs"
                                >
                                    <option
                                        v-for="cat in categoryOptions"
                                        :key="cat.value"
                                        :value="cat.value"
                                    >
                                        {{ cat.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label
                                    class="text-xs font-semibold text-foreground"
                                    >Unit</label
                                >
                                <select
                                    v-model="contactForm.unit"
                                    :disabled="!isSuperAdmin"
                                    class="h-9 w-full cursor-pointer rounded-xl border border-border/80 bg-background px-3 text-xs disabled:opacity-60"
                                >
                                    <option value="all">Semua Unit</option>
                                    <option value="paud">PAUD</option>
                                    <option value="sd">SD</option>
                                    <option value="smp">SMP</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label
                                    class="text-xs font-semibold text-foreground"
                                    >Nomor WhatsApp</label
                                >
                                <input
                                    v-model="contactForm.whatsapp"
                                    type="text"
                                    required
                                    placeholder="cth: 081234567890"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 font-mono text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                                />
                                <div
                                    v-if="contactForm.errors.whatsapp"
                                    class="text-[11px] text-red-500"
                                >
                                    {{ contactForm.errors.whatsapp }}
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <label
                                    class="text-xs font-semibold text-foreground"
                                    >Urutan Tampil</label
                                >
                                <input
                                    v-model.number="contactForm.order"
                                    type="number"
                                    min="0"
                                    class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground"
                                >Jam Layanan (Opsional)</label
                            >
                            <input
                                v-model="contactForm.service_hours"
                                type="text"
                                placeholder="cth: Senin - Jumat, 07.00 - 15.30 WIB"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground"
                                >Keterangan Singkat (Opsional)</label
                            >
                            <input
                                v-model="contactForm.description"
                                type="text"
                                placeholder="cth: Layanan administrasi siswa & surat keterangan"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-4 pt-1">
                            <label
                                v-if="isSuperAdmin"
                                class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium"
                            >
                                <input
                                    type="checkbox"
                                    v-model="contactForm.show_on_login"
                                    class="cursor-pointer rounded"
                                />
                                <span>Tampilkan di Halaman Login</span>
                            </label>
                            <label
                                class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium"
                            >
                                <input
                                    type="checkbox"
                                    v-model="contactForm.is_active"
                                    class="cursor-pointer rounded"
                                />
                                <span>Kontak Aktif</span>
                            </label>
                        </div>

                        <div
                            class="flex items-center justify-end gap-2 border-t border-border/60 pt-3"
                        >
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="isModalOpen = false"
                                class="h-9 px-4 text-xs font-semibold"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="contactForm.processing"
                                class="h-9 px-4 text-xs font-bold"
                            >
                                {{
                                    contactForm.processing
                                        ? 'Menyimpan...'
                                        : editingContact
                                          ? 'Simpan Perubahan'
                                          : 'Tambah Kontak'
                                }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
