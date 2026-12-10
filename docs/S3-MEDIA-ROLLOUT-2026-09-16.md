# S3 media storage rollout — 2026-09-16

## Configuration

- Bucket: amzn-s3-dhanode-bucket, region eu-north-1.
- Set MEDIA_STORAGE_DRIVER=s3 to route the existing public/local logical disks to S3.
- public disk: public-media keys at bucket root. local disk: authenticated media beneath private/.
- AWS credentials remain server-only and unchanged.
- The physical local originals are retained. Changing MEDIA_STORAGE_DRIVER back to local changes future reads/writes; media created only on S3 after cutover must first be copied back for a complete rollback.
- Real local parser/FFmpeg/YouTube filenames are private working copies in storage/framework/media-working; S3 remains authoritative.
- Legacy /storage public paths redirect to S3 when no physical legacy file is served. Private prefixes are denied.
- New ambassador files use marketplace/brand-ambassadors/photos/ and marketplace/brand-ambassadors/videos/.

## Privacy

Previous bucket policy allowed anonymous GetObject on every key. The rollout narrows this to the existing marketplace and known public-media prefixes. private/* is not publicly accessible. No IAM credentials are exposed or replaced.
Anonymous test: public object 200; private object 403. Authorized private signed reads are checked during cutover. Diagnostic test objects are removed.
Existing bucket CORS already supports browser GET requests; it was not changed.

## Migration

Inventory: 1221 local files, 4990630332 bytes:
- generated-assets: 210 files, 375793190 bytes (images, videos, references and posters).
- businesses: 4 files, 444853 bytes.
- whatsapp outbound: 1 file, 2735286 bytes.
- private/whatsapp-media: 988 files, 4596808248 bytes.
- private/knowledge: 18 files, 14848755 bytes.

media:migrate-s3 copies allowlisted application media, never .env, SQL, secrets, logs or symlinks.
Upload uses MD5 integrity validation and SSE-S3 encryption; every object is read back and SHA256 compared. Existing conflicting keys fail instead of being overwritten. Local sources are never deleted.
Immediate cutover delta trusts unchanged local SHA256 entries in the preceding fully verified manifest; newly changed/created files are uploaded and read back again.

Backup directory: /var/backups/dhanode/media-s3-20260916-000215
Contains private DB dump, old code, environment and before/after bucket policy; media verification manifests are stored here, not in the public bucket.

## WhatsApp archival

Incoming/imported videos and audio now join image/document caching. Existing cache records are reused.
media:archive-whatsapp retrieves historical media using the existing Evolution connection without sending messages or triggering AI replies.
Unavailable provider media is marked provider_unavailable and retried after six hours; scheduled batches run every ten minutes without overlap.
Expired provider media that no longer exists locally cannot be recreated. Final recovered/pending counts must be reported separately.
App media API respects the saved logical disk and allows video/audio retrieval. Native app UI has not been redesigned in this backend rollout.

## Validation

32 targeted tests / 208 assertions passed (cloud disk configuration, legacy-link privacy, original working-file bytes, account-scoped cached-file recovery, archival sharding/locking, WhatsApp video archival, related support/YouTube/video regressions).
No paid AI generation, real customer messages, APK/AAB rebuild or Git push requested/performed for this backend-only change.

## Rollout status

Local migration complete: copied and SHA256-verified all 1221 files / 4990630332 bytes, zero failures. Final delta verified the same inventory with no additional local files.
Live S3 cutover passed: public write/read/URL/parser 200, private anonymous 403, private signed read works. Legacy public /storage URL returned original bytes, private legacy path returned 404.
All 182 ready generated images and 22 ready generated videos match the verified S3 manifest.
Queue/Reverb/FPM/Apache healthy. Login, registration and bootstrap HTTP checks passed. MySQL / Asia-Kolkata / random OTP unchanged.
All environment values except MEDIA_STORAGE_DRIVER were preserved. Eleven deployed runtime files matched local checksums.
Final runtime archive: outputs/dhanode-media-s3-final.tar.gz, SHA256 7ca2cd82f19af97d7c271a6b92501670e0f8b9830261ddec1ffe5e542a1616d3.
Historical WhatsApp recovery completed in four disjoint ID shards. All 818 media records were checked: 390 already cached, 32 newly archived (6 images, 21 videos, 5 audio), and 396 provider-unavailable (201 images, 39 videos, 118 documents, 38 audio). No records remain unattempted.
The 32 additional files total 188845379 bytes. The bucket now contains 1533 objects / 6898702661 bytes, including the 280 pre-existing marketplace/demo objects.
Unavailable remote media was not present in the local archive; a sampled provider response was HTTP 400, "Failed to fetch stream". These records remain retryable, not marked successfully migrated. Original local sources are retained and all 1221 local files were successfully migrated.
The manual archival workers completed and their temporary coordination locks were cleared; the ten-minute scheduled retry remains enabled (six-hour retry delay per unavailable item).
