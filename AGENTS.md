# AGENTS.md — Momentum

AI engineering guide for working in the **Momentum** codebase.

## Stack Invariants

- **Backend:** PHP 8.4 + Laravel 12 (`/up` unauthenticated healthcheck)
- **Database:** SQLite in WAL mode (`journal_mode=WAL`, `synchronous=NORMAL`, `busy_timeout=5000`, `foreign_keys=ON`)
- **Frontend:** Vue 3 + TypeScript via Inertia (`@inertiajs/vue3`), Tailwind CSS v4 (`@tailwindcss/vite`), `shadcn-vue` (`new-york`, `neutral`), `@lucide/vue`, `echarts`
- **Routing:** Laravel Wayfinder (`laravel/wayfinder` + `@laravel/vite-plugin-wayfinder`) — never use Ziggy or hand-written route strings when Wayfinder exports apply
- **Auth & Edge:** Multi-user auth (`user_id` ownership checks on all resources), 30-day session lifetime (`SESSION_LIFETIME=43200`), optional Cloudflare Access JWT SSO (`CF_ACCESS_ENABLED`)

## Project Structure

- `app/Models/`: `User`, `Exercise`, `Program`, `ProgramItem`, `WorkoutLog`
- `app/Services/`: `PersonalBestService`, `StatsService`, `InsightsService`, `DataTransferService`, `UserManagementService`
- `app/Http/Controllers/`: `TodayController`, `TimerController`, `ExerciseController`, `ProgramController`, `WorkoutLogController`, `StatsController`, `HistoryController`, `InsightsController`, `DataTransferController`, `Admin\UserController`
- `app/Http/Middleware/`: `VerifyCloudflareAccess`, `CloudflareCacheControl`, `HandleInertiaRequests`, `EnsureUserIsAdmin`
- `app/Console/Commands/`: `UserListCommand`, `UserCreateCommand`, `UserResetPasswordCommand`, `UserAdminCommand`, `UserDeleteCommand`
- `resources/js/pages/`: `Today.vue`, `Timer.vue`, `Exercises.vue`, `Programs.vue`, `Stats.vue`, `History.vue`, `Insights.vue`, `admin/Users.vue`, `auth/*`, `settings/*`
- `docker/`: `nginx.conf.template`, `supervisord.conf`, `php.ini`, `entrypoint.sh`
- `docs/`: `architecture.md`, `deployment.md`

## Essential Commands

- Regenerate Wayfinder types after route/controller edits: `php artisan wayfinder:generate --with-form`
- Typecheck Vue + TypeScript: `npx vue-tsc --noEmit`
- Build frontend bundle: `npm run build`
- Run test suite: `php artisan test`
- Check CI & GHCR image build status after pushing: `gh run list --limit 3` / `gh run view <run-id>`

## Critical Rules

1. Import all icons from `@lucide/vue` (never `lucide-vue-next`).
2. Keep `/up` unauthenticated and exempt from `VerifyCloudflareAccess` and edge cache headers.
3. Enforce `$record->user_id === $request->user()->id` on every Exercise, Program, ProgramItem, and WorkoutLog action.
4. Preserve `PersonalBestService` invariants (independent `left`/`right` PBs, `0 kg` bodyweight bucket, Epley e1RM for weighted `reps`).
5. Never cache `/up`, `/login`, `/logout`, or `X-Inertia` responses inside `public/sw.js`.
6. Persist the full `/data` directory in Docker (not just the `.sqlite` file) so `-wal` and `-shm` files remain intact.
7. Keep `if_not_empty` on `HTTP_X_FORWARDED_*` FastCGI parameters in `docker/nginx.conf.template` so direct non-proxied requests do not inject empty forwarded headers into Symfony/Laravel (`trustProxies`).
8. Keep the `file_exists($database)` guard around SQLite `PRAGMA` statements in `AppServiceProvider::boot()` so pre-database Artisan commands (`package:discover`, `wayfinder:generate`) succeed cleanly during builds and CI.
9. Keep `config/inertia.php` `page_paths` and `testing.page_paths` set to `resource_path('js/pages')`, and ensure every `Inertia::render(...)` path matches exact filesystem casing (Windows is case-insensitive, Linux CI is case-sensitive).
10. Production Docker servers pull `ghcr.io/crestanij/momentum:main`. Never instruct the user to `docker compose pull` until changes (including regenerated Wayfinder `resources/js/actions` and `resources/js/routes` files) are committed, pushed to `origin/main`, and both `test` and `docker` jobs in `.github/workflows/ci.yml` have passed.
11. Increment only the patch (last) semantic version number in the root `VERSION` file (`0.3.x`) with each release/config push, unless the user explicitly asks to bump a minor or major version.
