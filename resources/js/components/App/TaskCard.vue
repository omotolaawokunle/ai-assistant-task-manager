<template>
    <Link
        :href="`/tasks/${task.id}`"
        class="block bg-white rounded-xl border border-gray-100 shadow-sm p-4 hover:shadow-md transition-shadow"
    >
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <StatusBadge :status="task.status" />
                    <span 
                        v-if="task.project" 
                        class="text-xs font-medium text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full truncate"
                    >
                        {{ task.project.name }}
                    </span>
                    <span class="text-xs text-gray-400 ml-auto whitespace-nowrap">
                        {{ formattedDate }}
                    </span>
                </div>
                
                <h3 :class="['text-sm font-semibold truncate', task.status === 'done' ? 'line-through text-gray-400' : 'text-gray-900']">
                    {{ task.title }}
                </h3>
                
                <p v-if="task.description" class="text-sm text-gray-500 mt-1 line-clamp-2">
                    {{ task.description }}
                </p>

                <div v-if="task.tags?.length" class="flex flex-wrap gap-1 mt-3">
                    <span 
                        v-for="tag in task.tags" 
                        :key="tag.id"
                        class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-600"
                    >
                        #{{ tag.name }}
                    </span>
                </div>
            </div>
        </div>
    </Link>
</template>

<script setup>
import { formatDistanceToNow } from 'date-fns';
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import StatusBadge from './StatusBadge.vue';

const props = defineProps({
    task: {
        type: Object,
        required: true
    }
});

const formattedDate = computed(() => {
    if (!props.task.created_at) return '';
    return formatDistanceToNow(new Date(props.task.created_at), { addSuffix: true });
});
</script>
