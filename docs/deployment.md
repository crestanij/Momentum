# Deployment Guide

## 1. Multi-Arch Docker & GHCR Pull Workflow

GitHub Actions (`.github/workflows/ci.yml`) runs `vue-tsc`, `npm run build`, and `php artisan test`, then pushes multi-arch (`linux/amd64`, `linux/arm64`) images to `ghcr.io/crestanij/momentum`.

`compose.yaml` reads all runtime settings directly from `.env` via `env_file: .env` so you never have to duplicate values across both files.

Example `.env` on your server:

```env
APP_KEY=base64:YOUR_GENERATED_KEY
APP_URL=https://momentum.example.com
PORT=8080
SESSION_LIFETIME=43200
SESSION_SECURE_COOKIE=true
CF_ACCESS_ENABLED=false
```

Deploy or update (after confirming the latest **CI & Docker Build** run on GitHub Actions shows both `test` and `docker` jobs green):

```bash
docker compose pull
docker compose up -d
```

On startup, `docker/entrypoint.sh`:
1. Renders `/etc/nginx/http.d/default.conf` from `PORT` via `envsubst`.
2. Ensures `/data/database.sqlite` exists with `www-data` ownership.
3. Runs `php artisan migrate --force` and caches config/routes/views.

## 2. Changing the Container Port

Change `PORT` in `.env` (for example `PORT=9090`) and update `APP_URL` if it includes the port:

```env
PORT=9090
APP_URL=http://192.168.1.50:9090
```

Then run `docker compose up -d`. If using `docker run` directly without Compose:

```bash
docker run -d -e PORT=9090 -p 9090:9090 -e APP_KEY="base64:..." -v momentum_data:/data ghcr.io/crestanij/momentum:main
```

The Docker `HEALTHCHECK` automatically probes `http://127.0.0.1:${PORT:-8080}/up`.

## 3. Cloudflare Tunnel & Cloudflare Access

- Point `cloudflared` at `http://127.0.0.1:8080` (or `http://<container-name>:8080` on a shared Docker network, using your configured `PORT`).
- **Without Cloudflare Access (`CF_ACCESS_ENABLED=false`):** Standard Momentum login/registration handles multi-user access.
- **With Cloudflare Access (`CF_ACCESS_ENABLED=true`):**
  - `CF_ACCESS_TEAM_DOMAIN=https://<your-team>.cloudflareaccess.com`
  - `CF_ACCESS_AUD=<application-audience-tag>` (the **Application Audience (AUD) Tag** from Cloudflare Zero Trust → Access → Applications → your app → Overview)
  - Exclude `/up` in Cloudflare Access only if external uptime probes check `/up` over the public hostname.
  - Expired Zero Trust sessions trigger an automatic page reload in `resources/js/app.ts` to re-authenticate cleanly.

## 4. Troubleshooting Notes

- **`permission denied ... /var/run/docker.sock`:** Run `sudo usermod -aG docker "$USER"`, then `exit` and SSH back in (confirm `id` lists `(docker)`).
- **`8080/tcp, 9000/tcp` shown in `docker compose ps` on custom `PORT`:** Those are unmapped `EXPOSE` metadata from the image; traffic only binds to the `0.0.0.0:<PORT>-><PORT>/tcp` host port configured in `.env`.
- **Direct LAN access vs. reverse proxy (`X-Forwarded-*`):** `docker/nginx.conf.template` uses `if_not_empty` on `HTTP_X_FORWARDED_*` FastCGI params so direct `http://<lan-ip>:<port>` visits do not receive empty forwarded host/port values when `trustProxies(at: '*')` is active.
- **`docker compose pull` does not include new changes yet:** Because the server pulls `ghcr.io/crestanij/momentum:main`, changes must be committed and pushed to `main` AND both the `test` and `docker` jobs in `.github/workflows/ci.yml` (`https://github.com/crestanij/momentum/actions` or `gh run list --limit 3`) must succeed before pulling on the server. When a new image is ready, `docker compose pull` downloads new layers instead of reporting the image is already up to date.
