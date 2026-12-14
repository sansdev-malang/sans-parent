<script setup lang="ts">
import { ref } from 'vue';
import { Bot, Sparkles, X } from '@lucide/vue';
import { useAiAssistant } from '@/composables/useAiAssistant';

const { isAiChatOpen, openAiChat } = useAiAssistant();
const showGreetingBubble = ref(true);

const dismissGreeting = (e: Event) => {
    e.stopPropagation();
    showGreetingBubble.value = false;
};

const handleButtonClick = () => {
    showGreetingBubble.value = false;
    openAiChat();
};
</script>

<template>
    <div
        v-if="!isAiChatOpen"
        class="fixed bottom-20 right-4 sm:bottom-6 sm:right-6 z-40 flex flex-col items-end select-none pointer-events-none"
    >
        <!-- Mini Greeting Speech Bubble (Auto or Dismissable) -->
        <div
            v-if="showGreetingBubble"
            class="pointer-events-auto mb-2.5 max-w-[210px] sm:max-w-[240px] rounded-2xl bg-card border border-indigo-500/30 p-2.5 shadow-xl shadow-indigo-950/15 animate-in fade-in slide-in-from-bottom-2 duration-300 relative group"
        >
            <div class="flex items-start gap-2">
                <span class="text-sm">👋</span>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold text-foreground leading-tight">
                        Butuh info ananda?
                    </p>
                    <p class="text-[10px] text-muted-foreground leading-snug mt-0.5">
                        Tanyakan presensi, rapor, atau layanan ke SANS AI.
                    </p>
                </div>
                <button
                    type="button"
                    @click="dismissGreeting"
                    class="p-0.5 -mt-0.5 -mr-0.5 rounded-full hover:bg-muted text-muted-foreground hover:text-foreground cursor-pointer"
                    title="Tutup pesan"
                >
                    <X class="w-3 h-3" />
                </button>
            </div>
            <!-- Bubble arrow pointer -->
            <div class="absolute -bottom-1.5 right-6 w-3 h-3 bg-card border-r border-b border-indigo-500/30 rotate-45"></div>
        </div>

        <!-- Floating Action Button (FAB) -->
        <button
            type="button"
            @click="handleButtonClick"
            class="pointer-events-auto group relative flex items-center gap-2.5 px-3.5 py-3 sm:px-4 sm:py-3.5 rounded-full bg-linear-to-tr from-emerald-600 via-teal-600 to-indigo-700 hover:from-emerald-700 hover:to-indigo-800 text-white shadow-xl hover:shadow-2xl hover:shadow-emerald-500/30 ring-2 ring-white/25 dark:ring-white/10 transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer"
            aria-label="Buka SANS AI Assistant Chatbot"
        >
            <!-- Glowing background pulse effect -->
            <div class="absolute inset-0 rounded-full bg-emerald-500/20 blur-md pointer-events-none group-hover:bg-emerald-500/30 transition-all"></div>

            <div class="relative flex items-center justify-center shrink-0">
                <Bot class="w-5 h-5 transition-transform group-hover:scale-110" />
                <span class="absolute -top-1 -right-1 flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-300 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400 ring-2 ring-slate-900"></span>
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <span class="text-xs font-bold tracking-wide">
                    Tanya SANS AI
                </span>
                <Sparkles class="w-3.5 h-3.5 text-amber-300 fill-amber-300 hidden sm:inline" />
            </div>
        </button>
    </div>
</template>

