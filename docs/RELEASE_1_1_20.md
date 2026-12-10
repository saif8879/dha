# Release 1.1.20 (20)

Deployment target: replica.dhanode.com (62.72.59.82).
Backup: /var/backups/dhanode/release-1.1.20-IMdSIR

Changes: per-conversation manual AI stop/resume; assignment and sample escalation do not automatically pause AI; contextual sample acknowledgments; attachment validation recognizes failed uploads; app/API/web attachment limit 200 MB; PHP upload 200M, post 210M, input timeout 900 seconds; mobile multipart timeout 15 minutes.

Storage configuration and S3 access policy remain unchanged at the user's request. No S3 migration was performed. Local Composer S3 adapter preparation is not included in this deployment.

Validation: 4 backend regression tests / 29 assertions passed; 4 Flutter regression tests passed; changed Flutter files analyzer clean; production PHP lint and route/view/config caches successful; home and login HTTP 200; Apache, PHP-FPM, queue and Reverb active. Live backend checksum comparison matched the staged files.

200 MB is the application/origin limit, not proof of end-to-end delivery. Cloudflare and WhatsApp/provider limits still apply. No real customer attachment was sent to test this release.

Package: com.dhanode.app. Version: 1.1.20, build 20.
Signing SHA1: F9:AB:C9:A9:51:2F:E4:2C:E5:8A:DB:2A:9F:64:E4:7F:87:56:F0:8D
AAB SHA256: 9E4419C0E89FADFF2D56262D12F9FA28601318838EFADFBDA19CF4BD1CB7AE71
APK SHA256: 72D257E68D0987157E8D21868E03FAC12FECF226A97BA6BE32D638F54B7E4085

Rollback: restore code-before.tar.gz from the backup in the application directory, rebuild config/route/view caches, restore cache ownership to www-data, signal queue restart and reload PHP-FPM. No schema or customer-data mutation was performed during this release; database-before.sql.gz is a validated recovery backup and should not be restored over newer customer data without a separate recovery decision.
