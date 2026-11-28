<script setup lang="ts">
import { computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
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
import { Check, ChevronDown, UserPlus } from '@lucide/vue';
import type { Auth, Student } from '@/types';

const page = usePage<{ auth: Auth }>();

const students = computed<Student[]>(() => page.props.auth?.students || []);
const activeStudent = computed<Student | null>(() => page.props.auth?.activeStudent || null);

const getInitials = (name?: string) => {
    if (!name) return 'S';
    return name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
};

const switchStudent = (student: Student) => {
    if (activeStudent.value?.id === student.id) return;
    router.post(`/switch-student/${student.id}`, {}, {
        preserveScroll: true,
    });
};
</script>

<template>
    <div v-if="students.length > 0" class="flex items-center">
        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <Button
                    variant="outline"
                    class="h-9 px-3 gap-2.5 rounded-xl bg-card hover:bg-accent/60 border border-border/70 shadow-xs transition-all cursor-pointer"
                >
                    <Avatar class="h-6 w-6 rounded-lg ring-1 ring-border text-[11px] font-semibold">
                        <AvatarImage v-if="activeStudent?.photo_url" :src="activeStudent.photo_url" :alt="activeStudent.name" />
                        <AvatarFallback class="bg-muted text-foreground font-semibold">
                            {{ getInitials(activeStudent?.nickname || activeStudent?.name) }}
                        </AvatarFallback>
                    </Avatar>

                    <div class="flex items-center gap-1.5 text-left leading-none">
                        <span class="text-xs sm:text-sm font-semibold max-w-[110px] sm:max-w-[150px] truncate">
                            {{ activeStudent?.nickname || activeStudent?.name || 'Pilih Anak' }}
                        </span>
                        <span v-if="activeStudent" class="text-[11px] text-muted-foreground font-normal">
                            &bull; {{ activeStudent.unit?.toUpperCase() }}
                        </span>
                    </div>

                    <ChevronDown class="h-3.5 w-3.5 text-muted-foreground/80 ml-0.5 shrink-0" />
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
                        :class="[activeStudent?.id === student.id ? 'bg-muted font-medium' : 'hover:bg-muted/60']"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <Avatar class="h-8 w-8 rounded-lg ring-1 ring-border text-xs shrink-0">
                                <AvatarImage v-if="student.photo_url" :src="student.photo_url" :alt="student.name" />
                                <AvatarFallback class="bg-muted text-foreground font-semibold">
                                    {{ getInitials(student.nickname || student.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="flex flex-col min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs sm:text-sm font-medium truncate">{{ student.name }}</span>
                                    <span class="text-[10px] text-muted-foreground font-normal shrink-0">
                                        ({{ student.unit?.toUpperCase() }})
                                    </span>
                                </div>
                                <span class="text-[11px] text-muted-foreground truncate">
                                    {{ student.classroom }} &bull; NIS: {{ student.nis }}
                                </span>
                            </div>
                        </div>

                        <Check v-if="activeStudent?.id === student.id" class="h-4 w-4 text-foreground shrink-0 ml-2" />
                    </DropdownMenuItem>
                </DropdownMenuGroup>

                <DropdownMenuSeparator />
                <DropdownMenuItem as-child>
                    <a
                        href="#spmb"
                        class="flex items-center gap-2 px-3 py-2 text-xs text-muted-foreground hover:text-foreground cursor-pointer rounded-lg"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        <span>Daftarkan Siswa Baru (SPMB)</span>
                    </a>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>
