# Deployment Guide

## 1. Multi-Arch Docker & GHCR Pull Workflow

GitHub Actions (`.github/workflows/ci.yml`) runs `vue-tsc`, `npm run build`, and `php artisan test`, then pushes multi-arch (`linux/amd64`, `linux/arm64`) images to `ghcr.io/<owner>/<repo>`.

In `.env` on your server:

```env
MOMENTUM_IMAGE=ghcr.io/<owner>/<repo>:main
APP_PORT=8080
PORT=8080
APP_URL=https://momentum.example.com
APP_KEY=base64:YOUR_GENERATED_KEY
SESSION_LIFETIME=43200
CF_ACCESS_ENABLED=false
```

Deploy or update:

```bash
docker compose pull
docker compose up -d
```

On startup, `docker/entrypoint.sh`:
1. Renders `/etc/nginx/http.d/default.conf` from `PORT` via `envsubst`.
2. Ensures `/data/database.sqlite` exists with `www-data` ownership.
3. Runs `php artisan migrate --force` and caches config/routes/views.

## 2. Changing the Container Port

Set both `PORT` (inside container) and `APP_PORT` (host binding) in `.env` or `docker run`:

```bash
docker run -d -e PORT=9090 -p 9090:9090 -v momentum_data:/data ghcr.io/<owner>/<repo>:main
```

The Docker `HEALTHCHECK` automatically probes `http://127.0.0.1:${PORT:-8080}/up`.

## 3. Cloudflare Tunnel & Cloudflare Access

- Point `cloudflared` at `http://<container-name>:8080` (or your configured `PORT`).
- **Without Cloudflare Access (`CF_ACCESS_ENABLED=false`):** Standard Momentum login/registration handles multi-user access.
- **With Cloudflare Access (`CF_ACCESS_ENABLED=true`):**
  - Set `CF_ACCESS_TEAM_DOMAIN=https://<your-team>.cloudflareaccess.com`
  - Set `CF_ACCESS_AUD=<application-audience-tag>`
  - Exclude `/up` in Cloudflare Access only if external uptime probes check `/up` over the public hostname.
  - Expired Zero Trust sessions trigger an automatic page reload in `resources/js/app.ts` to re-authenticate cleanly.
