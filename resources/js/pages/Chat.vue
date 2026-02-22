<script setup>
import MessageBubble from '@/Components/App/MessageBubble.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaperAirplaneIcon } from '@heroicons/vue/24/solid';
import { Head } from '@inertiajs/vue3';
import { useStream } from '@laravel/stream-vue';
import { nextTick, onMounted, ref } from 'vue';

const props = defineProps({
    conversation: {
        type: Object,
        default: null
    }
});

const messages = ref(props.conversation?.messages || []);
const newMessage = ref('');
const scrollContainer = ref(null);
const streamingContent = ref('');
let streamBuffer = '';

const { isStreaming, send, clear } = useStream('/api/chat', {
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
    },
    csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
    credentials: 'include',
    onData: (chunk) => {
        streamBuffer += chunk;
        const lines = streamBuffer.split('\n');
        streamBuffer = lines.pop() || ''; // Keep the last (potentially partial) line

        for (const line of lines) {
            const trimmedLine = line.trim();
            if (!trimmedLine) continue;
            
            if (trimmedLine.startsWith('data: ')) {
                const dataStr = trimmedLine.slice(6).trim();
                if (dataStr === '[DONE]') continue;
                
                try {
                    const parsed = JSON.parse(dataStr);
                    if (parsed.type === 'text_delta' && parsed.delta) {
                        streamingContent.value += parsed.delta;
                        scrollToBottom();
                    }
                } catch (e) {
                    // If JSON parse fails, put the line back in the buffer for the next chunk
                    streamBuffer = line + '\n' + streamBuffer;
                    break;
                }
            }
        }
    },
    onFinish: () => {
        if (streamingContent.value) {
            messages.value.push({
                id: Date.now(),
                role: 'assistant',
                content: streamingContent.value,
                created_at: new Date().toISOString()
            });
            streamingContent.value = '';
            streamBuffer = '';
            clear();
            scrollToBottom();
        }
    },
    onError: (error) => {
        console.error('Streaming error:', error);
        streamingContent.value = '';
        streamBuffer = '';
    }
});

const scrollToBottom = async () => {
    await nextTick();
    if (scrollContainer.value) {
        scrollContainer.value.scrollTop = scrollContainer.value.scrollHeight;
    }
};

onMounted(() => {
    scrollToBottom();
});

const sendMessage = async () => {
    if (!newMessage.value.trim() || isStreaming.value) return;

    const userText = newMessage.value;
    newMessage.value = '';
    streamingContent.value = '';
    streamBuffer = '';

    messages.value.push({
        id: Date.now(),
        role: 'user',
        content: userText,
        created_at: new Date().toISOString()
    });

    scrollToBottom();

    send({
        message: userText,
        conversation_id: props.conversation?.id || null
    });
};
</script>

<template>
    <Head title="AI Assistant" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                AI Assistant
            </h2>
        </template>

        <div class="flex flex-col h-[calc(100vh-14rem)] bg-white dark:bg-gray-800 rounded-lg shadow-sm overflow-hidden border border-gray-100 dark:border-gray-700">
            <!-- Messages Area -->
            <div 
                ref="scrollContainer"
                class="flex-1 overflow-y-auto p-4 space-y-4"
            >
                <div v-if="messages.length === 0 && !isStreaming" class="h-full flex flex-col items-center justify-center text-gray-400 space-y-4">
                    <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-full">
                        <PaperAirplaneIcon class="w-8 h-8 text-indigo-500" />
                    </div>
                    <p class="text-lg font-medium text-gray-600 dark:text-gray-300">How can I help you today?</p>
                    <p class="text-sm max-w-xs text-center">Try: "Create a task to draft the Q3 report" or "What's on my plate this week?"</p>
                </div>

                <MessageBubble 
                    v-for="message in messages" 
                    :key="message.id" 
                    :message="message" 
                />

                <!-- Streaming Message -->
                <MessageBubble 
                    v-if="isStreaming && streamingContent" 
                    :message="{ role: 'assistant', content: streamingContent }" 
                />
                
                <!-- Typing indicator when connecting but no data yet -->
                <div v-if="isStreaming && !streamingContent" class="flex justify-start">
                    <div class="bg-gray-100 dark:bg-gray-700 rounded-2xl rounded-bl-none px-4 py-3 text-sm flex gap-1">
                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0ms"></span>
                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 150ms"></span>
                        <span class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 300ms"></span>
                    </div>
                </div>
            </div>

            <!-- Input Area -->
            <div class="p-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50">
                <form @submit.prevent="sendMessage" class="flex gap-2 max-w-4xl mx-auto">
                    <input 
                        type="text" 
                        v-model="newMessage"
                        placeholder="Type to chat or manage tasks..." 
                        class="flex-1 rounded-full border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 px-4 py-2"
                        :disabled="isStreaming"
                    >
                    <button 
                        type="submit" 
                        class="inline-flex items-center justify-center rounded-full bg-indigo-600 p-2.5 text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50 transition-colors"
                        :disabled="isStreaming || !newMessage.trim()"
                    >
                        <PaperAirplaneIcon class="h-5 w-5" aria-hidden="true" />
                    </button>
                </form>
                <p class="mt-2 text-[10px] text-center text-gray-400 dark:text-gray-500 italic">
                    AI can make mistakes. Verify important task details.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
