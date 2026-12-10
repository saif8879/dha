# Dhanode 1.1.62 — build 62

Prepared 11 September 2026. This task does not publish to Google Play Console.

## Included changes

- Employee lead lists, search, summaries and direct lead endpoints are limited to the employee's assigned leads and assigned branches. Unassigned leads remain available to owner/administrator and predefined manager roles within their permitted branch scope. Duplicate suggestions and merge targets are scoped too. Lead creation by employees assigns the record to themselves.
- Image submission and queued generation show placeholders. Video submission/rendering show placeholders; Video Library requests pending results and refreshes while generation runs. Existing ready-only API consumers retain their old default response.
- Customer feedback/CSAT display and feedback actions removed; old feedback links redirect to the customer profile. Stored feedback data remains unchanged.
- Leads and Customers share the same authenticated header, metrics and compact contact cards. Action buttons no longer occupy a separate empty row.
- Previous connected-only WhatsApp lists, authentication fixes and provider-original video playback remain included.

## Deployment and checks

- Eight latest backend runtime files deployed with SHA-256 validation and source-baseline checks. Fifteen previously deployed runtime files also reverified against local checksums.
- Backup: `/var/backups/dhanode/release62-20260911-230614/runtime-before.tar.gz`.
- Queue, Reverb and Horizon restarted; PHP-FPM reloaded. These services and Apache are active.
- Login, registration and API bootstrap return successful responses. MySQL healthy; timezone Asia/Kolkata; static OTP disabled. Environment secrets and database records were not modified.
- Live read-only lead scope audit: 3 employee memberships and 22 owner/manager memberships checked, zero visibility violations.
- 53 PHP tests / 598 assertions passed; 10 Flutter tests passed, including narrow-screen card/placeholder tests and 360/430-pixel video layout tests.
- No real OTP, outbound customer message or paid AI request was sent for these checks.

## Android bundle

- Package: `com.dhanode.app`; version name `1.1.62`; version code `62`.
- File: `outputs/Dhanode-v1.1.62-build62-playstore.aab`.
- Size: 68,316,206 bytes.
- SHA-256: `960bc1634d8684510b994fc12ff76eb4a9142ff9f7384477ca8d19863035d033`.
- Bundletool validation and JAR signature verification passed. Upload certificate SHA-256 matches build 61: `DF:59:5D:76:6F:42:16:47:04:AF:84:9F:0E:32:66:72:FC:86:6D:7C:92:8F:38:15:74:8C:DA:50:DE:25:F8:4E`.
- No forced-update minimum was raised before Play Store availability. Earlier documented provider/integration limitations are unchanged.
