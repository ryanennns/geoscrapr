import type { CountryCode } from "@/Composables/usePlayerUtils.ts";

export type GameType = "all" | "moving" | "no_move" | "nmpz";
export type RatingType = "overall" | "moving" | "no_move" | "nmpz";
/** Which side of GeoGuessr's 2026-06-29 rating reset to show. */
export type RatingEra = "current" | "pre_reset";

export interface Player {
    id: string;
    user_id: string;
    name: string;
    rating: number | null;
    moving_rating: number | null;
    no_move_rating: number | null;
    nmpz_rating: number | null;
    country_code: CountryCode;
    percentile?: number;
    rank?: number;
    ranked_duels_played?: number;
    single_player_games_played?: number;
    unranked_duels_played?: number;
    ranked_team_duels_played?: number;
    unranked_team_duels_played?: number;
}

export interface Team {
    id: string;
    team_id: string;
    name: string;
    rating: number;
    player_a: Player;
    player_b: Player;
    percentile?: number;
    rank?: number;
}

export type Rateable = Player | Team;

export type RateableType = "player" | "team";

export interface LeaderboardRow {
    id: string;
    geoguessr_id: string;
    name: string;
    rating: number | null;
    moving_rating: number | null;
    no_move_rating: number | null;
    nmpz_rating: number | null;
    country_codes: CountryCode[];
    players?: Player[];
    is_placeholder: boolean;
    type: RateableType;
    percentile?: number | undefined;
    rank?: number | undefined;
}

export const EMPTY_LEADERBOARD_ROW: LeaderboardRow = {
    id: "",
    geoguessr_id: "",
    name: "",
    rating: 0,
    moving_rating: null,
    no_move_rating: null,
    nmpz_rating: null,
    country_codes: [],
    is_placeholder: true,
    type: "player",
};

export interface RatingChange {
    id: string;
    rating: number;
    created_at: string;
    type: RatingType;
}

export interface RateableHistoryByType {
    overall: RatingChange[];
    moving: RatingChange[];
    no_move: RatingChange[];
    nmpz: RatingChange[];
}

export interface Snapshot {
    date: string;
    buckets: {
        [range: string]: number;
    };
    n: number;
    type: string;
}

export const isTeam = (maybeTeam: any): maybeTeam is Team =>
    maybeTeam.player_a && maybeTeam.player_b;

export interface Match {
    id: string;
    round: string;
    player_one: Player | null;
    player_one_id: string;
    player_two: Player | null;
    player_two_id: string;
    winner: Player | null;
    isComplete: boolean;
    is_live?: boolean;
    link: string;
    player_one_score?: number | undefined;
    player_two_score?: number | undefined;
    scheduled_at: string;
}
