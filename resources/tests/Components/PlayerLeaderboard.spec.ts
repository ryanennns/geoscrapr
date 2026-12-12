import { describe, it, expect, beforeEach, vi } from "vitest";
import { mount, flushPromises } from "@vue/test-utils";
import PlayerLeaderboard from "@/Pages/PlayerLeaderboard.vue";
import type { Rateable, RateableType } from "@/Types/core.ts";
import { v4 } from "uuid";
import { createPlayer } from "../utils/utils.ts";

const mockGetAvailableCountries = vi.fn();
const mockGetRateables = vi.fn();
vi.mock("@composables/useApiClient", () => ({
    useApiClient: () => {
        return {
            getAvailableCountries: mockGetAvailableCountries.mockResolvedValue({
                data: ["au", "nz", "ca"],
            }),
            getRateables: mockGetRateables.mockResolvedValue({
                data: [createPlayer()],
            }),
        };
    },
}));

const mountComponent = () => {
    return mount(PlayerLeaderboard, {
        props: {
            playersOrTeams: Array.from({ length: 5 }).map(() =>
                createRateable(),
            ),
            leaderboardCount: 5,
        },
    });
};

describe("PlayerLeaderboard.vue", () => {
    let wrapper: ReturnType<typeof mountComponent>;

    beforeEach(async () => {
        vi.clearAllMocks();
        await flushPromises();

        wrapper = mountComponent();
    });

    it("renders title", () => {
        expect(wrapper.text()).toContain("Rating Leaderboard");
    });

    it("displays player names", async () => {
        const row = wrapper.get('[data-testid="row-1"]');
        const secondTd = row.findAll("td")[1];
        expect(secondTd.text()).toBe("some-player");
    });

    it("disables country dropdown when not in solo mode", async () => {
        const toggle = wrapper.findComponent('[data-testid="mode-toggle"]');
        await (toggle as any).vm.$emit("update:modelValue", "team");
        await flushPromises();
        const countryDropdown = wrapper.get('[data-testid="country-dropdown"]');
        expect((countryDropdown.element as HTMLButtonElement).disabled).toBe(
            true,
        );
    });

    it("handles solo/team filter changes and updates leaderboard", async () => {
        const mockRateables = Array.from({ length: 10 }).map(() =>
            createRateable("team"),
        );
        mockGetRateables.mockResolvedValue({
            data: mockRateables,
            count: mockRateables.length,
        });

        expect(wrapper.text()).toContain("some-player");
        expect(wrapper.text()).not.toContain("some-team");

        const toggle = wrapper.findComponent('[data-testid="mode-toggle"]');
        expect(toggle).toBeDefined();

        await (toggle as any).vm.$emit("update:modelValue", "team");
        await flushPromises();

        expect(mockGetRateables).toHaveBeenCalledTimes(1);
        expect(mockGetRateables).toHaveBeenCalledWith({
            playersOrTeams: "teams",
            active: "all",
            country: "all",
            order: "desc",
            page: 1,
            gameType: "all",
            era: "current",
        });

        expect(
            (wrapper.vm as any).dataCache.current.all.all.desc.team.all["1"],
        ).toEqual({
            rows: mockRateables,
            count: mockRateables.length,
        });
        expect(wrapper.text()).toContain("some-team");
        expect(wrapper.text()).not.toContain("some-player");
    });

    it("changes order and updates leaderboard", async () => {
        const name = "low-ranked-dude";
        const mockRateables = Array.from({ length: 10 }).map((_, index) =>
            createPlayer({ name, rating: index * 100 }),
        );
        mockGetRateables.mockResolvedValue({
            data: mockRateables,
            count: mockRateables.length,
        });

        expect(wrapper.text()).toContain("some-player");

        const toggle = wrapper.findComponent('[data-testid="order-toggle"]');
        expect(toggle).toBeDefined();
        await (toggle as any).vm.$emit("update:modelValue", "asc");
        await flushPromises();

        expect(mockGetRateables).toHaveBeenCalledTimes(1);
        expect(mockGetRateables).toHaveBeenCalledWith({
            playersOrTeams: "players",
            active: "all",
            country: "all",
            order: "asc",
            page: 1,
            gameType: "all",
            era: "current",
        });

        expect(
            (wrapper.vm as any).dataCache.current.all.all.asc.solo.all["1"],
        ).toEqual({
            rows: mockRateables,
            count: mockRateables.length,
        });
        expect(wrapper.text()).not.toContain("some-player");
    });

    it("changes active filter and updates leaderboard", async () => {
        const mockRateables = Array.from({ length: 10 }).map(() =>
            createPlayer(),
        );
        mockGetRateables.mockResolvedValue({
            data: mockRateables,
            count: mockRateables.length,
        });

        expect(wrapper.text()).toContain("some-player");

        const toggle = wrapper.findComponent('[data-testid="active-toggle"]');
        expect(toggle).toBeDefined();
        await (toggle as any).vm.$emit("update:modelValue", "active");
        await flushPromises();

        expect(mockGetRateables).toHaveBeenCalledTimes(1);
        expect(mockGetRateables).toHaveBeenCalledWith({
            playersOrTeams: "players",
            active: "active",
            country: "all",
            order: "desc",
            page: 1,
            gameType: "all",
            era: "current",
        });

        expect(
            (wrapper.vm as any).dataCache.current.all.active.desc.solo.all["1"],
        ).toEqual({
            rows: mockRateables,
            count: mockRateables.length,
        });
    });

    it("changes game type filter and updates leaderboard", async () => {
        expect(wrapper.text()).toContain("some-player");

        const toggle = wrapper.findComponent(
            '[data-testid="game-type-toggle"]',
        );

        expect(toggle).toBeDefined();
        await (toggle as any).vm.$emit("update:modelValue", "moving");
        await flushPromises();

        expect(mockGetRateables).toHaveBeenCalledTimes(1);
        expect(mockGetRateables).toHaveBeenCalledWith({
            playersOrTeams: "players",
            active: "all",
            country: "all",
            order: "desc",
            page: 1,
            gameType: "moving",
            era: "current",
        });
    });

    it("pulls from cache when existing data is available", async () => {
        const mockRateables = Array.from({ length: 10 }).map(() =>
            createRateable("team"),
        );
        mockGetRateables.mockResolvedValue({
            data: mockRateables,
            count: mockRateables.length,
        });

        const toggle = wrapper.findComponent('[data-testid="mode-toggle"]');
        expect(toggle).toBeDefined();

        await (toggle as any).vm.$emit("update:modelValue", "team");
        await flushPromises();

        expect(
            (wrapper.vm as any).dataCache.current.all.all.desc.team.all["1"],
        ).toEqual({
            rows: mockRateables,
            count: mockRateables.length,
        });

        await (toggle as any).vm.$emit("update:modelValue", "solo");
        await flushPromises();

        expect(mockGetRateables).toHaveBeenCalledTimes(1);
    });

    it("handles country filter change", async () => {
        const dropdown = wrapper.findComponent({ name: "CountryDropdown" });
        await dropdown.vm.$emit("update:modelValue", ["ca"]);
        const comp = wrapper.vm as any;
        expect(comp.selectedCountry).toEqual(["ca"]);
    });

    it("emits playerClick when row is clicked", async () => {
        const row = wrapper.get('[data-testid="row-1"]');
        await row.trigger("click");
        expect(wrapper.emitted("playerClick")).toBeTruthy();
    });

    it("shows loading skeleton when loading is true", async () => {
        const comp = wrapper.vm as any;
        comp.loading = true;
        await flushPromises();
        expect(
            wrapper
                .findComponent({ name: "LeaderboardLoadingSkeleton" })
                .isVisible(),
        ).toBe(true);
    });
    it("fetches the pre-reset leaderboard on mount instead of showing current rows", async () => {
        vi.clearAllMocks();
        const preResetPlayer = createPlayer({ name: "pre-reset-legend" });
        // useApiClient() re-applies a default resolved value on mount, so use
        // a one-off value (which takes precedence) for the on-mount fetch.
        mockGetRateables.mockResolvedValueOnce({
            data: [preResetPlayer],
            count: 1,
        });

        const preResetWrapper = mount(PlayerLeaderboard, {
            props: {
                playersOrTeams: [createPlayer({ name: "current-player" })],
                leaderboardCount: 1,
                era: "pre_reset",
                periodLabel: "Before Jun 29",
            },
        });
        await flushPromises();

        expect(mockGetRateables).toHaveBeenCalledWith(
            expect.objectContaining({ era: "pre_reset", page: 1 }),
        );
        expect(preResetWrapper.text()).toContain("pre-reset-legend");
        expect(preResetWrapper.text()).not.toContain("current-player");
        expect(preResetWrapper.text()).toContain("Before Jun 29");
    });
});

const createRateable = (type: RateableType = "player"): Rateable => {
    if (type === "player") {
        return createPlayer();
    }

    return {
        id: v4(),
        team_id: v4(),
        name: "some-team",
        rating: 1000,
        player_a: createPlayer(),
        player_b: createPlayer(),
    };
};
