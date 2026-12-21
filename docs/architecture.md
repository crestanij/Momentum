# Momentum Architecture

## Stack & Data Flow

```text
Browser / Android PWA
  └─> Nginx (:PORT, default 8080)
        ├─ /build/assets/*  -> static immutable cache
        ├─ /up              -> PHP-FPM -> Laravel unauthenticated healthcheck (200 OK)
        └─ /*               -> PHP-FPM -> Laravel Web Middleware:
                                  1. TrustProxies (*, X-Forwarded-*)
                                  2. CloudflareCacheControl (private, no-store; Vary: Accept, X-Inertia)
                                  3. VerifyCloudflareAccess (optional CF_ACCESS_ENABLED JWT SSO)
                                  4. Auth / Session (SQLite database sessions, 43200 min / 30d lifetime)
                                  5. HandleInertiaRequests -> Vue 3 + TypeScript + Wayfinder
```

## Database Schema (SQLite WAL)

`AppServiceProvider::boot()` enforces WAL pragmas on non-memory SQLite connections (`journal_mode=WAL`, `synchronous=NORMAL`, `busy_timeout=5000`, `foreign_keys=ON`, `temp_store=MEMORY`).

- **`users`**: Multi-user accounts (`id`, `name`, `email`, `password`, `is_admin`, `remember_token`, `email_verified_at`). The first user created automatically receives `is_admin = true` (guarded against mass-assignment and enforced in `UserManagementService`).
- **`exercises`**: Per-user exercise library (`type`: `reps | timed_hold | stretch`, `laterality`: `bilateral | unilateral`, `default_weight_kg`, `is_archived`).
- **`programs`** & **`program_items`**: Weekly schedules (`days_of_week` ISO `1..7`, `target_sets`, `target_reps`, `target_duration_seconds`, `target_weight_kg`).
- **`workout_logs`**: Granular per-set log rows (`side`: `both | left | right`, `set_number`, `reps`, `duration_seconds`, `weight_kg`, `is_pb`).

## Personal Best (PB) Rules

Implemented in `app/Services/PersonalBestService.php`:

1. **Unilateral Independence:** `left` and `right` sides calculate and store PBs independently.
2. **Bodyweight (`0 kg`):** Tracked in its own bodyweight bucket (max reps or longest duration).
3. **Weighted `Reps` (`> 0 kg`):** Overall PB uses **Epley e1RM** (`weight * (1 + reps / 30)` for `reps > 1`, or `weight` for `1 rep`), paired with per-weight milestone PBs.
4. **Timed Hold & Stretch:** Matches PB by active side and active set weight (`per_weight_pbs`), powering the Timer GUI's 20-second PB countdown.
5. **Chronological Consistency:** `recomputeSidePbs()` recalculates `is_pb` flags after edits, deletions, or imports.

## Domain Services

- `StatsService`: Builds Catch-the-Worm cumulative monthly curves (`1..31`), monthly daily volume bars, 365-day calendar heatmaps, and optional programme target pace lines.
- `InsightsService`: Evaluates 30-day L/R imbalances, Catch-the-Worm pace deltas, PB readiness, 14-day programme adherence, and progression nudges.
- `DataTransferService`: Handles lossless JSON/CSV export and transactional JSON/CSV import with dry-run preview.
- `UserManagementService`: Shared service powering `Admin\UserController`, `RegisteredUserController`, `VerifyCloudflareAccess`, and `user:*` Artisan commands (`user:list`, `user:create`, `user:reset-password`, `user:admin`, `user:delete`), enforcing first-user admin promotion, session invalidation on password reset, and last-admin safeguards.
