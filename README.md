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

### How `compose.yaml` and `.env` Work Together (Important)

You **do not** configure settings in both files:

- **`compose.yaml`** defines *how* Docker runs the container (which image to download, port forwarding, and persistent storage folders). **You never need to edit `compose.yaml`.**
- **`.env`** holds all of your settings (your port, URL, encryption key, and optional Cloudflare settings). `compose.yaml` automatically loads every value from `.env` via `env_file: .env`.

---

### Option 1: Docker Is Already Installed

You do **not** need to clone the Git repository or install PHP/Node on your server—Docker pulls the pre-built image directly from GitHub Container Registry (`ghcr.io/crestanij/momentum:main`).

#### 1. Create a folder for Momentum

```bash
mkdir -p ~/momentum
cd ~/momentum
```

#### 2. Create `compose.yaml`

Copy and run this block as-is (you won't need to edit anything inside it):

```bash
cat <<'EOF' > compose.yaml
services:
  app:
    image: ghcr.io/crestanij/momentum:main
    env_file:
      - .env
    ports:
      - "${PORT:-8080}:${PORT:-8080}"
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

First, generate a random `APP_KEY` and create your `.env` file. Replace `http://localhost:8080` with the actual IP or domain you will use to open Momentum (for example `http://192.168.1.50:8080` or `https://momentum.example.com`):

```bash
APP_KEY="base64:$(openssl rand -base64 32)"

cat <<EOF > .env
APP_KEY=${APP_KEY}
APP_URL=http://localhost:8080
PORT=8080
SESSION_LIFETIME=43200
EOF
```

> **Optional settings:** If you are using HTTPS (for example via Cloudflare Tunnel) or Cloudflare Access Zero Trust, see the [`.env` Configuration Reference](#env-configuration-reference) below for `SESSION_SECURE_COOKIE` and `CF_ACCESS_*`.

#### 4. Start Momentum

```bash
docker compose up -d
```

Docker will download the image, create the SQLite database inside the persistent `app_data` volume, run database migrations automatically, and start the web server.

#### 5. Verify it is running

Check the container status and health endpoint (replace `8080` if you changed `PORT`):

```bash
docker compose ps
curl -f http://127.0.0.1:8080/up
```

If everything is healthy, `curl` finishes with exit code `0` (an empty `200 OK` response), and `docker compose ps` shows `(healthy)`.

> **Note if you changed `PORT` (e.g., `8081`):** Replace `8080` in the `curl` command above with your port (`curl -f http://127.0.0.1:8081/up`). In `docker compose ps`, you will still see `8080/tcp, 9000/tcp` alongside `0.0.0.0:8081->8081/tcp`—those first two are only internal image metadata and are **not** bound on your server.

#### 6. Open Momentum in your browser

Visit `http://<your-server-ip>:8080`, click **Sign up** to create your first user account, and start adding exercises and programmes. The **first account created** automatically receives **Administrator** privileges and gains access to **Admin → Users** (`/admin/users`) in the sidebar and user menu.

---

### Option 2: Fresh Ubuntu Server (Docker Is NOT Installed Yet)

These steps are for **Ubuntu Server 22.04 / 24.04 LTS** (`x86_64` or `ARM64` such as Raspberry Pi).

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

Add your user to the `docker` group:

```bash
sudo usermod -aG docker "$USER"
```

**Important:** Linux only applies new group memberships when a new login session starts. Type `exit` to close your SSH session, **SSH back in**, and verify that `docker` appears in your active groups:

```bash
id
```

You should see `(docker)` in the `groups=...` output (if you skip logging out and back in, `docker compose` will fail with `permission denied ... /var/run/docker.sock`). Then verify Docker and Compose work cleanly:

```bash
docker --version
docker compose version
```

#### 5. Open the firewall port (if UFW is enabled)

If Ubuntu's `ufw` firewall is active and you want to access Momentum directly over your local network (skip this if you are using Cloudflare Tunnel on the same machine):

```bash
sudo ufw status
# If active, allow your chosen port (default 8080):
sudo ufw allow 8080/tcp
```

#### 6. Set up and start Momentum

Now follow **Steps 1–6** from [Option 1: Docker Is Already Installed](#option-1-docker-is-already-installed) above.

---

## `.env` Configuration Reference

All configuration lives in your `.env` file. You never need to copy these into `compose.yaml`.

| Variable | Required? | Default | What It Does & What to Put |
| :--- | :--- | :--- | :--- |
| `APP_KEY` | **Yes** | *(none)* | Secret encryption key used by Laravel to encrypt sessions, cookies, and remember-me tokens. Keep it private and never change it after setup (changing it logs everyone out). Generate with `openssl rand -base64 32` prefixed by `base64:`. |
| `APP_URL` | **Yes** | `http://localhost:8080` | The exact URL you type into your browser to reach Momentum (e.g. `http://192.168.1.50:8080` on LAN, or `https://momentum.example.com` behind HTTPS). Used for redirects and links. |
| `PORT` | No | `8080` | The single setting controlling which port Momentum listens on (both on your server and inside the container). Change this one value to move Momentum to another port (e.g. `9090`). |
| `APP_NAME` | No | `Momentum` | Display name shown in page titles. |
| `SESSION_LIFETIME` | No | `43200` | How long (in **minutes**) users stay logged in before needing to sign in again. `43200` = **30 days** (`10080` = 7 days, `129600` = 90 days). |
| `SESSION_SECURE_COOKIE` | No | *(blank)* | Set to `true` **only** when serving Momentum over `https://` (such as behind Cloudflare). Leave blank/unset if accessing over plain `http://` (e.g. `http://192.168.1.50:8080`), otherwise browsers will not save your login cookie! |
| `CF_ACCESS_ENABLED` | No | `false` | Set to `true` **only** if you use **Cloudflare Access (Zero Trust)** in front of Momentum and want it to automatically sign users in via their Cloudflare Access JWT. Leave `false` to use Momentum's normal email/password login screen (even if you use Cloudflare Tunnel). |
| `CF_ACCESS_TEAM_DOMAIN` | Only if `CF_ACCESS_ENABLED=true` | *(blank)* | Your Cloudflare Zero Trust team URL, e.g. `https://myteam.cloudflareaccess.com`. Found in Cloudflare Zero Trust Dashboard → **Settings → Custom Pages** (or Team Domain). |
| `CF_ACCESS_AUD` | Only if `CF_ACCESS_ENABLED=true` | *(blank)* | The **Application Audience (AUD) Tag** for your Momentum app in Cloudflare Zero Trust (**Access → Applications → Momentum → Overview**). It is a long hex string used to verify that incoming login tokens were issued specifically for Momentum. |

*(Internal container settings like `DB_CONNECTION=sqlite`, `DB_DATABASE=/data/database.sqlite`, `SESSION_DRIVER=database`, and `SESSION_EXPIRE_ON_CLOSE=false` are already pre-configured inside the Docker image and do not need to be added to `.env`.)*

---

## Managing Momentum on Your Server

### Changing the Port (e.g., `8080` → `9090`)

Edit just `PORT` (and `APP_URL` if it includes the port) in `~/momentum/.env`:

```env
PORT=9090
APP_URL=http://192.168.1.50:9090
```

Then apply the change (your data stays intact):

```bash
cd ~/momentum
docker compose up -d
```

### Updating to the Latest Version

Whenever updates are pushed to GitHub, GitHub Actions publishes an updated `ghcr.io/crestanij/momentum:main` image. To update your server:

```bash
cd ~/momentum
docker compose pull
docker compose up -d
```

Your SQLite database and sessions live inside the persistent `app_data` volume (`/data`), so updates keep all workouts, programmes, and logged-in sessions intact and automatically run any new database migrations.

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

### User Management (Admin UI & CLI)

Because Momentum does not require outbound email/SMTP by default (`MAIL_MAILER=log`), password resets and account provisioning can be handled directly from either the **Admin UI** or the **CLI**.

#### Admin Web Area (`/admin/users`)

- The **first account created** (via Sign up, Cloudflare Access, or `php artisan user:create`) is automatically marked as an **Admin**.
- Admins see **Admin → Users** in the sidebar and user menu, where they can create accounts, edit names/emails, grant or revoke admin access, reset passwords locally (with a random password generator + copy helper), and delete accounts.
- Resetting a user's password immediately invalidates their active sessions. Momentum blocks removing or deleting the last remaining admin while other accounts exist.

#### CLI Commands (Docker & Local)

Prefix any command below with `docker compose exec app` when running via Docker (or run `php artisan ...` directly in local development):

```bash
# List all users, roles, and activity counts
docker compose exec app php artisan user:list

# Create a user interactively (first user created is automatically an admin)
docker compose exec app php artisan user:create

# Create a user non-interactively (or generate a random password)
docker compose exec app php artisan user:create \
  --name="Alex Morgan" \
  --email="alex@example.com" \
  --password="strong-password" \
  --admin

docker compose exec app php artisan user:create \
  --name="Sam Taylor" \
  --email="sam@example.com" \
  --generate

# Reset a user's password locally (by email or user ID) and sign out active sessions
docker compose exec app php artisan user:reset-password alex@example.com
docker compose exec app php artisan user:reset-password alex@example.com --password="new-password"
docker compose exec app php artisan user:reset-password alex@example.com --generate

# Grant or revoke admin privileges (by email or user ID)
docker compose exec app php artisan user:admin sam@example.com
docker compose exec app php artisan user:admin sam@example.com --revoke

# Delete a user and all of their workout data (pass --force to skip confirmation)
docker compose exec app php artisan user:delete sam@example.com
docker compose exec app php artisan user:delete sam@example.com --force
```

---

## Cloudflare Proxy & Cloudflare Access (Optional)

- **Cloudflare Tunnel without Access (`CF_ACCESS_ENABLED=false`):** Point your `cloudflared` tunnel service at `http://127.0.0.1:8080` (or `http://<container-name>:8080` on a shared Docker network), set `APP_URL=https://momentum.yourdomain.com` and `SESSION_SECURE_COOKIE=true` in `.env`, then run `docker compose up -d`. Users log in with Momentum's own accounts.
- **Cloudflare Tunnel with Cloudflare Access SSO (`CF_ACCESS_ENABLED=true`):** Also add `CF_ACCESS_TEAM_DOMAIN` and `CF_ACCESS_AUD` to `.env`. Momentum verifies the `Cf-Access-Jwt-Assertion` RS256 token and signs users in automatically by email. See [docs/deployment.md](docs/deployment.md) and [docs/architecture.md](docs/architecture.md) for details.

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
git clone https://github.com/crestanij/momentum.git
cd momentum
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
