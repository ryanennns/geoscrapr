<template>
    <div class="relative w-full max-w-md" ref="wrapperEl">
        <div class="relative">
            <div
                class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none"
            >
                <svg
                    class="h-4 w-4 text-gray-400 dark:text-gray-500"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                >
                    <path
                        fill-rule="evenodd"
                        d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                        clip-rule="evenodd"
                    />
                </svg>
            </div>
            <input
                type="text"
                ref="searchInputElement"
                v-model="searchQuery"
                @input="fetchPlayers"
                @focus="fetchPlayers"
                @blur="() => (showDropdown = false)"
                :placeholder="placeholder"
                class="h-9 w-full rounded-lg border border-gray-200 bg-gray-50 pl-9 pr-9 text-sm text-gray-900 placeholder:text-gray-400 shadow-xs transition focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/15 focus:outline-none dark:border-gray-800 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-emerald-500 dark:focus:bg-gray-900"
            />
            <transition name="fade">
                <button
                    v-if="searchQuery"
                    @click="
                        () => {
                            searchQuery = '';
                            playerSearchResults = [];
                            emit('cleared');
                        }
                    "
                    type="button"
                    aria-label="Clear search"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                >
                    <svg
                        class="h-4 w-4"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </transition>
        </div>

        <Teleport to="body">
            <ul
                v-if="showResults"
                :style="dropdownStyle"
                class="fixed z-50 max-h-80 overflow-y-auto rounded-xl border border-gray-200 bg-white py-1 shadow-xl shadow-gray-900/10 dark:border-gray-800 dark:bg-gray-900 dark:shadow-black/40"
            >
                <li
                    class="px-4 pt-2.5 pb-1 text-[11px] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500"
                    v-show="playerSearchResults.length > 0 && showPlayers"
                >
                    Players
                </li>
                <PlayerSearchResult
                    v-if="showPlayers"
                    v-for="player in playerSearchResults"
                    :key="player.id"
                    :player="player"
                    @player-click="handlePlayerOrTeamClicked"
                />

                <li
                    class="px-4 pt-2.5 pb-1 text-[11px] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500"
                    v-show="teamSearchResults.length > 0 && showTeams"
                >
                    Teams
                </li>
                <TeamSearchResult
                    v-show="showTeams"
                    v-for="team in teamSearchResults"
                    :key="team.id"
                    :team="team"
                    @team-click="handlePlayerOrTeamClicked"
                />
            </ul>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import PlayerSearchResult from "./PlayerSearchResult.vue";
import type { Player, Rateable, Team } from "@/Types/core.ts";
import { usePlayerUtils } from "@/Composables/usePlayerUtils.js";
import TeamSearchResult from "@/Components/TeamSearchResult.vue";

interface Props {
    placeholder?: string;
    showPlayers?: boolean;
    showTeams?: boolean;
}

const {
    placeholder = "Search for a player, team, or ID...",
    showPlayers = true,
    showTeams = true,
} = defineProps<Props>();

const { rateableToLeaderboardRows } = usePlayerUtils();

const wrapperEl = ref<HTMLElement>();
const searchInputElement = ref<HTMLInputElement>();
const searchQuery = ref<string>("");
const playerSearchResults = ref<Player[]>([]);
const teamSearchResults = ref<Team[]>([]);
const showDropdown = ref<boolean>(true);

const dropdownStyle = ref<Record<string, string>>({});
const updateDropdownPosition = () => {
    if (!wrapperEl.value) return;
    const rect = wrapperEl.value.getBoundingClientRect();
    dropdownStyle.value = {
        top: `${rect.bottom + 4}px`,
        left: `${rect.left}px`,
        width: `${rect.width}px`,
    };
};

const playerSearchCache = ref<Record<string, Player[]>>({});
const teamSearchCache = ref<Record<string, Team[]>>({});

let debounceTimeout: ReturnType<typeof setTimeout> | null = null;
const fetchPlayers = () => {
    showDropdown.value = true;

    if (debounceTimeout) {
        clearTimeout(debounceTimeout);
    }

    if (
        playerSearchCache.value[searchQuery.value] &&
        teamSearchCache.value[searchQuery.value]
    ) {
        playerSearchResults.value = playerSearchCache.value[searchQuery.value];
        teamSearchResults.value = teamSearchCache.value[searchQuery.value];

        return;
    }

    debounceTimeout = setTimeout(async () => {
        if (searchQuery.value.length < 2) {
            playerSearchResults.value = [];
            teamSearchResults.value = [];
            return;
        }

        try {
            const response = await fetch(
                `/search?q=${encodeURIComponent(searchQuery.value)}`,
            );
            if (!response.ok) {
                throw new Error("Network response was not ok");
            }

            const json = await response.json();

            const players = json.data.players;
            const teams = json.data.teams;

            playerSearchCache.value[searchQuery.value] = players;
            teamSearchCache.value[searchQuery.value] = teams;

            playerSearchResults.value = players;
            teamSearchResults.value = teams;
        } catch (err) {
            console.error("Player search failed:", err);
        }
    }, 300);
};

const emit = defineEmits(["rowClicked", "cleared"]);
const handlePlayerOrTeamClicked = async (rateable: Rateable) => {
    searchInputElement.value?.blur();
    emit("rowClicked", {
        rateable: rateableToLeaderboardRows(rateable),
    });
};

const showResults = computed<boolean>(() =>
    Boolean(
        (playerSearchResults.value.length || teamSearchResults.value.length) &&
            showDropdown.value,
    ),
);

watch(showResults, (visible) => {
    if (visible) nextTick(updateDropdownPosition);
});

onMounted(() => {
    window.addEventListener("resize", updateDropdownPosition);
    window.addEventListener("scroll", updateDropdownPosition, true);
});

onUnmounted(() => {
    window.removeEventListener("resize", updateDropdownPosition);
    window.removeEventListener("scroll", updateDropdownPosition, true);
});
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

@keyframes spin {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
}

.animate-spin {
    animation: spin 1s linear infinite;
}
</style>
