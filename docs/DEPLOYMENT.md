# Deployment & onboarding

The store bootstraps with a single command. On a fresh server or an existing
one:

```sh
git pull
cd store
sh deploy.sh
```

`deploy.sh` prepares the app and then runs the interactive installer, which asks
a few questions and brings everything up.

## What `deploy.sh` does

1. Ensures `.env` exists (copies `.env.example` on first run).
2. Installs PHP dependencies (`composer install --no-dev --optimize-autoloader`).
3. Generates `APP_KEY` if it is empty.
4. Creates the sqlite database file when `DB_CONNECTION=sqlite`.
5. Runs migrations (`migrate --force` — additive, never destructive).
6. Builds frontend assets (`npm ci && npm run build`) when `npm` is available.
7. Links storage (`storage:link`).
8. Runs onboarding — **`php artisan app:install`** (see below).
9. Caches config/routes/views and Filament components (`optimize` +
   `filament:optimize`). Skipped when `APP_ENV=local` to keep iteration fast.
10. Restarts queue workers.

It is safe to re-run for every deploy: infra steps are idempotent and the
installer skips onboarding once the store is set up.

## The onboarding installer (`php artisan app:install`)

Interactive, and asks:

- **Store / company name** and **application URL** (written to `.env` as
  `APP_NAME` / `APP_URL`, and the company name into store settings).
- **Owner account email** (the real admin you'll sign in as).
- **Base password** — one shared password for the prepared admin accounts. You
  can let it generate a strong one (shown once) or type your own.
- **Prepared accounts** — creates an `owner`, `manager` and `support` account
  trio, with `manager@` / `support@` emails derived from the owner's domain
  (editable at the prompt). All three share the base password.
- **Admin alert email** for order/payment notifications.
- **Demo data** — optionally seeds a sample catalog + content (defaults to *no*
  on production, *yes* elsewhere).

It also ensures the three Filament roles (`owner`, `manager`, `support`) exist
and seeds baseline tax/checkout/payment settings if missing.

**Idempotent:** re-running never resets a live admin's password (unless you pass
`--reset-passwords`) and never clobbers existing settings. Once complete it
records `settings(system, installed_at)` so future `deploy.sh` runs skip the
prompts. Force a reconfigure with `--force`.

### Roles

Panel access (`/admin`) is granted to users with `owner`, `manager` or
`support` (see `User::canAccessPanel`). Destructive actions are reserved for
`owner` (see `App\Filament\Resources\Concerns\RoleGatedAccess`).

## Unattended / CI

Drive the installer without prompts via flags or env vars:

```sh
ADMIN_EMAIL=owner@store.com ADMIN_NAME="Store Owner" ADMIN_BASE_PASSWORD='s3cret…' \
  sh deploy.sh --no-interaction
```

`app:install` options:

| Option | Purpose |
| --- | --- |
| `--owner-name=` / `--owner-email=` | Owner account identity (else `ADMIN_NAME` / `ADMIN_EMAIL`). |
| `--base-password=` | Shared admin password (else `ADMIN_BASE_PASSWORD`; generated if absent). |
| `--company=` / `--url=` | Store name and `APP_URL`. |
| `--prepared` / `--no-prepared` | Force or skip the manager & support accounts. |
| `--samples` / `--no-samples` | Force or skip demo data. |
| `--reset-passwords` | Reset existing admin accounts to the base password. |
| `--force` | Re-run even if already installed. |

When run non-interactively with nothing provided, it uses safe defaults
(`admin@example.com`, a generated base password printed at the end, no demo data
on production) so it never hangs a pipeline.

## After deploy

Sign in at `/admin` with the owner email and base password, then change the
password from the user menu → profile. Panel behaviour (branding, navigation,
security, dashboard) is configured separately — see
[ADMIN_PANEL.md](ADMIN_PANEL.md).
