import type {
    GameType,
    Player,
    Rateable,
    RatingEra,
    RatingType,
    RateableType,
    RatingChange,
    Snapshot,
    Team,
} from "@/Types/core.ts";
import type { CountryCode } from "@/Composables/usePlayerUtils.ts";

export interface ApiResponse<T> {
    data?: T;
    error?: {};
}

export type RateableHistoryApiResponse = ApiResponse<RatingChange[]>;

export type GetLastUpdatedApiResponse = ApiResponse<{ date: string }>;

export type GetSnapshotByDateApiResponse = ApiResponse<{
    solo: Snapshot;
    team: Snapshot;
    solo_percentile?: Snapshot | null;
    team_percentile?: Snapshot | null;
}>;

export type GetAvailableCountriesApiResponse = ApiResponse<CountryCode[]>;

export type GetRateablesApiResponse = ApiResponse<Rateable[]> & {
    count?: number;
};

interface GeoGuessrNumericType {
    amount: number;
    unit: string;
    percentage: number;
}

export type GetInDepthPlayerDataApiResponse = ApiResponse<{
    gamesPlayed: number;
    roundsPlayed: number;
    maxGameScore: GeoGuessrNumericType;
    averageGameScore: GeoGuessrNumericType;
    maxRoundScore: GeoGuessrNumericType;
    streakGamesPlayed: number;
    averageDistance: any;
    averageTime: number;
    timedOutGuesses: any;
    division: string;
}>;

export type GetRateableApiResponse = ApiResponse<Player | Team>;

export interface MatchHistory {
    id: string;
    started_at: string;
    winner: string;
}

export type GetMatchHistoryApiResponse = ApiResponse<MatchHistory[]>;

export function useApiClient() {
    const getRateableHistory = async (
        rateableType: RateableType,
        rateableId: string,
        ratingType: RatingType = "overall",
    ): Promise<RateableHistoryApiResponse> => {
        const params = new URLSearchParams();

        if (ratingType !== "overall") {
            params.append("type", ratingType);
        }

        const response = await fetch(
            `/${rateableType}s/${rateableId}/history/${params.size > 0 ? `?${params.toString()}` : ""}`,
        );

        if (!response.ok) {
            return {
                error: response.status,
            };
        }

        const json = await response.json();

        return {
            data: json.data,
        };
    };

    const getLastUpdated = async (): Promise<GetLastUpdatedApiResponse> => {
        const response = await fetch("/last-updated");

        if (!response.ok) {
            return {
                error: response.status,
            };
        }

        const json = await response.json();

        return {
            data: {
                date: json.date,
            },
        };
    };

    const getSnapshotForDate = async (
        date: string,
    ): Promise<GetSnapshotByDateApiResponse> => {
        const response = await fetch(`/snapshots?date=${date}`);

        if (!response.ok) {
            return {
                error: response.status,
            };
        }

        const data = await response.json();
        return {
            data: data.data,
        };
    };

    interface GetRateablesInput {
        playersOrTeams: "players" | "teams";
        active?: string;
        country?: string[] | "all";
        order?: string;
        gameType?: GameType;
        page?: number;
        era?: RatingEra;
    }
    const getRateables = async ({
        playersOrTeams,
        active,
        country,
        order,
        gameType,
        page,
        era,
    }: GetRateablesInput): Promise<GetRateablesApiResponse> => {
        const params = new URLSearchParams();

        if (active && active === "active") {
            params.append("active", "1");
        }

        if (country && country !== "all") {
            country.forEach((code) => {
                params.append("country[]", code);
            });
        }

        if (order) {
            params.append("order", order);
        }

        if (gameType && gameType !== "all") {
            params.append("game_type", gameType);
        }

        if (page && page > 1) {
            params.append("page", page.toString());
        }

        if (era && era !== "current") {
            params.append("era", era);
        }

        const response = await fetch(
            `/${playersOrTeams}?${params.toString()}`,
            {
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
            },
        );

        if (!response.ok) {
            return {
                error: response.status,
            };
        }

        const json = await response.json();

        return {
            data: json.data || [],
            count: json.count,
        };
    };

    const getAvailableCountries =
        async (): Promise<GetAvailableCountriesApiResponse> => {
            const response = await fetch("countries");

            if (!response.ok) {
                return {
                    error: response.status,
                };
            }

            return {
                data: (await response.json())?.data ?? [],
            };
        };

    const getInDepthPlayerData =
        async (): Promise<GetInDepthPlayerDataApiResponse> => {
            throw new Error("not implemented");
        };

    const getRateable = async (id: string): Promise<GetRateableApiResponse> => {
        const response = await fetch(`rateables?id=${id}`);

        return await response.json();
    };

    const getMatchHistory = async (
        id: string,
    ): Promise<GetMatchHistoryApiResponse> => {
        const response = await fetch(`players/${id}/matches`);

        if (!response.ok) {
            return {
                error: response.status,
            };
        }

        return {
            data: await response.json(),
        };
    };

    return {
        getRateableHistory,
        getLastUpdated,
        getSnapshotForDate,
        getRateables,
        getAvailableCountries,
        getInDepthPlayerData,
        getRateable,
        getMatchHistory,
    };
}
