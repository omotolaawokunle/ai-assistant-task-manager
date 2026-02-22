<script setup>
import MessageBubble from '@/Components/App/MessageBubble.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaperAirplaneIcon } from '@heroicons/vue/24/solid';
import { Head } from '@inertiajs/vue3';
import { useStream } from '@laravel/stream-vue';
    import { computed, nextTick, onMounted, ref } from 'vue';

const props = defineProps({
    conversation: {
        type: Object,
        default: null
    }
});

    const breadcrumbs = [{ title: 'Cue' }];

const messages = ref(props.conversation?.messages || []);
const newMessage = ref('');
const scrollContainer = ref(null);
const streamingContent = ref('');
let streamBuffer = '';

    const { isStreaming, isFetching, send, clearData } = useStream('/api/chat', {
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
            clearData();
            scrollToBottom();
        }
    },
    onError: (error) => {
        console.error('Streaming error:', error);
        streamingContent.value = '';
        streamBuffer = '';
    }
});

    const hasStreamingContent = computed(
        () => (streamingContent.value || '').trim().length > 0
    );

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
    <Head title="Cue" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 min-h-0 flex-col bg-background">
            <!-- Messages Area: fills space, scrolls -->
            <div
                ref="scrollContainer"
class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden p-4 space-y-4"
            >
                <div v-if="messages.length === 0 && !isStreaming"
                    class="h-full flex flex-col items-center justify-center text-muted-foreground space-y-6 px-4">
                    <div class="flex h-20 w-20 items-center justify-center rounded-full bg-accent" aria-hidden="true">
                        <PaperAirplaneIcon class="h-10 w-10 text-brand" />
                    </div>
                    <div class="text-center space-y-2">
                        <p class="text-lg font-semibold text-foreground">Tell me what you're working on</p>
                        <p class="text-sm max-w-sm">
                            Say something like: "I need to draft the Q3 report by Friday" or "What's still open from
                            last week?"
                        </p>
                    </div>
                </div>

                <MessageBubble v-for="message in messages" :key="message.id" :message="message"
                />

                <!-- Streaming message: show once we have visible content -->
                <MessageBubble
v-if="isStreaming && hasStreamingContent"
                    :message="{ role: 'assistant', content: streamingContent }"
                />

                <!-- Typing indicator: show while streaming but before first visible content -->
                <div v-if="isFetching || (isStreaming && !hasStreamingContent)" class="flex justify-start" role="status"
                    aria-live="polite" aria-label="Assistant is typing">
                    <div class="bg-muted rounded-2xl rounded-bl-none px-4 py-3 text-sm flex gap-1.5">
                        <span class="w-2 h-2 bg-muted-foreground/70 rounded-full animate-bounce"
                            style="animation-delay: 0ms" aria-hidden="true" />
                        <span class="w-2 h-2 bg-muted-foreground/70 rounded-full animate-bounce"
                            style="animation-delay: 150ms" aria-hidden="true" />
                        <span class="w-2 h-2 bg-muted-foreground/70 rounded-full animate-bounce"
                            style="animation-delay: 300ms" aria-hidden="true" />
                    </div>
                </div>
            </div>

            <!-- Input Area: pinned to bottom of chat column -->
            <div class="shrink-0 border-t border-border bg-card p-4">
                <form @submit.prevent="sendMessage" class="flex gap-2 max-w-4xl mx-auto" role="search"
                    aria-label="Send a message">
                    <label for="chat-input" class="sr-only">Message</label>
                    <input
id="chat-input"
type="text"
                        v-model="newMessage"
                        placeholder="Type to chat or manage tasks..."
                        class="min-h-[44px] flex-1 rounded-full border border-input bg-background px-4 py-3 text-foreground shadow-sm transition-colors duration-(--duration-fast) placeholder:text-muted-foreground focus:border-ring focus:outline-none focus:ring-2 focus:ring-ring/20 disabled:opacity-50"
                        :disabled="isStreaming"
aria-describedby="chat-hint"
                    >
                    <button type="submit"
                        class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full bg-brand p-2.5 text-brand-foreground shadow-sm transition-colors duration-(--duration-normal) hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="isStreaming || !newMessage.trim()"
aria-label="Send message"
                    >
                        <PaperAirplaneIcon class="h-5 w-5" aria-hidden="true" />
                    </button>
                </form>
                <p id="chat-hint" class="mt-2 text-[10px] text-center text-muted-foreground italic">
                    AI can make mistakes. Verify important task details.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
