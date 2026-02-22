<template>
    <span
        :class="[
            'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset transition-colors duration-[var(--duration-fast)]',
            statusClasses
        ]"
        role="status"
        :aria-label="label"
    >
        {{ label }}
    </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: {
        type: String,
        required: true,
        validator: (val) => ['pending', 'in_progress', 'done'].includes(val)
    }
});

const label = computed(() => {
    switch (props.status) {
        case 'in_progress':
            return 'In Progress';
        case 'done':
            return 'Done';
        default:
            return 'Pending';
    }
});

const statusClasses = computed(() => {
    switch (props.status) {
        case 'done':
            return 'bg-green-50 text-green-800 ring-green-600/20 dark:bg-green-950/40 dark:text-green-300 dark:ring-green-500/30';
        case 'in_progress':
            return 'bg-brand/10 text-brand ring-brand/20 dark:bg-brand/20 dark:text-brand-foreground dark:ring-brand/30';
        default:
            return 'bg-muted text-muted-foreground ring-border';
    }
});
</script>
