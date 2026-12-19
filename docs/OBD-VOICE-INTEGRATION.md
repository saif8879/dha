# Dhanode AI Calling (HSPSMS OBD voice)

Source: user-supplied `API Document - OBD Service.pdf` (HSP Media Network, v.hspsms.com). The provider plays a
recorded message to each number and can capture one keypress (DTMF). It cannot hold a two-way conversation,
record the customer's voice, or return a transcript. Dhanode therefore delivers the "AI" parts around the call:

| Capability | How Dhanode does it |
| --- | --- |
| AI script writing | `ObdScriptWriter` asks the chat model `ChatModelResolver` picks (the platform default `AI_DEFAULT_CHAT_MODEL`, else the business's stored model, else Gemini; OpenAI / Gemini / Ollama via `AiProviderManager`) for a script that fits the audio limit, plus a follow-up line and the key menu. Logged in `ai_generations` as `voice_script`, never charged to the wallet. |
| AI voice | `ObdSpeech` turns the script into WAV with OpenAI `gpt-4o-mini-tts` or Gemini `gemini-2.5-flash-preview-tts` (PCM wrapped as WAV). Recording saved as a template (`source = ai_voice`) awaiting workspace review. |
| Conversation flow | Campaign `key_actions` map each key to an outcome (interested / callback / opt_out / answered); an optional follow-up recording plays after the keypress (`submenu_audio_path`). |
| Contacts | Audiences from customers (by lifecycle status), leads (by status code) or pasted / imported numbers with names; linked to `customer_id` / `lead_id`. |
| Bulk & campaigns | Draft → register with provider (`campaign-create`) → send (`campaign-push`, 500 per request) with idempotent `request_key`. |
| Scheduling & retries | `scheduled_at` batches released by `voice:dispatch` (every minute); not-answered calls retried up to `retry_max_attempts` after `retry_after_minutes`, never past the end date, never to do-not-call numbers. |
| Real-time | `VoiceCallingUpdated` on private channel `voice.business.{publicId}` (Reverb) plus 10-second polling of `/live`. |
| Recordings & "transcript" | The message played (audio + script), the key pressed and the follow-up form the per-call timeline. The customer's voice is never recorded by the provider. |
| Analysis & summaries | Outcomes from DLR (`ObdOutcomes::resolve`), per-campaign AI insights (`ObdInsights`, `voice_insights`), CRM lead activity via `CallSummaryService`. |
| History & reports | Filterable call history, per-campaign recipients, CSV export, call detail with attempts and provider events. |
| Do not call | `obd_do_not_call`: manual entries and automatic entries when the opt-out key is pressed; checked at queue time and again at send time. |

## Provider contract used

- `POST /api/campaign-create` with header `api-key`; body `username, campaign_name, is_dtmf, audio_path, start_date (YYYY-MM-DD), end_date, start_time (hh:mm:ss), additional_params, submenu_audio_path` → `data.campaign_id`.
- `POST /api/campaign-push` with `username, campaign_id, numbers` (comma-separated, max 500) → `data[] {mobile, tracking_id}`.
- DLR: HSPSMS calls the registered URL as a **GET** with `phone, tracking_id, campaign_id, call_time, customer_answer_time, hangup_time, customer_status, user_input, bill_sec, total_credit` (+ `additional_params`). Register
  `https://<domain>/api/v1/webhooks/obd?token=<OBD_VOICE_WEBHOOK_SECRET>`; the `X-OBD-Secret` header is also accepted. Treat the full URL as a credential and redact it in access logs.
- No template approval, balance, report-pull, cancellation or recording-download API exists; none is invented. Template approval is a workspace review.

## Configuration

`config/obd.php` (see `.env.example`): `OBD_VOICE_CALL` (api-key), `OBD_VOICE_USERNAME`, `OBD_VOICE_CREATE_URL`, `OBD_VOICE_PUSH_URL`,
`OBD_VOICE_WEBHOOK_SECRET`, `OBD_VOICE_MAX_AUDIO_SECONDS` (30), `OBD_VOICE_TTS_PROVIDER` (auto|openai|gemini), `OBD_VOICE_TTS_OPENAI_MODEL`,
`OBD_VOICE_TTS_GEMINI_MODEL`, `OBD_VOICE_TTS_TIMEOUT`, `OBD_VOICE_RETRY_MAX_ATTEMPTS` (3), `FFPROBE_BINARY` (optional: WAV files are read without it).

The page shows "coming soon" until the four provider values are set (`FeatureReadiness::voice()`). AI script writing needs an active chat model whose
provider key is configured (set `AI_DEFAULT_CHAT_MODEL=gpt-6-luna` to name it platform-wide); AI voice needs `OPENAI_API_KEY` or `GEMINI_API_KEY`. Without them the studio still accepts typed scripts and uploaded recordings.

## Deployment

1. Run migrations (`2026_09_11_180000_create_obd_voice_tables`, `2026_12_20_100000_add_ai_calling_to_obd_tables`), link public storage, rebuild config/route caches.
2. Queue worker for `SendObdBatch` (timeout above 120 s, one attempt per job; ambiguous provider responses park the batch as `needs_review`).
3. Scheduler running (`voice:dispatch` every minute releases scheduled sends, creates retries and expires late sends).
4. Reverb running if live updates are wanted; the page falls back to polling otherwise.
5. Register the DLR URL with HSPSMS and set the provider values on the server by hand (never in Git).

## Permissions and scope

`voice.view` reads everything; `voice.manage` creates scripts, recordings, campaigns, sends and do-not-call entries; `voice.approve` reviews recordings.
Non-admin members see only campaigns they created, within their assigned branches; a selected branch narrows every list.

## Verification

```
php vendor/bin/phpunit tests/Feature/VoiceCallingTest.php tests/Feature/VoiceAiCallingTest.php tests/Unit/ObdAudioTest.php
```

Provider, OpenAI and Gemini calls are mocked; no real call is ever placed by tests. Before the first live campaign do an explicitly authorised
one-number test with a number the business owner supplies. The mobile app's existing voice screens keep working: every field they read is unchanged.
