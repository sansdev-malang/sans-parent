<script setup lang="ts">
import { computed } from 'vue';
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { KeyRound, Palette, ShieldCheck, User } from '@lucide/vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import ManagePasskeys, {
    type Props as ManagePasskeysProps,
} from '@/components/ManagePasskeys.vue';
import ManageTwoFactor, {
    type Props as ManageTwoFactorProps,
} from '@/components/ManageTwoFactor.vue';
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
const isAdmin = computed(() =>
    ['super_admin', 'admin'].includes(user.value?.role || ''),
);
</script>

<template>
    <Head title="Keamanan & Kata Sandi" />

    <div class="space-y-4 p-4">
        <nav
            class="grid grid-cols-3 gap-1 rounded-2xl border border-slate-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900"
        >
            <Link
                :href="editProfile()"
                class="flex items-center justify-center gap-1 rounded-xl py-2 text-center text-xs font-bold text-slate-600 dark:text-zinc-300"
            >
                <User class="h-3.5 w-3.5" />
                <span>Profil</span>
            </Link>
            <Link
                :href="editSecurity()"
                class="flex items-center justify-center gap-1 rounded-xl bg-[#009846] py-2 text-center text-xs font-extrabold text-white"
            >
                <ShieldCheck class="h-3.5 w-3.5" />
                <span>Keamanan</span>
            </Link>
            <Link
                :href="editAppearance()"
                class="flex items-center justify-center gap-1 rounded-xl py-2 text-center text-xs font-bold text-slate-600 dark:text-zinc-300"
            >
                <Palette class="h-3.5 w-3.5" />
                <span>Tampilan</span>
            </Link>
        </nav>

        <section
            class="space-y-4 rounded-3xl border border-slate-200/80 bg-white p-4 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div
                class="flex items-center gap-2.5 border-b border-slate-100 pb-2 dark:border-zinc-800"
            >
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400"
                >
                    <KeyRound class="h-4 w-4" />
                </span>
                <div>
                    <h2
                        class="text-sm font-extrabold text-slate-900 dark:text-white"
                    >
                        Ubah Kata Sandi
                    </h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                        Minimal 8 karakter yang kuat &amp; aman.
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
                class="space-y-3"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="space-y-1">
                    <label
                        for="current_password"
                        class="text-[11px] font-bold text-slate-700 dark:text-zinc-200"
                        >Kata Sandi Saat Ini</label
                    >
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        class="h-10 w-full rounded-2xl text-xs"
                        autocomplete="current-password"
                        placeholder="Sandi saat ini"
                    />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="space-y-1">
                    <label
                        for="password"
                        class="text-[11px] font-bold text-slate-700 dark:text-zinc-200"
                        >Kata Sandi Baru</label
                    >
                    <PasswordInput
                        id="password"
                        name="password"
                        class="h-10 w-full rounded-2xl text-xs"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="space-y-1">
                    <label
                        for="password_confirmation"
                        class="text-[11px] font-bold text-slate-700 dark:text-zinc-200"
                        >Konfirmasi Kata Sandi Baru</label
                    >
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        class="h-10 w-full rounded-2xl text-xs"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <button
                    type="submit"
                    :disabled="processing"
                    class="h-10 w-full cursor-pointer rounded-2xl bg-[#009846] text-xs font-extrabold text-white disabled:opacity-60"
                >
                    {{ processing ? 'Menyimpan...' : 'Simpan Kata Sandi' }}
                </button>
                <p
                    v-if="recentlySuccessful"
                    class="text-center text-xs font-bold text-[#009846]"
                >
                    Kata sandi diperbarui.
                </p>
            </Form>
        </section>

        <ManageTwoFactor
            v-if="isAdmin && props.canManageTwoFactor"
            :two-factor-enabled="props.twoFactorEnabled"
            :requires-confirmation="props.requiresConfirmation"
        />
        <ManagePasskeys
            v-if="isAdmin && props.canManagePasskeys"
            :passkeys="props.passkeys"
        />
    </div>
</template>
