<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Edit2,
    MessageCircle,
    PhoneCall,
    Plus,
    Save,
    Search,
    Trash2,
    X,
} from '@lucide/vue';
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';

const props = defineProps<{
    isSuperAdmin: boolean;
    userUnit?: string | null;
    contacts: HelpdeskContactItem[];
    schoolUnits: Array<{
        id: number;
        slug: string;
        name: string;
        short_name: string;
    }>;
    primaryHelpdesk: {
        helpdesk_whatsapp?: string | null;
        helpdesk_hours?: string | null;
        foundation_phone?: string | null;
        foundation_email?: string | null;
    };
    portalContacts: Record<
        string,
        {
            unit: string;
            contact_whatsapp?: string | null;
            contact_email?: string | null;
        }
    >;
    unitFilter: string;
}>();

const categoryOptions = [
    { value: 'helpdesk', label: 'Helpdesk Portal & Akun' },
    { value: 'tata_usaha', label: 'Tata Usaha / Admin Unit' },
    { value: 'keuangan', label: 'Keuangan & SPP' },
    { value: 'penjemputan', label: 'Penjemputan & Gerbang' },
    { value: 'lainnya', label: 'Layanan Lainnya' },
];
const categoryLabel = (val: string) =>
    categoryOptions.find((c) => c.value === val)?.label || val;

const currentUnitKey = (props.userUnit || 'sd').toLowerCase();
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
            categoryLabel(c.category).toLowerCase().includes(q)
        );
    });
});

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
    if (confirm(`Hapus kontak "${item.name}"?`)) {
        router.delete(`/admin/helpdesk-contacts/${item.id}`, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Kontak & Helpdesk" />

    <div class="space-y-4 p-4">
        <!-- Ringkasan Kontak Utama -->
        <form
            @submit.prevent="savePrimaryContacts"
            class="space-y-3 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <h2
                class="text-xs font-extrabold tracking-wider text-slate-500 uppercase dark:text-zinc-400"
            >
                {{
                    isSuperAdmin
                        ? 'Kontak Helpdesk Pusat'
                        : `Kontak Unit ${currentUnitKey.toUpperCase()}`
                }}
            </h2>

            <template v-if="isSuperAdmin">
                <div class="grid grid-cols-1 gap-2.5">
                    <div>
                        <label
                            class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                            >WhatsApp Helpdesk Pusat</label
                        >
                        <input
                            v-model="primaryForm.helpdesk_whatsapp"
                            type="text"
                            placeholder="0812..."
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div>
                        <label
                            class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                            >Jam Layanan</label
                        >
                        <input
                            v-model="primaryForm.helpdesk_hours"
                            type="text"
                            placeholder="Senin - Jumat, 07:30 - 15:30"
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                </div>
            </template>
            <template v-else>
                <div class="grid grid-cols-1 gap-2.5">
                    <div>
                        <label
                            class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                            >WhatsApp Layanan Unit</label
                        >
                        <input
                            v-model="primaryForm.contact_whatsapp"
                            type="text"
                            placeholder="0812..."
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                    <div>
                        <label
                            class="text-[11px] font-bold text-slate-600 dark:text-zinc-300"
                            >Email Layanan Unit</label
                        >
                        <input
                            v-model="primaryForm.contact_email"
                            type="email"
                            class="mt-1 h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        />
                    </div>
                </div>
            </template>

            <button
                type="submit"
                :disabled="primaryForm.processing"
                class="flex h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
            >
                <Save class="h-3.5 w-3.5" />
                <span>{{
                    primaryForm.processing
                        ? 'Menyimpan...'
                        : 'Simpan Kontak Utama'
                }}</span>
            </button>
        </form>

        <!-- Search + Tambah Kontak Layanan -->
        <section class="flex items-center gap-2">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari nomor layanan..."
                    class="h-10 w-full rounded-2xl border border-slate-200 bg-white pr-3 pl-9 text-xs dark:border-zinc-800 dark:bg-zinc-900"
                />
            </div>
            <button
                type="button"
                @click="openCreateModal"
                class="flex h-10 shrink-0 cursor-pointer items-center gap-1 rounded-2xl bg-[#009846] px-3.5 text-xs font-extrabold text-white"
            >
                <Plus class="h-4 w-4" />
                <span>Tambah</span>
            </button>
        </section>

        <!-- Daftar Kontak Layanan -->
        <section class="space-y-2.5">
            <div
                v-for="item in filteredContacts"
                :key="item.id"
                class="space-y-2.5 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span
                                class="rounded-full bg-[#009846]/12 px-2 py-0.5 text-[9.5px] font-extrabold text-[#007a38] uppercase dark:text-emerald-300"
                            >
                                {{
                                    item.unit === 'all'
                                        ? 'Semua'
                                        : item.unit.toUpperCase()
                                }}
                            </span>
                            <span
                                class="truncate text-[10.5px] font-semibold text-slate-500 dark:text-zinc-400"
                            >
                                {{ categoryLabel(item.category) }}
                            </span>
                        </div>
                        <h3
                            class="mt-0.5 text-sm font-extrabold text-slate-900 dark:text-white"
                        >
                            {{ item.name }}
                        </h3>
                        <p
                            class="font-mono text-xs text-slate-600 dark:text-zinc-300"
                        >
                            {{ item.whatsapp }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <a
                            :href="buildWhatsappUrl(item.whatsapp) || '#'"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400"
                        >
                            <MessageCircle class="h-4 w-4" />
                        </a>
                        <button
                            type="button"
                            @click="openEditModal(item)"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300"
                        >
                            <Edit2 class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="deleteContact(item)"
                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Bottom Sheet Tambah / Edit -->
    <Teleport to="body">
        <div
            v-if="isModalOpen"
            data-modal-backdrop="true"
            class="fixed inset-0 z-50 flex items-end justify-center overscroll-contain bg-black/60 backdrop-blur-xs"
            @click.self="isModalOpen = false"
        >
            <div
                class="max-h-[90dvh] w-full max-w-xl animate-in space-y-4 overflow-y-auto rounded-t-3xl border-t border-slate-200 bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl duration-200 slide-in-from-bottom-8 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div
                    class="mx-auto h-1 w-10 rounded-full bg-slate-300 dark:bg-zinc-700"
                ></div>
                <div
                    class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-zinc-800"
                >
                    <h2 class="flex items-center gap-2 text-sm font-extrabold">
                        <PhoneCall class="h-4 w-4 text-[#009846]" />
                        <span>{{
                            editingContact
                                ? 'Edit Nomor Layanan'
                                : 'Tambah Nomor Layanan'
                        }}</span>
                    </h2>
                    <button
                        type="button"
                        @click="isModalOpen = false"
                        class="p-1 text-slate-400"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitContact" class="space-y-3">
                    <input
                        v-model="contactForm.name"
                        type="text"
                        required
                        placeholder="Nama Layanan / Petugas"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <div class="grid grid-cols-2 gap-2">
                        <select
                            v-model="contactForm.category"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option
                                v-for="c in categoryOptions"
                                :key="c.value"
                                :value="c.value"
                            >
                                {{ c.label }}
                            </option>
                        </select>
                        <select
                            v-if="isSuperAdmin"
                            v-model="contactForm.unit"
                            class="h-10 rounded-2xl border border-slate-200 bg-slate-50 px-3 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                        >
                            <option value="all">Semua Unit</option>
                            <option value="paud">PAUD</option>
                            <option value="sd">SD</option>
                            <option value="smp">SMP</option>
                        </select>
                    </div>
                    <input
                        v-model="contactForm.whatsapp"
                        type="text"
                        required
                        placeholder="Nomor WhatsApp (cth: 0812...)"
                        class="h-10 w-full rounded-2xl border border-slate-200 bg-slate-50 px-3 font-mono text-xs dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <label
                        class="flex items-center gap-2 text-xs font-semibold"
                    >
                        <input
                            type="checkbox"
                            v-model="contactForm.show_on_login"
                            class="h-4 w-4 accent-[#009846]"
                        />
                        <span>Tampilkan di halaman Login</span>
                    </label>
                    <label
                        class="flex items-center gap-2 text-xs font-semibold"
                    >
                        <input
                            type="checkbox"
                            v-model="contactForm.is_active"
                            class="h-4 w-4 accent-[#009846]"
                        />
                        <span>Aktif</span>
                    </label>
                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="h-10 flex-1 rounded-2xl bg-slate-100 text-xs font-bold dark:bg-zinc-800"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="contactForm.processing"
                            class="h-10 flex-1 rounded-2xl bg-[#009846] text-xs font-extrabold text-white"
                        >
                            {{
                                contactForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
