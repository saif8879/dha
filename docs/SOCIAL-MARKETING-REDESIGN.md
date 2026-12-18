# Social & Ads redesign (December 2026)

Branch: `feature/social-marketing-redesign` (from `main` at 01651f3).

This redesign covers every Social & Ads screen in the business panel: a new Marketing overview, Schedule Posts,
Instagram, Threads, LinkedIn, YouTube and FB & Insta Ads. It changes how the screens look and work. It does not
change what Dhanode can do with each platform, and it adds no mock data. Where Dhanode has no number, the page
says so instead of showing a zero.

## 1. What Dhanode really connects to (audit)

| Platform | What works today | What does not exist |
|---|---|---|
| Instagram | Connect accounts, publish and schedule feed posts, carousels, reels and stories; messages; comments; AI automation; Lead Ads leads; insights | Paid ads from this page (see Meta Ads) |
| Threads | Connect accounts, publish and schedule threads (with replies), replies inbox, analytics | – |
| LinkedIn (organic) | Connect a profile, publish and schedule posts, analytics | LinkedIn Ads |
| YouTube | Connect a channel per user, upload, publish or schedule videos | YouTube Ads, analytics |
| Meta Ads (Facebook + Instagram) | Connect Facebook, sync ad accounts, Lead Ads webhooks, a 4-step campaign wizard | See "Ads gaps" below |
| Google Ads | Spend, clicks and conversions sync, pause and enable, behind `GOOGLE_ADS_ENABLED` (Settings > Google) | Campaign creation |
| TikTok, X | Nothing | Everything |

**Ads gaps found in the code (not changed in this branch, now stated on screen):**
- Publishing a campaign sends only its name and goal to Meta, as a **paused** campaign. Budget, dates, placements,
  audience and ad text stay in Dhanode.
- Nothing writes `ad_insights_daily`, so ad results (spend, clicks, impressions, CTR, CPC, ROAS) are always empty.
  The overview and the Results page say "not available yet" instead of showing zeros.
- A failed publish cannot be retried: `queuePublish` reuses the idempotency key `campaign:<id>`. The review page
  now says so and turns the button off.
- Ad sets can still be edited from the Ad sets page after a campaign is in Meta; those edits never reach Meta.
- `MetaAdsController::createCampaign()` is not routed and would fail if it were.
- `ads-insights-dashboard.blade.php` showed made-up numbers and was not rendered anywhere. It is deleted.

Because of this, the screens asked for in the brief that need platform support Dhanode does not have were **not**
built: TikTok, X, LinkedIn Ads and YouTube Ads pages, cross-platform ad pause/resume, PDF/Excel exports, a
separate AI strategy workspace, multi-brand workspaces and approval workflows. The Marketing overview says which
channels are not connected yet.

## 2. Design system

`public/admin/assets/css/dhanode-marketing.css`, pushed on the `page-styles` stack so it loads after the shell CSS.
Class prefix `mkt-` (`mk-` is WhatsApp Broadcast's).

- **Tokens:** surfaces, lines, text, accent (Dhanode blue), status colours (ok, warn, bad, info, neutral, each with a
  soft background), and one identity colour per platform. Every token has a dark-theme value under
  `[data-bs-theme="dark"]`.
- **Rules:** neutral surfaces and 1px borders; the accent only for primary actions and the current tab; platform
  colours only as small marks (`.mkt-pf`) and chart series, never as whole cards; status always written as a word
  (`.mkt-status`), with colour only supporting it.
- **Components:** page and section titles, underline sub-navigation with group dividers (`.mkt-subnav`), panels,
  KPI strip (`.mkt-kpis`, "Not available" for missing numbers), platform marks, status pills, segmented control,
  toolbar, row lists, tables, empty states, loading skeletons, callouts, stepper, definition lists, stacked bar
  chart with legend and axis, channel cards, quick actions, the composer layout, destination cards, sticky action
  bar and the content calendar.
- **Blade components:** `<x-mkt.pf provider="linkedin" />` (platform mark) and `<x-mkt.kpi label="…" :value="…" />`.
- Reduced motion turns off the shimmer and transitions.

## 3. What changed, screen by screen

**Menu.** The old "Marketing" section is split. AI Faces, AI Images, AI Videos, Animate Photo, My Creations and
Content Planner are now under **AI Studio**. A new **Marketing** section holds Marketing Overview, Schedule Posts,
Instagram, Threads, LinkedIn, YouTube and FB & Insta Ads. Page keys are unchanged, so saved menu orders and hidden
pages still apply. FB & Insta Ads now needs `meta.view` to show, the same permission its pages already required
(before, roles without it saw a link that opened a "not allowed" page). A menu item can now name several
permissions; any one of them is enough.

**Marketing overview** (`/admin/marketing`, new). Opens for anyone who can open at least one marketing channel.
- Dates: Today, 7, 30 or 90 days, or a custom range of up to 366 days, in the business time zone. Plain links and a
  GET form, so every view can be bookmarked and the page works without JavaScript.
- Key numbers: connected accounts (and how many need attention), Instagram and Threads followers, published,
  scheduled, failed, Lead Ads leads and ad spend (when the role can open ads).
- Publishing activity: published posts and videos per day (per week past 92 days), stacked by channel, with a
  table view of the same numbers.
- Needs attention: access that ends within 7 days or has ended, failed posts and uploads, Lead Ads leads that were
  not saved, each with a button to the page that fixes it.
- Channel cards, the next 8 scheduled items across channels, quick actions, and an Advertising panel with campaign
  counts and synced results (or a plain note that there are none yet).
- Each channel appears only if the role can open it.

**Schedule Posts, Instagram and Threads** (one shared workspace, `social-workspace.js`).
- Grouped underline tabs instead of coloured pills; tab labels and order unchanged.
- Overview: one KPI strip, a per-platform table, "Coming up" and "Account health" with Reconnect.
- Accounts: one panel per platform; each account shows followers, access end date with days left, permissions in
  plain words, and Check, Reconnect and Disconnect. The reason a Connect button is off is shown as text.
- Composer: numbered steps (where to publish, caption, photos and videos, details), destination cards with
  per-platform format and caption, a sticky action bar (Save draft, schedule with the time zone shown, Publish
  now) and a live preview per platform. Uploading or removing media saves unsaved changes first.
- Post lists: search, status filter, page numbers, and cards with thumbnail, destinations and actions.
- Calendar: month, week and list views; a platform filter; days in the business time zone; "+N more" for busy
  days; "+" on a day to start a post for that day; drag a scheduled post to another day to reschedule it (with a
  confirmation that lets you change the time). Chips can be opened from the keyboard.
- Post details: an Edit or reschedule button for drafts and scheduled posts.
- Loading skeletons, a dimmed panel while refreshing, error boxes with Try again (also when the first load fails),
  and toasts that keep the button text while busy.

**LinkedIn** (`linkedin.blade.php`, `linkedin-workspace.js`).
- The 12 tabs are grouped: Overview | Create Post, AI Writer | Calendar, Scheduled, Drafts, Published, Needs
  attention | Analytics | Accounts, Automation, Settings. Every `data-li-*` hook and id is kept.
- Overview: one KPI strip linking to the matching tabs ("Not available" kept for numbers LinkedIn does not give),
  "Coming up" and "Health and plan".
- Composer in the shared composer layout with a sticky action bar; post lists with a filter toolbar; calendar with
  a view switch, full-date labels, status icons with words for screen readers and "+N more".
- Fixes: a new post needs `create`, editing an existing one needs `update` (as `LinkedInPostController` checks);
  Save and Publish stay off when no account is connected; the Disconnect dialog title no longer shows escaped
  characters; choosing a fixed analytics period loads it straight away.

**YouTube** (`youtube.blade.php`). Channel, upload and uploads panels; the uploads table uses status pills and keeps
Retry; Disconnect asks in a dialog instead of `confirm()`; the upload review uses a definition list. Field names,
routes and the IST release behaviour are unchanged. A note appears once the 30-row list limit is reached.

**FB & Insta Ads.**
- Grouped tabs: Campaigns, Ad sets, Ads, Ad creatives | Facebook & Instagram, Ad accounts | Lead forms, Lead events
  | Results, Sync problems.
- Campaign list: ad account name, goal in words ("Leads", not `OUTCOME_LEADS`), budget with currency, newest first.
- Wizard: a 4-step stepper, labels tied to fields, per-field errors, currency next to budgets, the saved
  optimisation preselected, Back and Edit links, and a review page with a confirmation dialog that says exactly
  what Meta receives.
- Status pills say the state in words; Paused shows "Paused in Meta" in amber, not green.
- Disconnect asks in a dialog instead of the browser's `confirm()`.
- Form field names, addresses, methods and CSRF tokens are unchanged.

## 4. Not changed

- No backend publishing, OAuth, webhook or API logic. No new routes under `/api/v1` (the API route snapshot is unchanged).
- No new packages.
- The Flutter app (`dhanode_app/`).
- The Analytics, AI Automation and Lead Ads tabs of the social workspace keep their layout; they pick up the new
  tokens.

## 5. Facebook Pages

Facebook Page publishing (commit 572f38b) was added on top of this redesign. The workspace keeps the redesigned layout and adds Facebook Pages where they belong:

- **Accounts:** a "Facebook Pages" section. A Page shows its name instead of an @username, has no follower count,
  and its access has no end date.
- **Create Post:** Text, Photo, Multi-photo (Carousel) and Video formats; captions up to 5,000 characters; the link card shows for Threads and Facebook text posts.
- **Analytics and the setup alert:** Facebook is left out, because Dhanode reads no Facebook Page insights.
- **Marketing overview:** Facebook Pages is listed as a channel and links to Schedule Posts → Connected Accounts.
