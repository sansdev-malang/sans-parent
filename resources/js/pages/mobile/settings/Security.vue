<script setup lang="ts">
import { computed } from 'vue';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { KeyRound, Palette, ShieldCheck, User } from '@lucide/vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import ManagePasskeys, { type Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManageTwoFactor, { type Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();
const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);
const isAdmin = computed(() => ['super_admin', 'admin'].includes(user.value?.role || ''));
</script>

<template>
    <Head title="Keamanan & Kata Sandi" />

    <div class="p-4 space-y-4">
        <nav class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <Link :href="editProfile()" class="py-2 rounded-xl text-xs font-bold text-center text-slate-600 dark:text-zinc-300 flex items-center justify-center gap-1">
                <User class="w-3.5 h-3.5" />
                <span>Profil</span>
            </Link>
            <Link :href="editSecurity()" class="py-2 rounded-xl text-xs font-extrabold text-center bg-[#009846] text-white flex items-center justify-center gap-1">
                <ShieldCheck class="w-3.5 h-3.5" />
                <span>Keamanan</span>
            </Link>
            <Link :href="editAppearance()" class="py-2 rounded-xl text-xs font-bold text-center text-slate-600 dark:text-zinc-300 flex items-center justify-center gap-1">
                <Palette class="w-3.5 h-3.5" />
                <span>Tampilan</span>
            </Link>
        </nav>

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-4">
            <div class="flex items-center gap-2.5 pb-2 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <KeyRound class="w-4 h-4" />
                </span>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Ubah Kata Sandi</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400">Minimal 8 karakter yang kuat &amp; aman.</p>
                </div>
            </div>

            <Form
                v-bind="SecurityController.update.form()"
                :options="{ preserveScroll: true }"
                reset-on-success
                :reset-on-error="['password', 'password_confirmation', 'current_password']"
                class="space-y-3"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="space-y-1">
                    <label for="current_password" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Kata Sandi Saat Ini</label>
                    <PasswordInput id="current_password" name="current_password" class="w-full h-10 rounded-2xl text-xs" autocomplete="current-password" placeholder="Sandi saat ini" />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="space-y-1">
                    <label for="password" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Kata Sandi Baru</label>
                    <PasswordInput id="password" name="password" class="w-full h-10 rounded-2xl text-xs" autocomplete="new-password" placeholder="Minimal 8 karakter" :passwordrules="props.passwordRules" />
                    <InputError :message="errors.password" />
                </div>

                <div class="space-y-1">
                    <label for="password_confirmation" class="text-[11px] font-bold text-slate-700 dark:text-zinc-200">Konfirmasi Kata Sandi Baru</label>
                    <PasswordInput id="password_confirmation" name="password_confirmation" class="w-full h-10 rounded-2xl text-xs" autocomplete="new-password" placeholder="Ulangi kata sandi baru" :passwordrules="props.passwordRules" />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <button
                    type="submit"
                    :disabled="processing"
                    class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold cursor-pointer disabled:opacity-60"
                >
                    {{ processing ? 'Menyimpan...' : 'Simpan Kata Sandi' }}
                </button>
                <p v-if="recentlySuccessful" class="text-xs font-bold text-[#009846] text-center">Kata sandi diperbarui.</p>
            </Form>
        </section>

        <ManageTwoFactor
            v-if="isAdmin && props.canManageTwoFactor"
            :two-factor-enabled="props.twoFactorEnabled"
            :requires-confirmation="props.requiresConfirmation"
        />
        <ManagePasskeys v-if="isAdmin && props.canManagePasskeys" :passkeys="props.passkeys" />
    </div>
</template>
