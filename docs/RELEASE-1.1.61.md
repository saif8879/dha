# Dhanode 1.1.61 — build 61

Prepared 11 September 2026. Not published to Google Play by this task.

## Included changes

- App WhatsApp repository filters linked-number lists and Conversation Hub account selectors to connected accounts only; active QR setup remains available.
- Web/API connected-only account lists are live, including the connected-apps endpoint and account reports. Existing account records and conversation history remain stored.
- Login and registration web entry pages use the new reference-matched, responsive Dhanode light/blue design.
- Production static OTP is disabled. Web login and registration no longer accept a static-code verification bypass. The supplied Dhanode SMS wording is deployed; sender is read from the server environment.

## Verification

- All 15 recently changed web/API runtime files match local SHA-256 values on the live server.
- Queue, Reverb, Horizon, PHP-FPM and Apache active; login, registration and API bootstrap health checks passed. Static OTP remains off.
- Connected-only changes: 54 backend tests / 541 assertions plus 27 regression tests / 243 assertions passed (overlapping suites); Flutter filtering test passed and targeted analysis found no issues.
- Authentication: 16 tests / 84 assertions passed. Four responsive browser checks passed locally and on production for the entry-page redesign.
- No real OTP, WhatsApp message or paid provider call was sent during release verification. Provider delivery is not verified by these tests.

## Signed Android bundle

- Package: `com.dhanode.app`; version `1.1.61`; version code `61`.
- Local file: `outputs/Dhanode-v1.1.61-build61-playstore.aab`.
- Size: 68,327,606 bytes.
- SHA-256: `047237a39296553c370d7bde4fd699300c73715c4de115b77a6f65eb9e846afd`.
- Bundletool validation, manifest version checks and JAR signature verification passed. Upload certificate matches build 60.
- No forced-update minimum was increased before Play Store availability.

Earlier OBD provider configuration and legacy feature limitations in RELEASE-1.1.60.md still apply; this release does not claim to complete those outstanding integrations.
