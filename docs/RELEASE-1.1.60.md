# Dhanode 1.1.60 — build 60

Released to the web/API server on 11 September 2026. Android bundle prepared for the user to upload to Google Play; not published to Play Console by this task.

- Branch: `dhanode_backend`, repository `Bounceback2026/Autobluetick`.
- Runtime source: merge commit `bc3e5af6`, preserving upstream commit `43e47cb7`. Compatibility test follow-up: `0e7087a9`.
- Selected changed runtime files deployed to `/var/www/replica.dhanode.com`; unrelated server edits preserved. Server Git HEAD is not a release marker because this server uses file-archive deployments.
- Archive SHA-256: `7d786f53c8baf2c35f8aa068d20d73e64d8103e32b7f4e35cce64302379bed77`.
- MySQL data/code backup under `/var/backups/dhanode/release-1.1.60-*`; production `.env` checksum unchanged.
- Initial deployment rolled back after compiled Blade files had incorrect ownership. Redeployment corrects ownership of both `bootstrap/cache` and `storage/framework/views` to `www-data` before reopening the app.
- OBD additive migration applied; configuration/routes/views rebuilt; queue, Reverb, Horizon and PHP-FPM restarted or reloaded and healthy.
- Root, bootstrap, login, new stylesheet and AAB download returned successful HTTP responses. Live stylesheet exactly matches the local release stylesheet.

## Android artifact

- Package: `com.dhanode.app`; version name `1.1.60`; version code `60`.
- File: `outputs/Dhanode-v1.1.60-build60-playstore.aab` (68,325,953 bytes).
- Download: https://replica.dhanode.com/downloads/Dhanode-v1.1.60-build60-playstore.aab
- SHA-256: `ab5d32b43c86ed59bd414c5951c4944fe763e7ff6c61a870acbe18ce5afbdb35` (local and server match).
- Bundletool validation and manifest version checks pass; signature verifies and signing certificate matches 1.1.59.
- Minimum build remains 56. No new forced update was enabled before Play Store availability.
- New app sends `X-App-Version`; the server hides the voice navigation item from older versions without that route. Normal permission checks still apply.

## Checks and limitations

- 33 targeted backend tests / 293 assertions, plus 23 platform/customer/video tests / 105 assertions passed. Workspace suite rerun after the compatibility test: 9 tests / 121 assertions passed.
- Four targeted Flutter UI tests passed. Analyzer reports existing lint/deprecation notices; release compilation succeeds.
- Earlier redesign verification: 81 desktop/mobile browser checks passed, followed by the 5-test targeted workspace rerun.
- Voice UI/API/database are deployed, but live OBD calls remain unavailable: `OBD_VOICE_USERNAME`, confirmed `OBD_VOICE_PUSH_URL`, and `OBD_VOICE_WEBHOOK_SECRET` are still missing. Existing OBD API key is preserved. No paid test calls were made.
- Legacy feature parity limitations listed in WEB-WORKSPACE-REDESIGN.md remain; deployment does not turn unfinished legacy features into completed functionality.
- Secrets, local environment files, signing material, deployment archives, old screenshots and unrelated IDE state were not added to Git.
