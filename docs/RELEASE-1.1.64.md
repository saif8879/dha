# Release 1.1.64 (build 64)

Deployed 2026-09-13 to root@62.72.59.82:/var/www/replica.dhanode.com.

## Scope

- APIMart Omni Flash 1.1 Ext: model gemini-omni-1.1-flash-ext, 4/6/8/10-second choices; 360p/720p/1080p/4k; existing Omni key reused.
- Seedance 2.5: 4–30-second integer choices plus Auto; 480p/720p/1080p; existing Seedance key reused.
- Model-driven app/web controls, explicit visible camera-prompt helpers, reference checks and real output duration/ratio/resolution validation.
- Earlier release 63 features remain in the signed app and on the server. No unrelated live files overwritten.
- No paid provider generation or Play Console upload performed. No Git push requested in this deployment turn.

## Deployment evidence

- Six existing runtime files matched the known release 63/HEAD baseline before overwrite.
- Seven runtime files deployed and byte-compared to staging, including catalog migration batch 48.
- Migration creates separate Omni Ext row and hides VEO for new requests; historical VEO identity retained. Existing 10-credit rates preserved.
- Live MarketingVideoService configuration verified both active model contracts and credential availability.
- Full MySQL backup: /var/backups/dhanode/release64-20260913-102049/database-before.sql.gz (160793680 bytes, mode 0600, gzip integrity passed).
- Code, .env and targeted catalog/rate snapshots retained in same private backup directory. Rollback script can restore old model settings/rates without replacing customer data.
- .env checksum unchanged; MySQL healthy; timezone Asia/Kolkata; random OTP/provider delivery retained.
- Queue, Reverb, Horizon, PHP 8.5 FPM and Apache active after queue/reverb/horizon restarts and FPM reload.
- Login, registration and bootstrap HTTP checks passed.
- Backend archive SHA256: 87a0f5bd1eea9bf2d54478be9ad136399c0c6437e53554ebec1dad782d2a0847.

## Verification and artifact

- PHP: 32 tests / 388 assertions passed.
- Flutter: 6 video-control/layout/logo tests passed.
- Flutter release build and bundletool validation passed.
- Package com.dhanode.app, versionName 1.1.64, versionCode 64.
- jarsigner: jar verified. Self-signed/no-timestamp and Gradle ZIP streaming warnings remain consistent with earlier signed releases.
- Certificate SHA256: DF:59:5D:76:6F:42:16:47:04:AF:84:9F:0E:32:66:72:FC:86:6D:7C:92:8F:38:15:74:8C:DA:50:DE:25:F8:4E (same as build 63).
- Local AAB: outputs/Dhanode-v1.1.64-build64-playstore.aab.
- AAB SHA256: 6fe47794e8029bafafe526b7152b364ec4de0c04f48e8789b586bb0fd714d27e.
- AAB bytes: 68689967. Server checksum matched; download HTTP 200 and content-length verified.
- Download: https://replica.dhanode.com/downloads/Dhanode-v1.1.64-build64-playstore.aab
- Build 63 retained; no forced minimum-version change before Play Store rollout.
