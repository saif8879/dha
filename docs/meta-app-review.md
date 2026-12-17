# Meta App Review for Instagram, Threads and Lead Ads

In **development mode** a Meta app works only for people with a role on the app (admins, developers, testers).
To let any Dhanode customer connect, each permission Dhanode asks for needs **Advanced Access**, granted through
App Review. Meta also asks for **business verification** of the company that owns the app.

Meta decides. Nothing below is approved until Meta says so in the app dashboard.

## What to request

| Permission | Used for in Dhanode | Needed when |
|---|---|---|
| `instagram_business_basic` | Account name, picture, followers | Always (Instagram) |
| `instagram_business_content_publish` | Photo, carousel, Reel and Story publishing | Always (Instagram) |
| `instagram_business_manage_messages` | Direct messages inbox, AI and keyword replies, private replies to comments | `INSTAGRAM_MESSAGING_ENABLED=true` |
| `instagram_business_manage_comments` | Read, reply to, hide and delete comments; comment keyword rules | `INSTAGRAM_COMMENTS_ENABLED=true` |
| `instagram_business_manage_insights` | Reach, views and engagement numbers | `INSTAGRAM_INSIGHTS_ENABLED=true` |
| `threads_basic` | Threads profile | Always (Threads) |
| `threads_content_publish` | Threads posts | Always (Threads) |
| `threads_read_replies`, `threads_manage_replies` | Replies, multi-part threads, hide replies | `THREADS_REPLIES_ENABLED=true` |
| `threads_manage_insights` | Threads numbers | `THREADS_INSIGHTS_ENABLED=true` |
| `threads_manage_mentions` | Mentions | `THREADS_MENTIONS_ENABLED=true` |
| `ads_management`, `ads_read`, `business_management`, `pages_show_list`, `pages_read_engagement`, `leads_retrieval` | Meta Ads connection (existing module): campaigns, spend, leads | Meta Ads connected |
| `pages_manage_ads`, `pages_manage_metadata` | Listing lead forms and subscribing the Page to lead webhooks | `META_LEAD_ADS_ENABLED=true` |

Only request what you will switch on. Asking for unused permissions is a common reason for rejection.

## Before you submit

- [ ] Business verification is complete for the company that owns the Meta app.
- [ ] Privacy policy URL, terms URL, app icon and category are filled in under **App settings → Basic**.
- [ ] Deauthorize and data deletion URLs are set (see the Instagram and Threads guides). Test them: Dhanode
      returns a confirmation code and a status page at `/api/v1/social/deletion/{code}`.
- [ ] The live server has the app keys and the feature switches **on** for the permissions under review, so the
      reviewer sees the feature working. Use a test business, not a customer's.
- [ ] A reviewer login for Dhanode is ready: a test business owner account. Give the reviewer its email and
      password in the review notes, not in any file in Git.
- [ ] A test Instagram professional account and a test Threads profile, both added as testers.

## Screencast checklist

Record one video per permission, in English, with the screen clearly readable. Show the full flow from Dhanode's
own pages. Meta wants to see the permission being granted and then used.

1. **Connect.** Sign in to Dhanode → Instagram → Accounts → **Connect**. Show the Instagram consent screen listing
   the permissions, approve, and come back to Dhanode with the account shown as Connected.
2. **`instagram_business_content_publish`.** Create a post with a photo → **Publish now** → confirm → status
   becomes Published → open the post on Instagram from Dhanode.
3. **`instagram_business_manage_messages`.** Send a message to the test account from another Instagram account →
   it appears in Dhanode → Messages → reply from Dhanode → show the reply arriving in Instagram. Also show
   **Take over from AI** and the 24-hour notice.
4. **`instagram_business_manage_comments`.** Comment on a post → it appears in Dhanode → Comments → reply, hide,
   and show a keyword rule sending one private message.
5. **`instagram_business_manage_insights`.** Insights tab → **Sync now** → numbers appear with the last sync time.
6. **Threads.** Connect, then publish a text post and a two-part thread. Then show replies being read and answered,
   and the analytics tab, according to the permissions requested.
7. **Lead Ads.** Meta Ads → connect → Instagram → Lead Ads → **Find my lead forms** → submit a test lead with Meta's
   [Lead Ads Testing Tool](https://developers.facebook.com/tools/lead-ads-testing) → the lead appears in the CRM.
8. **Disconnect.** Accounts → **Disconnect**: scheduled posts are cancelled and the token is removed.

In the written notes, explain for each permission which Dhanode screen uses it and why the business needs it.
Use Meta's wording: Dhanode is a business tool that lets the business manage **its own** Instagram and Threads
accounts.

## Things Dhanode does not do

Say these in the review notes if asked:

- No password-based login, no scraping, no automated likes, follows or comments on other accounts.
- No messages to people who have not contacted the business, except one private reply to their own comment
  (Meta's rule).
- AI replies can be switched off per business and per conversation, and stop when a person takes over.

## After approval

1. Switch the matching `*_ENABLED` setting to `true` in the server's secret store.
2. Run `php artisan config:cache` and `php artisan queue:restart`.
3. Ask existing customers to **Reconnect** so their accounts grant the new permission. The account card lists the
   permissions each account granted.
