<script setup lang="ts">
import { computed, ref } from 'vue';
import { Form, Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ChevronRight, GraduationCap, LogOut, Monitor, Palette, Plus, ShieldCheck, Smartphone, User, Users } from '@lucide/vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/InputError.vue';
import { logout } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { send } from '@/routes/verification';

interface LinkedStudent {
    id: number;
    name: string;
    nis: string;
    unit: string;
    unit_label: string;
    classroom: string | null;
    academic_year: string | null;
    is_active: boolean;
}

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    linkedStudents: LinkedStudent[];
}>();

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);
const isAdmin = computed(() => ['super_admin', 'admin'].includes(user.value?.role || ''));

const roleLabel = computed(() => {
    const role = user.value?.role;
    if (role === 'super_admin') return 'Super Admin Yayasan';
    if (role === 'admin') return `Admin Unit ${(user.value?.unit || '').toUpperCase()}`;
    return 'Akun Wali Murid';
});

const initials = computed(() => {
    const raw = (user.value?.name || 'SA').trim();
    const parts = raw.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return raw.slice(0, 2).toUpperCase();
});

const showLinkForm = ref(false);
const linkForm = useForm({
    identifier: '',
    verification_key: '',
});

const submitLinkChild = () => {
    linkForm.post('/link-child', {
        preserveScroll: true,
        onSuccess: () => {
            linkForm.reset();
            showLinkForm.value = false;
        },
    });
};

const switchToStudent = (studentId: number) => {
    router.post(`/switch-student/${studentId}`, {}, { preserveScroll: true });
};

const isStandalonePwa = computed(() => {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia('(display-mode: standalone)').matches ||
        window.matchMedia('(display-mode: fullscreen)').matches ||
        (window.navigator as any).standalone === true
    );
});

const triggerPwaInstall = () => {
    const fn = (window as any).__saansShowPwaInstall;
    if (typeof fn === 'function') {
        void fn();
    } else {
        window.dispatchEvent(new CustomEvent('saans-show-pwa-install'));
    }
};

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <Head title="Profil Akun" />

    <div class="p-4 space-y-4">
        <nav class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <Link :href="editProfile()" class="py-2 rounded-xl text-xs font-extrabold text-center bg-[#009846] text-white flex items-center justify-center gap-1">
                <User class="w-3.5 h-3.5" />
                <span>Profil</span>
            </Link>
            <Link :href="editSecurity()" class="py-2 rounded-xl text-xs font-bold text-center text-slate-600 dark:text-zinc-300 flex items-center justify-center gap-1">
                <ShieldCheck class="w-3.5 h-3.5" />
                <span>Keamanan</span>
            </Link>
            <Link :href="editAppearance()" class="py-2 rounded-xl text-xs font-bold text-center text-slate-600 dark:text-zinc-300 flex items-center justify-center gap-1">
                <Palette class="w-3.5 h-3.5" />
                <span>Tampilan</span>
            </Link>
        </nav>

        <!-- Ringkasan Profil + Form -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                <div class="w-12 h-12 rounded-2xl bg-linear-to-br from-[#009846] to-teal-600 text-white font-extrabold text-base flex items-center justify-center shrink-0">
                    {{ initials }}
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ user?.name }}</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ user?.email }}</p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#007a38] dark:text-emerald-300 text-[9.5px] font-extrabold uppercase">
                        {{ roleLabel }}
                    </span>
                </div>
            </div>

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-3"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="space-y-1">
                    <label for="name" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Nama Lengkap</label>
                    <input
                        id="name"
                        name="name"
                        :value="user?.name"
                        required
                        class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-medium"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="space-y-1">
                    <label for="email" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        :value="user?.email"
                        required
                        class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-medium"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="space-y-1">
                    <label for="phone" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">No. WhatsApp</label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        :value="user?.phone"
                        placeholder="08xxxxxxxxxx"
                        class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono"
                    />
                    <InputError :message="errors.phone" />
                </div>

                <div v-if="props.mustVerifyEmail && !user?.email_verified_at" class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-xs text-amber-800 dark:text-amber-300">
                    Email belum terverifikasi.
                    <Link :href="send()" as="button" class="underline font-bold ml-1">Kirim ulang</Link>
                </div>

                <button
                    type="submit"
                    :disabled="processing"
                    class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold cursor-pointer disabled:opacity-60"
                >
                    {{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </button>
                <p v-if="recentlySuccessful" class="text-xs font-bold text-[#009846] text-center">Profil tersimpan.</p>
            </Form>
        </section>

        <!-- Daftar Putra-Putri Terhubung (Untuk Wali Murid) -->
        <section v-if="!isAdmin" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <Users class="w-4 h-4 text-[#009846]" />
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Putra-Putri Terhubung</h3>
                </div>
                <button
                    type="button"
                    @click="showLinkForm = !showLinkForm"
                    class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-[#007a38] dark:text-emerald-300 text-[11px] font-bold flex items-center gap-1 cursor-pointer"
                >
                    <Plus class="w-3.5 h-3.5" />
                    <span>Tautkan Anak</span>
                </button>
            </div>

            <form v-if="showLinkForm" @submit.prevent="submitLinkChild" class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 space-y-2.5">
                <input v-model="linkForm.identifier" type="text" required placeholder="NIS / NISN Anak" class="w-full h-9 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 text-xs" />
                <input v-model="linkForm.verification_key" type="text" required placeholder="Tanggal Lahir (DDMMYYYY)" class="w-full h-9 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 text-xs" />
                <button type="submit" :disabled="linkForm.processing" class="w-full h-9 rounded-xl bg-[#009846] text-white text-xs font-extrabold">
                    {{ linkForm.processing ? 'Menautkan...' : 'Konfirmasi Tautan' }}
                </button>
            </form>

            <div class="space-y-2">
                <button
                    v-for="child in linkedStudents"
                    :key="child.id"
                    type="button"
                    @click="switchToStudent(child.id)"
                    class="w-full text-left p-3 rounded-2xl border flex items-center justify-between gap-3 cursor-pointer"
                    :class="
                        child.is_active
                            ? 'border-[#009846]/50 bg-emerald-50/60 dark:bg-emerald-950/35'
                            : 'border-slate-100 dark:border-zinc-800 bg-slate-50/70 dark:bg-zinc-950'
                    "
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#009846]/15 text-[#007a38] dark:text-emerald-300 flex items-center justify-center shrink-0">
                            <GraduationCap class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ child.name }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                {{ child.unit_label }} &bull; {{ child.classroom }} &bull; NIS {{ child.nis }}
                            </div>
                        </div>
                    </div>
                    <span v-if="child.is_active" class="px-2 py-0.5 rounded-full bg-[#009846] text-white text-[9.5px] font-bold shrink-0">
                        Aktif
                    </span>
                </button>
            </div>
        </section>

        <!-- PREFERENSI APLIKASI & KELUAR (Identik sans-hrd) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <button
                v-if="!isStandalonePwa"
                type="button"
                @click="triggerPwaInstall"
                class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] dark:text-emerald-400 active:bg-slate-50 dark:active:bg-zinc-800 cursor-pointer"
            >
                <span class="flex items-center gap-3">
                    <Smartphone class="w-4 h-4" />
                    <span>Pasang Aplikasi di HP</span>
                </span>
                <ChevronRight class="w-4 h-4 opacity-70" />
            </button>

            <a
                href="/ui-mode/desktop"
                class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800"
            >
                <span class="flex items-center gap-3">
                    <Monitor class="w-4 h-4 text-[#009846] dark:text-emerald-400" />
                    <span>Buka Tampilan Desktop Penuh</span>
                </span>
                <ChevronRight class="w-4 h-4 text-slate-400" />
            </a>

            <Link
                :href="logout()"
                method="post"
                as="button"
                @click="handleLogout"
                class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 dark:text-rose-400 active:bg-rose-50/40 dark:active:bg-rose-950/30 cursor-pointer"
            >
                <span class="flex items-center gap-3">
                    <LogOut class="w-4 h-4" />
                    <span>Keluar Aplikasi</span>
                </span>
                <ChevronRight class="w-4 h-4 opacity-60" />
            </Link>
        </section>
    </div>
</template>
