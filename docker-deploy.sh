#!/usr/bin/env sh
#
# Interactive Docker deployment for the store. Two modes:
#
#   Dedicated  — this machine is ours. The container binds :80 + :443 and
#                manages its own TLS certificate (Caddy / Let's Encrypt).
#                Everything (web + queue + scheduler) runs in one container.
#
#   Shared     — a tenant behind a host reverse proxy. The container binds a
#                non-privileged port on localhost; the host terminates TLS.
#
# The database can be SQLite, a local Postgres/MySQL container, or any external
# database given as a connection URL (the driver is detected from the scheme).
#
#   cd store && sh docker-deploy.sh
#
set -eu

SCRIPT_DIR=$(cd "$(dirname "$0")" && pwd)
cd "$SCRIPT_DIR"

# --------------------------------------------------------------------------
# Presentation helpers
# --------------------------------------------------------------------------
if [ -t 1 ]; then
    B=$(printf '\033[1m'); DIM=$(printf '\033[2m'); R=$(printf '\033[0m')
    CY=$(printf '\033[1;36m'); GR=$(printf '\033[1;32m'); YL=$(printf '\033[1;33m')
    RD=$(printf '\033[1;31m'); MG=$(printf '\033[1;35m')
else
    B=''; DIM=''; R=''; CY=''; GR=''; YL=''; RD=''; MG=''
fi

hr()    { printf '%s────────────────────────────────────────────────────────────%s\n' "$DIM" "$R"; }
head1() { printf '\n%s╭────────────────────────────────────────────────────────────╮%s\n' "$CY" "$R"
          printf '%s│%s  %s%-56s%s  %s│%s\n' "$CY" "$R" "$B" "$1" "$R" "$CY" "$R"
          printf '%s╰────────────────────────────────────────────────────────────╯%s\n' "$CY" "$R"; }
step()  { printf '\n%s▸ %s%s\n' "$MG" "$1" "$R"; }
ok()    { printf '  %s✓%s %s\n' "$GR" "$R" "$1"; }
info()  { printf '  %s•%s %s\n' "$CY" "$R" "$1"; }
warn()  { printf '  %s!%s %s\n' "$YL" "$R" "$1"; }
die()   { printf '\n%s✗ %s%s\n' "$RD" "$1" "$R" >&2; exit 1; }

ask() {
    _v="$1"; _p="$2"; _d="${3:-}"
    if [ -n "$_d" ]; then printf '  %s%s%s [%s%s%s]: ' "$B" "$_p" "$R" "$DIM" "$_d" "$R"
    else printf '  %s%s%s: ' "$B" "$_p" "$R"; fi
    read -r _a || _a=''
    [ -z "$_a" ] && _a="$_d"
    eval "$_v=\$_a"
}

ask_secret() {
    _v="$1"; _p="$2"
    printf '  %s%s%s: ' "$B" "$_p" "$R"
    if [ -t 0 ]; then stty -echo 2>/dev/null || true; fi
    read -r _a || _a=''
    if [ -t 0 ]; then stty echo 2>/dev/null || true; printf '\n'; fi
    eval "$_v=\$_a"
}

# choose VAR "Prompt" "val|Label" ...
choose() {
    _v="$1"; _p="$2"; shift 2
    printf '\n  %s%s%s\n' "$B" "$_p" "$R"
    _i=0
    for _opt in "$@"; do
        _i=$((_i + 1))
        printf '    %s%s)%s %s\n' "$CY" "$_i" "$R" "$(printf '%s' "$_opt" | cut -d'|' -f2-)"
    done
    while :; do
        printf '  %sSelect [1-%s]%s: ' "$B" "$_i" "$R"
        read -r _sel || _sel=''
        case "$_sel" in ''|*[!0-9]*) continue ;; esac
        if [ "$_sel" -ge 1 ] && [ "$_sel" -le "$_i" ]; then
            _j=0
            for _opt in "$@"; do
                _j=$((_j + 1))
                [ "$_j" -eq "$_sel" ] && eval "$_v=\$(printf '%s' \"\$_opt\" | cut -d'|' -f1)"
            done
            break
        fi
    done
}

CHOICE=''
yesno() {
    _p="$1"; _d="${2:-y}"
    if [ "$_d" = "y" ]; then _h="Y/n"; else _h="y/N"; fi
    printf '  %s%s%s [%s]: ' "$B" "$_p" "$R" "$_h"
    read -r _a || _a=''
    [ -z "$_a" ] && _a="$_d"
    case "$_a" in [Yy]*) CHOICE=yes ;; *) CHOICE=no ;; esac
}

gen_secret() { openssl rand -hex 16 2>/dev/null || head -c 16 /dev/urandom | od -An -tx1 | tr -d ' \n'; }
gen_key()    { printf 'base64:%s' "$(openssl rand -base64 32)"; }

# Detect the Laravel driver from a database URL scheme.
db_driver_from_url() {
    _scheme=$(printf '%s' "$1" | sed -n 's,^\([a-zA-Z][a-zA-Z0-9+.-]*\)://.*,\1,p' | tr 'A-Z' 'a-z')
    case "$_scheme" in
        postgres|postgresql|pgsql) printf 'pgsql' ;;
        mysql)                     printf 'mysql' ;;
        mariadb)                   printf 'mariadb' ;;
        sqlite|sqlite3)            printf 'sqlite' ;;
        *)                         printf '' ;;
    esac
}

# --------------------------------------------------------------------------
# Preflight
# --------------------------------------------------------------------------
head1 "Store — Docker deployment"

command -v docker >/dev/null 2>&1 || die "Docker is not installed or not in PATH."
docker compose version >/dev/null 2>&1 || die "Docker Compose v2 plugin is required (\`docker compose\`)."
command -v openssl >/dev/null 2>&1 || warn "openssl not found — using /dev/urandom for secrets."

ENV_FILE=".env.docker"

if [ -f "$ENV_FILE" ]; then
    warn "$ENV_FILE already exists."
    yesno "Reuse it as-is and just (re)deploy?" "y"
    if [ "$CHOICE" = "yes" ]; then
        val() { grep "^$1=" "$ENV_FILE" 2>/dev/null | head -n1 | cut -d= -f2-; }
        SERVER_NAME=$(val SERVER_NAME); APP_URL=$(val APP_URL)
        APP_PORT=$(val APP_PORT); APP_BIND=$(val APP_BIND)
        COMPOSE_PROFILES=$(val COMPOSE_PROFILES)
        ADMIN_EMAIL=$(val ADMIN_EMAIL); ADMIN_BASE_PASSWORD=$(val ADMIN_BASE_PASSWORD)
        case "$SERVER_NAME" in :*) MODE=shared ;; *) MODE=dedicated ;; esac
        DOMAIN="$SERVER_NAME"; GEN_PW=no; WANT_NGINX=no
        COMPOSE_FILES="-f compose.yaml"; [ "$MODE" = dedicated ] && COMPOSE_FILES="$COMPOSE_FILES -f compose.dedicated.yaml"
        REUSE=yes
    else
        REUSE=no
    fi
else
    REUSE=no
fi

if [ "$REUSE" = "no" ]; then
    # ----------------------------------------------------------------------
    # Mode
    # ----------------------------------------------------------------------
    step "Deployment mode"
    choose MODE "How is this host used?" \
        "dedicated|Dedicated — this box is ours; bind :80 + :443, manage TLS certs" \
        "shared|Shared / tenant — non-privileged port, host proxy terminates TLS"

    WANT_NGINX=no
    NGINX_DOMAIN=''
    if [ "$MODE" = "dedicated" ]; then
        ask DOMAIN "Domain (Caddy provisions a cert for it)" ""
        [ -z "$DOMAIN" ] && die "A domain is required in dedicated mode."
        SERVER_NAME="$DOMAIN"
        APP_BIND=0.0.0.0
        APP_PORT=80
        APP_URL="https://$DOMAIN"
        COMPOSE_FILES="-f compose.yaml -f compose.dedicated.yaml"
    else
        SERVER_NAME=":80"
        APP_BIND=127.0.0.1
        COMPOSE_FILES="-f compose.yaml"
        ask APP_PORT "Non-privileged port to bind on localhost" "8080"
        ask DOMAIN "Public domain (blank = reach it directly by port)" ""
        if [ -n "$DOMAIN" ]; then
            APP_URL="https://$DOMAIN"
            NGINX_DOMAIN="$DOMAIN"
            yesno "Generate an Nginx vhost config for $DOMAIN?" "y"
            [ "$CHOICE" = "yes" ] && WANT_NGINX=yes
        else
            ask PUBLIC_HOST "Host/IP for generated links" "localhost"
            if [ "$APP_PORT" = "80" ]; then APP_URL="http://$PUBLIC_HOST"; else APP_URL="http://$PUBLIC_HOST:$APP_PORT"; fi
        fi
    fi

    # ----------------------------------------------------------------------
    # Database (smart)
    # ----------------------------------------------------------------------
    step "Database"
    choose DB_CHOICE "Which database?" \
        "sqlite|SQLite — a file inside the container volume (zero setup)" \
        "postgres|PostgreSQL — local container" \
        "mysql|MySQL — local container" \
        "url|Connection URL — external/managed DB (driver detected from scheme)"

    DB_PROFILE=''
    DB_BLOCK=''
    case "$DB_CHOICE" in
        sqlite)
            DB_BLOCK="DB_CONNECTION=sqlite
DB_DATABASE=/app/storage/database.sqlite"
            ;;
        postgres)
            DB_PW=$(gen_secret)
            DB_PROFILE="postgres"
            DB_BLOCK="DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=store
DB_USERNAME=store
DB_PASSWORD=$DB_PW
POSTGRES_DB=store
POSTGRES_USER=store
POSTGRES_PASSWORD=$DB_PW"
            ;;
        mysql)
            DB_PW=$(gen_secret)
            DB_PROFILE="mysql"
            DB_BLOCK="DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=store
DB_USERNAME=store
DB_PASSWORD=$DB_PW
MYSQL_DATABASE=store
MYSQL_USER=store
MYSQL_PASSWORD=$DB_PW
MYSQL_ROOT_PASSWORD=$DB_PW"
            ;;
        url)
            while :; do
                ask DB_URL_VALUE "Database connection URL" ""
                DRV=$(db_driver_from_url "$DB_URL_VALUE")
                [ -n "$DRV" ] && break
                warn "Unrecognised URL — expected postgres://, mysql://, mariadb:// or sqlite://"
            done
            info "Detected driver: $DRV (external — no database container will run)"
            DB_BLOCK="DB_CONNECTION=$DRV
DB_URL=$DB_URL_VALUE"
            ;;
    esac

    # No Redis in the single-container modes: file sessions, database cache/queue.
    DRIVER_BLOCK="SESSION_DRIVER=file
CACHE_STORE=database
QUEUE_CONNECTION=database"

    # ----------------------------------------------------------------------
    # Store & admin
    # ----------------------------------------------------------------------
    step "Store & admin"
    ask COMPANY "Store / company name" "My Store"
    ask ADMIN_NAME "Owner account name" "Store Owner"
    ask ADMIN_EMAIL "Owner account email" "owner@${DOMAIN:-yourstore.local}"

    GEN_PW=yes
    yesno "Generate a secure base password automatically?" "y"
    if [ "$CHOICE" = "yes" ]; then
        ADMIN_BASE_PASSWORD=$(gen_secret); GEN_PW=yes
    else
        ask_secret ADMIN_BASE_PASSWORD "Base password for admin accounts"
        [ -z "$ADMIN_BASE_PASSWORD" ] && die "A base password is required."
        GEN_PW=no
    fi

    yesno "Seed demo catalog + content (sample data)?" "n"
    if [ "$CHOICE" = "yes" ]; then INSTALL_FLAGS="--samples"; else INSTALL_FLAGS="--no-samples"; fi

    # ----------------------------------------------------------------------
    # Derived config
    # ----------------------------------------------------------------------
    APP_CONTAINER_ROLE=all          # both modes: single all-in-one container
    COMPOSE_PROFILES="$DB_PROFILE"  # only a local DB container adds a profile
    APP_KEY=$(gen_key)

    # Shared mode sits behind a host proxy that terminates TLS → trust it so
    # Laravel reads the real scheme/client IP. Dedicated mode is the edge itself.
    if [ "$MODE" = "shared" ]; then TRUSTED_PROXIES='*'; else TRUSTED_PROXIES=''; fi

    # ----------------------------------------------------------------------
    # Plan
    # ----------------------------------------------------------------------
    printf '\n'; hr
    printf '  %sDeployment plan%s\n' "$B" "$R"
    if [ "$MODE" = dedicated ]; then
        info "Mode         : dedicated — binds :80 + :443, Caddy-managed TLS for $DOMAIN"
    else
        info "Mode         : shared/tenant — $APP_BIND:$APP_PORT, TLS on host proxy"
        [ "$WANT_NGINX" = yes ] && info "Nginx vhost  : will generate docker/nginx/${NGINX_DOMAIN}.conf"
    fi
    info "App URL      : $APP_URL"
    case "$DB_CHOICE" in
        url) info "Database     : external via URL ($DRV)" ;;
        sqlite) info "Database     : SQLite (file)" ;;
        *) info "Database     : $DB_CHOICE (local container)" ;;
    esac
    info "Containers   : single (web + queue + scheduler)${DB_PROFILE:+ + $DB_PROFILE}"
    info "Admin        : $ADMIN_EMAIL"
    info "Sample data  : $( [ "$INSTALL_FLAGS" = "--samples" ] && echo yes || echo no )"
    hr
    yesno "Proceed?" "y"
    [ "$CHOICE" = "yes" ] || die "Aborted."

    # ----------------------------------------------------------------------
    # Write .env.docker
    # ----------------------------------------------------------------------
    step "Writing $ENV_FILE"
    {
        printf '# Generated by docker-deploy.sh — re-run the script to change.\n'
        printf 'APP_NAME=%s\n' "$COMPANY"
        printf 'APP_ENV=production\n'
        printf 'APP_KEY=%s\n' "$APP_KEY"
        printf 'APP_DEBUG=false\n'
        printf 'APP_URL=%s\n' "$APP_URL"
        printf 'SERVER_NAME=%s\n' "$SERVER_NAME"
        printf 'APP_PORT=%s\n' "$APP_PORT"
        printf 'APP_BIND=%s\n' "$APP_BIND"
        printf 'APP_CONTAINER_ROLE=%s\n' "$APP_CONTAINER_ROLE"
        printf 'TRUSTED_PROXIES=%s\n' "$TRUSTED_PROXIES"
        printf 'INSTALL_FLAGS=%s\n' "$INSTALL_FLAGS"
        printf 'COMPOSE_PROFILES=%s\n' "$COMPOSE_PROFILES"
        printf 'LOG_CHANNEL=stack\n'
        printf 'LOG_LEVEL=warning\n'
        printf '%s\n' "$DB_BLOCK"
        printf '%s\n' "$DRIVER_BLOCK"
        printf 'BROADCAST_CONNECTION=log\n'
        printf 'FILESYSTEM_DISK=local\n'
        printf 'MAIL_MAILER=log\n'
        printf 'MAIL_FROM_ADDRESS=hello@example.com\n'
        printf 'MAIL_FROM_NAME=%s\n' "$COMPANY"
        printf 'SCOUT_DRIVER=database\n'
        printf 'ADMIN_NAME=%s\n' "$ADMIN_NAME"
        printf 'ADMIN_EMAIL=%s\n' "$ADMIN_EMAIL"
        printf 'ADMIN_BASE_PASSWORD=%s\n' "$ADMIN_BASE_PASSWORD"
    } > "$ENV_FILE"
    ok "wrote $ENV_FILE"

    # ----------------------------------------------------------------------
    # Nginx vhost (shared mode)
    # ----------------------------------------------------------------------
    if [ "$WANT_NGINX" = "yes" ]; then
        mkdir -p docker/nginx
        NGINX_CONF="docker/nginx/${NGINX_DOMAIN}.conf"
        cat > "$NGINX_CONF" <<EOF
# Generated by docker-deploy.sh for ${NGINX_DOMAIN}.
# Host Nginx reverse proxy → container on 127.0.0.1:${APP_PORT}.
#
#   sudo cp ${NGINX_CONF} /etc/nginx/sites-available/${NGINX_DOMAIN}.conf
#   sudo ln -s /etc/nginx/sites-available/${NGINX_DOMAIN}.conf /etc/nginx/sites-enabled/
#   sudo nginx -t && sudo systemctl reload nginx
#   sudo certbot --nginx -d ${NGINX_DOMAIN}      # provisions TLS + adds the 443 block
server {
    listen 80;
    listen [::]:80;
    server_name ${NGINX_DOMAIN};

    client_max_body_size 50m;

    location / {
        proxy_pass http://127.0.0.1:${APP_PORT};
        proxy_http_version 1.1;
        proxy_set_header Host              \$host;
        proxy_set_header X-Real-IP         \$remote_addr;
        proxy_set_header X-Forwarded-For   \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_set_header Upgrade           \$http_upgrade;
        proxy_set_header Connection        "upgrade";
        proxy_read_timeout 300s;
    }
}
EOF
        ok "wrote $NGINX_CONF"
    fi
fi

# --------------------------------------------------------------------------
# Bring it up
# --------------------------------------------------------------------------
export COMPOSE_PROFILES
step "Building and starting containers"
info "compose files: ${COMPOSE_FILES#-f }"
info "profiles     : ${COMPOSE_PROFILES:-<none>}"
# shellcheck disable=SC2086
docker compose $COMPOSE_FILES --env-file "$ENV_FILE" up -d --build

step "Waiting for the app to respond"
HEALTHY=no
i=0
while [ "$i" -lt 60 ]; do
    if [ "$MODE" = "dedicated" ]; then
        curl -fsSk -o /dev/null -H "Host: ${SERVER_NAME}" "https://127.0.0.1/up" 2>/dev/null && HEALTHY=yes && break
    else
        curl -fsS -o /dev/null "http://127.0.0.1:${APP_PORT}/up" 2>/dev/null && HEALTHY=yes && break
    fi
    i=$((i + 1)); sleep 3
done
if [ "$HEALTHY" = "yes" ]; then ok "app is responding"
else warn "app not responding yet — check: docker compose $COMPOSE_FILES --env-file $ENV_FILE logs app"; fi

# --------------------------------------------------------------------------
# Summary
# --------------------------------------------------------------------------
head1 "Deployment complete"
printf '  %sAdmin panel :%s %s/admin\n' "$B" "$R" "$APP_URL"
printf '  %sOwner login :%s %s\n' "$B" "$R" "$ADMIN_EMAIL"
if [ "${GEN_PW:-no}" = "yes" ]; then
    printf '  %sBase password:%s %s%s%s   %s(change after first login)%s\n' "$B" "$R" "$YL" "$ADMIN_BASE_PASSWORD" "$R" "$DIM" "$R"
fi
printf '\n'

if [ "$MODE" = "dedicated" ]; then
    step "Dedicated mode — TLS"
    info "Point ${DOMAIN}'s DNS A/AAAA record at this host."
    info "Caddy provisions + renews the certificate automatically on first request."
    info "Ports 80 and 443 must be reachable from the internet."
elif [ "${WANT_NGINX:-no}" = "yes" ]; then
    step "Shared mode — wire up host Nginx + TLS"
    info "1. sudo cp docker/nginx/${NGINX_DOMAIN}.conf /etc/nginx/sites-available/${NGINX_DOMAIN}.conf"
    info "2. sudo ln -s /etc/nginx/sites-available/${NGINX_DOMAIN}.conf /etc/nginx/sites-enabled/"
    info "3. sudo nginx -t && sudo systemctl reload nginx"
    info "4. sudo certbot --nginx -d ${NGINX_DOMAIN}"
fi

step "Handy commands"
info "Logs     : docker compose $COMPOSE_FILES --env-file $ENV_FILE logs -f app"
info "Shell    : docker compose $COMPOSE_FILES --env-file $ENV_FILE exec app php artisan tinker"
info "Redeploy : sh docker-deploy.sh   (reuse env when prompted)"
info "Stop     : docker compose $COMPOSE_FILES --env-file $ENV_FILE down"
printf '\n'
