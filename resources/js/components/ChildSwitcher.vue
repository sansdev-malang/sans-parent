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
import {
    Check,
    ChevronDown,
    UserPlus,
    Link2,
    AlertCircle,
    ShieldCheck,
    GraduationCap,
} from '@lucide/vue';
import type { Auth, Student, StudentEnrollment } from '@/types';

const page = usePage<{ auth: Auth }>();

const students = computed<Student[]>(() => page.props.auth?.students || []);
const activeStudent = computed<Student | null>(
    () => page.props.auth?.activeStudent || null,
);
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

const getShortDisplayName = (
    student?: { nickname?: string | null; name?: string | null } | null,
) => {
    if (!student) return 'Pilih Anak';
    const rawNick = (student.nickname || '').split('/')[0]?.trim();
    if (rawNick) return rawNick;
    return (student.name || '').trim().split(/\s+/)[0] || 'Pilih Anak';
};

const switchStudent = (student: { id: number }) => {
    if (activeStudent.value?.id === student.id) return;
    router.post(
        `/switch-student/${student.id}`,
        {},
        {
            preserveScroll: true,
        },
    );
};

const isGroupSelected = (student: Student) => {
    if (!activeStudent.value) return false;
    if (activeStudent.value.id === student.id) return true;
    return Boolean(
        student.enrollments?.some((e) => e.id === activeStudent.value?.id),
    );
};

const activeEnrollments = computed<StudentEnrollment[]>(
    () => activeStudent.value?.enrollments || [],
);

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
                        class="h-8.5 cursor-pointer gap-1.5 rounded-full border border-border/70 bg-card px-2 shadow-xs transition-all hover:bg-accent/60 sm:h-9 sm:gap-2 sm:rounded-xl sm:px-3"
                    >
                        <Avatar
                            class="h-5.5 w-5.5 shrink-0 rounded-full text-[11px] font-semibold ring-1 ring-border sm:h-6 sm:w-6"
                        >
                            <AvatarImage
                                v-if="activeStudent?.photo_url"
                                :src="activeStudent.photo_url"
                                :alt="activeStudent.name"
                            />
                            <AvatarFallback
                                class="bg-primary/10 text-[10px] font-bold text-primary"
                            >
                                {{
                                    getInitials(
                                        activeStudent?.name ||
                                            activeStudent?.nickname,
                                    )
                                }}
                            </AvatarFallback>
                        </Avatar>

                        <div
                            class="flex items-center gap-1 text-left leading-none"
                        >
                            <span
                                class="max-w-[74px] truncate text-xs font-semibold sm:max-w-[130px] sm:text-sm"
                            >
                                {{ getShortDisplayName(activeStudent) }}
                            </span>
                            <span
                                v-if="activeStudent?.is_alumni"
                                class="shrink-0 rounded-md bg-amber-500/15 px-1.5 py-0.5 text-[9px] font-bold text-amber-700 dark:text-amber-300"
                            >
                                Alumni
                            </span>
                        </div>

                        <ChevronDown
                            class="h-3.5 w-3.5 shrink-0 text-muted-foreground/80"
                        />
                    </Button>
                </DropdownMenuTrigger>

                <DropdownMenuContent
                    align="end"
                    class="w-72 rounded-2xl border border-border/70 p-1.5 shadow-xl"
                >
                    <DropdownMenuLabel
                        class="flex items-center justify-between px-3 py-2 text-xs font-medium text-muted-foreground"
                    >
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
                            class="flex cursor-pointer items-center justify-between rounded-xl p-2 transition-colors"
                            :class="[
                                isGroupSelected(student)
                                    ? 'bg-muted font-medium'
                                    : 'hover:bg-muted/60',
                            ]"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <Avatar
                                    class="h-8 w-8 shrink-0 rounded-full text-xs ring-1 ring-border"
                                >
                                    <AvatarImage
                                        v-if="student.photo_url"
                                        :src="student.photo_url"
                                        :alt="student.name"
                                    />
                                    <AvatarFallback
                                        class="bg-primary/10 font-semibold text-primary"
                                    >
                                        {{
                                            getInitials(
                                                student.name ||
                                                    student.nickname,
                                            )
                                        }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="flex min-w-0 flex-col">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="truncate text-xs font-medium sm:text-sm"
                                            >{{ student.name }}</span
                                        >
                                        <span
                                            class="shrink-0 text-[10px] font-normal text-muted-foreground"
                                        >
                                            ({{ student.unit?.toUpperCase() }})
                                        </span>
                                        <span
                                            v-if="student.is_alumni"
                                            class="py-0.2 shrink-0 rounded bg-amber-500/15 px-1.5 text-[9px] font-bold text-amber-700 dark:text-amber-300"
                                        >
                                            Alumni
                                        </span>
                                    </div>
                                    <span
                                        class="truncate text-[11px] text-muted-foreground"
                                    >
                                        {{ student.classroom }} &bull; NIS:
                                        {{ student.nis }}
                                    </span>
                                </div>
                            </div>

                            <Check
                                v-if="isGroupSelected(student)"
                                class="ml-2 h-4 w-4 shrink-0 text-foreground"
                            />
                        </DropdownMenuItem>
                    </DropdownMenuGroup>

                    <!-- Switcher Jenjang untuk Anak yang Punya Riwayat Lintas Unit (KB/TK -> SD -> SMP) -->
                    <template v-if="activeEnrollments.length > 1">
                        <DropdownMenuSeparator />
                        <DropdownMenuLabel
                            class="flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold text-muted-foreground"
                        >
                            <GraduationCap class="h-3.5 w-3.5 text-primary" />
                            <span>Jenjang & Arsip Anak Ini</span>
                        </DropdownMenuLabel>
                        <DropdownMenuGroup class="space-y-1">
                            <DropdownMenuItem
                                v-for="enr in activeEnrollments"
                                :key="enr.id"
                                @click="switchStudent(enr)"
                                class="flex cursor-pointer items-center justify-between rounded-xl px-2.5 py-1.5 text-xs"
                                :class="[
                                    activeStudent?.id === enr.id
                                        ? 'bg-primary/10 font-semibold text-primary'
                                        : 'hover:bg-muted/60',
                                ]"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold uppercase">{{
                                            enr.unit
                                        }}</span>
                                        <span
                                            class="truncate font-normal text-muted-foreground"
                                            >{{ enr.classroom }}</span
                                        >
                                    </div>
                                    <span
                                        class="text-[10px] text-muted-foreground"
                                    >
                                        {{
                                            enr.is_alumni
                                                ? `Arsip (${enr.status_label})`
                                                : 'Jenjang Aktif'
                                        }}
                                        &bull; TA {{ enr.academic_year }}
                                    </span>
                                </div>
                                <Check
                                    v-if="activeStudent?.id === enr.id"
                                    class="ml-2 h-3.5 w-3.5 shrink-0 text-primary"
                                />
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
                class="h-9 cursor-pointer gap-2 rounded-xl border-dashed border-primary/50 px-3 text-xs font-bold text-primary hover:bg-primary/10"
            >
                <Link2 class="h-3.5 w-3.5" />
                <span>Hubungkan Profil Anak</span>
            </Button>
        </div>

        <!-- MODAL POPUP HUBUNGKAN ANAK -->
        <Teleport to="body">
            <div
                v-if="isLinkModalOpen"
                data-modal-backdrop="true"
                class="fixed inset-0 z-50 flex items-center justify-center overscroll-contain bg-black/50 p-4 backdrop-blur-xs"
                @click.self="isLinkModalOpen = false"
            >
                <div
                    class="w-full max-w-md animate-in space-y-4 rounded-3xl border border-border bg-card p-6 shadow-2xl duration-150 zoom-in-95 fade-in"
                >
                    <div
                        class="flex items-start justify-between border-b border-border/60 pb-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary"
                            >
                                <Link2 class="size-4.5" />
                            </div>
                            <div>
                                <h2
                                    class="text-sm font-bold text-foreground sm:text-base"
                                >
                                    Hubungkan Profil Anak
                                </h2>
                                <p class="text-[11px] text-muted-foreground">
                                    Tautkan akun Anda dengan data siswa di
                                    database sekolah
                                </p>
                            </div>
                        </div>
                        <button
                            @click="isLinkModalOpen = false"
                            class="cursor-pointer text-sm text-muted-foreground hover:text-foreground"
                        >
                            &times;
                        </button>
                    </div>

                    <form @submit.prevent="submitLinkChild" class="space-y-3.5">
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-foreground"
                                >Nomor Induk Siswa (NIS) atau NISN</label
                            >
                            <input
                                v-model="linkForm.identifier"
                                type="text"
                                required
                                placeholder="cth: 2225 atau 0123456789"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <div
                                v-if="linkForm.errors.identifier"
                                class="text-[11px] text-red-500"
                            >
                                {{ linkForm.errors.identifier }}
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                class="flex items-center justify-between text-xs font-semibold text-foreground"
                            >
                                <span
                                    >Verifikasi Keamanan (Tanggal Lahir atau No.
                                    KK)</span
                                >
                                <span
                                    class="text-[10px] font-normal text-muted-foreground"
                                    >Opsional</span
                                >
                            </label>
                            <input
                                v-model="linkForm.verification_key"
                                type="text"
                                placeholder="Format: YYYY-MM-DD atau Nomor KK"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background px-3 text-xs text-foreground focus:ring-1 focus:ring-ring focus:outline-none"
                            />
                            <p class="text-[10px] text-muted-foreground">
                                Contoh tanggal lahir:
                                <code class="rounded bg-muted px-1 py-0.5"
                                    >2020-06-20</code
                                >
                            </p>
                            <div
                                v-if="linkForm.errors.verification_key"
                                class="text-[11px] text-red-500"
                            >
                                {{ linkForm.errors.verification_key }}
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2 rounded-xl border border-primary/20 bg-primary/5 p-3 text-[11px] text-muted-foreground"
                        >
                            <ShieldCheck
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            <span
                                >Sistem otomatis mencari data di jenjang PAUD,
                                SD, maupun SMP dan langsung menghubungkannya ke
                                menu dropdown Anda.</span
                            >
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="isLinkModalOpen = false"
                                class="h-9 cursor-pointer rounded-xl px-4 text-xs font-semibold"
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="linkForm.processing"
                                class="h-9 cursor-pointer rounded-xl bg-primary px-4 text-xs font-bold text-primary-foreground shadow-xs"
                            >
                                {{
                                    linkForm.processing
                                        ? 'Menghubungkan...'
                                        : 'Hubungkan Siswa'
                                }}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
