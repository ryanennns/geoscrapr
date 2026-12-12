<template>
    <div class="flex items-center" :class="stretch ? 'w-full sm:w-auto' : ''">
        <div
            class="h-9 items-center rounded-lg bg-gray-100 p-0.5 ring-1 ring-gray-200 ring-inset dark:bg-gray-800/80 dark:ring-gray-700/80"
            :class="[
                disabled ? 'opacity-50' : '',
                stretch
                    ? 'flex w-full sm:inline-flex sm:w-auto'
                    : 'inline-flex',
            ]"
            role="group"
        >
            <button
                :disabled="disabled ?? true"
                v-for="option in options"
                :key="option.value"
                type="button"
                class="h-full rounded-md text-sm font-medium whitespace-nowrap transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 disabled:cursor-not-allowed"
                :class="[
                    modelValue === option.value && !disabled
                        ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-700 dark:text-white dark:ring-white/10'
                        : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100',
                    stretch ? 'flex-auto px-2 sm:flex-none sm:px-3' : 'px-3',
                ]"
                :aria-pressed="modelValue === option.value"
                @click="$emit('update:modelValue', option.value)"
            >
                {{ option.label }}
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
interface ToggleOption {
    label: string;
    value: string;
}

interface Props {
    modelValue: string;
    options: ToggleOption[];
    /**
     * Retained for backwards compatibility with existing call sites. Toggles
     * now share a single neutral style so a row of them reads as one toolbar.
     */
    color?: "blue" | "green" | "indigo" | "purple" | "red" | "gray" | "orange";
    disabled?: boolean;
    /** Fill the parent's width on mobile (segments share it equally). */
    stretch?: boolean;
}

withDefaults(defineProps<Props>(), {
    color: "blue",
});

defineEmits(["update:modelValue"]);
</script>
