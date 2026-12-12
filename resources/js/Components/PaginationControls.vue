<template>
    <div>
        <div class="flex items-center justify-end gap-1">
            <button
                type="button"
                class="grid h-8 w-8 place-items-center rounded-lg text-gray-500 ring-1 ring-gray-200 transition ring-inset hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 disabled:opacity-40 dark:text-gray-400 dark:ring-gray-700 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                aria-label="Previous page"
                :disabled="props.modelValue <= 1"
                @click="decrement"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    class="h-4 w-4"
                >
                    <path
                        fill-rule="evenodd"
                        d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z"
                        clip-rule="evenodd"
                    />
                </svg>
            </button>

            <div
                class="min-w-[4.5rem] text-center text-sm font-medium tabular-nums select-none text-gray-600 dark:text-gray-300"
            >
                Page {{ props.modelValue }}
            </div>

            <button
                type="button"
                class="grid h-8 w-8 place-items-center rounded-lg text-gray-500 ring-1 ring-gray-200 transition ring-inset hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 dark:text-gray-400 dark:ring-gray-700 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                aria-label="Next page"
                @click="increment"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    class="h-4 w-4"
                >
                    <path
                        fill-rule="evenodd"
                        d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z"
                        clip-rule="evenodd"
                    />
                </svg>
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import { watch } from "vue";

const props = defineProps<{
    modelValue: number;
}>();
const emit = defineEmits(["update:modelValue", "page-changed"]);

const increment = () => emit("update:modelValue", props.modelValue + 1);
const decrement = () =>
    emit("update:modelValue", Math.max(props.modelValue - 1, 1));

watch(
    () => props.modelValue,
    (newPage) => emit("page-changed", newPage),
);
</script>
