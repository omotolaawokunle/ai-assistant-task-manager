<template>
    <div :class="['flex w-full mb-4', isUser ? 'justify-end' : 'justify-start']">
        <div class="flex max-w-[85%] flex-col items-end gap-1 sm:max-w-[80%]">
            <div
                :class="[
                    'rounded-2xl px-4 py-3 text-sm shadow-sm transition-shadow duration-(--duration-fast)',
                    isUser
                        ? 'bg-brand text-brand-foreground rounded-br-none'
                        : 'w-full bg-card text-card-foreground border border-border rounded-bl-none'
                ]"
            >
                <div
                    v-if="!isUser"
                    class="message-prose prose prose-sm max-w-none prose-p:my-1 prose-ul:my-2 prose-li:my-0 prose-headings:text-foreground prose-p:text-card-foreground prose-a:text-brand prose-a:no-underline hover:prose-a:underline"
                    v-html="parsedContent"
                />
                <div v-else class="whitespace-pre-wrap">{{ content }}</div>

                <div
                    :class="[
                        'text-[10px] mt-1.5 text-right',
                        isUser ? 'text-brand-foreground/80' : 'text-muted-foreground'
                    ]"
                >
                    {{ timestamp }}
                </div>
            </div>
            <div
                v-if="!isUser && message.task_action"
                class="flex items-center gap-1.5 rounded-full bg-accent px-3 py-1.5 text-xs font-medium text-accent-foreground"
                role="status"
            >
                <span aria-hidden="true">✓</span>
                <span>{{ taskActionLabel }}</span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { marked } from 'marked';
import DOMPurify from 'dompurify';
import { format } from 'date-fns';

const props = defineProps({
    message: {
        type: Object,
        required: true
    }
});

const isUser = computed(() => props.message.role === 'user');
const content = computed(() => props.message.content || '');

const taskActionLabel = computed(() => {
    const action = props.message.task_action;
    if (!action) return '';
    const title = action.task_title || 'Task';
    switch (action.action) {
        case 'create':
            return `Task created: ${title}`;
        case 'update':
            return `Task updated: ${title}`;
        case 'complete':
            return `Task completed: ${title}`;
        default:
            return title;
    }
});

const parsedContent = computed(() => {
    if (isUser.value) return content.value;
    const rawMarkup = marked.parse(content.value);
    return DOMPurify.sanitize(rawMarkup);
});

const timestamp = computed(() => {
    if (!props.message.created_at) return '';
    return format(new Date(props.message.created_at), 'HH:mm');
});
</script>
