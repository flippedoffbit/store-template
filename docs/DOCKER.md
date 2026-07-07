# Docker deployment

Everything runs from one image (FrankenPHP / PHP 8.4). The interactive installer
picks a topology for you; you can also drive compose by hand.

## Interactive installer (recommended)

```sh
cd store
sh docker-deploy.sh
```

It asks a few questions and brings the stack up:

1. **Mode**
   - **Dedicated** — *this machine is ours.* The container binds **:80 + :443**
     and manages its own TLS certificate (Caddy / Let's Encrypt) for your domain.
     Web + queue + scheduler run in one container.
   - **Shared / tenant** — runs behind a host reverse proxy on a **non-privileged
     port** bound to `127.0.0.1`; the **host terminates TLS**. One container per
     tenant. Optionally writes an Nginx vhost config.
2. **Database** — SQLite (file), a local **PostgreSQL** or **MySQL** container, or
   any external database given as a **connection URL** (the driver is detected
   from the scheme — `postgres://`, `mysql://`, `mariadb://`, `sqlite://`).
3. Store name, owner email, base password (generate or type), demo data yes/no.

It writes a tailored `.env.docker`, generates the Nginx config when relevant, and
runs compose with the right files/profiles. Re-run any time to redeploy or
reconfigure.

## The two modes

|  | Dedicated | Shared / tenant |
| --- | --- | --- |
| Web ports | `:80` + `:443` on the host | one non-priv port on `127.0.0.1` |
| TLS | Caddy auto-provisions & renews | host proxy (Nginx + certbot) |
| `SERVER_NAME` | your domain | `:80` |
| Compose | `-f compose.yaml -f compose.dedicated.yaml` | `-f compose.yaml` |
| Use when | you own the box | many apps share the box |

Both run a single all-in-one container (`CONTAINER_ROLE=all`): the web server
with the queue worker and scheduler alongside it. Migrations + onboarding run on
first boot and are idempotent.

## Database options

The installer's four choices map to:

| Choice | `.env.docker` | Container |
| --- | --- | --- |
| SQLite | `DB_CONNECTION=sqlite`, `DB_DATABASE=/app/storage/database.sqlite` | none |
| PostgreSQL | `DB_CONNECTION=pgsql` + `DB_*`/`POSTGRES_*` | `postgres` profile |
| MySQL | `DB_CONNECTION=mysql` + `DB_*`/`MYSQL_*` | `mysql` profile |
| Connection URL | `DB_CONNECTION=<driver>` + `DB_URL=<url>` | none (external) |

`DB_URL` is honoured natively by `config/database.php`, so any managed database
(RDS, Cloud SQL, Neon, PlanetScale, …) works by pasting its URL.

## Manual (without the installer)

```sh
cp .env.docker.example .env.docker
# set APP_KEY (openssl rand -base64 32, prefixed "base64:"), DB + ADMIN_* values

# Shared / tenant:
docker compose --env-file .env.docker up -d --build

# Dedicated (set SERVER_NAME=<domain> in .env.docker first):
docker compose -f compose.yaml -f compose.dedicated.yaml --env-file .env.docker up -d --build
```

> **Always pass `--env-file .env.docker`.** Compose uses it for `${VAR}`
> substitution (`SERVER_NAME`, `APP_PORT`, `APP_BIND`, `COMPOSE_PROFILES`, …) *and*
> the container environment. `export COMPOSE_ENV_FILES=.env.docker` to avoid
> repeating it.

### Scaling to a full stack

The single-container modes are the default (the web server, queue worker and
scheduler run under `supervisord`, each auto-restarted if it crashes). To split
the workers out and add Redis + a database container for horizontal scaling, set
profiles and role by hand:

```sh
# Deploy one app first so migrations run exactly once...
APP_CONTAINER_ROLE=app COMPOSE_PROFILES=workers,postgres,redis \
  docker compose --env-file .env.docker up -d --build
# ...then scale the web tier (these replicas skip migrations):
RUN_MIGRATIONS=false docker compose --env-file .env.docker up -d --scale app=3
```

Services by profile: `workers` (queue + scheduler), `postgres`, `mysql`, `redis`,
`backup`. Set `RUN_MIGRATIONS=false` on replicas so only one container migrates
(there is no cross-container migration lock).

## Behind host Nginx (shared mode, TLS on the host)

The container binds `127.0.0.1:<port>`; your host Nginx proxies to it and owns the
certificate. The installer writes `docker/nginx/<domain>.conf`:

```sh
sudo cp docker/nginx/<domain>.conf /etc/nginx/sites-available/<domain>.conf
sudo ln -s /etc/nginx/sites-available/<domain>.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d <domain>
```

## Dedicated mode DNS / TLS

Point the domain's DNS at the host and make sure ports **80 and 443** are
internet-reachable. Caddy provisions the Let's Encrypt certificate on the first
request and renews it automatically; certs persist in the `caddy-data` volume.

## First boot & onboarding

On first `up` the container migrates and runs
`php artisan app:install --no-interaction` using the `ADMIN_*` values, then serves
the panel. Open `<APP_URL>/admin` and sign in with `ADMIN_EMAIL` /
`ADMIN_BASE_PASSWORD`. Later deploys just apply migrations + new code.

## Common commands

```sh
docker compose --env-file .env.docker logs -f app
docker compose --env-file .env.docker exec app php artisan tinker
docker compose --env-file .env.docker up -d --build      # redeploy
docker compose --env-file .env.docker down               # stop (keep data)
docker compose --env-file .env.docker down -v            # stop + delete volumes
```

(Add `-f compose.dedicated.yaml` in dedicated mode.)

## Backups

Enable the `backup` profile to run scheduled dumps to the `backups` volume:

```sh
COMPOSE_PROFILES=postgres,backup docker compose --env-file .env.docker up -d
```

It dumps daily (`BACKUP_INTERVAL` seconds, default 86400), keeping the newest
`BACKUP_KEEP` (default 14). The sidecar uses the Postgres client image by
default; for MySQL set `BACKUP_IMAGE=mysql:8`. Restore, for example:

```sh
docker compose --env-file .env.docker exec -T postgres \
  sh -c 'gunzip | psql -U "$POSTGRES_USER" "$POSTGRES_DB"' < backup.sql.gz
```

`docker/backup/backup.sh` also runs standalone (host cron) for any driver.

## Notes

- **Panel configuration** (branding, navigation, security, dashboard) lives in
  `config/filament-admin.php` — see [ADMIN_PANEL.md](ADMIN_PANEL.md).
- **Non-root**: application processes (web, queue, scheduler) run as the
  unprivileged `app` user; only a brief entrypoint step runs as root to fix
  volume ownership. FrankenPHP binds :80/:443 via a file capability, no root.
- **Self-healing**: in single-container mode the web/queue/scheduler run under
  `supervisord` — a crashed process is restarted. `docker compose exec app
  supervisorctl status` shows their state.
- **Trusted proxies**: shared mode sets `TRUSTED_PROXIES=*` so Laravel reads the
  scheme/client-IP from the host proxy; dedicated mode leaves it empty.
- **First-login password**: onboarding accounts share the base password and are
  flagged to change it — the panel keeps them on the profile page until they do.
- The `/up` health check only asserts Redis when a Redis-backed driver is
  configured, so it stays green in the no-Redis single-container modes.
