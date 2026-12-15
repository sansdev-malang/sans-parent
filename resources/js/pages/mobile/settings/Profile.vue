<script setup lang="ts">
import { computed, ref } from 'vue';
import { Form, Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Camera, ChevronRight, GraduationCap, LogOut, Monitor, Palette, Plus, ShieldCheck, Smartphone, Trash2, User, Users } from '@lucide/vue';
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
    impersonatedProfile?: {
        id: number | null;
        name: string;
        email?: string | null;
        phone?: string | null;
        email_verified_at?: string | null;
        role: string;
        has_account?: boolean;
    } | null;
}>();

const page = usePage();
const rawUser = computed(() => (page.props.auth as any)?.user);
const isImpersonating = computed(() => Boolean((page.props.auth as any)?.isImpersonating));
const impersonatedParent = computed(() => props.impersonatedProfile || (page.props.auth as any)?.impersonatedParent || null);
const user = computed(() => (isImpersonating.value && impersonatedParent.value ? { ...impersonatedParent.value, role: 'parent' } : rawUser.value));
const isAdmin = computed(() => !isImpersonating.value && ['super_admin', 'admin'].includes(rawUser.value?.role || ''));
const canEditAvatar = computed(() => !isImpersonating.value || (Boolean(impersonatedParent.value) && impersonatedParent.value?.has_account !== false));

const roleLabel = computed(() => {
    if (isImpersonating.value) return 'Akun Wali Murid (Impersonasi)';
    const role = user.value?.role;
    if (role === 'super_admin') return 'Super Admin Yayasan';
    if (role === 'admin') return `Admin Unit ${(user.value?.unit || '').toUpperCase()}`;
    return 'Akun Wali Murid';
});

const stopImpersonate = () => {
    router.post('/admin/impersonate/stop');
};

const avatarInputRef = ref<HTMLInputElement | null>(null);
const avatarForm = useForm({
    avatar: null as File | null,
});

const triggerAvatarPicker = () => {
    if (!canEditAvatar.value || avatarForm.processing) return;
    avatarInputRef.value?.click();
};

const handleAvatarChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    avatarForm.avatar = file;
    avatarForm.post('/settings/profile/avatar', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            avatarForm.reset();
        },
        onError: (errs) => {
            toast.error((errs as any)?.avatar || 'Gagal mengunggah foto profil (maks. 2 MB JPG/PNG/WEBP).');
        },
        onFinish: () => {
            if (avatarInputRef.value) avatarInputRef.value.value = '';
        },
    });
};

const removeAvatar = () => {
    if (!canEditAvatar.value || avatarForm.processing) return;
    router.delete('/settings/profile/avatar', {
        preserveScroll: true,
        onError: () => toast.error('Gagal menghapus foto profil.'),
    });
};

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
                <div class="relative shrink-0">
                    <div class="w-14 h-14 rounded-2xl overflow-hidden bg-linear-to-br from-[#009846] to-teal-600 text-white font-extrabold text-base flex items-center justify-center border border-slate-200/70 dark:border-zinc-700">
                        <img v-if="user?.avatar" :src="user.avatar" :alt="user?.name || 'Profil'" class="w-full h-full object-cover" />
                        <span v-else>{{ initials }}</span>
                    </div>
                    <button
                        v-if="canEditAvatar"
                        type="button"
                        @click="triggerAvatarPicker"
                        :disabled="avatarForm.processing"
                        title="Ubah Foto Profil"
                        class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[#009846] dark:text-emerald-400 shadow-sm flex items-center justify-center cursor-pointer active:scale-90"
                    >
                        <Camera class="w-3.5 h-3.5" />
                    </button>
                    <input ref="avatarInputRef" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="handleAvatarChange" />
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ user?.name }}</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ user?.email || 'Email belum terdaftar' }}</p>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                        <span class="inline-block px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#007a38] dark:text-emerald-300 text-[9.5px] font-extrabold uppercase">
                            {{ roleLabel }}
                        </span>
                        <button
                            v-if="canEditAvatar"
                            type="button"
                            @click="triggerAvatarPicker"
                            :disabled="avatarForm.processing"
                            class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-[10px] font-bold cursor-pointer"
                        >
                            {{ avatarForm.processing ? 'Mengunggah...' : user?.avatar ? 'Ganti Foto' : 'Upload Foto' }}
                        </button>
                        <button
                            v-if="canEditAvatar && user?.avatar"
                            type="button"
                            @click="removeAvatar"
                            class="p-1 rounded-full text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer"
                            title="Hapus Foto"
                        >
                            <Trash2 class="w-3 h-3" />
                        </button>
                    </div>
                </div>
            </div>

            <div
                v-if="isImpersonating"
                class="p-2.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-[11px] font-semibold text-amber-800 dark:text-amber-200"
            >
                <span v-if="impersonatedParent?.has_account === false">
                    Siswa ini belum memiliki akun wali murid tersinkronisasi. Data berikut diambil dari metadata siswa.
                </span>
                <span v-else>
                    Mode pratinjau impersonasi aktif — menampilkan akun wali murid secara hanya-baca.
                </span>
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
                        :key="`m-name-${user?.id ?? 'none'}`"
                        name="name"
                        :value="user?.name || ''"
                        :disabled="isImpersonating"
                        required
                        class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-medium disabled:opacity-75"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="space-y-1">
                    <label for="email" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Alamat Email</label>
                    <input
                        id="email"
                        :key="`m-email-${user?.id ?? 'none'}`"
                        type="email"
                        name="email"
                        :value="user?.email || ''"
                        :disabled="isImpersonating"
                        required
                        class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-medium disabled:opacity-75"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="space-y-1">
                    <label for="phone" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">No. WhatsApp</label>
                    <input
                        id="phone"
                        :key="`m-phone-${user?.id ?? 'none'}`"
                        type="tel"
                        name="phone"
                        :value="user?.phone || ''"
                        :disabled="isImpersonating"
                        placeholder="08xxxxxxxxxx"
                        class="w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono disabled:opacity-75"
                    />
                    <InputError :message="errors.phone" />
                </div>

                <div v-if="!isImpersonating && props.mustVerifyEmail && !user?.email_verified_at" class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-xs text-amber-800 dark:text-amber-300">
                    Email belum terverifikasi.
                    <Link :href="send()" as="button" class="underline font-bold ml-1">Kirim ulang</Link>
                </div>

                <button
                    v-if="!isImpersonating"
                    type="submit"
                    :disabled="processing"
                    class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold cursor-pointer disabled:opacity-60"
                >
                    {{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </button>
                <p v-if="!isImpersonating && recentlySuccessful" class="text-xs font-bold text-[#009846] text-center">Profil tersimpan.</p>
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
                    v-if="!isImpersonating"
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

            <button
                v-if="isImpersonating"
                type="button"
                @click="stopImpersonate"
                class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-amber-700 dark:text-amber-300 active:bg-amber-50/40 dark:active:bg-amber-950/30 cursor-pointer"
            >
                <span class="flex items-center gap-3">
                    <LogOut class="w-4 h-4" />
                    <span>Keluar Mode Impersonasi</span>
                </span>
                <ChevronRight class="w-4 h-4 opacity-60" />
            </button>

            <Link
                v-else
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
