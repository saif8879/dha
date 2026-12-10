# APIMart video controls — 2026-09-13 correction

Status: implemented locally; not deployed or included in the previously published 1.1.63 AAB.

## Source contract
Checked the exact model pages supplied by the user and their linked API references:
- https://apimart.ai/model/omni-flash-ext
- https://docs.apimart.ai/en/api-reference/videos/omni-flash-ext/generation
- https://apimart.ai/model/doubao-seedance-2-5
- https://docs.apimart.ai/en/api-reference/videos/seedance-2-5/generation

The previous integration confused VEO / the non-Ext Omni product with Omni Ext. These are distinct upstream models.

| Control | Omni Flash 1.1 Ext | Seedance 2.5 |
| --- | --- | --- |
| API model | gemini-omni-1.1-flash-ext | seedance-2.5 |
| Credential slot | existing APIMART_API_KEY_OMNI | existing APIMART_API_KEY_SEEDANCE25 |
| Duration | 4, 6, 8, 10 seconds | integer 4–30 seconds; -1 for Auto |
| Default if omitted | 6 seconds | 5 seconds |
| Quality | 360p, 720p, 1080p, 4k | 480p, 720p, 1080p; no 4k |
| Ratio | 16:9, 9:16 | 16:9, 4:3, 1:1, 3:4, 9:16, 21:9, adaptive |
| Image references | 1 or 3; first-frame mode permits only 1 | maximum 30 |
| First/end frames | two-frame interpolation not supported | requires adaptive |
| Audio | no documented audio-switch field; preserve original sound when ON, remove audio track when OFF | generate_audio true/false |
| Camera | directions belong in prompt | directions belong in prompt |

No unsupported output FPS, camera-angle or hidden prompt parameters are sent.

## Implemented
- A new additive migration creates a separate Omni Ext catalog row, reuses the existing Omni key slot and active Dhanode credit rate, and hides VEO for new selection. Historical VEO model identity/settings remain unchanged for polling existing provider tasks.
- Seedance catalog receives corrected durations, Auto capability, quality and reference constraints.
- App and web show model-driven stepped duration sliders and Seedance Auto. Changing model cannot retain an invalid duration/resolution. Auto is represented as -1 only in requests/pending metadata; measured duration is shown after completion.
- Camera defaults to From prompt. Selecting a preset does not modify text or the provider request. Add camera direction to prompt explicitly inserts visible, editable text; the user reviews it before generation. API rejects non-prompt camera directives for these models rather than silently ignoring them.
- Raw entered prompt is preserved; no background enhancement, branding instructions or creative rewrite.
- Product and owned ambassador count toward reference limits. Invalid counts are rejected before APIMart submission. Frame order is explicit; extra images are not silently discarded.
- Web gallery supports multiple image selection for reference/first-end modes, with a selected-image count.
- Seedance first/end mode requires the user to select Adaptive. A fixed ratio can be used in image-reference mode instead; it is not silently changed.
- New outputs are inspected for real duration, dimensions/aspect ratio and minimum requested quality. Incorrect output is marked failed without debiting Dhanode credits; APIMart's own charges remain outside this guarantee.
- Auto output must remain within 4–30 seconds. Audio OFF uses video-stream copy with audio removal, preserving the original privately. Audio ON keeps original provider bytes.

## Boundaries
- This correction targets generation timing, quality, camera helpers and image/frame controls. Video/audio-reference upload UI and Seedance edit/extend workflows are not added here. The linked Omni API forbids duration with video_urls; no such combination is exposed or submitted by this image-based flow.
- Existing Dhanode business pricing is preserved, not replaced with assumed provider prices. Auto UI notes APIMart's maximum-duration hold.
- Deployed to replica.dhanode.com on 2026-09-13 with migration batch 48 and signed Android release 1.1.64+64. Live configuration verifies both model contracts and existing key availability. Build 63 remains available unchanged.
- No paid live generation or Git push performed. Provider output quality is checked on delivery but no paid end-to-end generation was used as a release test.

## Verification
- Targeted PHP regression suites: 32 tests / 388 assertions (model contracts, all documented duration/quality combinations, prompt passthrough, provider key routing, output checks, original bytes, reference upload, legacy provider compatibility).
- Flutter video controls/layout/logo suites: 6 tests pass; narrow/wide phone layouts checked.
- Targeted Flutter analysis passed; inline web JavaScript parsed with Node VM.
