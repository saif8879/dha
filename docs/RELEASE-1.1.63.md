# Release 1.1.63 (build 63)

Deployed 2026-09-13 to root@62.72.59.82:/var/www/replica.dhanode.com after explicit server/transfer approval.

## Artifact
- outputs/Dhanode-v1.1.63-build63-playstore.aab
- Public download: https://replica.dhanode.com/downloads/Dhanode-v1.1.63-build63-playstore.aab
- Android package com.dhanode.app; versionName 1.1.63; versionCode 63.
- 68,671,815 bytes; public HTTP 200 and Content-Length verified.
- SHA-256 c98039bb916b39d370a0d0f201f126df2a12fa53d04c9ad4c4b507bdf2452577 verified locally and on deployed download.
- Bundletool 1.18.3 validation passed; version/package read directly from the bundle.
- jarsigner reported jar verified; self-signed/no-timestamp and ZIP streaming-manifest-order warnings remain from the standard Gradle bundle (not repacked).
- Certificate SHA-256 DF:59:5D:76:6F:42:16:47:04:AF:84:9F:0E:32:66:72:FC:86:6D:7C:92:8F:38:15:74:8C:DA:50:DE:25:F8:4E matches release 62.
- Play Console upload/review was not performed. Forced-update minimums were not changed.

## Tests
70 targeted backend tests / 526 assertions passed. 14 Flutter tests passed across follow-ups, support submission, video controls, website/YouTube UI, notifications, connected accounts, and compact directory/generation UI.

## Deployment
- 65 runtime files in outputs/release63-files.txt deployed and compared byte-for-byte with the staging archive.
- Backend archive SHA-256 3f95c65cb056c34731f7e98bff0961e9d2d183af674ccd083a8d4239b1ebcbbe.
- Pre-deployment live files matched current files, local HEAD baseline, or verified release 62 hashes. No unexplained server-only changes were overwritten.
- Backup directory: /var/backups/dhanode/release63-20260913-092522.
- runtime-before.tar.gz, existing/new file lists, checksums and a private environment backup retained there.
- Complete MySQL logical dump with data, routines, events and triggers: database-before.sql (337,765,742 bytes), database-before.sql.gz (160,791,385 bytes, mode 0600). gzip integrity verified.
- Existing .env preserved byte-for-byte. No storage migration, secret replacement or database reset.
- Applied exactly these additive migrations:
  - 2026_09_13_120000_create_youtube_publishing (batch 45)
  - 2026_09_13_120100_add_training_conversation_language (batch 46)
  - 2026_09_13_180000_add_internal_followup_history (batch 47)
- Optimized Composer autoload rebuilt; configuration, routes and Blade views cached.
- Queue, Reverb and Horizon restarted; PHP 8.5-FPM reloaded. All those services and Apache active.
- System Composer emitted PHP 8.5 deprecation notices but completed successfully. No dependency upgrades were attempted.
- No Git commit/push performed in this deployment turn.

## Live verification
- MySQL SELECT 1 successful; Asia/Kolkata; temporary/static OTP OFF and provider delivery enabled.
- Login, registration and /api/v1/bootstrap returned successful responses.
- New follow-up and YouTube API routes require authentication (HTTP 401 without credentials).
- Read-only service checks passed for three active employee memberships: no unassigned/other employee leads or follow-ups exposed; follow-up listing queries work against production MySQL.
- Follow-up permission granted to seven predefined operational roles.
- leads:send-followup-reminders registered and scheduled every minute; existing root schedule:run cron present.
- Queue database retry_after=1200, worker timeout=900; new YouTube job timeout=300.
- FFmpeg/FFprobe available; FFprobe executable by www-data.
- Existing site public/.user.ini already provides upload_max_filesize=200M and post_max_size=210M (global FPM defaults 2M/8M are overridden). No upload-limit settings changed.
- YouTube OAuth client configuration is present after refreshing the configuration cache. Initial env-only check before deployment was misleading because Laravel cached configuration was active. No live OAuth account connection/upload was tested.
- No paid AI generation, test OTP or customer message was intentionally triggered for deployment verification.

## Scope and remaining prerequisites
See INTERNAL-LEAD-FOLLOWUPS.md, SUPPORT-TICKET-ATTACHMENTS.md, VIDEO-CONTROLS-2026-09-13.md and YOUTUBE-WEBSITE-TRAINING.md for implementation detail.
- Internal follow-ups include scheduling, responsible employee, reminders, Today/Upcoming/Overdue, done/results, linked reschedule history and next action on lead cards. New follow-ups do not auto-message customers; pre-existing opted-in legacy customer-message schedules were preserved.
- New reminders use database/in-app notifications and queued email; new OS push infrastructure was not implemented.
- Omni Flash 1.1 is a display alias using the existing veo3.1-fast upstream/key. Unverified new provider resolution/reference limits are not implemented. Seedance duration choices remain the verified configured 5/10-second options; VEO remains fixed at 8 seconds.
- Website training imports one public page per submitted URL with review/approval, not an entire-site crawler.
- Storage was not migrated to S3; this release does not claim that all images are on S3.

