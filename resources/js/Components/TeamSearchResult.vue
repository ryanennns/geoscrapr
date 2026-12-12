<template>
    <li
        @mousedown.prevent="handlePlayerClick(props.team)"
        class="mx-1 rounded-lg py-2 px-3 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors"
    >
        <div class="flex justify-between items-center gap-3">
            <span
                class="truncate text-sm font-medium text-gray-900 dark:text-gray-100"
            >
                {{ getFlagEmoji(props.team.player_a.country_code) }}
                {{ getFlagEmoji(props.team.player_b.country_code) }}
                {{ props.team.name }}
            </span>
            <span
                class="shrink-0 text-xs font-medium text-gray-500 tabular-nums dark:text-gray-400"
            >
                Rating: {{ props.team.rating }}
            </span>
        </div>
    </li>
</template>

<script setup lang="ts">
import { usePlayerUtils } from "@/Composables/usePlayerUtils.js";
import type { Team } from "@/Types/core.ts";

interface Props {
    team: Team;
}

const props = defineProps<Props>();

const { getFlagEmoji } = usePlayerUtils();

const emit = defineEmits(["teamClick"]);

const handlePlayerClick = (team: Team) => {
    emit("teamClick", team);
};
</script>

<style scoped></style>
