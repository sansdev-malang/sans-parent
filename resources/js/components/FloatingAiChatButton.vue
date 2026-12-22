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
        class="pointer-events-none fixed right-4 bottom-20 z-40 flex flex-col items-end select-none sm:right-6 sm:bottom-6"
    >
        <!-- Mini Greeting Speech Bubble (Auto or Dismissable) -->
        <div
            v-if="showGreetingBubble"
            class="group pointer-events-auto relative mb-2.5 max-w-[210px] animate-in rounded-2xl border border-indigo-500/30 bg-card p-2.5 shadow-xl shadow-indigo-950/15 duration-300 fade-in slide-in-from-bottom-2 sm:max-w-[240px]"
        >
            <div class="flex items-start gap-2">
                <span class="text-sm">👋</span>
                <div class="min-w-0 flex-1">
                    <p
                        class="text-[11px] leading-tight font-semibold text-foreground"
                    >
                        Butuh info ananda?
                    </p>
                    <p
                        class="mt-0.5 text-[10px] leading-snug text-muted-foreground"
                    >
                        Tanyakan presensi, rapor, atau layanan ke SANS AI.
                    </p>
                </div>
                <button
                    type="button"
                    @click="dismissGreeting"
                    class="-mt-0.5 -mr-0.5 cursor-pointer rounded-full p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    title="Tutup pesan"
                >
                    <X class="h-3 w-3" />
                </button>
            </div>
            <!-- Bubble arrow pointer -->
            <div
                class="absolute right-6 -bottom-1.5 h-3 w-3 rotate-45 border-r border-b border-indigo-500/30 bg-card"
            ></div>
        </div>

        <!-- Floating Action Button (FAB) -->
        <button
            type="button"
            @click="handleButtonClick"
            class="group pointer-events-auto relative flex cursor-pointer items-center gap-2.5 rounded-full bg-linear-to-tr from-emerald-600 via-teal-600 to-indigo-700 px-3.5 py-3 text-white shadow-xl ring-2 ring-white/25 transition-all duration-300 hover:scale-105 hover:from-emerald-700 hover:to-indigo-800 hover:shadow-2xl hover:shadow-emerald-500/30 active:scale-95 sm:px-4 sm:py-3.5 dark:ring-white/10"
            aria-label="Buka SANS AI Assistant Chatbot"
        >
            <!-- Glowing background pulse effect -->
            <div
                class="pointer-events-none absolute inset-0 rounded-full bg-emerald-500/20 blur-md transition-all group-hover:bg-emerald-500/30"
            ></div>

            <div class="relative flex shrink-0 items-center justify-center">
                <Bot
                    class="h-5 w-5 transition-transform group-hover:scale-110"
                />
                <span class="absolute -top-1 -right-1 flex h-2.5 w-2.5">
                    <span
                        class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"
                    ></span>
                    <span
                        class="relative inline-flex h-2.5 w-2.5 rounded-full bg-emerald-400 ring-2 ring-slate-900"
                    ></span>
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <span class="text-xs font-bold tracking-wide">
                    Tanya SANS AI
                </span>
                <Sparkles
                    class="hidden h-3.5 w-3.5 fill-amber-300 text-amber-300 sm:inline"
                />
            </div>
        </button>
    </div>
</template>
