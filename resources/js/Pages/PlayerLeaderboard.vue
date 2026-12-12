<template>
    <section
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900"
    >
        <div class="p-4 md:p-6">
            <div
                class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <h2
                        class="text-lg font-semibold tracking-tight text-gray-900 md:text-xl dark:text-white"
                    >
                        Rating Leaderboard
                    </h2>
                    <Badge
                        :text="props.periodLabel"
                        class="bg-amber-50 text-[11px] text-amber-700 ring-amber-600/20 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-400/20"
                    />
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Select any row to see its rating history.
                </p>
            </div>

            <!--
                Mobile: a 2-column grid (Country | Players, Game type, Mode | Order,
                Clear) so every control lines up. sm+: a single wrapping row.
            -->
            <div
                class="mt-4 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap md:mt-5"
            >
                <div
                    class="order-1 flex min-w-0 flex-col gap-1.5 sm:order-none"
                >
                    <span :class="filterLabelClass">Country</span>
                    <div class="relative">
                        <CountryDropdown
                            v-model="selectedCountry"
                            @update:modelValue="updateLeaderboard"
                            :disabled="!isSolo"
                        />
                    </div>
                </div>

                <div
                    class="order-3 col-span-2 flex flex-col gap-1.5 sm:order-none"
                >
                    <span :class="filterLabelClass">Game type</span>
                    <Toggle
                        stretch
                        data-testid="game-type-toggle"
                        :options="gameTypeOptions"
                        color="red"
                        v-model="selectedGameType"
                        :disabled="!isSolo"
                        @update:modelValue="updateLeaderboard"
                    />
                </div>

                <div
                    class="order-4 flex min-w-0 flex-col gap-1.5 sm:order-none"
                >
                    <span :class="filterLabelClass">Mode</span>
                    <Toggle
                        stretch
                        data-testid="mode-toggle"
                        v-model="selectedMode"
                        :options="modeOptions"
                        color="blue"
                        @update:modelValue="updateLeaderboard"
                    />
                </div>

                <div
                    class="order-5 flex min-w-0 flex-col gap-1.5 sm:order-none"
                >
                    <span :class="filterLabelClass">Order</span>
                    <Toggle
                        stretch
                        data-testid="order-toggle"
                        v-model="selectedOrder"
                        :options="sortOptions"
                        color="green"
                        @update:modelValue="updateLeaderboard"
                    />
                </div>

                <div
                    class="order-2 flex min-w-0 flex-col gap-1.5 sm:order-none"
                >
                    <span :class="filterLabelClass">Players</span>
                    <Toggle
                        stretch
                        data-testid="active-toggle"
                        v-model="isActive"
                        :options="activeOptions"
                        color="indigo"
                        @update:modelValue="updateLeaderboard"
                    />
                </div>

                <ResetButton
                    class="order-6 col-span-2 justify-end sm:order-none sm:ml-auto"
                    @click="resetFilters"
                />
            </div>
        </div>

        <div class="overflow-x-auto">
            <LeaderboardLoadingSkeleton
                v-show="loading"
                :show="loading"
                :is-solo="isSolo"
                :rating-header="ratingHeader"
            />
            <table v-show="!loading" class="min-w-full table-fixed">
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
                    <Row
                        v-for="(leaderboardRow, index) in leaderboardRows"
                        :key="leaderboardRow.id"
                        :leaderboard-row="leaderboardRow"
                        :selected-game-type="selectedGameType"
                        :number="(rateablesPage - 1) * 10 + index + 1"
                        @player-click="handlePlayerClick"
                    />
                </tbody>
            </table>
        </div>

        <div
            class="flex flex-row items-center justify-between gap-2 border-t border-gray-200 px-4 py-3 md:px-6 dark:border-gray-800"
        >
            <p class="text-xs text-gray-500 tabular-nums dark:text-gray-400">
                Showing {{ (rateablesPage - 1) * 10 + 1 }}–{{
                    rateablesPage * 10
                }}
            </p>
            <PaginationControls
                @page-changed="updateLeaderboard"
                v-model="rateablesPage"
            />
        </div>
    </section>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from "vue";
import CountryDropdown from "@/Components/CountryDropdown.vue";
import LeaderboardLoadingSkeleton from "@/Components/LeaderboardLoadingSkeleton.vue";
import Toggle from "@/Components/Toggle.vue";
import {
    type GameType,
    isTeam,
    type LeaderboardRow,
    type Player,
    type Rateable,
    type RatingEra,
} from "@/Types/core.ts";
import { CountryCode, usePlayerUtils } from "@/Composables/usePlayerUtils.js";
import { useApiClient } from "@/Composables/useApiClient.ts";
import PaginationControls from "@/Components/PaginationControls.vue";
import Row from "@/Pages/Row.vue";
import ResetButton from "@/Components/ResetButton.vue";
import Badge from "@/Components/Badge.vue";

const { getRateables } = useApiClient();

const filterLabelClass =
    "text-[11px] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500";
const { rateableToLeaderboardRows } = usePlayerUtils();

const ratingHeader = computed<string>(() => {
    switch (selectedGameType.value) {
        case "moving":
            return "Moving Rating";
        case "no_move":
            return "No Move Rating";
        case "nmpz":
            return "NMPZ Rating";
        default:
            return "Rating";
    }
});

const sortOrders = ["asc", "desc"] as const;
type SortOrder = (typeof sortOrders)[number];

interface Props {
    playersOrTeams: Rateable[];
    leaderboardCount: number;
    /** Before/after GeoGuessr's 2026-06-29 rating reset. */
    era?: RatingEra;
    periodLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
    era: "current",
    periodLabel: "Since Jun 29",
});

type IsActive = "active" | "all";

type PageCache = Record<number, { rows: Rateable[]; count: number }>;
type CountryCache = Record<string, PageCache>;

type PlayerTeamBranch = {
    solo: CountryCache;
    team: CountryCache;
};

type ModeCache = {
    asc: PlayerTeamBranch;
    desc: PlayerTeamBranch;
};

type ActiveCache = {
    active: ModeCache;
    all: ModeCache;
};

type PlayerTeamCache = Record<GameType, ActiveCache>;

type EraCache = Record<RatingEra, PlayerTeamCache>;

const emit = defineEmits(["playerClick"]);

const createPlayerTeamBranch = (): PlayerTeamBranch => ({
    solo: { all: {} }, // country -> page -> data
    team: { all: {} },
});

const createModeCache = (): ModeCache => ({
    asc: createPlayerTeamBranch(),
    desc: createPlayerTeamBranch(),
});

const createActiveCache = (): ActiveCache => ({
    active: createModeCache(),
    all: createModeCache(),
});

const createPlayerTeamCache = (): PlayerTeamCache => ({
    all: createActiveCache(),
    moving: createActiveCache(),
    no_move: createActiveCache(),
    nmpz: createActiveCache(),
});

const dataCache = ref<EraCache>({
    current: createPlayerTeamCache(),
    pre_reset: createPlayerTeamCache(),
});

// The server-rendered rows are the current (post-reset) leaderboard, so only
// use them when that's the era being shown; otherwise fetch on mount.
const rateables = ref<Rateable[]>(
    props.era === "current" ? props.playersOrTeams : [],
);
const rateablesCount = ref<number>(
    props.era === "current" ? (props.leaderboardCount ?? 0) : 0,
);

type Gamemode = "solo" | "team";
const selectedMode = ref<Gamemode>("solo");
const modeOptions = [
    { label: "Solo", value: "solo" },
    { label: "Team", value: "team" },
];
watch(selectedMode, (newMode) => {
    if (newMode === "team") {
        selectedGameType.value = "all";
    }
});

const selectedOrder = ref<SortOrder>("desc");
const sortOptions = [
    { label: "↓ Desc", value: "desc" },
    { label: "↑ Asc", value: "asc" },
];

const isActive = ref<IsActive>("all");
const activeOptions = [
    { label: "All", value: "all" },
    { label: "Active", value: "active" },
];

const selectedGameType = ref<GameType>("all");
const gameTypeOptions = [
    { label: "All", value: "all" },
    { label: "Moving", value: "moving" },
    { label: "No Move", value: "no_move" },
    { label: "NMPZ", value: "nmpz" },
];
watch(selectedGameType, () => {
    if (selectedMode.value === "team") {
        selectedGameType.value = "all";
    }
});

const resetFilters = () => {
    selectedGameType.value = "all";
    selectedMode.value = "solo";
    selectedOrder.value = "desc";
    isActive.value = "all";
    selectedCountry.value = [];
    rateablesPage.value = 1;
    updateLeaderboard();
};

const isSolo = computed(() => selectedMode.value === "solo");

const selectedCountry = ref<CountryCode[]>([]);

const loading = ref(false);
const rateablesPage = ref<number>(1);

interface CacheBucketMap {
    era: RatingEra;
    gt: GameType;
    act: IsActive;
    ord: SortOrder;
    mode: Gamemode;
    countryKey: string;
    page: number;
}
const getCountryKey = (countries: CountryCode[]) =>
    countries.length > 0 ? [...countries].sort().join(",") : "all";
const getCacheBucket = ({
    era,
    gt,
    act,
    ord,
    mode,
    countryKey,
    page,
}: CacheBucketMap) => {
    return {
        bucket: dataCache.value[era][gt][act][ord][mode],
        countryKey,
        page,
    };
};

const readFromCache = (
    params: CacheBucketMap,
): { rows: Rateable[]; count: number } | undefined => {
    const { bucket, countryKey, page } = getCacheBucket(params);
    const countryCache = bucket[countryKey] ?? {};
    return countryCache[page];
};

const writeToCache = (
    rows: Rateable[],
    count: number,
    cacheParams: CacheBucketMap,
) => {
    const { bucket, countryKey, page } = getCacheBucket(cacheParams);
    if (!bucket[countryKey]) bucket[countryKey] = {};
    bucket[countryKey][page] = { rows, count };
};

const updateLeaderboard = async () => {
    const cacheBucketParams: CacheBucketMap = {
        era: props.era,
        gt: selectedGameType.value,
        act: isActive.value,
        ord: selectedOrder.value,
        mode: selectedMode.value,
        countryKey: getCountryKey(selectedCountry.value),
        page: rateablesPage.value,
    };

    await nextTick();

    const cached = readFromCache(cacheBucketParams);
    if (cached) {
        rateables.value = cached.rows;
        rateablesCount.value = cached.count;
        return;
    }

    loading.value = true;
    const rateablesResponse = await getRateables({
        playersOrTeams: selectedMode.value === "solo" ? "players" : "teams",
        active: isActive.value,
        country:
            selectedCountry.value.length > 0 ? selectedCountry.value : "all",
        order: selectedOrder.value,
        gameType: selectedGameType.value,
        page: rateablesPage.value,
        era: props.era,
    });

    if (rateablesResponse.error && rateablesResponse.data === undefined) {
        console.error("Error fetching leaderboard data");
        rateables.value = [];
        loading.value = false;
        return;
    }

    const data = rateablesResponse.data ?? [];
    const count =
        rateablesResponse.count ?? rateablesCount.value ?? data.length;
    writeToCache(data, count, cacheBucketParams);
    rateables.value = data;
    rateablesCount.value = count;
    setTimeout(() => (loading.value = false), 300);
};

watch(
    () => props.playersOrTeams,
    (newPlayers) => {
        if (newPlayers && newPlayers.length > 0 && !isTeam(newPlayers[0])) {
            // seed page 1 of "solo/all" with initial props
            const branch =
                dataCache.value.current[selectedGameType.value][isActive.value][
                    selectedOrder.value
                ].solo;
            if (!branch.all) branch.all = {};
            branch.all[1] = {
                rows: newPlayers as Player[],
                count: props.leaderboardCount ?? newPlayers.length,
            };

            if (
                props.era === "current" &&
                selectedMode.value === "solo" &&
                !selectedCountry.value.length
            ) {
                rateables.value = newPlayers;
                rateablesCount.value =
                    props.leaderboardCount ?? newPlayers.length;
            }
        }
    },
    { deep: true },
);

const leaderboardRows = computed<LeaderboardRow[]>(() => {
    const rows: LeaderboardRow[] = [
        ...rateables.value.map(rateableToLeaderboardRows),
    ];
    const maybeCountryCode = rows[0]?.country_codes[0] ?? "";
    const placeholderCount = Math.max(0, 10 - rows.length);
    for (let i = 0; i < placeholderCount; i++) {
        rows.push({
            id: `placeholder-${i}`,
            geoguessr_id: `placeholder-${i}`,
            name: "",
            rating: 0,
            moving_rating: null,
            no_move_rating: null,
            nmpz_rating: null,
            country_codes: [maybeCountryCode],
            is_placeholder: true,
            type: "player",
        });
    }

    return rows;
});

const handlePlayerClick = (playerOrTeam: LeaderboardRow) => {
    emit("playerClick", { rateable: playerOrTeam });
};

onMounted(() => {
    if (props.era !== "current") {
        updateLeaderboard();
    }

    if (props.playersOrTeams && props.playersOrTeams.length > 0) {
        const branch =
            dataCache.value.current[selectedGameType.value][isActive.value][
                selectedOrder.value
            ].solo;
        if (!branch.all) {
            branch.all = {};
        }
        branch.all[1] = {
            rows: props.playersOrTeams as Player[],
            count: props.leaderboardCount ?? props.playersOrTeams.length,
        };
    }
});

watch(
    () => [
        selectedGameType.value,
        selectedMode.value,
        selectedOrder.value,
        isActive.value,
        selectedCountry.value,
        props.era,
    ],
    () => {
        rateablesPage.value = 1;
    },
    { immediate: true },
);

watch(
    () => props.era,
    () => updateLeaderboard(),
);
</script>
