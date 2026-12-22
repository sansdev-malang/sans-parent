<script setup lang="ts">
import { computed } from 'vue';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { CheckCircle2, KeyRound, ShieldCheck } from '@lucide/vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import ManagePasskeys, {
    type Props as ManagePasskeysProps,
} from '@/components/ManagePasskeys.vue';
import ManageTwoFactor, {
    type Props as ManageTwoFactorProps,
} from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: '/dashboard',
            },
            {
                title: 'Keamanan & Sandi',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);
const isAdmin = computed(() =>
    ['super_admin', 'admin'].includes(user.value?.role || ''),
);
const flashSuccess = computed(() => (page.props.flash as any)?.success);
</script>

<template>
    <Head title="Keamanan & Kata Sandi" />

    <div class="space-y-5">
        <div
            v-if="flashSuccess"
            class="flex items-center gap-2 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
        >
            <CheckCircle2 class="h-4 w-4 shrink-0" />
            <span>{{ flashSuccess }}</span>
        </div>

        <!-- Card Ubah Kata Sandi -->
        <div
            class="space-y-5 rounded-2xl border border-border/70 bg-card p-5 shadow-xs sm:p-6"
        >
            <div
                class="flex items-center gap-2.5 border-b border-border/50 pb-4"
            >
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                >
                    <KeyRound class="h-4.5 w-4.5" />
                </div>
                <div>
                    <h2 class="text-sm font-bold text-foreground sm:text-base">
                        Ubah Kata Sandi
                    </h2>
                    <p class="text-[11px] text-muted-foreground">
                        Gunakan kombinasi huruf dan angka yang mudah diingat
                        namun sulit ditebak orang lain.
                    </p>
                </div>
            </div>

            <Form
                v-bind="SecurityController.update.form()"
                :options="{ preserveScroll: true }"
                reset-on-success
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                class="max-w-lg space-y-4"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="space-y-1.5">
                    <Label for="current_password" class="text-xs font-semibold"
                        >Kata Sandi Saat Ini</Label
                    >
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        class="block h-10 w-full rounded-xl text-xs"
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi saat ini"
                    />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="space-y-1.5">
                    <Label for="password" class="text-xs font-semibold"
                        >Kata Sandi Baru</Label
                    >
                    <PasswordInput
                        id="password"
                        name="password"
                        class="block h-10 w-full rounded-xl text-xs"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="space-y-1.5">
                    <Label
                        for="password_confirmation"
                        class="text-xs font-semibold"
                        >Konfirmasi Kata Sandi Baru</Label
                    >
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        class="block h-10 w-full rounded-xl text-xs"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <Button
                        :disabled="processing"
                        data-test="update-password-button"
                        class="h-9.5 cursor-pointer rounded-xl bg-emerald-600 px-5 text-xs font-bold text-white hover:bg-emerald-700"
                    >
                        Simpan Kata Sandi
                    </Button>
                    <span
                        v-if="recentlySuccessful"
                        class="text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                    >
                        Kata sandi diperbarui
                    </span>
                </div>
            </Form>
        </div>

        <!-- Tips Keamanan Akun Wali Murid -->
        <div
            class="flex items-start gap-3 rounded-2xl border border-emerald-500/20 bg-emerald-500/5 p-4"
        >
            <ShieldCheck
                class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400"
            />
            <div
                class="space-y-1 text-[11px] leading-relaxed text-muted-foreground"
            >
                <p class="font-bold text-foreground">Tips Keamanan Akun</p>
                <p>
                    Jangan membagikan kata sandi akun kepada pihak lain agar
                    informasi penjemputan Digital Pickup dan data Buku Induk
                    ananda tetap terjaga keamanannya.
                </p>
            </div>
        </div>

        <!-- Opsi Lanjutan khusus Admin -->
        <template v-if="isAdmin">
            <ManageTwoFactor
                :canManageTwoFactor="canManageTwoFactor"
                :requiresConfirmation="requiresConfirmation"
                :twoFactorEnabled="twoFactorEnabled"
            />
            <ManagePasskeys
                :canManagePasskeys="canManagePasskeys"
                :passkeys="passkeys"
            />
        </template>
    </div>
</template>
