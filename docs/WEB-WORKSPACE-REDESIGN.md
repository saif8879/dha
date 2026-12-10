# Web workspace redesign — 11 September 2026

## Implemented locally

- Aquiry-inspired compact white navigation, header, cards and responsive workspace composition. Uses Dhanode's locally hosted Nunito font, blue primary controls, light background and existing semantic status colors. The commercial reference's assets/source were not copied.
- Shared styling applies to business, platform, legacy super-admin and authentication layouts. Tables, pagination, dropdowns, forms, dialogs, keyboard focus and navigation are styled centrally.
- Searchable desktop navigation; collapse control; responsive mobile navigation; existing route and permission gates remain authoritative.
- Owner dashboard keeps conversations and actual CRM, attendance, sales, messaging and image scheduling metrics. Added real pending follow-ups and audit activity. Zero-activity charts have explicit empty states, not fabricated bars.
- Employee dashboard entry points no longer open owner-wide aggregates. Branch manager counts are database-derived.
- 24 report routes now render scoped, paginated database records instead of their old sample screens: customer segments; employee availability/performance/ratings; content projects; lead assignment/rules/follow-ups/import results/lost reasons; scheduled customer messages; document status; lead analysis; ad insights; WhatsApp media; NPS; WhatsApp templates/takeovers/webhook events/account status; AI model catalog/generation history; platform message volume/webhook failures.
- New web Voice Calling workspace uses the shared authenticated OBD API: templates and internal review, audio preview, campaign drafts, DTMF configuration, batch submission, cancellation, reports and CSV export. Provider secrets never go to the browser. See OBD-VOICE-INTEGRATION.md for provider setup restrictions.
- Fixed `/admin/leads/{lead}` platform route intercepting business lead-list, create and pipeline pages.

## Verification

- PHP: 28 tests, 276 assertions across WebWorkspaceDesignTest, WebPortalActivationTest, WebLeadsCrmPhaseFourTest and VoiceCallingTest.
- Browser: 81 desktop/mobile Chromium checks passed, including authenticated primary pages, navigation, horizontal overflow and Voice Calling modal/report rendering.
- Screenshots: `outputs/dhanode-{dashboard,leads,form,voice}-{desktop,mobile}.png`. These show an isolated local test tenant, not production data.
- Local fixtures use a dedicated `database/e2e.sqlite` database. This does not change production MySQL configuration.

## Explicit remaining scope

This is not a certification of complete app-to-web feature parity. The shared visual layer covers the layouts above, but several pre-existing legacy screens still have sample rows or nonfunctional controls and need individual functional work. A source audit identified customer service history, lead tags, template approval details, some feedback/re-engagement screens, Meta ad subresources, integration/export/scheduler/audit screens, and several legacy platform monitoring screens. These have not been represented as live, working features by this change.

Do not seed demonstration data into production to fill charts. Blank states are intentional when records or telemetry do not exist. Provider integration availability is not the same as a successful live provider call. No paid calls or bulk messages were sent during testing.

No production deployment, Git push or new mobile release was performed for this web redesign. Existing unrelated working-tree changes are retained.
