<template>
    <li
        @mousedown.prevent="handlePlayerClick(props.player)"
        class="mx-1 rounded-lg py-2 px-3 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors"
    >
        <div class="flex justify-between items-center gap-3">
            <span
                class="truncate text-sm font-medium text-gray-900 dark:text-gray-100"
            >
                {{ getFlagEmoji(props.player.country_code) }}
                {{ name }}
            </span>
            <span
                class="shrink-0 text-xs font-medium text-gray-500 tabular-nums dark:text-gray-400"
            >
                Rating: {{ props.player.rating }}
            </span>
        </div>
    </li>
</template>

<script setup lang="ts">
import { usePlayerUtils } from "@/Composables/usePlayerUtils.js";
import type { Player } from "@/Types/core.ts";
import { computed } from "vue";

interface Props {
    player: Player;
}

const props = defineProps<Props>();

const { getFlagEmoji } = usePlayerUtils();

const emit = defineEmits(["playerClick"]);

const handlePlayerClick = (player: Player) => {
    emit("playerClick", player);
};

const name = computed(() => {
    const maxWidth = 110;
    const font = "14px Inter, sans-serif";
    const text = props.player.name;

    const canvas = document.createElement("canvas");
    const ctx = canvas.getContext("2d");
    if (!ctx) return text;
    ctx.font = font;

    if (ctx.measureText(text).width <= maxWidth) return text;

    let truncated = text;
    while (
        ctx.measureText(truncated + "...").width > maxWidth &&
        truncated.length > 0
    ) {
        truncated = truncated.slice(0, -1);
    }

    return truncated + "...";
});
</script>

<style scoped></style>
