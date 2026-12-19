# Official WhatsApp Business API (Meta Cloud API) — server setup

Businesses connect their own WhatsApp Business number through Meta's **Embedded Signup** on
*Add WhatsApp Number*. Each number gets its own business token, stored encrypted on
`whatsapp_accounts.access_token_encrypted`. Nothing here is per business; it is done once for Dhanode.

## 1. Meta app (developers.facebook.com)
1. Use the existing Dhanode Meta app (the one behind `META_APP_ID`) or create a Business-type app.
2. Add the **WhatsApp** product. Under *WhatsApp → Configuration* you need the app in **Live** mode
   and **Advanced access** for `whatsapp_business_management` and `whatsapp_business_messaging`
   (App Review; Dhanode's own Meta business must be verified for this).
3. *Facebook Login for Business → Configurations → Create*: login variation **General**, access
   token **Business integration system user**, assets **WhatsApp accounts**, permissions the two
   above. Copy its **Configuration ID**.
4. *WhatsApp → Configuration → Webhook*: callback URL
   `https://www.dhanode.com/api/v1/webhooks/whatsapp/meta`, verify token = the value of
   `WHATSAPP_CLOUD_WEBHOOK_VERIFY_TOKEN`. Subscribe to the fields `messages`, `account_update`,
   `phone_number_quality_update`, `account_review_update`, `business_capability_update`.
5. *App settings → Basic*: add `www.dhanode.com` to **App domains**, and set a Privacy Policy URL.

## 2. `.env` on the live server
```
WHATSAPP_CLOUD_APP_ID=            # optional, defaults to META_APP_ID
WHATSAPP_CLOUD_APP_SECRET=        # optional, defaults to META_APP_SECRET
WHATSAPP_EMBEDDED_SIGNUP_CONFIG_ID=   # the Configuration ID from step 3
WHATSAPP_CLOUD_WEBHOOK_VERIFY_TOKEN=  # any long random string, same as typed in step 4
```
Then `php artisan config:cache`. The *Official WhatsApp Business API* card appears on
*Add WhatsApp Number* only when the app id, app secret and configuration id are all set.

## 3. What a business does
Click **Continue with Facebook**, log in, choose or create a business and WhatsApp Business account,
enter the phone number and the code Meta sends. Dhanode then exchanges the one-time code for the
business token, subscribes the WABA to our webhook, registers the number for the Cloud API and
saves it as connected. Meta business verification (KYC) is done by the business itself in Meta
Business Settings → Security Centre; *WhatsApp Numbers* shows the state and a **Refresh** button.

## Limits to know
- Only a text or media reply inside 24 hours of the customer's last message is sent; after that
  Meta allows only an approved template, and Dhanode shows that error (templates are not built yet).
- An unverified business can message about 250 customers a day; Meta raises the limit after
  verification and with good quality.
