<template>
    <tr
        :class="
            leaderboardRow.is_placeholder
                ? 'opacity-40'
                : 'group cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60'
        "
        @click="
            leaderboardRow.is_placeholder
                ? null
                : emit('player-click', leaderboardRow)
        "
        :data-testid="`row-${number}`"
    >
        <td class="py-3 pr-2 pl-4 whitespace-nowrap md:pl-6">
            <div
                class="text-xs font-medium text-gray-400 tabular-nums sm:text-sm dark:text-gray-500"
            >
                {{ number }}
            </div>
        </td>
        <td class="px-2 py-3 whitespace-nowrap sm:px-4">
            <div
                class="max-w-full truncate text-xs font-medium text-gray-900 transition-colors group-hover:text-emerald-700 sm:text-sm dark:text-gray-100 dark:group-hover:text-emerald-300"
            >
                {{
                    leaderboardRow.name.length > 17 && isMobile
                        ? leaderboardRow.name.slice(0, 14) + "..."
                        : leaderboardRow.name || "-"
                }}
            </div>
        </td>
        <td class="px-2 py-3 whitespace-nowrap sm:px-4">
            <div class="flex items-center gap-1">
                <div
                    v-for="countryCode in leaderboardRow.country_codes"
                    class="flex"
                >
                    <Flag
                        :country-code="countryCode"
                        dimensions="120x90"
                        class="rounded-[3px] object-cover shadow-xs ring-1 ring-black/10 dark:ring-white/10"
                        width="24"
                        height="18"
                        :class="{ 'sm:w-8 sm:h-6': true }"
                    />
                </div>
            </div>
        </td>
        <td class="py-3 pr-4 pl-2 text-right whitespace-nowrap md:pr-6">
            <div
                class="text-xs font-semibold text-gray-900 tabular-nums sm:text-sm dark:text-gray-100"
            >
                {{ leaderboardRowToRating(leaderboardRow) }}
            </div>
        </td>
    </tr>
</template>
<script setup lang="ts">
import { type GameType, type LeaderboardRow } from "@/Types/core.ts";
import Flag from "@/Components/Flag.vue";
import { useBrowserUtils } from "@/Composables/useBrowserUtils.ts";

interface Props {
    leaderboardRow: LeaderboardRow;
    selectedGameType: GameType;
    number: number;
}

const props = defineProps<Props>();

const emit = defineEmits(["player-click"]);

const { isMobile } = useBrowserUtils();

const leaderboardRowToRating = (row: LeaderboardRow) => {
    if (row.is_placeholder) {
        return "-";
    }

    switch (props.selectedGameType) {
        case "moving":
            return row.moving_rating?.toLocaleString() ?? "-";
        case "no_move":
            return row.no_move_rating?.toLocaleString() ?? "-";
        case "nmpz":
            return row.nmpz_rating?.toLocaleString() ?? "-";
        default:
            return row.rating?.toLocaleString() ?? "-";
    }
};
</script>
