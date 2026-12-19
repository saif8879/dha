#!/usr/bin/env bash
# Installs (or updates) the Evolution WhatsApp gateway next to the Dhanode site and connects the
# two. Run it as root on the live server, from this folder:
#
#   sudo bash install.sh                      # finds the Laravel folder itself
#   sudo bash install.sh /var/www/dhanode_new # or name the Laravel folder
#
# What it does, in order:
#   1. Copies compose.yaml to /opt/dhanode-evolution and, on the first run, writes its .env with
#      fresh random keys (API key, webhook secret, database and Redis passwords).
#   2. Writes EVOLUTION_BASE_URL, EVOLUTION_API_KEY and EVOLUTION_WEBHOOK_SECRET into the Laravel
#      .env, so "Add WhatsApp Number" shows the QR card instead of "Coming soon".
#   3. Starts the containers (Evolution API, Postgres, Redis) on 127.0.0.1:8080 only.
#   4. If a certificate for whatsapp-api.dhanode.com exists, enables the Apache site for it. That
#      public host is optional: Laravel talks to Evolution on 127.0.0.1:8080.
#   5. Rebuilds the Laravel config cache as the folder's owner and checks that Evolution answers.
# Safe to run again: existing keys are kept.
set -euo pipefail

install_dir=/opt/dhanode-evolution
here="$(cd "$(dirname "$0")" && pwd)"

# ---- 0. find the Laravel folder ----------------------------------------------------------------
backend_dir="${1:-}"
if [ -z "$backend_dir" ]; then
  for candidate in /var/www/dhanode_new /var/www/dhanode.com /var/www/replica.dhanode.com /var/www/html; do
    if [ -f "$candidate/artisan" ] && [ -f "$candidate/.env" ]; then backend_dir="$candidate"; break; fi
  done
fi
if [ -z "$backend_dir" ] || [ ! -f "$backend_dir/artisan" ] || [ ! -f "$backend_dir/.env" ]; then
  echo "Could not find the Dhanode Laravel folder (artisan + .env). Pass it: sudo bash install.sh /var/www/<folder>" >&2
  exit 1
fi
echo "Laravel folder: $backend_dir"

if ! command -v docker >/dev/null 2>&1 || ! docker compose version >/dev/null 2>&1; then
  echo "Docker with the compose plugin is needed first: https://docs.docker.com/engine/install/ubuntu/" >&2
  exit 1
fi

# The site address decides where Evolution sends incoming messages (APP_URL from the Laravel .env).
site_url="$(grep -E '^APP_URL=' "$backend_dir/.env" | head -1 | cut -d= -f2- | tr -d '"'"'"' ' | sed 's:/*$::')"
site_url="${site_url:-https://dhanode.com}"
echo "Site address for the webhook: $site_url"

mkdir -p "$install_dir"
install -m 0644 "$here/compose.yaml" "$install_dir/compose.yaml"

# ---- 1. Evolution .env (first run only) --------------------------------------------------------
if [ ! -f "$install_dir/.env" ]; then
  api_key="$(openssl rand -hex 32)"
  webhook_secret="$(openssl rand -hex 32)"
  postgres_password="$(openssl rand -hex 24)"
  redis_password="$(openssl rand -hex 24)"
  umask 077
  {
    printf 'SERVER_URL=https://whatsapp-api.dhanode.com\n'
    printf 'AUTHENTICATION_API_KEY=%s\n' "$api_key"
    printf 'POSTGRES_PASSWORD=%s\n' "$postgres_password"
    printf 'REDIS_PASSWORD=%s\n' "$redis_password"
    printf 'DATABASE_PROVIDER=postgresql\n'
    printf 'DATABASE_CONNECTION_URI=postgresql://evolution:%s@evolution-postgres:5432/evolution?schema=evolution_api\n' "$postgres_password"
    printf 'DATABASE_CONNECTION_CLIENT_NAME=dhanode_evolution\n'
    printf 'DATABASE_SAVE_DATA_INSTANCE=true\nDATABASE_SAVE_DATA_NEW_MESSAGE=true\nDATABASE_SAVE_MESSAGE_UPDATE=true\nDATABASE_SAVE_DATA_CONTACTS=true\nDATABASE_SAVE_DATA_CHATS=true\n'
    printf 'CACHE_REDIS_ENABLED=true\nCACHE_REDIS_URI=redis://:%s@evolution-redis:6379/6\nCACHE_REDIS_PREFIX_KEY=dhanode_evolution\nCACHE_REDIS_SAVE_INSTANCES=true\n' "$redis_password"
    printf 'WEBSOCKET_ENABLED=false\nDEL_INSTANCE=false\nQRCODE_LIMIT=30\nLOG_LEVEL=ERROR,WARN,INFO,WEBHOOKS\n'
    printf 'CONFIG_SESSION_PHONE_CLIENT=Dhanode\nCONFIG_SESSION_PHONE_NAME=Chrome\n'
    printf 'WEBHOOK_GLOBAL_ENABLED=true\n'
    printf 'WEBHOOK_GLOBAL_URL=%s/api/v1/webhooks/whatsapp/evolution?secret=%s\n' "$site_url" "$webhook_secret"
    printf 'WEBHOOK_GLOBAL_WEBHOOK_BY_EVENTS=false\n'
    printf 'WEBHOOK_EVENTS_MESSAGES_UPSERT=true\nWEBHOOK_EVENTS_MESSAGES_UPDATE=true\nWEBHOOK_EVENTS_CONNECTION_UPDATE=true\n'
  } > "$install_dir/.env"
  chmod 600 "$install_dir/.env"
  echo "Wrote $install_dir/.env with new keys."
else
  echo "Keeping the existing $install_dir/.env (keys unchanged)."
fi

# ---- 2. Laravel .env --------------------------------------------------------------------------
read_value() { grep -E "^$1=" "$install_dir/.env" | head -1 | cut -d= -f2-; }
api_key="$(read_value AUTHENTICATION_API_KEY)"
webhook_secret="$(read_value WEBHOOK_GLOBAL_URL | sed -n 's/.*secret=\([0-9a-f]*\).*/\1/p')"
if [ -z "$api_key" ] || [ -z "$webhook_secret" ]; then
  echo "Could not read AUTHENTICATION_API_KEY / the webhook secret from $install_dir/.env" >&2
  exit 1
fi

set_backend_env() {
  key="$1" value="$2" file="$backend_dir/.env"
  if grep -q "^${key}=" "$file"; then
    sed -i "s|^${key}=.*|${key}=${value}|" "$file"
  else
    printf '\n%s=%s\n' "$key" "$value" >> "$file"
  fi
}
set_backend_env EVOLUTION_BASE_URL http://127.0.0.1:8080
set_backend_env EVOLUTION_API_KEY "$api_key"
set_backend_env EVOLUTION_WEBHOOK_SECRET "$webhook_secret"
echo "Wrote EVOLUTION_BASE_URL, EVOLUTION_API_KEY and EVOLUTION_WEBHOOK_SECRET into $backend_dir/.env"

if grep -qE '^AWS_SECRETS_ID=.+' "$backend_dir/.env"; then
  cat <<EOF

NOTE: this site loads its settings from AWS Secrets Manager (AWS_SECRETS_ID is set), and those values
win over .env. Add the same three keys to that secret, or the QR page keeps saying "Coming soon":
  EVOLUTION_BASE_URL=http://127.0.0.1:8080
  EVOLUTION_API_KEY=(value in $install_dir/.env, AUTHENTICATION_API_KEY)
  EVOLUTION_WEBHOOK_SECRET=(the secret= part of WEBHOOK_GLOBAL_URL in $install_dir/.env)
EOF
fi

# ---- 3. containers -----------------------------------------------------------------------------
cd "$install_dir"
docker compose pull
docker compose up -d
docker compose ps

# ---- 4. optional public host --------------------------------------------------------------------
if [ -f /etc/letsencrypt/live/whatsapp-api.dhanode.com/fullchain.pem ] && command -v apache2ctl >/dev/null 2>&1; then
  install -m 0644 "$here/whatsapp-api.dhanode.com.conf" /etc/apache2/sites-available/whatsapp-api.dhanode.com.conf
  a2enmod proxy proxy_http headers rewrite ssl >/dev/null
  a2ensite whatsapp-api.dhanode.com.conf >/dev/null
  apache2ctl configtest
  systemctl reload apache2
  echo "Apache site whatsapp-api.dhanode.com enabled (reachable from the server and the IPs in the conf only)."
else
  echo "Skipped the public host whatsapp-api.dhanode.com (no certificate or no Apache). Not needed: the site uses 127.0.0.1:8080."
  echo "To add it later: certbot certonly --apache -d whatsapp-api.dhanode.com, then run this script again."
fi

# ---- 5. Laravel config cache + check -----------------------------------------------------------
# Artisan must run as the user that serves the site, never as root: files it writes into
# bootstrap/cache and storage would otherwise belong to root and the web server could not rewrite them.
# The folder itself may belong to root (it does on the live server), so look at storage/logs instead.
web_user="$(stat -c %U "$backend_dir/storage/logs" 2>/dev/null || true)"
if [ -z "$web_user" ] || [ "$web_user" = "root" ]; then web_user="$(stat -c %U "$backend_dir")"; fi
if [ "$web_user" = "root" ] && id www-data >/dev/null 2>&1; then web_user=www-data; fi
run_artisan() {
  if [ "$web_user" != "root" ] && id "$web_user" >/dev/null 2>&1; then sudo -u "$web_user" php "$backend_dir/artisan" "$@"; else php "$backend_dir/artisan" "$@"; fi
}
echo "Running artisan as: $web_user"
run_artisan optimize:clear
run_artisan config:cache
# Whatever was written, hand it to the web user (covers a first run that happened as root).
if [ "$web_user" != "root" ]; then
  chown -R "$web_user":"$web_user" "$backend_dir/bootstrap/cache" 2>/dev/null || true
  find "$backend_dir/bootstrap/cache" -name '*.php' -exec chmod 664 {} + 2>/dev/null || true
fi

for i in $(seq 1 30); do
  if curl -fsS --max-time 3 -H "apikey: $api_key" http://127.0.0.1:8080/ >/dev/null 2>&1; then break; fi
  sleep 2
done
if curl -fsS --max-time 5 -H "apikey: $api_key" http://127.0.0.1:8080/ ; then
  echo
  echo "Evolution answers on 127.0.0.1:8080. Open Add WhatsApp Number on the site: the QR card should show."
else
  echo "Evolution is not answering yet. Look at: cd $install_dir && docker compose logs --tail=100 evolution-api" >&2
  exit 1
fi
