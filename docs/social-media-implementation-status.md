# Instagram, Threads and Social Media: implementation status

Branch `feature/instagram-threads`, made from `main` at `a7a884e`. Last updated 17 Dec 2026.

Everything below was tested only with Meta's answers **faked** in automated tests and in a local browser check. Nothing
was sent to Instagram, Threads or Meta Ads, and no money was spent. "Live" means it still has to be tried with a real Meta
app and a test account.

## Phases

| # | Phase | State |
|---|---|---|
| 1 | Audit and gap analysis | Done |
| 2 | Database and shared social code | Done |
| 3 | Instagram sign-in and accounts | Done |
| 4 | Instagram posts, Reels, Stories and scheduling | Done |
| 5 | Instagram messages and AI replies | Done |
| 6 | Comment automation and CRM | Done |
| 7 | Lead Ads (forms, webhook, CRM) | Done; ad creation deliberately not built |
| 8 | Threads sign-in and publishing | Done |
| 9 | Threads replies, mentions and analytics | Done |
| 10 | One composer for several accounts, scheduler | Done |
| 11 | Web pages | Done |
| 12 | Mobile app | Done |
| 13 | Super Admin and plan limits | Done |
| 14 | Tests and documents | Done |

## What the audit found

| Area | Before this branch |
|---|---|
| Instagram / Threads | Nothing real. The app's "Connect social accounts" screen showed made-up "Connected" Facebook and Instagram cards. |
| Social Posts (React) | The `resources/js/pages/social-posts` pages are not routed in the live admin, which uses Blade. They were left alone. |
| Unified inbox | `ConversationChannel` treated a chat as "Instagram" when the **lead** came from Instagram, although every chat was WhatsApp. |
| Meta Ads | Campaign sync, spend and lead reading worked. The Lead Ads webhook had no `GET` verification route, so Meta could not subscribe. The Meta sign-in sent a PKCE challenge but never sent the matching verifier when swapping the code. |
| Lead sources | No Instagram or Threads sources. |

## Checklist

- [x] Instagram Login (OAuth): single-use state, encrypted 60-day token, refresh, reconnect, disconnect, health check
- [x] Several Instagram and Threads accounts per business, within plan limits
- [x] Photo, carousel, Reel and Story publishing with the container → status → publish steps
- [x] Drafts, Publish now, schedule, edit, cancel, back to draft, duplicate, retry failed accounts, bulk scheduling, calendar
- [x] One post to several accounts, with its own caption and format per account; each account succeeds or fails on its own
      ("Partially published" when some fail)
- [x] "Check needed" when Meta did not answer, so a post is never sent twice
- [x] Webhooks: signature check, `hub.challenge`, each event stored once
- [x] Instagram inbox: replies within the 24-hour window, takeover, notes, tags, AI on/off, unread counts,
      real-time updates, notifications
- [x] Assigning chats and comments to any team member whose role can use the social inbox (web and app), with a
      notification to that person and an "Assigned to" filter (anyone, mine, unassigned, one member)
- [x] AI replies: business knowledge, Hindi/English/Hinglish, business hours, welcome message, keyword rules, hand-over
      when unsure, no replies to own messages, pause on takeover
- [x] Comments: reply, AI suggestion, keyword replies, one private message per comment, hide, delete, make lead
- [x] Threads: text, photo, video, carousel, multi-part threads, replies, mentions, hide replies, AI suggestions,
      analytics
- [x] CRM: six new lead sources (Instagram DM, Instagram Comment, Instagram Lead Ads, Instagram Reel Enquiry,
      Threads Reply, Threads Mention). Matching is by Instagram or Threads account ID, never by name. Follow-up
      reminders, AI chat summary.
- [x] Lead Ads: find forms, choose forms, subscribe the Page, webhook verification, duplicate protection
- [x] Analytics: only numbers Meta returned; "Not available" with the reason otherwise; CSV; last sync time; ad spend
      in the account's own currency
- [x] Follower growth (web and app): a daily follower count per account, charted over the chosen dates, with the
      change in these dates; Instagram new follows and unfollows per day; a followers CSV
- [x] App composer: photo thumbnails in the file list and a preview of the photos as they will be posted
- [x] Web: Social Media, Instagram and Threads pages with the tabs from the brief; menu entries with a "Setup" badge
- [x] Mobile app: Instagram, Threads and Social Media screens; the fake "Connected" screen was removed
- [x] Super Admin → Instagram & Threads monitor
- [x] Plan limits and roles enforced on the server, including for queued jobs
- [x] Data export and account erasure cover the new tables
- [x] Documents: `instagram-integration.md`, `threads-integration.md`, `meta-app-review.md`, `social-media-deployment.md`

## Not built, and why

| Item | Why |
|---|---|
| Creating Meta ad sets, ads and creatives; choosing Instagram placements | Pushing these to Meta can start spending money. The brief forbids spending during development, and it cannot be tested without a real ad account. The existing Meta Ads module still reads campaigns and spend. |
| Messages after the 24-hour window (`HUMAN_AGENT` tag) | Meta's parameter could not be confirmed in its documentation, so Dhanode refuses to send after 24 hours. |

## Follower growth: what Meta gives

- **Follower count**: Meta gives only today's number, never past days. Dhanode keeps one reading per account per
  day (when an account connects, at every health check and sync, and daily by `social:sync --followers`). The
  history therefore starts on the day an account is connected after this release. A day without a reading keeps the
  last known count; days before the first reading stay empty, and a change is shown only with two real readings.
- **Instagram**: the count comes from the profile (`instagram_business_basic`), so it works without insights.
- **Instagram new follows and unfollows**: Meta's `follows_and_unfollows` metric, per day, with
  `instagram_business_manage_insights`. Meta gives it only for accounts with **100 or more followers** and may
  correct the last two days, so Dhanode reads the last 30 days the first time and the last 3 days after that.
- **Threads**: the count is only in the insights edge, so it needs `threads_manage_insights`. Threads gives no
  follows or unfollows per day.

## Needs Meta (outside Dhanode)

1. A Meta app with the Instagram and Threads use cases, and the keys in the server's secret store.
2. App Review and business verification for every permission beyond development mode (`docs/meta-app-review.md`).
3. A live test with a tester's Instagram professional account and Threads profile.
