# Momentum

**Momentum** is a multi-user strength and mobility exercise tracker built for fast daily logging, independent Left/Right unilateral tracking, focused hold/stretch timing, and monthly "Catch the Worm" volume progression.

## Features

- **Today (Default Landing Page):** View exercises scheduled for today from your active programmes, log sets with per-set weight and reps/duration overrides, or toggle to **Free Log** to record any exercise in your library anytime.
- **Exercise Library:** Define `Reps`, `Timed Hold`, and `Stretch` exercises with `Both Sides Together` or independent `Unilateral (Left & Right)` tracking and default weights (`0 kg` = Bodyweight).
- **Programmes:** Build weekly schedules (`Mon–Sun`) with target sets, reps/duration, and default weight per exercise.
- **Focus Timer GUI (`Timed Hold` & `Stretch`):** Concentric dual-ring timer with a **3-second prep lead-in**, **Screen Wake Lock**, **20-second countdown to PB** + celebration, giant **START / STOP** thumb control, and automatic **`-1s` reaction offset** on Stop.
- **Stats (ECharts):** Per-exercise **"Catch the Worm"** cumulative monthly volume line chart (toggle months, `Combined / Left / Right / L vs R`, and `Reps / Volume Load`), monthly daily volume bars, and a 12-month consistency heatmap.
- **History & Backup:** Day-by-day log browser, set editing/deletion, past-date backfill, and lossless **JSON / CSV export & import** with dry-run preview.
- **Training Insights:** Built-in analysis for Left/Right imbalances, worm pace forecasts, PB readiness, programme adherence, and progression nudges.

## Tech Stack

- **Backend:** PHP 8.4, Laravel 12 (`/up` unauthenticated healthcheck)
- **Database:** SQLite with WAL mode (`journal_mode=WAL`, `synchronous=NORMAL`, `busy_timeout=5000`, `foreign_keys=ON`)
- **Frontend:** Vue 3 + TypeScript via Inertia, Tailwind CSS v4, `shadcn-vue` (`new-york`, `neutral`), `@lucide/vue`, `echarts`
- **Routing:** Laravel Wayfinder (`laravel/wayfinder` + `@laravel/vite-plugin-wayfinder`)
- **Auth & Edge:** Multi-user auth (30-day persistent sessions), optional Cloudflare Access RS256 JWT SSO (`CF_ACCESS_ENABLED`)
- **Client:** Desktop + Android responsive UI, installable Android PWA (`manifest.webmanifest`, `sw.js`)

## Local Development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
composer run dev
```

Run tests, TypeScript check, and production build:

```bash
php artisan test
npx vue-tsc --noEmit
npm run build
```

## Docker Quickstart & Port Configuration

Run with default port `8080`:

```bash
docker compose up -d --build
```

Change the listening port at runtime without rebuilding (`PORT` + `APP_PORT`):

```bash
docker run -d \
  -e PORT=9090 \
  -e APP_KEY="base64:..." \
  -p 9090:9090 \
  -v momentum_data:/data \
  ghcr.io/<owner>/<repo>:main
```

Pulling updates when new images are published to GHCR:

```bash
docker compose pull && docker compose up -d
```

## SQLite WAL Backup & Restore

Always persist the entire `/data` directory (SQLite WAL uses sibling `-wal` and `-shm` files). Perform live backups safely with:

```bash
sqlite3 /data/database.sqlite ".backup '/tmp/momentum-backup.sqlite'"
```

## Cloudflare Proxy & Cloudflare Access

- Works standalone with standard multi-user login (`CF_ACCESS_ENABLED=false`).
- To enable Cloudflare Access JWT SSO, set `CF_ACCESS_ENABLED=true`, `CF_ACCESS_TEAM_DOMAIN=https://<team>.cloudflareaccess.com`, and `CF_ACCESS_AUD=<application-aud>`.
- See [docs/deployment.md](docs/deployment.md) and [docs/architecture.md](docs/architecture.md) for full details.

## Installing on Android (PWA)

1. Open Momentum in Chrome on Android over HTTPS (or localhost).
2. Tap Chrome's menu (`⋮`) → **Install app** (or **Add to Home screen**).
3. Launch from your home screen for standalone mode, bottom navigation, and automatic Screen Wake Lock during timed holds and stretches.
