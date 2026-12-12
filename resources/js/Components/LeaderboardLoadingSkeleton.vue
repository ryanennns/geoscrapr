<template>
    <table class="min-w-full table-fixed animate-pulse">
        <thead
            class="border-y border-gray-200 bg-gray-50/80 dark:border-gray-800 dark:bg-gray-900/60"
        >
            <tr>
                <th
                    scope="col"
                    class="w-1/12 py-2.5 pr-2 pl-4 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase md:pl-6 dark:text-gray-400"
                >
                    #
                </th>
                <th
                    scope="col"
                    class="w-5/12 px-2 py-2.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase sm:px-4 dark:text-gray-400"
                >
                    {{ isSolo ? "Player" : "Team" }}
                </th>
                <th
                    scope="col"
                    class="w-3/12 px-2 py-2.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase sm:px-4 dark:text-gray-400"
                >
                    <span class="hidden sm:inline">Country</span>
                    <span class="sm:hidden">Flag</span>
                </th>
                <th
                    scope="col"
                    class="w-3/12 py-2.5 pr-4 pl-2 text-right text-[11px] font-semibold tracking-wider text-gray-500 uppercase md:pr-6 dark:text-gray-400"
                >
                    {{ ratingHeader }}
                </th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-for="(w, i) in widths" :key="i">
                <td class="py-3 pr-2 pl-4 whitespace-nowrap md:pl-6">
                    <div
                        class="h-4 w-5 rounded bg-gray-200 dark:bg-gray-800"
                    ></div>
                </td>
                <td class="px-2 py-3 whitespace-nowrap sm:px-4">
                    <div
                        :style="{ width: w }"
                        class="h-4 max-w-full rounded bg-gray-200 dark:bg-gray-800"
                    />
                </td>
                <td class="px-2 py-3 whitespace-nowrap sm:px-4">
                    <div v-if="props.isSolo">
                        <div
                            class="h-[18px] w-[24px] rounded-[3px] bg-gray-200 sm:h-[24px] sm:w-[32px] dark:bg-gray-800"
                        />
                    </div>
                    <div v-else class="flex gap-1">
                        <div
                            class="h-[18px] w-[24px] rounded-[3px] bg-gray-200 sm:h-[24px] sm:w-[32px] dark:bg-gray-800"
                        />
                        <div
                            class="h-[18px] w-[24px] rounded-[3px] bg-gray-200 sm:h-[24px] sm:w-[32px] dark:bg-gray-800"
                        />
                    </div>
                </td>
                <td class="py-3 pr-4 pl-2 whitespace-nowrap md:pr-6">
                    <div
                        class="ml-auto h-4 w-10 rounded bg-gray-200 dark:bg-gray-800"
                    ></div>
                </td>
            </tr>
        </tbody>
    </table>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";

interface Props {
    show: boolean;
    isSolo: boolean;
    ratingHeader: string;
}

const props = defineProps<Props>();

const getWidths = () =>
    Array.from({ length: 10 }, () => `${Math.floor(Math.random() * 25) + 10}%`);

const widths = ref<string[]>(getWidths());

watch(props, () => {
    widths.value = getWidths();
});
</script>
