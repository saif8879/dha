# Facebook Page publishing

Dhanode publishes text, links, single photos, groups of up to 10 photos, and videos to Facebook Pages. **Schedule Posts** on the web and **Social Media** in the mobile app use the same drafts, scheduler, publishing history, and retry flow.

## Meta app setup

1. In the Meta app's Facebook Login settings, add the exact callback under **Valid OAuth Redirect URIs**. By default it is your public HTTPS `APP_URL` followed by `/api/v1/facebook/callback`. Use `FACEBOOK_PUBLISHING_REDIRECT_URI` if the callback uses a different public address.
2. Request `pages_show_list`, `pages_read_engagement` and `pages_manage_posts`. The person connecting needs content access on the Page. Test with a Meta app-role account and a test Page. Complete App Review for the permissions before opening this flow to customers. [Meta Page feed requirements](https://developers.facebook.com/docs/graph-api/reference/page/feed/)
3. Set `FACEBOOK_PUBLISHING_ENABLED=true` and supply `META_APP_ID` and `META_APP_SECRET` in the deployment secret store. The `FACEBOOK_APP_ID` and `FACEBOOK_APP_SECRET` aliases also work. The Ads connection uses its own `META_REDIRECT_URI` setting.
4. Run `php artisan social:check` on the deployed server. Facebook uses the existing social queue and scheduler. Follow the [deployment guide](social-media-deployment.md) for worker setup and configuration reloads.

If the app uses Facebook Login for Business, create a User access token configuration with the Page permissions above and set `FACEBOOK_PUBLISHING_LOGIN_CONFIG_ID` to its ID. [Facebook Login for Business](https://developers.facebook.com/docs/facebook-login/facebook-login-for-business/)

Dhanode accepts signed Facebook deauthorization and data deletion requests at `/api/v1/facebook/deauthorize` and `/api/v1/facebook/data-deletion`. These endpoints handle publishing connections. If the Meta app is shared with other features, its configured callbacks must cover every enabled feature.

## Test a Page

1. Open **Schedule Posts → Connected Accounts → Connect Facebook** and grant Page permissions. Choose the test Page and check it appears in Connected Accounts.
2. Open **Create Post**, select the test Page and publish a short text post. Check **Publishing History → View on Facebook**. Repeat with a photo and a short video to verify that Meta can download the media from the deployed server.
3. Schedule a test post for a future time. Check **Content Calendar**, then confirm it appears on the Page after its scheduled time.
4. If a destination says **Check needed**, look at the Facebook Page before retrying. If the post appeared, paste its link. If it is absent, confirm that in Dhanode to enable retry.
