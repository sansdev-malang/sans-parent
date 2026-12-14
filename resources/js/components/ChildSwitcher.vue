<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePage, router, useForm } from '@inertiajs/vue3';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Check, ChevronDown, UserPlus, Link2, AlertCircle, ShieldCheck, GraduationCap } from '@lucide/vue';
import type { Auth, Student, StudentEnrollment } from '@/types';

const page = usePage<{ auth: Auth }>();

const students = computed<Student[]>(() => page.props.auth?.students || []);
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent || null);
const isParentRole = computed<boolean>(() => {
    const role = page.props.auth?.user?.role;
    return role === 'parent' || !role;
});

const isLinkModalOpen = ref(false);

const linkForm = useForm({
    identifier: '',
    verification_key: '',
});

const getInitials = (name?: string | null) => {
    const words = (name || '')
        .replace(/[^a-zA-Z0-9\s]/g, ' ')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return (words[0]?.slice(0, 2) || 'S').toUpperCase();
};

const getShortDisplayName = (student?: { nickname?: string | null; name?: string | null } | null) => {
    if (!student) return 'Pilih Anak';
    const rawNick = (student.nickname || '').split('/')[0]?.trim();
    if (rawNick) return rawNick;
    return (student.name || '').trim().split(/\s+/)[0] || 'Pilih Anak';
};

const switchStudent = (student: { id: number }) => {
    if (activeStudent.value?.id === student.id) return;
    router.post(`/switch-student/${student.id}`, {}, {
        preserveScroll: true,
    });
};

const isGroupSelected = (student: Student) => {
    if (!activeStudent.value) return false;
    if (activeStudent.value.id === student.id) return true;
    return Boolean(student.enrollments?.some((e) => e.id === activeStudent.value?.id));
};

const activeEnrollments = computed<StudentEnrollment[]>(() => activeStudent.value?.enrollments || []);

const submitLinkChild = () => {
    linkForm.post('/link-child', {
        preserveScroll: true,
        onSuccess: () => {
            isLinkModalOpen.value = false;
            linkForm.reset();
        },
    });
};
</script>

<template>
    <div class="flex items-center">
        <!-- 1. JIKA WALI MURID SUDAH MEMILIKI SISWA TERHUBUNG -->
        <div v-if="students.length > 0">
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="outline"
                        class="h-8.5 sm:h-9 px-2 sm:px-3 gap-1.5 sm:gap-2 rounded-full sm:rounded-xl bg-card hover:bg-accent/60 border border-border/70 shadow-xs transition-all cursor-pointer"
                    >
                        <Avatar class="h-5.5 w-5.5 sm:h-6 sm:w-6 rounded-full ring-1 ring-border text-[11px] font-semibold shrink-0">
                            <AvatarImage v-if="activeStudent?.photo_url" :src="activeStudent.photo_url" :alt="activeStudent.name" />
                            <AvatarFallback class="bg-primary/10 text-primary font-bold text-[10px]">
                                {{ getInitials(activeStudent?.name || activeStudent?.nickname) }}
                            </AvatarFallback>
                        </Avatar>

                        <div class="flex items-center text-left leading-none gap-1">
                            <span class="text-xs sm:text-sm font-semibold max-w-[74px] sm:max-w-[130px] truncate">
                                {{ getShortDisplayName(activeStudent) }}
                            </span>
                            <span
                                v-if="activeStudent?.is_alumni"
                                class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-amber-500/15 text-amber-700 dark:text-amber-300 shrink-0"
                            >
                                Alumni
                            </span>
                        </div>

                        <ChevronDown class="h-3.5 w-3.5 text-muted-foreground/80 shrink-0" />
                    </Button>
                </DropdownMenuTrigger>

                <DropdownMenuContent align="end" class="w-72 rounded-2xl p-1.5 shadow-xl border border-border/70">
                    <DropdownMenuLabel class="px-3 py-2 text-xs font-medium text-muted-foreground flex items-center justify-between">
                        <span>Ganti Profil Anak</span>
                        <span class="text-[11px] text-muted-foreground/70">
                            {{ students.length }} Anak Terdaftar
                        </span>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />

                    <DropdownMenuGroup class="space-y-1">
                        <DropdownMenuItem
                            v-for="student in students"
                            :key="student.id"
                            @click="switchStudent(student)"
                            class="flex items-center justify-between p-2 rounded-xl cursor-pointer transition-colors"
                            :class="[isGroupSelected(student) ? 'bg-muted font-medium' : 'hover:bg-muted/60']"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <Avatar class="h-8 w-8 rounded-full ring-1 ring-border text-xs shrink-0">
                                    <AvatarImage v-if="student.photo_url" :src="student.photo_url" :alt="student.name" />
                                    <AvatarFallback class="bg-primary/10 text-primary font-semibold">
                                        {{ getInitials(student.name || student.nickname) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="flex flex-col min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs sm:text-sm font-medium truncate">{{ student.name }}</span>
                                        <span class="text-[10px] text-muted-foreground font-normal shrink-0">
                                            ({{ student.unit?.toUpperCase() }})
                                        </span>
                                        <span
                                            v-if="student.is_alumni"
                                            class="text-[9px] font-bold px-1.5 py-0.2 rounded bg-amber-500/15 text-amber-700 dark:text-amber-300 shrink-0"
                                        >
                                            Alumni
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-muted-foreground truncate">
                                        {{ student.classroom }} &bull; NIS: {{ student.nis }}
                                    </span>
                                </div>
                            </div>

                            <Check v-if="isGroupSelected(student)" class="h-4 w-4 text-foreground shrink-0 ml-2" />
                        </DropdownMenuItem>
                    </DropdownMenuGroup>

                    <!-- Switcher Jenjang untuk Anak yang Punya Riwayat Lintas Unit (KB/TK -> SD -> SMP) -->
                    <template v-if="activeEnrollments.length > 1">
                        <DropdownMenuSeparator />
                        <DropdownMenuLabel class="px-3 py-1.5 text-[11px] font-semibold text-muted-foreground flex items-center gap-1.5">
                            <GraduationCap class="h-3.5 w-3.5 text-primary" />
                            <span>Jenjang & Arsip Anak Ini</span>
                        </DropdownMenuLabel>
                        <DropdownMenuGroup class="space-y-1">
                            <DropdownMenuItem
                                v-for="enr in activeEnrollments"
                                :key="enr.id"
                                @click="switchStudent(enr)"
                                class="flex items-center justify-between px-2.5 py-1.5 rounded-xl cursor-pointer text-xs"
                                :class="[activeStudent?.id === enr.id ? 'bg-primary/10 text-primary font-semibold' : 'hover:bg-muted/60']"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="uppercase font-bold">{{ enr.unit }}</span>
                                        <span class="truncate text-muted-foreground font-normal">{{ enr.classroom }}</span>
                                    </div>
                                    <span class="text-[10px] text-muted-foreground">
                                        {{ enr.is_alumni ? `Arsip (${enr.status_label})` : 'Jenjang Aktif' }} &bull; TA {{ enr.academic_year }}
                                    </span>
                                </div>
                                <Check v-if="activeStudent?.id === enr.id" class="h-3.5 w-3.5 text-primary shrink-0 ml-2" />
                            </DropdownMenuItem>
                        </DropdownMenuGroup>
                    </template>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <!-- 2. JIKA WALI MURID BELUM MEMILIKI SISWA TERHUBUNG -->
        <div v-else-if="isParentRole">
            <Button
                variant="outline"
                size="sm"
                @click="isLinkModalOpen = true"
                class="h-9 px-3 gap-2 rounded-xl border-dashed border-primary/50 text-primary hover:bg-primary/10 font-bold text-xs cursor-pointer"
            >
                <Link2 class="h-3.5 w-3.5" />
                <span>Hubungkan Profil Anak</span>
            </Button>
        </div>

        <!-- MODAL POPUP HUBUNGKAN ANAK -->
        <Teleport to="body">
            <div v-if="isLinkModalOpen" data-modal-backdrop="true" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 overscroll-contain" @click.self="isLinkModalOpen = false">
            <div class="bg-card border border-border rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-start justify-between border-b border-border/60 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="size-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                            <Link2 class="size-4.5" />
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-foreground">Hubungkan Profil Anak</h2>
                            <p class="text-[11px] text-muted-foreground">Tautkan akun Anda dengan data siswa di database sekolah</p>
                        </div>
                    </div>
                    <button @click="isLinkModalOpen = false" class="text-muted-foreground hover:text-foreground text-sm cursor-pointer">&times;</button>
                </div>

                <form @submit.prevent="submitLinkChild" class="space-y-3.5">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground">Nomor Induk Siswa (NIS) atau NISN</label>
                        <input
                            v-model="linkForm.identifier"
                            type="text"
                            required
                            placeholder="cth: 2225 atau 0123456789"
                            class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <div v-if="linkForm.errors.identifier" class="text-[11px] text-red-500">{{ linkForm.errors.identifier }}</div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-foreground flex items-center justify-between">
                            <span>Verifikasi Keamanan (Tanggal Lahir atau No. KK)</span>
                            <span class="text-[10px] text-muted-foreground font-normal">Opsional</span>
                        </label>
                        <input
                            v-model="linkForm.verification_key"
                            type="text"
                            placeholder="Format: YYYY-MM-DD atau Nomor KK"
                            class="w-full h-9 px-3 rounded-xl border border-border/80 bg-background text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                        />
                        <p class="text-[10px] text-muted-foreground">
                            Contoh tanggal lahir: <code class="px-1 py-0.5 rounded bg-muted">2020-06-20</code>
                        </p>
                        <div v-if="linkForm.errors.verification_key" class="text-[11px] text-red-500">{{ linkForm.errors.verification_key }}</div>
                    </div>

                    <div class="p-3 rounded-xl bg-primary/5 border border-primary/20 text-[11px] text-muted-foreground flex items-start gap-2">
                        <ShieldCheck class="size-4 text-primary shrink-0 mt-0.5" />
                        <span>Sistem otomatis mencari data di jenjang PAUD, SD, maupun SMP dan langsung menghubungkannya ke menu dropdown Anda.</span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="isLinkModalOpen = false"
                            class="h-9 px-4 text-xs font-semibold rounded-xl cursor-pointer"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="linkForm.processing"
                            class="h-9 px-4 text-xs font-bold rounded-xl bg-primary text-primary-foreground cursor-pointer shadow-xs"
                        >
                            {{ linkForm.processing ? 'Menghubungkan...' : 'Hubungkan Siswa' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
