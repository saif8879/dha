# YouTube publishing and website training

Implementation date: 13 September 2026. Local implementation; not deployed or tested against a real YouTube channel.

## Business Admin

Open **AI Studio & Ads → YouTube Publishing** at `/admin/youtube` or use **Connect an App → YouTube**. Users with `videos.create` can connect before generating a video. A channel belongs to one user in the selected business. Complete Google consent in the browser that opened the flow. Use the same hostname for the admin and OAuth redirect so the browser retains the signed-in session.

Choose a completed Dhanode video in the upload form or open it from **AI Library → Videos → Upload to YouTube**. Review the channel, audience and visibility before confirming. The default is private. Refresh the status to check YouTube’s response. Disconnecting cancels pending uploads and leaves videos and accepted schedules on YouTube.

## App usage

- In Video Library, open YouTube Publishing to manage the connection even when the library is empty. To upload, tap the YouTube icon on a completed video. Connect your channel, enter title/description, explicitly select the audience, and choose Upload now or Schedule. Schedules are displayed and selected in IST. Uploads use the original generated video bytes, without branding overlays or re-encoding.
- Each user connects their own channel within the selected business. Publishing requires `videos.create`; non-admins also require the video's assigned branch. Permissions and membership are checked again by the worker.
- An automatic schedule uploads the video privately first and sets YouTube's `publishAt`. YouTube performs publication at that time. The app reports whether YouTube accepted the schedule; it does not continuously synchronize later publication/processing status. Use Open in YouTube/YouTube Studio for subsequent management.
- Failed uploads retry the existing resumable upload session. Do not create a new request after an uncertain upload result; retry the existing entry. Files must be available on the public storage disk and no larger than 200 MB.
- AI Training menu: Train from website. Enter a public page URL, wait for extraction, review the text, then approve. Unapproved content is not indexed for training. Imported pages remain available in Recent imports.
- Imports cover one readable HTML/plain-text page per URL, not an entire domain. Add About, Services, Pricing, etc. separately. JavaScript-only/authenticated pages are unsupported. Redirecting URLs request the final URL instead. Maximum download is 2 MB and extracted text is capped at 100,000 characters.
- AI Training menu: Training language. English, Hindi and Hinglish are supported. Short explicit language-switch messages are also handled as conversation controls, not business facts. Existing question topics are preserved; language translation uses the configured chat provider. Provider failure leaves the original question intact.
- Successful answers remain saved when the next question fails; Retry next question avoids resubmitting that answer. UI transitions use fewer API reloads and animated scrolling.

## Production prerequisites (not executed by this change)

1. Back up and migrate the production database with normal deployment procedures. New migrations create `youtube_connections`, `youtube_posts` and add `business_training_sessions.conversation_language`.
2. Configure `YOUTUBE_CLIENT_ID`, `YOUTUBE_CLIENT_SECRET`, and `YOUTUBE_REDIRECT_URI` on the server only. The redirect URI defaults to `APP_URL/api/v1/youtube/callback`; for the current domain register `https://dhanode.com/api/v1/youtube/callback` exactly in Google Cloud. No credentials belong in Flutter.
3. Enable YouTube Data API v3 and configure the Google OAuth consent screen with `youtube.upload` and `youtube.readonly`. Users must grant upload/offline access and select a channel. Testing-mode consent is limited to configured test users and may require reconnecting when tokens expire.
4. Google may restrict uploads from unverified API projects to private. Public scheduled publishing requires the project's applicable Google verification/audit approval. Do not advertise a public schedule as successful until YouTube accepts it.
5. Refresh route and view caches and restart queue workers after deployment. Follow [the project’s configuration guide](aws-secrets-manager.md) for AWS Secrets Manager deployments. Use an asynchronous queue, not `sync`, with shared cache locks. YouTube jobs have a 300-second timeout; queue retry/visibility timeout must exceed this (e.g. 600 seconds), and process-manager stop wait must allow the job to finish. Database queue default is already 1200 seconds; check Redis/SQS/other driver settings explicitly.
6. Workers need PHP cURL/DOM, public-storage read access, outbound HTTPS to Google and public website hosts, and the same persistent APP_KEY used to encrypt tokens. Keep database backups and APP_KEY protected.
7. After deployment, connect a test channel, upload a private video, verify exact playback, then verify a future IST schedule and approved website import. Build/release the updated app separately.

## Data and safety

- Channel tokens and resumable upload URLs are encrypted at rest and excluded from JSON responses.
- OAuth state is short-lived, bound to user/business and consumed once. Missing upload permission does not create a connection.
- Website requests reject private/reserved network addresses, pin validated DNS and disable redirects. Extracted scripts, forms and navigation chrome are removed. The user must review and approve imported content before indexing.
- Disconnect revokes local access and cancels queued requests. It does not delete videos or schedules already accepted by YouTube; manage those in YouTube Studio.
- No production data, credentials, live messages or videos were changed during automated tests.

## Verification

- Backend: 28 tests, 137 assertions passed across YouTubeWebsiteTrainingTest, AiTrainingEndpointTest and OriginalVideoOutputTest. HTTP calls were mocked; no paid/live provider requests.
- Flutter: three narrow-screen widget tests passed, covering setup state, manual/scheduled publishing controls and website review/approval flow.
- Tests use an isolated test database; production database configuration is unchanged.

## Provider documentation

- https://developers.google.com/youtube/v3/docs/videos
- https://developers.google.com/youtube/v3/guides/using_resumable_upload_protocol
- https://developers.google.com/youtube/v3/guides/auth/server-side-web-apps
