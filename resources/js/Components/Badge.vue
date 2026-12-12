<template>
    <span
        class="inline-flex items-center rounded-md px-2 py-0.5 font-medium whitespace-nowrap ring-1 ring-inset"
    >
        {{ props.text }}
    </span>
</template>

<script setup lang="ts">
interface Props {
    text: string;
}

const props = defineProps<Props>();
</script>
