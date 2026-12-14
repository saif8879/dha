# Dhanode Reverb rollout

The browser and Flutter app connect to `wss://dhanode.com/app/dhanode-realtime` on port 443. Laravel publishes to 127.0.0.1 on port 6001. The existing Laravel route `/api/v1/broadcasting/auth` handles private subscriptions. Keep port 6001 internal.

1. Deploy the reviewed application release. Check the active TLS virtual host, PHP CLI path, Laravel root, service user and existing process manager. Back up the live environment and virtual host outside the web root with restricted permissions. Check which process owns port 6001. Reuse the existing Reverb service when available.
2. Run the following from the Laravel root as the environment file owner. The helper reads only the Reverb settings from the template, enables broadcasting, preserves existing credentials and generates missing IDs and secrets on the server.

```sh
php deployment/reverb/configure.php
php artisan config:cache
php artisan view:clear
```

3. Restart the existing Reverb process. For a new systemd service, adjust the paths and account in `dhanode-reverb.service` for the host first, then run as an administrator.

```sh
install -m 0644 deployment/reverb/dhanode-reverb.service /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now dhanode-reverb.service
curl -fsS http://127.0.0.1:6001/up
```

4. Include the matching proxy snippet inside the HTTPS virtual host. Apache needs proxy, proxy_http and proxy_wstunnel. Validate with `apache2ctl configtest` or `nginx -t` before reloading that web server. Restart long-running Laravel workers with the normal release procedure so they pick up the broadcaster.
5. Verify the browser receives HTTP 101 on the WebSocket, HTTP 200 on private channel authorization and a message event in a test conversation. Confirm another business cannot subscribe. If the server already had a different public app key, pass that key as DHANODE_REVERB_APP_KEY when building Flutter. Rebuild the mobile app to switch older installations away from replica.

For rollback, restore the prior environment and virtual host, rebuild the Laravel config cache, reload the web server and restart the previous workers. Disable a newly installed unit if it is no longer used.
