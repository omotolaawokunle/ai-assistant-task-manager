<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
viewBox="0 0 32 32"
        :class="className"
        v-bind="$attrs"
aria-hidden="true"
    >
        <path
            fill="currentColor"
            fill-rule="evenodd"
            clip-rule="evenodd"
            d="M22 8 A10 10 0 0 1 22 24 A6 6 0 0 0 22 8 Z"
        />
    </svg>
</template>
