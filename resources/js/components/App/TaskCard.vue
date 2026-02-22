<template>
    <Link
        :href="`/tasks/${task.id}`"
        class="block rounded-xl border border-border bg-card p-4 shadow-sm transition-shadow duration-[var(--duration-normal)] hover:shadow-md focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 cursor-pointer"
    >
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <StatusBadge :status="task.status" />
                    <span
                        v-if="task.project"
                        class="text-xs font-medium text-accent-foreground bg-accent px-2 py-0.5 rounded-full truncate"
                    >
                        {{ task.project.name }}
                    </span>
                    <span class="text-xs text-muted-foreground ml-auto whitespace-nowrap shrink-0">
                        {{ formattedDate }}
                    </span>
                </div>

                <h3
                    :class="[
                        'text-sm font-semibold truncate',
                        task.status === 'done' ? 'line-through text-muted-foreground' : 'text-foreground'
                    ]"
                >
                    {{ task.title }}
                </h3>

                <p v-if="task.description" class="mt-1 text-sm text-muted-foreground line-clamp-2">
                    {{ task.description }}
                </p>

                <div v-if="task.tags?.length" class="mt-3 flex flex-wrap gap-1">
                    <span
                        v-for="tag in task.tags"
                        :key="tag.id"
                        class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium bg-muted text-muted-foreground"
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
