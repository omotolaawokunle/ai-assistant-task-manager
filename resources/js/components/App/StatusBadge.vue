<template>
    <span 
        :class="[
            'inline-flex items-center rounded-full px-2 py-1 text-xs font-medium ring-1 ring-inset',
            statusClasses
        ]"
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
        case 'in_progress': return 'In Progress';
        case 'done': return 'Done';
        default: return 'Pending';
    }
});

const statusClasses = computed(() => {
    switch (props.status) {
        case 'done': 
            return 'bg-green-50 text-green-700 ring-green-600/20';
        case 'in_progress': 
            return 'bg-blue-50 text-blue-700 ring-blue-600/20';
        default: 
            return 'bg-gray-50 text-gray-600 ring-gray-500/10';
    }
});
</script>
