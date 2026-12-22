<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    Download,
    Eye,
    EyeOff,
    Lock,
    MessageCircle,
    UserCheck,
} from '@lucide/vue';
import MobileAuthLayout from '@/layouts/MobileAuthLayout.vue';
import { buildWhatsappUrl, type HelpdeskContactItem } from '@/lib/whatsapp';

defineProps<{
    status?: string;
}>();

const page = usePage();
const settings = computed(() => (page.props as any).systemSettings || {});
const helpdeskContacts = computed<HelpdeskContactItem[]>(
    () => (page.props as any).helpdeskContacts || [],
);
const appName = computed(() => settings.value.app_name || 'SAANS Parent');

const loginHelpdeskContacts = computed(() => {
    const selected = helpdeskContacts.value.filter(
        (c) => c.show_on_login && c.is_active && c.whatsapp,
    );
    if (selected.length > 0) {
        return selected.map((c) => ({
            id: c.id,
            label: c.name,
            href: buildWhatsappUrl(
                c.whatsapp,
                `Halo ${c.name}, saya butuh bantuan akses akun Portal SAANS.`,
            ),
        }));
    }
    if (settings.value.helpdesk_whatsapp) {
        return [
            {
                id: 'primary',
                label: 'Helpdesk WA',
                href: buildWhatsappUrl(
                    settings.value.helpdesk_whatsapp,
                    'Halo Admin Sekolah Anak Saleh, saya butuh bantuan akses akun Portal SAANS.',
                ),
            },
        ];
    }
    return [];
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

    <MobileAuthLayout>
        <div class="pb-0.5">
            <div class="inline-block">
                <h2
                    class="saans-title-gradient text-base leading-tight font-extrabold tracking-tight sm:text-lg"
                >
                    Masuk ke Aplikasi
                </h2>
                <div class="saans-title-underline"></div>
            </div>
            <p class="mt-1.5 text-[11px] text-slate-500 dark:text-zinc-400">
                Gunakan akun Wali Murid, Admin Unit, atau Superadmin Anda.
            </p>
        </div>

        <div
            v-if="status"
            class="rounded-2xl border border-emerald-200 bg-emerald-50 p-2.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300"
        >
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-3.5 pt-1">
            <div>
                <div class="saans-float-group">
                    <input
                        id="mobile_email"
                        v-model="form.email"
                        type="text"
                        required
                        autocomplete="username"
                        placeholder=" "
                        class="saans-float-input"
                        :class="{ 'has-error': Boolean(form.errors.email) }"
                    />
                    <span class="saans-float-icon">
                        <UserCheck class="h-4 w-4" />
                    </span>
                    <label for="mobile_email" class="saans-float-label"
                        >NIS / NISN atau Email</label
                    >
                </div>
                <p
                    v-if="form.errors.email"
                    class="mt-1 px-1 text-[11px] font-bold text-rose-500"
                >
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <div class="saans-float-group">
                    <input
                        id="mobile_password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        placeholder=" "
                        style="padding-right: 2.85rem"
                        class="saans-float-input"
                        :class="{ 'has-error': Boolean(form.errors.password) }"
                    />
                    <span class="saans-float-icon">
                        <Lock class="h-4 w-4" />
                    </span>
                    <label for="mobile_password" class="saans-float-label"
                        >Kata Sandi</label
                    >
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        style="z-index: 3"
                        aria-label="Tampilkan sandi"
                        class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200"
                    >
                        <EyeOff v-if="showPassword" class="h-4 w-4" />
                        <Eye v-else class="h-4 w-4" />
                    </button>
                </div>
                <p
                    v-if="form.errors.password"
                    class="mt-1 px-1 text-[11px] font-bold text-rose-500"
                >
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="flex items-center justify-between gap-2 py-0.5">
                <label
                    class="flex cursor-pointer items-center gap-2 select-none"
                >
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="saans-checkbox h-4 w-4 rounded border-slate-300 text-[#009846] focus:ring-[#009846]"
                    />
                    <span
                        class="text-xs font-medium text-slate-600 dark:text-zinc-400"
                    >
                        Tetap masuk di perangkat ini
                    </span>
                </label>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="saans-login-btn flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-2xl text-sm font-extrabold text-white shadow-lg shadow-[#009846]/25 transition-all hover:opacity-95 active:scale-[0.98] disabled:opacity-75"
            >
                <span
                    v-if="form.processing"
                    class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                ></span>
                <span>{{
                    form.processing ? 'Memproses...' : 'Masuk Sekarang'
                }}</span>
            </button>
        </form>

        <div
            class="flex items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px] text-slate-400 dark:border-zinc-800"
        >
            <span>{{ settings.app_short_name || 'SAANS Mobile' }}</span>
            <a
                href="/ui-mode/desktop"
                class="font-bold text-slate-600 underline dark:text-zinc-300"
            >
                Mode Desktop
            </a>
        </div>

        <template #after-card>
            <!-- Kartu Install Aplikasi (Play Store Style - Mobile Browser Only) -->
            <button
                v-if="!isStandalonePwa"
                type="button"
                @click="triggerPwaInstall"
                class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-2xl border border-dashed border-[#009846]/35 bg-white/85 p-3 text-left shadow-sm backdrop-blur-xs transition-all hover:bg-emerald-50/70 active:scale-[0.99] dark:border-emerald-500/35 dark:bg-emerald-950/35 dark:hover:bg-emerald-950/50"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-emerald-200/70 bg-emerald-50 p-1 dark:border-emerald-500/25 dark:bg-emerald-500/15"
                    >
                        <img
                            :src="pwaIconUrl"
                            :alt="appName"
                            class="h-full w-full rounded-lg object-contain"
                        />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="truncate text-xs font-extrabold text-slate-800 dark:text-white"
                        >
                            Install Aplikasi
                            <span
                                class="text-[#009846] dark:text-emerald-400"
                                >{{ appName }}</span
                            >
                        </p>
                        <p
                            class="truncate text-[10.5px] text-slate-500 dark:text-zinc-400"
                        >
                            Simpan ke layar utama agar lebih praktis
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-[#009846] dark:text-emerald-400"
                >
                    <Download class="h-3.5 w-3.5" />
                    <span>Pasang</span>
                </span>
            </button>

            <!-- WhatsApp Helpdesk Singkat -->
            <div
                v-if="loginHelpdeskContacts.length > 0"
                class="flex flex-wrap items-center justify-center gap-1.5 pt-0.5"
            >
                <a
                    v-for="contact in loginHelpdeskContacts"
                    :key="contact.id"
                    :href="contact.href || '#'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-500/25 bg-white/80 px-3 py-1.5 text-[11px] font-semibold text-[#007a38] shadow-2xs transition-colors hover:bg-emerald-50/80 dark:border-emerald-500/30 dark:bg-[#161b18]/90 dark:text-emerald-300 dark:hover:bg-emerald-950/50"
                >
                    <MessageCircle class="h-3.5 w-3.5 shrink-0" />
                    <span>{{ contact.label }}</span>
                </a>
            </div>
        </template>
    </MobileAuthLayout>
</template>

<style>
.saans-title-gradient {
    background: linear-gradient(120deg, #0f172a 0%, #009846 80%, #0d9488 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: #0f172a;
}
html.dark .saans-title-gradient {
    background: linear-gradient(120deg, #f8fafc 0%, #6ee7b7 80%, #5eead4 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: #f8fafc;
}
.saans-title-underline {
    height: 2.5px;
    margin-top: 3px;
    border-radius: 9999px;
    background: linear-gradient(
        90deg,
        #009846 0%,
        #0d9488 55%,
        rgba(13, 148, 136, 0) 100%
    );
}
html.dark .saans-title-underline {
    background: linear-gradient(
        90deg,
        #10b981 0%,
        #2dd4bf 55%,
        rgba(45, 212, 191, 0) 100%
    );
}
.saans-float-group {
    position: relative;
}
.saans-float-icon {
    position: absolute;
    left: 0.9rem;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    color: #94a3b8;
    pointer-events: none;
    transition: color 0.18s ease;
    z-index: 2;
}
html.dark .saans-float-icon {
    color: #7c8b84;
}
.saans-float-input {
    width: 100%;
    height: 3rem;
    padding-left: 2.6rem;
    padding-right: 1rem;
    border-radius: 0.95rem;
    background-color: #ffffff;
    border: 1.5px solid #cbd5e1;
    color: #0f172a;
    outline: none;
    font-size: 16px;
    transition:
        border-color 0.18s ease,
        box-shadow 0.18s ease;
}
html.dark .saans-float-input {
    background-color: #161b18;
    border-color: #2f3b35;
    color: #f8fafc;
}
.saans-float-input:-webkit-autofill,
.saans-float-input:-webkit-autofill:hover,
.saans-float-input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
    -webkit-text-fill-color: #0f172a !important;
    caret-color: #0f172a;
    transition: background-color 5000s ease-in-out 0s;
}
html.dark .saans-float-input:-webkit-autofill,
html.dark .saans-float-input:-webkit-autofill:hover,
html.dark .saans-float-input:-webkit-autofill:focus {
    -webkit-box-shadow: 0 0 0 1000px #161b18 inset !important;
    -webkit-text-fill-color: #f8fafc !important;
    caret-color: #34d399;
}
html.dark .saans-float-input:focus:-webkit-autofill {
    -webkit-box-shadow:
        0 0 0 1000px #161b18 inset,
        0 0 0 1px #10b981 !important;
}
.saans-float-input.has-error {
    border-color: #f43f5e;
}
.saans-float-input:focus {
    border-color: #009846;
    box-shadow: 0 0 0 1px #009846;
}
html.dark .saans-float-input:focus {
    border-color: #10b981;
    box-shadow: 0 0 0 1px #10b981;
}
.saans-float-label {
    position: absolute;
    left: 2.5rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 0.875rem;
    font-weight: 500;
    color: #94a3b8;
    pointer-events: none;
    background-color: transparent;
    padding: 0 0.2rem;
    line-height: 1;
    transition:
        top 0.18s cubic-bezier(0.4, 0, 0.2, 1),
        left 0.18s cubic-bezier(0.4, 0, 0.2, 1),
        transform 0.18s cubic-bezier(0.4, 0, 0.2, 1),
        font-size 0.18s cubic-bezier(0.4, 0, 0.2, 1),
        color 0.18s ease;
    z-index: 3;
}
html.dark .saans-float-label {
    color: #7c8b84;
}
.saans-float-input:focus ~ .saans-float-label,
.saans-float-input:not(:placeholder-shown) ~ .saans-float-label,
.saans-float-input:-webkit-autofill ~ .saans-float-label {
    top: 0;
    left: 0.85rem;
    transform: translateY(-50%);
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0 0.35rem;
    background-color: #ffffff;
    color: #64748b;
}
html.dark .saans-float-input:focus ~ .saans-float-label,
html.dark .saans-float-input:not(:placeholder-shown) ~ .saans-float-label,
html.dark .saans-float-input:-webkit-autofill ~ .saans-float-label {
    background-color: #161b18;
    color: #9caea6;
}
.saans-float-input:focus ~ .saans-float-label {
    color: #009846;
}
html.dark .saans-float-input:focus ~ .saans-float-label {
    color: #34d399;
}
.saans-float-group:focus-within .saans-float-icon {
    color: #009846;
}
html.dark .saans-float-group:focus-within .saans-float-icon {
    color: #34d399;
}
.saans-checkbox {
    accent-color: #009846;
}
html.dark .saans-checkbox {
    accent-color: #10b981;
    background-color: #1c2420;
    border-color: #38463f;
}
html.dark .saans-checkbox:checked {
    background-color: #059669;
    border-color: #059669;
}
.saans-login-btn {
    background: linear-gradient(135deg, #009846 0%, #059669 55%, #0d9488 100%);
}
html.dark .saans-login-btn {
    background: linear-gradient(135deg, #059669 0%, #047857 55%, #0f766e 100%);
    box-shadow: 0 8px 22px rgba(5, 150, 105, 0.24);
}
</style>
