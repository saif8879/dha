# Dhanode Google OAuth review

This checklist covers the production integrations in [Google integrations](google-integrations.md#oauth-setup). Google Ads is paused for this release. Verify the deployed pause before removing the Ads scope from the project.

## Verify the production configuration

1. After deployment, open the [privacy policy](https://dhanode.com/privacy-policy#google-data) and [terms](https://dhanode.com/terms) while signed out. Check that the Google data section, revocation link and YouTube terms are visible.
2. Match each production client ID and callback to the [OAuth setup table](google-integrations.md#oauth-setup). Check YouTube separately because it has independent credentials. Declare only the permissions used by the clients in each project.
3. In Google Auth Platform, check **Data Access**. For a project serving all five active integrations, expect the seven entries below. The application requests `email` and `profile` as the aliases for `userinfo.email` and `userinfo.profile`. Sign-in uses `profile` only to name a new account. It is a non-sensitive scope.
4. After saving, open Data Access in a fresh tab. Check the persisted scope list and justification before closing the editing tab.

```text
openid
https://www.googleapis.com/auth/userinfo.email
https://www.googleapis.com/auth/userinfo.profile
https://www.googleapis.com/auth/spreadsheets.readonly
https://www.googleapis.com/auth/calendar.events.owned
https://www.googleapis.com/auth/youtube.readonly
https://www.googleapis.com/auth/youtube.upload
```

## Draft justification for the four sensitive scopes

Dhanode uses youtube.readonly to identify the signed-in user's channel with channels.list (mine=true) and show the upload destination. Public data cannot verify ownership. youtube.upload publishes a selected video with the user's confirmed metadata, visibility and schedule. Read-only access cannot upload. spreadsheets.readonly reads headers and rows from a user-specified spreadsheet and tab for column mapping and recurring CRM imports without editing the sheet. calendar.events.owned checks the host's primary calendar for conflicts and creates confirmed demos with Meet invitations. Visitors can separately add a private reminder to their own calendar. Free/busy access cannot create events.

## Recording progress on 16 December 2026

The last fresh Google Cloud view showed only the two YouTube scopes. Confirm all six entries after saving. The public Google data and YouTube terms sections were live before the Ads pause. Verify the updated privacy notice after deploying the pause.

The following times refer to the private v10 edit. Its Sheets chapter shows the public client ID in a caption. The full ID still needs to be visible in the consent page address bar.

| Start | Feature | Recorded evidence and remaining work |
| --- | --- | --- |
| 00:00 | Google sign-in | The verification prompt and dashboard are visible. Capture the complete Google sign-in sequence without exposing codes. |
| 00:27 | Sheets | Existing access, headers and mapping are visible. Capture the consent flow. Stop at mapping in the live CRM. |
| 01:35 | Host Calendar | Permission, availability and a confirmed booking are visible. Include the approval step in the final edit. |
| 02:49 | Visitor Calendar | The lower permission page, success screen and private reminder are visible. Capture the top of the permission page and approval. |
| 03:22 | YouTube | Both permissions, reconnection and a successful Private upload are visible. The approval click is missing. |

## Before submission

Follow Google's [demo guide](https://support.google.com/cloud/answer/13804565?hl=en) and [sensitive scope guidance](https://developers.google.com/identity/protocols/oauth2/production-readiness/sensitive-scope-verification). Show the client ID in the address bar, the full consent screens in English, the user's approval, the return to Dhanode and the feature using the data. Mask credentials, codes, session parameters, personal details and private meeting links. Keep raw media and account-specific notes out of Git.

Check the final review video while signed out before using its unlisted link in Verification Center. The Private test upload is separate from the review video.
