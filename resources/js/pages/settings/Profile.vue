<script setup lang="ts">
import { computed, ref } from 'vue';
import { Form, Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    Camera,
    CheckCircle2,
    FileText,
    GraduationCap,
    Info,
    Mail,
    Phone,
    Plus,
    ShieldAlert,
    Trash2,
    User as UserIcon,
    Users,
} from '@lucide/vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Profil & Pengaturan',
                href: edit(),
            },
        ],
    },
});

type LinkedStudent = {
    id: number;
    name: string;
    nis: string;
    unit: string;
    unit_label: string;
    classroom: string | null;
    academic_year: string | null;
    is_active: boolean;
};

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
const canEditAvatar = computed(() => !isImpersonating.value || (Boolean(impersonatedParent.value) && impersonatedParent.value?.has_account !== false));
const flashSuccess = computed(() => (page.props.flash as any)?.success);
const flashError = computed(() => (page.props.flash as any)?.error);

const roleLabel = computed(() => {
    if (isImpersonating.value) return 'Akun Wali Murid (Impersonasi)';
    const role = user.value?.role;
    if (role === 'super_admin') return 'Super Admin Yayasan';
    if (role === 'admin') return `Admin Unit ${(user.value?.unit || '').toUpperCase()}`;
    return 'Akun Wali Murid';
});

const initials = computed(() => {
    const n = user.value?.name || 'W';
    return n
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((x: string) => x[0]?.toUpperCase())
        .join('');
});

// Form Tautkan Anak Baru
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
</script>

<template>
    <Head title="Profil Akun" />

    <div class="space-y-5">
        <!-- Flash Alerts -->
        <div
            v-if="flashSuccess"
            class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-xs font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-2"
        >
            <CheckCircle2 class="w-4 h-4 shrink-0" />
            <span>{{ flashSuccess }}</span>
        </div>

        <div
            v-if="flashError"
            class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-xs font-semibold text-rose-700 dark:text-rose-300 flex items-center gap-2"
        >
            <ShieldAlert class="w-4 h-4 shrink-0" />
            <span>{{ flashError }}</span>
        </div>

        <!-- Card 1: Identitas Akun Wali Murid -->
        <div class="rounded-2xl border border-border/70 bg-card p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3.5 pb-4 border-b border-border/50">
                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                    <div class="relative shrink-0">
                        <div class="w-14 h-14 rounded-2xl overflow-hidden bg-linear-to-br from-emerald-500 to-teal-600 text-white font-bold text-base flex items-center justify-center shadow-sm border border-border/60">
                            <img v-if="user?.avatar" :src="user.avatar" :alt="user?.name || 'Profil'" class="w-full h-full object-cover" />
                            <span v-else>{{ initials }}</span>
                        </div>
                        <button
                            v-if="canEditAvatar"
                            type="button"
                            @click="triggerAvatarPicker"
                            :disabled="avatarForm.processing"
                            title="Ubah Foto Profil"
                            class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-background border border-border text-emerald-600 dark:text-emerald-400 shadow-sm flex items-center justify-center cursor-pointer hover:bg-muted"
                        >
                            <Camera class="w-3.5 h-3.5" />
                        </button>
                        <input ref="avatarInputRef" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="handleAvatarChange" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm sm:text-base font-bold text-foreground truncate">{{ user?.name }}</h2>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                {{ roleLabel }}
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground truncate mt-0.5">{{ user?.email || 'Email belum terdaftar' }}</p>
                    </div>
                </div>

                <div v-if="canEditAvatar" class="flex items-center gap-2 shrink-0">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 rounded-xl text-xs font-semibold gap-1.5 cursor-pointer"
                        :disabled="avatarForm.processing"
                        @click="triggerAvatarPicker"
                    >
                        <Camera class="w-3.5 h-3.5 text-emerald-600" />
                        <span>{{ avatarForm.processing ? 'Mengunggah...' : user?.avatar ? 'Ganti Foto' : 'Upload Foto' }}</span>
                    </Button>
                    <Button
                        v-if="user?.avatar"
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-8 rounded-xl text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-500/10 gap-1 cursor-pointer"
                        @click="removeAvatar"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>Hapus</span>
                    </Button>
                </div>
            </div>

            <div
                v-if="isImpersonating"
                class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs font-medium text-amber-800 dark:text-amber-200"
            >
                <span v-if="impersonatedParent?.has_account === false">
                    Siswa ini belum memiliki akun wali murid tersinkronisasi. Data berikut diambil dari metadata siswa.
                </span>
                <span v-else>
                    Mode pratinjau impersonasi aktif — menampilkan identitas akun wali murid secara hanya-baca.
                </span>
            </div>

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-4"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="name" class="text-xs font-semibold flex items-center gap-1.5">
                            <UserIcon class="w-3.5 h-3.5 text-muted-foreground" />
                            <span>Nama Lengkap Wali Murid</span>
                        </Label>
                        <Input
                            id="name"
                            :key="`d-name-${user?.id ?? 'none'}`"
                            name="name"
                            :default-value="user?.name || ''"
                            :disabled="isImpersonating"
                            required
                            autocomplete="name"
                            placeholder="Nama lengkap sesuai identitas"
                            class="h-10 rounded-xl text-xs"
                        />
                        <InputError :message="errors.name" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="email" class="text-xs font-semibold flex items-center gap-1.5">
                            <Mail class="w-3.5 h-3.5 text-muted-foreground" />
                            <span>Alamat Email</span>
                        </Label>
                        <Input
                            id="email"
                            :key="`d-email-${user?.id ?? 'none'}`"
                            type="email"
                            name="email"
                            :default-value="user?.email || ''"
                            :disabled="isImpersonating"
                            required
                            autocomplete="username"
                            placeholder="contoh@email.com"
                            class="h-10 rounded-xl text-xs"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="phone" class="text-xs font-semibold flex items-center gap-1.5">
                            <Phone class="w-3.5 h-3.5 text-muted-foreground" />
                            <span>No. HP / WhatsApp Aktif</span>
                        </Label>
                        <Input
                            id="phone"
                            :key="`d-phone-${user?.id ?? 'none'}`"
                            type="tel"
                            name="phone"
                            :default-value="user?.phone || ''"
                            :disabled="isImpersonating"
                            autocomplete="tel"
                            placeholder="08xxxxxxxxxx"
                            class="h-10 rounded-xl text-xs"
                        />
                        <InputError :message="errors.phone" />
                    </div>
                </div>

                <div v-if="!isImpersonating && props.mustVerifyEmail && !user?.email_verified_at" class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs space-y-1">
                    <p class="text-amber-800 dark:text-amber-300 font-medium">
                        Alamat email Anda belum terverifikasi.
                        <Link
                            :href="send()"
                            as="button"
                            class="underline font-bold cursor-pointer ml-1"
                        >
                            Kirim ulang tautan verifikasi.
                        </Link>
                    </p>
                    <p v-if="props.status === 'verification-link-sent'" class="text-emerald-600 font-semibold">
                        Tautan verifikasi baru telah dikirim ke alamat email Anda.
                    </p>
                </div>

                <div v-if="!isImpersonating" class="flex items-center gap-3 pt-2">
                    <Button
                        :disabled="processing"
                        data-test="update-profile-button"
                        class="h-9.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer"
                    >
                        Simpan Perubahan
                    </Button>
                    <span v-if="recentlySuccessful" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                        Tersimpan
                    </span>
                </div>
            </Form>
        </div>

        <!-- Card 2: Putra/Putri Terhubung -->
        <div class="rounded-2xl border border-border/70 bg-card p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-border/50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <Users class="w-4 h-4" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-foreground">Putra / Putri Terhubung</h3>
                        <p class="text-[11px] text-muted-foreground">Daftar ananda yang terhubung ke akun wali murid ini</p>
                    </div>
                </div>
                <Button
                    v-if="!isImpersonating"
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="showLinkForm = !showLinkForm"
                    class="h-8 rounded-xl text-xs font-semibold gap-1 cursor-pointer"
                >
                    <Plus class="w-3.5 h-3.5" />
                    <span>Tautkan Anak</span>
                </Button>
            </div>

            <!-- Inline Form Tautkan Anak -->
            <form
                v-if="showLinkForm"
                @submit.prevent="submitLinkChild"
                class="p-4 rounded-xl bg-muted/40 border border-border/70 space-y-3"
            >
                <p class="text-xs font-bold text-foreground">Tambahkan Tautan Anak Lainnya</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <Label class="text-[11px] font-semibold">NIS / NISN Siswa</Label>
                        <Input
                            v-model="linkForm.identifier"
                            required
                            placeholder="Masukkan NIS atau NISN ananda"
                            class="h-9 rounded-xl text-xs bg-background"
                        />
                    </div>
                    <div class="space-y-1">
                        <Label class="text-[11px] font-semibold">Tanggal Lahir / No. KK (Opsional)</Label>
                        <Input
                            v-model="linkForm.verification_key"
                            placeholder="Verifikasi tambahan jika diminta"
                            class="h-9 rounded-xl text-xs bg-background"
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="ghost" size="sm" @click="showLinkForm = false" class="h-8 text-xs cursor-pointer">
                        Batal
                    </Button>
                    <Button type="submit" size="sm" :disabled="linkForm.processing" class="h-8 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                        Hubungkan Anak
                    </Button>
                </div>
            </form>

            <div v-if="linkedStudents.length > 0" class="space-y-2.5">
                <div
                    v-for="child in linkedStudents"
                    :key="child.id"
                    class="p-3.5 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors"
                    :class="child.is_active ? 'border-emerald-500/40 bg-emerald-500/5' : 'border-border/60 bg-muted/20'"
                >
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600/15 text-emerald-700 dark:text-emerald-300 font-bold text-xs flex items-center justify-center shrink-0">
                            <GraduationCap class="w-4 h-4" />
                        </div>
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-bold text-foreground truncate">{{ child.name }}</span>
                                <span v-if="child.is_active" class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-bold">
                                    Aktif
                                </span>
                            </div>
                            <p class="text-[11px] text-muted-foreground">
                                {{ child.unit_label }} &bull; {{ child.classroom || '-' }} &bull; NIS {{ child.nis }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <Button
                            v-if="!child.is_active"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="switchToStudent(child.id)"
                            class="h-8 rounded-lg text-[11px] font-semibold cursor-pointer"
                        >
                            Pilih Aktif
                        </Button>
                        <Link
                            v-else
                            href="/student/dossier"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-card border border-border/80 hover:bg-muted text-[11px] font-semibold text-foreground"
                        >
                            <FileText class="w-3.5 h-3.5 text-emerald-600" />
                            <span>Buku Induk</span>
                        </Link>
                    </div>
                </div>
            </div>
            <p v-else class="text-xs text-muted-foreground text-center py-4">
                Belum ada data siswa yang tertaut dengan akun ini.
            </p>
        </div>

        <!-- Card 3: Informasi Keamanan Tautan Akun -->
        <div class="rounded-2xl border border-border/60 bg-muted/25 p-4 flex items-start gap-3">
            <Info class="w-4 h-4 text-muted-foreground shrink-0 mt-0.5" />
            <p class="text-[11px] text-muted-foreground leading-relaxed">
                Demi keamanan riwayat presensi, penjemputan, dan dokumen akademik ananda, penonaktifan atau penghapusan akun wali murid hanya dapat dilakukan melalui bagian Tata Usaha / Admin Unit sekolah.
            </p>
        </div>
    </div>
</template>
