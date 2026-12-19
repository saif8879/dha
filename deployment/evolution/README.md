# WhatsApp by QR code (Evolution gateway) on the live server

"Add WhatsApp Number" shows **Coming soon** until the Laravel `.env` has `EVOLUTION_BASE_URL` and
`EVOLUTION_API_KEY`. Those come from the Evolution gateway, which runs in Docker on the same server.
This folder installs it. Nothing else in the app has to change.

## One-time install (as root, about 10 minutes)

1. Make sure Docker with the compose plugin is on the server:
   ```bash
   docker compose version
   ```
   If not: https://docs.docker.com/engine/install/ubuntu/
2. Get this folder onto the server. The easiest way is the deployed code itself, for example:
   ```bash
   cd /var/www/dhanode_new/deployment/evolution   # or the live release folder
   ```
3. Run the installer. It finds the Laravel folder on its own (`/var/www/dhanode_new`,
   `/var/www/dhanode.com`, ...). Name it if the server uses another path:
   ```bash
   sudo bash install.sh
   # or: sudo bash install.sh /var/www/<laravel folder>
   ```
4. Read the last lines. "Evolution answers on 127.0.0.1:8080" means it worked.
5. If the script prints the **AWS Secrets Manager** note, add the three `EVOLUTION_*` values to that
   secret as well; values from the secret win over `.env`.
6. Open the site as a business owner: **Add WhatsApp Number** now shows the QR card. Scan it from
   WhatsApp on the phone (Linked devices). The number then appears under **WhatsApp Numbers**.

## What the installer writes

| Where | What |
| --- | --- |
| `/opt/dhanode-evolution/compose.yaml` | Evolution API v2.3.7, Postgres 15, Redis 7 |
| `/opt/dhanode-evolution/.env` | random API key, webhook secret and database passwords (kept on re-runs) |
| Laravel `.env` | `EVOLUTION_BASE_URL=http://127.0.0.1:8080`, `EVOLUTION_API_KEY`, `EVOLUTION_WEBHOOK_SECRET` |

The webhook address is built from `APP_URL` in the Laravel `.env`
(`<APP_URL>/api/v1/webhooks/whatsapp/evolution?secret=...`), so incoming messages reach the live site.

## Public host (optional)

The site talks to Evolution on `127.0.0.1:8080`, so no public address is needed. If someone must open
the Evolution manager from outside, issue a certificate and run the installer again; it then enables
the Apache site `whatsapp-api.dhanode.com`, which answers only to the IPs listed in the `.conf`:

```bash
certbot certonly --apache -d whatsapp-api.dhanode.com
sudo bash install.sh
```

## Day-to-day

```bash
cd /opt/dhanode-evolution
docker compose ps                         # running?
docker compose logs --tail=100 evolution-api
docker compose restart evolution-api
```

Re-running `install.sh` is safe: it keeps the keys, pulls the pinned image and restarts. Artisan steps run as the
web user (the owner of `storage/logs`, usually `www-data`), so no root-owned files are left in `bootstrap/cache`.

## Good to know

Evolution's QR mode links through WhatsApp Web, which Meta does not officially support, so a number
can be restricted or banned, usually for sending bulk or unsolicited messages. The **Official WhatsApp**
page (Meta Cloud API with Dhanode KYC) is the safe route for business messaging; keep the QR route for
the owner's own number.
