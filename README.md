# Momentum

**Momentum** is a multi-user strength and mobility exercise tracker built for fast daily logging, independent Left/Right unilateral tracking, focused hold/stretch timing, and monthly "Catch the Worm" volume progression.

---

## Features

- **Today (Default Landing Page):** View exercises scheduled for today from your active programmes, log sets with per-set weight and reps/duration overrides, or toggle to **Free Log** to record any exercise in your library anytime.
- **Exercise Library:** Define `Reps`, `Timed Hold`, and `Stretch` exercises with `Both Sides Together` or independent `Unilateral (Left & Right)` tracking and default weights (`0 kg` = Bodyweight).
- **Programmes:** Build weekly schedules (`Mon–Sun`) with target sets, reps/duration, and default weight per exercise.
- **Focus Timer GUI (`Timed Hold` & `Stretch`):** Concentric dual-ring timer with a **3-second prep lead-in**, **Screen Wake Lock**, **20-second countdown to PB** + celebration, giant **START / STOP** thumb control, and automatic **`-1s` reaction offset** on Stop.
- **Stats (ECharts):** Per-exercise **"Catch the Worm"** cumulative monthly volume line chart (toggle months, `Combined / Left / Right / L vs R`, and `Reps / Volume Load`), monthly daily volume bars, and a 12-month consistency heatmap.
- **History & Backup:** Day-by-day log browser, set editing/deletion, past-date backfill, and lossless **JSON / CSV export & import** with dry-run preview.
- **Training Insights:** Built-in analysis for Left/Right imbalances, worm pace forecasts, PB readiness, programme adherence, and progression nudges.

---

## Server Setup (Docker)

Choose the guide that matches your server:

- **[Option 1: Docker is already installed](#option-1-docker-is-already-installed)**
- **[Option 2: Fresh Ubuntu Server (Docker is NOT installed yet)](#option-2-fresh-ubuntu-server-docker-is-not-installed-yet)**

---

### Option 1: Docker Is Already Installed

You do **not** need to clone the Git repository or install PHP/Node on your server—Docker pulls the pre-built image directly from GitHub Container Registry (`ghcr.io/crestanij/momentum:main`).

#### 1. Create a folder for Momentum

```bash
mkdir -p ~/momentum
cd ~/momentum
```

#### 2. Create `compose.yaml`

Create a file named `compose.yaml`:

```bash
cat <<'EOF' > compose.yaml
services:
  app:
    image: ghcr.io/crestanij/momentum:main
    ports:
      - "${APP_PORT:-8080}:${PORT:-8080}"
    environment:
      PORT: "${PORT:-8080}"
      APP_NAME: "${APP_NAME:-Momentum}"
      APP_URL: "${APP_URL:-http://localhost:8080}"
      APP_KEY: "${APP_KEY:?Set APP_KEY in .env}"
      DB_CONNECTION: sqlite
      DB_DATABASE: /data/database.sqlite
      SESSION_DRIVER: database
      SESSION_LIFETIME: "${SESSION_LIFETIME:-43200}"
      SESSION_EXPIRE_ON_CLOSE: "false"
      SESSION_SECURE_COOKIE: "${SESSION_SECURE_COOKIE:-}"
      CF_ACCESS_ENABLED: "${CF_ACCESS_ENABLED:-false}"
      CF_ACCESS_TEAM_DOMAIN: "${CF_ACCESS_TEAM_DOMAIN:-}"
      CF_ACCESS_AUD: "${CF_ACCESS_AUD:-}"
    volumes:
      - app_data:/data
      - app_storage:/var/www/html/storage/app
    restart: unless-stopped

volumes:
  app_data:
  app_storage:
EOF
```

#### 3. Generate an encryption key and create `.env`

Every Laravel app needs a unique `APP_KEY` for encrypting sessions and cookies. Run these commands to generate one and create your `.env` file:

```bash
APP_KEY="base64:$(openssl rand -base64 32)"

cat <<EOF > .env
APP_NAME=Momentum
APP_URL=http://localhost:8080
APP_PORT=8080
PORT=8080
APP_KEY=${APP_KEY}
SESSION_LIFETIME=43200
SESSION_SECURE_COOKIE=
CF_ACCESS_ENABLED=false
CF_ACCESS_TEAM_DOMAIN=
CF_ACCESS_AUD=
EOF
```

> **Tip:** If you are accessing Momentum from another device on your home network or a domain name, update `APP_URL` in `.env` to match how you visit it (for example `http://192.168.1.50:8080` or `https://momentum.example.com`). If using HTTPS, set `SESSION_SECURE_COOKIE=true`.

#### 4. Start Momentum

```bash
docker compose up -d
```

Docker will download the image, create the SQLite database inside the persistent `app_data` volume, run migrations automatically, and start the web server.

#### 5. Verify it is running

Check the container status and health endpoint:

```bash
docker compose ps
curl -f http://127.0.0.1:8080/up
```

If everything is healthy, `curl` finishes with exit code `0` (empty `200 OK` response), and `docker compose ps` shows `(healthy)`.

#### 6. Open Momentum in your browser

Visit `http://<your-server-ip>:8080`, click **Sign up** to create your first user account, and start adding exercises and programmes.

---

### Option 2: Fresh Ubuntu Server (Docker Is NOT Installed Yet)

These steps are tested for **Ubuntu Server 22.04 / 24.04 LTS** (`x86_64` or `ARM64` like Raspberry Pi).

#### 1. Update Ubuntu and install prerequisites

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl openssl
```

#### 2. Add Docker's official repository

```bash
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc

echo \
  "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu \
  $(. /etc/os-release && echo "$VERSION_CODENAME") stable" | \
  sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
```

#### 3. Install Docker Engine and Docker Compose

```bash
sudo apt-get update
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
```

#### 4. Allow your user to run Docker without `sudo`

```bash
sudo usermod -aG docker "$USER"
newgrp docker
```

Verify Docker and Compose work cleanly:

```bash
docker --version
docker compose version
```

#### 5. Open the firewall port (if UFW is enabled)

If you use Ubuntu's `ufw` firewall and want to access Momentum directly on your LAN (skip this if you are using Cloudflare Tunnel on the same host):

```bash
sudo ufw status
# If active, allow your chosen port (default 8080):
sudo ufw allow 8080/tcp
```

#### 6. Set up and start Momentum

Now follow **Steps 1–6** from [Option 1: Docker Is Already Installed](#option-1-docker-is-already-installed) above (`mkdir -p ~/momentum`, create `compose.yaml` and `.env`, then run `docker compose up -d`).

---

## Managing Momentum on Your Server

### Changing the Port (e.g., `8080` → `9090`)

You do **not** need to rebuild anything to change the port. Edit `~/momentum/.env`:

```env
APP_PORT=9090
PORT=9090
APP_URL=http://localhost:9090
```

Then recreate the container (your data is untouched):

```bash
cd ~/momentum
docker compose up -d
```

### Updating to the Latest Version

Whenever new updates are pushed to GitHub, GitHub Actions publishes an updated `ghcr.io/crestanij/momentum:main` image. To update your server:

```bash
cd ~/momentum
docker compose pull
docker compose up -d
```

Your SQLite database and sessions live in the `app_data` volume (`/data`), so updates keep all your workouts, programmes, and logged-in sessions intact and automatically run any new database migrations.

### Viewing Logs or Troubleshooting

```bash
cd ~/momentum
docker compose logs -f
```

### Backing Up & Restoring Your Database

Because SQLite runs in **WAL mode** (`-wal` and `-shm` sibling files), always back up using SQLite's online `.backup` command rather than copying the `.sqlite` file directly while running:

```bash
cd ~/momentum
docker compose exec app sqlite3 /data/database.sqlite ".backup '/tmp/momentum-backup.sqlite'"
docker compose cp app:/tmp/momentum-backup.sqlite ./momentum-backup-$(date +%F).sqlite
docker compose exec app rm -f /tmp/momentum-backup.sqlite
```

*(You can also download a full JSON backup or CSV log export anytime from the **History** page inside the app.)*

---

## Cloudflare Proxy & Cloudflare Access (Optional)

- **Standalone / Behind Reverse Proxy (`CF_ACCESS_ENABLED=false`):** Standard multi-user email/password login works out of the box and keeps users signed in for 30 days (`SESSION_LIFETIME=43200`).
- **Behind Cloudflare Tunnel (`cloudflared`):** Point your tunnel service at `http://127.0.0.1:8080` (or `http://<container-name>:8080` on a shared Docker network), set `APP_URL=https://your-domain.com` and `SESSION_SECURE_COOKIE=true` in `.env`.
- **With Cloudflare Access JWT SSO (`CF_ACCESS_ENABLED=true`):** Set `CF_ACCESS_TEAM_DOMAIN=https://<your-team>.cloudflareaccess.com` and `CF_ACCESS_AUD=<application-aud>` in `.env`. See [docs/deployment.md](docs/deployment.md) and [docs/architecture.md](docs/architecture.md) for full details.

---

## Installing on Android (PWA)

1. Open Momentum in **Chrome on Android** over HTTPS (required by Android Chrome for PWA installability outside `localhost`).
2. Tap Chrome's menu (`⋮`) → **Install app** (or **Add to Home screen**).
3. Launch from your home screen for standalone mode, thumb-friendly bottom navigation, and automatic Screen Wake Lock during timed holds and stretches.

---

## Tech Stack & Local Development

- **Backend:** PHP 8.4, Laravel 12 (`/up` unauthenticated healthcheck)
- **Database:** SQLite with WAL mode (`journal_mode=WAL`, `synchronous=NORMAL`, `busy_timeout=5000`, `foreign_keys=ON`)
- **Frontend:** Vue 3 + TypeScript via Inertia, Tailwind CSS v4, `shadcn-vue` (`new-york`, `neutral`), `@lucide/vue`, `echarts`
- **Routing:** Laravel Wayfinder (`laravel/wayfinder` + `@laravel/vite-plugin-wayfinder`)

For local development from source:

```bash
git clone https://github.com/crestanij/Momentum.git
cd Momentum
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
composer run dev
```

Run tests, TypeScript checks, and production bundle:

```bash
php artisan test
npx vue-tsc --noEmit
npm run build
```
