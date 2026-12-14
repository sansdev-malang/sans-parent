<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { Building2, Palette, Save } from '@lucide/vue';

interface SystemSettingsData {
    app_name: string;
    app_short_name: string;
    app_tagline: string;
    login_hero_title?: string | null;
    login_hero_subtitle?: string | null;
    app_logo?: string | null;
    login_logo?: string | null;
    app_logo_text: string;
    app_favicon?: string | null;
    copyright_text: string;
    foundation_name: string;
    foundation_legal?: string | null;
    foundation_address?: string | null;
    foundation_phone?: string | null;
    foundation_email?: string | null;
    foundation_website?: string | null;
    helpdesk_whatsapp?: string | null;
    helpdesk_hours?: string | null;
    login_bg_type?: 'gradient' | 'image' | 'video';
    login_bg_gradient?: string | null;
    login_bg_image?: string | null;
    login_bg_video?: string | null;
    login_bg_overlay_opacity?: number;
}

const props = defineProps<{ settings: SystemSettingsData }>();

const activeTab = ref<'identity' | 'foundation' | 'login'>('identity');

const form = useForm({
    app_name: props.settings.app_name || '',
    app_short_name: props.settings.app_short_name || '',
    app_tagline: props.settings.app_tagline || '',
    login_hero_title: props.settings.login_hero_title || '',
    login_hero_subtitle: props.settings.login_hero_subtitle || '',
    app_logo_text: props.settings.app_logo_text || '',
    copyright_text: props.settings.copyright_text || '',
    foundation_name: props.settings.foundation_name || '',
    foundation_legal: props.settings.foundation_legal || '',
    foundation_address: props.settings.foundation_address || '',
    foundation_phone: props.settings.foundation_phone || '',
    foundation_email: props.settings.foundation_email || '',
    foundation_website: props.settings.foundation_website || '',
    helpdesk_whatsapp: props.settings.helpdesk_whatsapp || '',
    helpdesk_hours: props.settings.helpdesk_hours || '',
    login_bg_type: (props.settings.login_bg_type || 'gradient') as 'gradient' | 'image' | 'video',
    login_bg_gradient: props.settings.login_bg_gradient || 'emerald',
    login_bg_overlay_opacity: props.settings.login_bg_overlay_opacity ?? 60,
    app_logo: null as File | null,
    app_favicon: null as File | null,
});

const onLogoFile = (field: 'app_logo' | 'app_favicon', e: Event) => {
    const f = (e.target as HTMLInputElement).files?.[0] || null;
    form[field] = f;
};

const submitSettings = () => {
    form.post('/admin/system-settings', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => toast.success('Pengaturan branding & yayasan tersimpan.'),
        onError: (err) => toast.error((Object.values(err)[0] as string) || 'Gagal menyimpan pengaturan.'),
    });
};
</script>

<template>
    <Head title="Branding & Identitas Yayasan" />

    <div class="p-4 space-y-4">
        <div class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
            <button
                v-for="tab in [
                    { key: 'identity', label: 'Aplikasi' },
                    { key: 'foundation', label: 'Yayasan' },
                    { key: 'login', label: 'Tampilan' },
                ]"
                :key="tab.key"
                type="button"
                @click="activeTab = tab.key as any"
                class="py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                :class="activeTab === tab.key ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300'"
            >
                {{ tab.label }}
            </button>
        </div>

        <form @submit.prevent="submitSettings" class="space-y-4">
            <section v-show="activeTab === 'identity'" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                    <Palette class="w-4 h-4 text-[#009846]" />
                    <span>Identitas Aplikasi</span>
                </div>
                <div>
                    <label class="text-[11px] font-bold">Nama Aplikasi</label>
                    <input v-model="form.app_name" type="text" required class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-[11px] font-bold">Nama Singkat</label>
                        <input v-model="form.app_short_name" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Teks Ikon Fallback</label>
                        <input v-model="form.app_logo_text" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    </div>
                </div>
                <div>
                    <label class="text-[11px] font-bold">Tagline</label>
                    <input v-model="form.app_tagline" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-[11px] font-bold">Ganti Logo</label>
                        <input type="file" accept="image/*" @change="onLogoFile('app_logo', $event)" class="mt-1 w-full text-[11px]" />
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Ganti Favicon</label>
                        <input type="file" accept="image/*" @change="onLogoFile('app_favicon', $event)" class="mt-1 w-full text-[11px]" />
                    </div>
                </div>
                <div>
                    <label class="text-[11px] font-bold">Copyright Footer</label>
                    <input v-model="form.copyright_text" type="text" required class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>
            </section>

            <section v-show="activeTab === 'foundation'" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                    <Building2 class="w-4 h-4 text-[#009846]" />
                    <span>Identitas Yayasan</span>
                </div>
                <div>
                    <label class="text-[11px] font-bold">Nama Yayasan</label>
                    <input v-model="form.foundation_name" type="text" required class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>
                <div>
                    <label class="text-[11px] font-bold">Motto / Legalitas</label>
                    <input v-model="form.foundation_legal" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>
                <div>
                    <label class="text-[11px] font-bold">Alamat Yayasan</label>
                    <textarea v-model="form.foundation_address" rows="2" class="mt-1 w-full rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 p-3 text-xs"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-[11px] font-bold">Telepon</label>
                        <input v-model="form.foundation_phone" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs font-mono" />
                    </div>
                    <div>
                        <label class="text-[11px] font-bold">Email</label>
                        <input v-model="form.foundation_email" type="email" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                    </div>
                </div>
            </section>

            <section v-show="activeTab === 'login'" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs">
                <div class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Teks &amp; Tema Login</div>
                <div>
                    <label class="text-[11px] font-bold">Judul Hero Login (Desktop)</label>
                    <input v-model="form.login_hero_title" type="text" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs" />
                </div>
                <div>
                    <label class="text-[11px] font-bold">Preset Gradien Background</label>
                    <select v-model="form.login_bg_gradient" class="mt-1 w-full h-10 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 px-3 text-xs">
                        <option value="emerald">Hijau Emerald (SAANS)</option>
                        <option value="blue">Biru Samudera</option>
                        <option value="violet">Royal Violet</option>
                        <option value="teal">Toska Tropis</option>
                        <option value="sunset">Sunset Warm</option>
                        <option value="rose">Crimson Rose</option>
                        <option value="slate">Slate Minimalis</option>
                    </select>
                </div>
            </section>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-md cursor-pointer disabled:opacity-60"
            >
                <Save class="w-4 h-4" />
                <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}</span>
            </button>
        </form>
    </div>
</template>
