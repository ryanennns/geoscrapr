# GeoScrapr

> **This project has been sunsetted.** The site at geoscrapr.enns.dev is no longer running, and no new data is being collected. The code and a final database snapshot are archived here.

GeoScrapr tracked GeoGuessr ranked ratings. Every night it scraped the ranked leaderboards (overall, moving, no-move and NMPZ duels, plus team duels), recorded each player's and team's rating changes, and built daily rating-distribution and percentile snapshots for the site.

Built with Laravel, Inertia + Vue, and Postgres. It was hosted on Laravel Cloud.

## Final data snapshot

The final database dump is attached to the [`sunset` release](https://github.com/ryanennns/geoscrapr/releases/tag/sunset):

| | |
|---|---|
| File | `geoscrapr-2026-12-12-public.dump` (509 MB, Postgres custom format) |
| SHA-256 | `d451399a655125d5bcc63b784520f5e8551f11e9adeaea8907ba5f256edbeffe` |
| Players | 431,907 |
| Teams | 324,661 |
| Rating changes | 11,498,635 |
| Distribution / percentile snapshots | 1,200 |
| Data runs until | Rating changes through 2026-11-25. Distribution snapshots through 2026-07-10. |

It includes the full schema for every table. Rows are omitted from the private and framework tables (`users`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`).

### Restoring

Use Postgres 17 or newer:

```bash
createdb geoscrapr
pg_restore --no-owner --no-privileges -d geoscrapr geoscrapr-2026-12-12-public.dump
```

With Docker:

```bash
docker run -d --name geoscrapr-db -e POSTGRES_PASSWORD=postgres -p 5432:5432 -v "$PWD:/dump" postgres:17
docker exec geoscrapr-db createdb -U postgres geoscrapr
docker exec geoscrapr-db pg_restore -U postgres --no-owner --no-privileges -d geoscrapr /dump/geoscrapr-2026-12-12-public.dump
```

### Notes on the data

- Ratings are stored as `rating_changes` rows (polymorphic on `players` / `teams` through `rateable_type` / `rateable_id`). A row is written only when a rating changed between nightly scrapes, so "no row" means "no change," not "no data."
- `rating_changes.type` is one of `overall`, `moving`, `no_move` or `nmpz`.
- GeoGuessr corrected ratings on 2026-06-29. Ratings before and after that date aren't directly comparable.
- Gaps: distribution snapshots stopped after 2026-07-10 because the snapshot job began timing out. Team ratings stop after 2026-10-19, and player ratings are incomplete from 2026-10-20 to 2026-11-25.
