<template>
    <div class="flex min-h-screen flex-col">
        <header
            class="sticky top-0 z-40 border-b border-gray-200/80 bg-white/80 backdrop-blur-md dark:border-gray-800/80 dark:bg-gray-950/80"
        >
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3 md:flex-nowrap md:px-8"
            >
                <a href="/" class="flex shrink-0 items-center gap-2.5">
                    <span
                        class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 dark:bg-emerald-500 dark:text-emerald-950"
                        aria-hidden="true"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="h-[18px] w-[18px]"
                        >
                            <circle cx="12" cy="12" r="9" />
                            <path d="M3 12h18" />
                            <path
                                d="M12 3a14.5 14.5 0 0 1 0 18a14.5 14.5 0 0 1 0-18"
                            />
                        </svg>
                    </span>
                    <h1
                        class="text-[17px] font-semibold tracking-tight text-gray-900 dark:text-white"
                    >
                        GeoScrapr
                    </h1>
                </a>

                <div
                    class="order-last flex w-full justify-center md:order-none md:flex-1"
                >
                    <PlayerTeamSearch @row-clicked="onPlayerTeamClick" />
                </div>

                <div class="ml-auto flex items-center md:ml-0">
                    <DarkModeToggle />
                </div>
            </div>
        </header>

        <main
            class="mx-auto w-full max-w-7xl flex-1 space-y-6 px-4 py-6 md:space-y-8 md:px-8 md:py-10"
        >
            <section>
                <div
                    class="mb-5 flex flex-col gap-4 md:mb-6 md:flex-row md:items-end md:justify-between"
                >
                    <h2
                        class="text-2xl font-semibold tracking-tight text-gray-900 md:text-3xl dark:text-white"
                    >
                        Rating distribution
                    </h2>

                    <div
                        class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-end"
                    >
                        <div class="col-span-2 flex flex-col gap-1.5">
                            <span :class="controlLabelClass">Period</span>
                            <Toggle
                                stretch
                                data-testid="era-toggle"
                                :options="eraOptions"
                                color="indigo"
                                :model-value="era"
                                @update:model-value="setEra"
                            />
                        </div>
                        <div
                            class="col-span-2 flex min-w-0 flex-col gap-1.5 min-[360px]:col-span-1"
                        >
                            <span :class="controlLabelClass">View</span>
                            <Toggle
                                stretch
                                :options="graphTypes"
                                color="orange"
                                v-model="selectedGraphType"
                            />
                        </div>
                        <div
                            class="col-span-2 flex min-w-0 flex-col gap-1.5 min-[360px]:col-span-1"
                        >
                            <span :class="controlLabelClass">Date</span>
                            <DateSelector
                                v-model="selectedDate"
                                :availableDates="availableDates"
                                @update:model-value="updateCharts"
                            />
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:gap-6 lg:grid-cols-2">
                    <article :class="cardClass">
                        <div
                            class="mb-4 flex items-center justify-between gap-3"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="h-2.5 w-2.5 rounded-full bg-emerald-500"
                                    aria-hidden="true"
                                />
                                <h3 :class="cardTitleClass">
                                    Solo Rating Distribution
                                </h3>
                                <Badge
                                    :text="periodLabel"
                                    :class="sinceBadgeClass"
                                />
                            </div>
                            <Badge
                                :text="`n = ${soloViewSnapshot?.n.toLocaleString() || 0}`"
                                :class="countBadgeClass"
                            />
                        </div>
                        <div class="relative h-72 w-full md:h-[26rem]">
                            <canvas
                                ref="soloChartCanvas"
                                class="h-full w-full"
                            ></canvas>
                            <p
                                v-if="!soloViewSnapshot"
                                :class="emptyChartClass"
                                data-testid="solo-chart-empty"
                            >
                                {{ emptyChartMessage }}
                            </p>
                        </div>
                    </article>

                    <article :class="cardClass">
                        <div
                            class="mb-4 flex items-center justify-between gap-3"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="h-2.5 w-2.5 rounded-full bg-sky-500"
                                    aria-hidden="true"
                                />
                                <h3 :class="cardTitleClass">
                                    Team Rating Distribution
                                </h3>
                                <Badge
                                    :text="periodLabel"
                                    :class="sinceBadgeClass"
                                />
                            </div>
                            <Badge
                                :text="`n = ${teamViewSnapshot?.n.toLocaleString() || 0}`"
                                :class="countBadgeClass"
                            />
                        </div>
                        <div class="relative h-72 w-full md:h-[26rem]">
                            <canvas
                                ref="teamChartCanvas"
                                class="h-full w-full"
                            ></canvas>
                            <p
                                v-if="!teamViewSnapshot"
                                :class="emptyChartClass"
                                data-testid="team-chart-empty"
                            >
                                {{ emptyChartMessage }}
                            </p>
                        </div>
                    </article>
                </div>
            </section>

            <PlayerLeaderboard
                :playersOrTeams="props.leaderboard"
                :leaderboard-count="props.leaderboard_count"
                :era="era"
                :period-label="periodLabel"
                @player-click="onPlayerTeamClick"
            />
        </main>

        <transition name="fade">
            <RatingHistoryModal
                :show-modal="showModal"
                :leaderboard-row="selectedLeaderboardRow"
                :rating-history="playerRatingHistory"
                :loading="isLoadingHistory"
                @close="closeModal"
            />
        </transition>

        <Footer />
    </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Chart, registerables } from "chart.js";
import "@vuepic/vue-datepicker/dist/main.css";
import PlayerTeamSearch from "../Components/PlayerTeamSearch.vue";
import Footer from "@/Components/Footer.vue";
import DateSelector from "../Components/DateSelector.vue";
import PlayerLeaderboard from "./PlayerLeaderboard.vue";
import RatingHistoryModal from "../Components/RatingHistoryModal.vue";
import Badge from "../Components/Badge.vue";
import {
    EMPTY_LEADERBOARD_ROW,
    type LeaderboardRow,
    type Player,
    type RatingChange,
    type RatingEra,
    type Snapshot,
} from "@/Types/core.ts";
import { useRatingChart } from "@/Composables/useRatingChart";
import Toggle from "@/Components/Toggle.vue";
import DarkModeToggle from "@/Components/DarkModeToggle.vue";
import { useApiClient } from "@/Composables/useApiClient";
import { useUrlParams } from "@/Composables/useUrlParams";
import { usePlayerUtils } from "@/Composables/usePlayerUtils";
import { useDarkMode } from "@/Composables/useDarkMode";

Chart.defaults.animation = false;
Chart.defaults.font.family =
    getComputedStyle(document.documentElement)
        .getPropertyValue("--font-sans")
        .trim() || "Instrument Sans, ui-sans-serif, system-ui, sans-serif";
Chart.register(...registerables);

const cardClass =
    "rounded-2xl border border-gray-200 bg-white p-4 shadow-xs md:p-6 dark:border-gray-800 dark:bg-gray-900";
const cardTitleClass =
    "text-base font-semibold tracking-tight text-gray-900 md:text-lg dark:text-white";
const sinceBadgeClass =
    "bg-amber-50 text-[11px] text-amber-700 ring-amber-600/20 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-400/20";
const countBadgeClass =
    "shrink-0 bg-gray-50 text-xs text-gray-600 tabular-nums ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700";
const controlLabelClass =
    "text-[11px] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500";
const emptyChartClass =
    "absolute inset-0 grid place-items-center rounded-xl border border-dashed border-gray-200 px-6 text-center text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400";

interface Props {
    solo_snapshots: Snapshot[];
    team_snapshots: Snapshot[];
    solo_percentile_snapshots: Snapshot[];
    team_percentile_snapshots: Snapshot[];
    range_dates: string[];
    percentile_dates: string[];
    leaderboard: Player[];
    leaderboard_count: number;
    /** Y-m-d date GeoGuessr reset competitive ratings (RATING_CORRECTION_CUTOFF). */
    rating_reset_date?: string;
}

const props = withDefaults(defineProps<Props>(), {
    rating_reset_date: "2026-06-29",
});

const { getRateableHistory, getSnapshotForDate, getRateable } = useApiClient();
const {
    getId,
    setId,
    clearId,
    get: getUrlParam,
    set: setUrlParam,
    clear: clearUrlParam,
} = useUrlParams();

/*
 * Before/after GeoGuessr's rating reset. Snapshots are point-in-time, so the
 * era just decides which snapshot dates are offered; the leaderboard switches
 * between live ratings and the frozen pre_reset_* ratings server-side.
 */
const ERA_URL_PARAM = "era";
const era = ref<RatingEra>(
    getUrlParam(ERA_URL_PARAM) === "pre_reset" ? "pre_reset" : "current",
);
const setEra = (value: RatingEra) => {
    era.value = value;
    if (value === "current") {
        clearUrlParam(ERA_URL_PARAM);
    } else {
        setUrlParam(ERA_URL_PARAM, value);
    }
};
const resetDate = computed(() => parseYmdAsLocalDate(props.rating_reset_date));
const resetDateShort = computed(() =>
    new Intl.DateTimeFormat("en-US", { month: "short", day: "numeric" }).format(
        resetDate.value,
    ),
);
const eraOptions = computed(() => [
    { label: "Since reset", value: "current" },
    { label: "Before reset", value: "pre_reset" },
]);
const periodLabel = computed(() =>
    era.value === "current"
        ? `Since ${resetDateShort.value}`
        : `Before ${resetDateShort.value}`,
);
const isInSelectedEra = (ymd: string) =>
    era.value === "current"
        ? ymd >= props.rating_reset_date
        : ymd < props.rating_reset_date;
const { rateableToLeaderboardRows } = usePlayerUtils();

const graphTypes = [
    { label: "Range", value: "elo_range" },
    { label: "Percentile", value: "percentile" },
];
const selectedGraphType = ref<string>("elo_range");

const selectedLeaderboardRow = ref<LeaderboardRow>(EMPTY_LEADERBOARD_ROW);
const showModal = ref<boolean>(false);
const closeModal = () => {
    showModal.value = false;
    clearId();
};
const playerRatingHistory = ref<RatingChange[]>([]);
const isLoadingHistory = ref<boolean>(false);

const ratingHistoryCache = ref<Record<string, RatingChange[]>>({});
const onPlayerTeamClick = async (event: { rateable: LeaderboardRow }) => {
    setId(event.rateable.id);

    const rateable = event.rateable;
    selectedLeaderboardRow.value = rateable;

    setTimeout(() => (showModal.value = true), 25);
    if (ratingHistoryCache.value[rateable.id]?.length > 0) {
        playerRatingHistory.value = ratingHistoryCache.value[rateable.id];

        return;
    }

    await getAndSetRateableHistory(rateable);
};

const getAndSetRateableHistory = async (leaderboardRow: LeaderboardRow) => {
    isLoadingHistory.value = true;
    const history = await getRateableHistory(
        leaderboardRow.type,
        leaderboardRow.id,
        "overall",
    );

    const ratingChanges = history.data ?? [];

    ratingHistoryCache.value[leaderboardRow.id] = ratingChanges;

    playerRatingHistory.value = ratingChanges.sort(
        (a: RatingChange, b: RatingChange) =>
            new Date(a.created_at).getTime() - new Date(b.created_at).getTime(),
    );
    isLoadingHistory.value = false;
};

const resizeTimer = ref<ReturnType<typeof setTimeout> | null>(null);
const handleResize = () => {
    if (resizeTimer.value) {
        clearTimeout(resizeTimer.value);
    }

    resizeTimer.value = setTimeout(() => {
        updateCharts();
    }, 250);
};
onMounted(async () => {
    console.log(
        JSON.parse(JSON.stringify({ availableDates: availableDates.value })),
    );

    window.addEventListener("resize", handleResize);

    const id = getId();
    if (id) {
        const rateable = (await getRateable(id)).data;

        if (!rateable) {
            clearId();
            return;
        }

        await getAndSetRateableHistory(rateableToLeaderboardRows(rateable));
        selectedLeaderboardRow.value = rateableToLeaderboardRows(rateable);

        showModal.value = true;
    }
});
onBeforeUnmount(() => {
    window.removeEventListener("resize", handleResize);
    if (resizeTimer.value) {
        clearTimeout(resizeTimer.value);
    }
});

const soloChartCanvas = ref<HTMLCanvasElement>();
const teamChartCanvas = ref<HTMLCanvasElement>();

const soloChartInstance = ref<Chart | null>(null);
const teamChartInstance = ref<Chart | null>(null);

const soloSnapshots = ref(props.solo_snapshots);
const teamSnapshots = ref(props.team_snapshots);
const soloPercentileSnapshots = ref(props.solo_percentile_snapshots);
const teamPercentileSnapshots = ref(props.team_percentile_snapshots);

function parseYmdAsLocalDate(ymd: string): Date {
    const [year, month, day] = ymd.split("-").map(Number);
    return new Date(year, month - 1, day);
}

const formatLocalDateAsYmd = (date: Date): string => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
};

/** Snapshot dates for the current view + era, newest first. */
const availableDates = computed<Date[]>(() => {
    const source =
        selectedGraphType.value === "elo_range"
            ? props.range_dates
            : props.percentile_dates;

    return [...new Set(source.filter(isInSelectedEra))]
        .sort()
        .reverse()
        .map(parseYmdAsLocalDate);
});

const selectedDate = ref<Date>(availableDates.value[0] ?? new Date());
const selectedYmd = computed(() => formatLocalDateAsYmd(selectedDate.value));

const findForSelectedDate = (snapshots: Snapshot[]) =>
    snapshots.find((s) => s?.date === selectedYmd.value);

const currentSoloRangeSnapshot = computed(() =>
    findForSelectedDate(soloSnapshots.value),
);
const currentTeamRangeSnapshot = computed(() =>
    findForSelectedDate(teamSnapshots.value),
);
const currentSoloPercentileSnapshot = computed(() =>
    findForSelectedDate(soloPercentileSnapshots.value),
);
const currentTeamPercentileSnapshot = computed(() =>
    findForSelectedDate(teamPercentileSnapshots.value),
);

const isSelectedDateAvailable = computed(() =>
    availableDates.value.some(
        (date) => formatLocalDateAsYmd(date) === selectedYmd.value,
    ),
);

/** What each chart is actually showing (undefined => empty state). */
const soloViewSnapshot = computed<Snapshot | undefined>(() => {
    if (!isSelectedDateAvailable.value) return undefined;
    return selectedGraphType.value === "elo_range"
        ? currentSoloRangeSnapshot.value
        : currentSoloPercentileSnapshot.value;
});
const teamViewSnapshot = computed<Snapshot | undefined>(() => {
    if (!isSelectedDateAvailable.value) return undefined;
    return selectedGraphType.value === "elo_range"
        ? currentTeamRangeSnapshot.value
        : currentTeamPercentileSnapshot.value;
});

const emptyChartMessage = computed(() => {
    const view =
        selectedGraphType.value === "elo_range" ? "rating" : "percentile";
    if (availableDates.value.length === 0) {
        return era.value === "current"
            ? `No ${view} snapshots have been recorded since the ${resetDateShort.value} reset yet.`
            : `No ${view} snapshots were recorded before the ${resetDateShort.value} reset.`;
    }
    return `Loading ${view} snapshot…`;
});

// Older snapshots (e.g. pre-reset) aren't embedded in the page; fetch on demand.
watch(selectedDate, async () => {
    const ymd = selectedYmd.value;
    const needsRange =
        !findForSelectedDate(soloSnapshots.value) ||
        !findForSelectedDate(teamSnapshots.value);
    const needsPercentile =
        props.percentile_dates.includes(ymd) &&
        (!findForSelectedDate(soloPercentileSnapshots.value) ||
            !findForSelectedDate(teamPercentileSnapshots.value));

    if (!needsRange && !needsPercentile) {
        return;
    }

    const snapshots = await getSnapshotForDate(ymd);

    if (snapshots.error !== undefined || !snapshots.data) {
        return;
    }

    const add = (list: Snapshot[], snapshot?: Snapshot | null) => {
        if (snapshot && !list.some((s) => s?.date === snapshot.date)) {
            list.push(snapshot);
        }
    };
    add(soloSnapshots.value, snapshots.data.solo);
    add(teamSnapshots.value, snapshots.data.team);
    add(soloPercentileSnapshots.value, snapshots.data.solo_percentile);
    add(teamPercentileSnapshots.value, snapshots.data.team_percentile);
});

const { renderRangeChart, renderPercentileChart } = useRatingChart();
const { isDark } = useDarkMode();
watch(isDark, () => initializeCharts());

const destroyChart = (instance: typeof soloChartInstance) => {
    instance.value?.destroy();
    instance.value = null;
};

const updateCharts = () => {
    // Keep the selected date inside the current view/era. Changing it
    // re-triggers this function through the selectedDate watcher below.
    if (!isSelectedDateAvailable.value && availableDates.value.length > 0) {
        selectedDate.value = availableDates.value[0];
        return;
    }

    const render =
        selectedGraphType.value === "elo_range"
            ? renderRangeChart
            : renderPercentileChart;

    if (soloViewSnapshot.value) {
        render(
            soloChartCanvas,
            soloViewSnapshot.value,
            false,
            soloChartInstance,
            isDark.value,
        );
    } else {
        destroyChart(soloChartInstance);
    }

    if (teamViewSnapshot.value) {
        render(
            teamChartCanvas,
            teamViewSnapshot.value,
            true,
            teamChartInstance,
            isDark.value,
        );
    } else {
        destroyChart(teamChartInstance);
    }
};

const initializeCharts = () => {
    destroyChart(soloChartInstance);
    destroyChart(teamChartInstance);

    updateCharts();
};

onMounted(() => {
    initializeCharts();
    // Re-draw once the web font has loaded so canvas text uses it too.
    document.fonts?.ready.then(() => initializeCharts());
});

watch(era, () => {
    // Jump to the newest snapshot of the newly selected era.
    if (availableDates.value.length > 0) {
        selectedDate.value = availableDates.value[0];
    }
});

// One watcher so a view/era/date switch re-renders each chart exactly once.
watch(
    [soloViewSnapshot, teamViewSnapshot, selectedDate, selectedGraphType, era],
    updateCharts,
);
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
