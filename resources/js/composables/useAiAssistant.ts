import { ref } from 'vue';

const isAiChatOpen = ref(false);

export function useAiAssistant() {
    const openAiChat = () => {
        isAiChatOpen.value = true;
    };

    const closeAiChat = () => {
        isAiChatOpen.value = false;
    };

    const toggleAiChat = () => {
        isAiChatOpen.value = !isAiChatOpen.value;
    };

    return {
        isAiChatOpen,
        openAiChat,
        closeAiChat,
        toggleAiChat,
    };
}

