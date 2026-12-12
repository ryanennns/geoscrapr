import { describe, it, expect, vi, beforeEach } from "vitest";
import { mount, flushPromises } from "@vue/test-utils";
import { Chart } from "chart.js";
import HomePage from "../../js/Pages/HomePage.vue";
import type { Snapshot } from "@/Types/core.ts";
import { createPlayer } from "../utils/utils.ts";

const mockRenderRangeChart = vi.fn();
const mockRenderPercentileChart = vi.fn();

vi.mock("@composables/useRatingChart", () => ({
    useRatingChart: () => ({
        renderRangeChart: mockRenderRangeChart,
        renderPercentileChart: mockRenderPercentileChart,
    }),
}));

const mockGetRateableHistory = vi.fn();
const mockGetSnapshotForDate = vi.fn();
const mockGetRateables = vi.fn();
vi.mock("@composables/useApiClient", () => ({
    useApiClient: () => ({
        getRateableHistory: mockGetRateableHistory.mockResolvedValue({
            data: [],
        }),
        getLastUpdated: vi
            .fn()
            .mockResolvedValue({ data: { date: new Date() } }),
        getAvailableCountries: vi
            .fn()
            .mockResolvedValue({ data: ["au", "nz", "ca"] }),
        getRateable: vi.fn().mockResolvedValue({ data: createPlayer() }),
        getMatchHistory: vi.fn().mockResolvedValue({ data: [] }),
        getSnapshotForDate: mockGetSnapshotForDate,
        getRateables: mockGetRateables,
    }),
}));

const makeSnapshot = (date: string, n = 1234): Snapshot => ({
    date,
    buckets: {},
    n,
    type: "elo_range",
});

// Rating reset happened on 2026-06-29.
const POST_RESET = "2026-07-01";
const PRE_RESET = "2026-06-20";

const mountComponent = (overrides = {}) => {
    return mount(HomePage, {
        props: {
            solo_snapshots: [makeSnapshot(POST_RESET)],
            team_snapshots: [makeSnapshot(POST_RESET)],
            solo_percentile_snapshots: [makeSnapshot(POST_RESET)],
            team_percentile_snapshots: [makeSnapshot(POST_RESET)],
            range_dates: [PRE_RESET, POST_RESET],
            percentile_dates: [POST_RESET],
            leaderboard: [],
            leaderboard_count: 0,
            rating_reset_date: "2026-06-29",
            ...overrides,
        },
    });
};

describe("HomePage.vue", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        window.history.replaceState(null, "", "/");
        mockGetRateables.mockResolvedValue({ data: [], count: 0 });
        mockGetSnapshotForDate.mockResolvedValue({
            data: {
                solo: makeSnapshot(PRE_RESET, 555),
                team: makeSnapshot(PRE_RESET, 444),
                solo_percentile: null,
                team_percentile: null,
            },
        });

        vi.stubGlobal(
            "fetch",
            vi.fn(() =>
                Promise.resolve({
                    ok: true,
                    json: () => Promise.resolve([]),
                }),
            ),
        );
    });

    it("mounts successfully", () => {
        const wrapper = mountComponent();
        expect(wrapper.text()).toContain("GeoScrapr");
    });

    it("renders range chart on mount", async () => {
        mountComponent();
        expect(mockRenderRangeChart).toHaveBeenCalledTimes(2);
    });

    it("renders percentile chart when toggled", async () => {
        const wrapper = mountComponent();

        await wrapper.vm.$nextTick();
        (wrapper.vm as unknown as typeof HomePage).selectedGraphType =
            "percentile";
        await flushPromises();

        expect(mockRenderPercentileChart).toHaveBeenCalledTimes(2);
    });

    it("fetches player history when modal opens", async () => {
        const wrapper = mountComponent();

        const dummyRow = {
            id: "player_1",
            name: "Test Player",
            type: "player",
        };

        await (wrapper.vm as any).onPlayerTeamClick({ rateable: dummyRow });
        await flushPromises();

        expect(mockGetRateableHistory).toHaveBeenCalledWith(
            "player",
            "player_1",
            "overall",
        );
        expect((wrapper.vm as any).playerRatingHistory.length).toBe(0);
    });

    it("displays chart sample size badges", () => {
        const wrapper = mountComponent();
        expect(wrapper.html()).toContain("n = 1,234");
    });

    it.skip("reacts to resize events and updates charts", async () => {
        const wrapper = mountComponent();
        const updateChartsSpy = vi.spyOn(wrapper.vm as any, "updateCharts");

        window.dispatchEvent(new Event("resize"));
        await new Promise((r) => setTimeout(r, 300));

        expect(updateChartsSpy).toHaveBeenCalled();
    });

    it.skip("destroys charts on unmount", () => {
        const wrapper = mountComponent();

        const soloDestroySpy = vi.fn();
        const teamDestroySpy = vi.fn();
        (wrapper.vm as any).soloChartInstance = {
            destroy: soloDestroySpy,
        } as unknown as Chart;
        (wrapper.vm as any).teamChartInstance = {
            destroy: teamDestroySpy,
        } as unknown as Chart;

        wrapper.unmount();
        expect(soloDestroySpy).toHaveBeenCalled();
        expect(teamDestroySpy).toHaveBeenCalled();
    });
    describe("rating reset period toggle", () => {
        const switchEra = async (
            wrapper: ReturnType<typeof mountComponent>,
            era: "current" | "pre_reset",
        ) => {
            const toggle = wrapper.findComponent('[data-testid="era-toggle"]');
            await (toggle as any).vm.$emit("update:modelValue", era);
            await flushPromises();
        };

        it("defaults to the post-reset period", () => {
            const wrapper = mountComponent();

            expect(wrapper.text()).toContain("Since Jun 29");
            expect((wrapper.vm as any).era).toBe("current");
            expect(
                (wrapper.vm as any).availableDates.map((d: Date) =>
                    d.toDateString(),
                ),
            ).toEqual([new Date(2026, 6, 1).toDateString()]);
        });

        it("switches charts to pre-reset snapshots, fetching them on demand", async () => {
            const wrapper = mountComponent();
            mockRenderRangeChart.mockClear();

            await switchEra(wrapper, "pre_reset");

            expect(mockGetSnapshotForDate).toHaveBeenCalledWith(PRE_RESET);
            expect((wrapper.vm as any).selectedYmd).toBe(PRE_RESET);
            expect(wrapper.text()).toContain("Before Jun 29");
            expect(wrapper.text()).toContain("n = 555");
            expect(wrapper.text()).toContain("n = 444");

            const renderedDates = mockRenderRangeChart.mock.calls.map(
                (call) => call[1]?.date,
            );
            expect(renderedDates).toContain(PRE_RESET);
            expect(renderedDates).not.toContain(POST_RESET);
            expect(window.location.search).toBe("?era=pre_reset");
        });

        it("switches back to the latest post-reset snapshot", async () => {
            const wrapper = mountComponent();

            await switchEra(wrapper, "pre_reset");
            await switchEra(wrapper, "current");

            expect((wrapper.vm as any).selectedYmd).toBe(POST_RESET);
            expect(wrapper.text()).toContain("n = 1,234");
            expect(window.location.search).toBe("");
        });

        it("passes the period to the leaderboard so it can refetch", async () => {
            const wrapper = mountComponent();

            await switchEra(wrapper, "pre_reset");

            const leaderboard = wrapper.findComponent({
                name: "PlayerLeaderboard",
            });
            expect(leaderboard.props("era")).toBe("pre_reset");
            expect(leaderboard.props("periodLabel")).toBe("Before Jun 29");
            expect(mockGetRateables).toHaveBeenCalledWith(
                expect.objectContaining({ era: "pre_reset" }),
            );
        });

        it("shows an empty state instead of hanging when a period has no snapshots", async () => {
            const wrapper = mountComponent();

            // There are no pre-reset percentile snapshots in the fixtures.
            await switchEra(wrapper, "pre_reset");
            (wrapper.vm as any).selectedGraphType = "percentile";
            await flushPromises();

            expect(
                wrapper.find('[data-testid="solo-chart-empty"]').text(),
            ).toContain(
                "No percentile snapshots were recorded before the Jun 29 reset.",
            );
            expect(
                wrapper.find('[data-testid="team-chart-empty"]').exists(),
            ).toBe(true);
        });

        it("restores the period from the URL", () => {
            window.history.replaceState(null, "", "/?era=pre_reset");

            const wrapper = mountComponent();

            expect((wrapper.vm as any).era).toBe("pre_reset");
            expect(wrapper.text()).toContain("Before Jun 29");
        });
    });
});
