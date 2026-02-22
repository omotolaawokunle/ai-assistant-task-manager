<template>
    <div :class="['flex w-full mb-4', isUser ? 'justify-end' : 'justify-start']">
        <div 
            :class="[
                'max-w-[80%] rounded-2xl px-4 py-2 text-sm shadow-sm',
                isUser 
                    ? 'bg-blue-600 text-white rounded-br-none' 
                    : 'bg-white text-gray-800 border border-gray-100 rounded-bl-none'
            ]"
        >
            <div 
                v-if="!isUser" 
                class="prose prose-sm prose-blue max-w-none"
                v-html="parsedContent"
            ></div>
            <div v-else class="whitespace-pre-wrap">{{ content }}</div>
            
            <div 
                :class="['text-[10px] mt-1 text-right', isUser ? 'text-blue-200' : 'text-gray-400']"
            >
                {{ timestamp }}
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
