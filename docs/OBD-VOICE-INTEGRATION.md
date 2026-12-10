# Dhanode voice calling

Source: user-supplied `OBD - API Documentation.pdf`, HSPSMS, 7 pages.

## Coverage

| Document capability | Dhanode implementation |
| --- | --- |
| API-key header and username | Server-only `config/obd.php`; never included in mobile responses |
| Reusable campaign ID | Draft campaign, explicit registration, stored provider ID, multiple recipient submissions |
| `campaign_name` | Campaign form |
| MP3/WAV public `audio_path` | Uploaded template; server probes actual duration and enforces a 30-second maximum |
| `is_dtmf` | Keypad capture switch |
| `submenu_audio_path` | Optional approved follow-up recording for DTMF campaigns |
| `start_date`, `end_date`, `start_time` | Campaign schedule in India time; dates use the documented YYYY-MM-DD requirement, times HH:mm:ss |
| `additional_params` | Optional JSON object in campaign form and provider request |
| Voice push | Explicit paid-send confirmation, valid Indian numbers with/without 91, deduplication, chunks of at most 500 |
| Unique tracking ID per mobile | Recipient records, submission state and call report |
| DLR forwarding | Authenticated GET/POST endpoint; duplicate callbacks deduplicated; early callbacks replayed |
| Phone, campaign, tracking, call/start/answer/hangup, status, DTMF, bill seconds, credits | Paginated reports and CSV export; provider credits are not presented as Dhanode wallet credits |

Additional app features: database-driven navigation and `voice.view`, `voice.manage`, `voice.approve` permissions; tenant/employee/branch scopes; local template review; recording preview; one-column recipient import; status/DTMF summaries; report filters; queued-batch cancellation. All history lists use 20-item pagination. CSV exports stream matching rows without a first-page cap and escape spreadsheet formulas.

## Provider gaps that must be resolved before live calls

1. API key alone is insufficient. `OBD_VOICE_USERNAME` is required and was absent from the server when checked.
2. The PDF prints **the same `/api/campaign-create` URL for both creation and voice push**. `OBD_VOICE_PUSH_URL` is intentionally unset until HSPSMS confirms it. If they confirm the same URL accepts both payloads, set that exact HTTPS URL.
3. The parameter table requires YYYY-MM-DD/HH:mm:ss but the sample uses DD-MM-YYYY/HH:mm. Implementation follows the parameter table. Confirm provider interpretation before a real campaign.
4. No template submission/approval/status, balance lookup, report-pull, provider cancellation, text-to-speech, recording-download, or retry API is described. These endpoints are not invented. Local template approval is explicitly labelled workspace review; it does not claim provider approval.
5. DLR requires HSPSMS to register the callback URL. Configure a random `OBD_VOICE_WEBHOOK_SECRET`, then register `https://replica.dhanode.com/api/v1/webhooks/obd?token=<secret>` with the provider. Alternatively send `X-OBD-Secret` when supported. Treat the complete URL as a credential; do not place it in client UI. Restrict/redact callback query strings in access logs.

## Deployment prerequisites

- PHP FFprobe available on PATH, or set `FFPROBE_BINARY`; public storage linked and writable.
- Set `OBD_VOICE_CALL`, `OBD_VOICE_USERNAME`, confirmed `OBD_VOICE_PUSH_URL`, and `OBD_VOICE_WEBHOOK_SECRET` in the production environment.
- Run migration `2026_09_11_180000_create_obd_voice_tables.php`; rebuild Laravel config and route caches, maintaining service-user access to the cached config; reload PHP and restart queue workers.
- Queue worker must process `SendObdBatch` with a timeout above 120 seconds and queue retry-after greater than the worker/job timeout. Each job sends at most 500 numbers and queues the next chunk only after confirmation. Each job has one attempt and persisted state prevents a second automatic paid push; ambiguous responses stop the remaining queue for review.
- Release an app build containing `/voice-calling` before enabling `more_voice` navigation for users of that build. Older installed builds do not contain the route.
- Do not enforce a minimum app build until that build is actually available on Play Store.

## Reliability and verification

No real calls or provider campaign creation are performed by automated tests. Provider responses are mocked. Missing response/timeout after submission is **unknown**, not an invitation to auto-retry. Already accepted recipients retain their tracking IDs. Pending batch cancellation cannot cancel calls already accepted by HSPSMS. A later DLR cannot blindly increment credits twice. No report polling endpoint is assumed.

Run `php vendor/bin/phpunit tests/Feature/VoiceCallingTest.php tests/Unit/ObdAudioTest.php` and `flutter test test/voice_calling_screen_test.dart` in `dhanode_app`. Before live release, confirm the unresolved provider details and perform an explicitly authorized one-number test using a recipient the user supplies for that purpose.

Local checks: 11 backend tests (93 assertions), a mobile widget test at 360px width, and Flutter static analysis. These are mocked-provider and local UI checks, not a live HSPSMS acceptance test. This module has not been deployed and is not included in the previously built 1.1.59+59 bundle.
