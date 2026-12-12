<template>
    <button
        type="button"
        @click="toggleDarkMode"
        class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-gray-500 ring-1 ring-gray-200 transition ring-inset hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/60 dark:text-gray-400 dark:ring-gray-800 dark:hover:bg-gray-800 dark:hover:text-gray-100"
        :aria-label="
            isDarkMode ? 'Switch to light mode' : 'Switch to dark mode'
        "
        :title="isDarkMode ? 'Switch to light mode' : 'Switch to dark mode'"
    >
        <svg
            v-if="!isDarkMode"
            xmlns="http://www.w3.org/2000/svg"
            class="h-[18px] w-[18px]"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.75"
                d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"
            />
        </svg>
        <svg
            v-else
            xmlns="http://www.w3.org/2000/svg"
            class="h-[18px] w-[18px] text-amber-300"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.75"
                d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"
            />
        </svg>
    </button>
</template>

<script setup lang="ts">
import { onMounted, ref } from "vue";

const isDarkMode = ref<boolean>(localStorage.getItem("darkMode") === "true");

const toggleDarkMode = () => {
    isDarkMode.value = !isDarkMode.value;
    localStorage.setItem("darkMode", String(isDarkMode.value));
    document.documentElement.classList.toggle("dark", isDarkMode.value);
};

onMounted(() => {
    document.documentElement.classList.toggle("dark", isDarkMode.value);
});
</script>
