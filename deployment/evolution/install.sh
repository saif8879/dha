#!/usr/bin/env bash
set -euo pipefail

install_dir=/opt/dhanode-evolution
backend_dir=/var/www/replica.dhanode.com
mkdir -p "$install_dir"
install -m 0644 compose.yaml "$install_dir/compose.yaml"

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
    printf 'WEBHOOK_GLOBAL_URL=https://replica.dhanode.com/api/v1/webhooks/whatsapp/evolution?secret=%s\n' "$webhook_secret"
    printf 'WEBHOOK_GLOBAL_WEBHOOK_BY_EVENTS=false\n'
    printf 'WEBHOOK_EVENTS_MESSAGES_UPSERT=true\nWEBHOOK_EVENTS_MESSAGES_UPDATE=true\nWEBHOOK_EVENTS_CONNECTION_UPDATE=true\n'
  } > "$install_dir/.env"
  chmod 600 "$install_dir/.env"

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
fi

if [ ! -f /etc/letsencrypt/live/whatsapp-api.dhanode.com/fullchain.pem ]; then
  echo "Issue the TLS certificate first: certbot certonly --apache -d whatsapp-api.dhanode.com" >&2
  exit 1
fi
install -m 0644 whatsapp-api.dhanode.com.conf /etc/apache2/sites-available/whatsapp-api.dhanode.com.conf
a2enmod proxy proxy_http headers rewrite ssl >/dev/null
a2ensite whatsapp-api.dhanode.com.conf >/dev/null
apache2ctl configtest
systemctl reload apache2
cd "$install_dir"
docker compose pull
docker compose up -d
docker compose ps
cd "$backend_dir"
php artisan optimize:clear
php artisan config:cache
