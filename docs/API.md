# Dhanode AI API v1

The API base path is `/api/v1`. The generated OpenAPI 3.1 contract is in `docs/openapi.json` and contains all 230 operations mapped to the 120-screen plan.

## Screen API Map

The screen-first backend map is defined in `config/screen_api_map.php`. It maps each mobile screen (`001` through `120`) to the API operation numbers it needs, and those operation numbers stay aligned with `config/api_contract.php` and `routes/api_v1.php`.

Use this order for UI integration:

- Screens `001-012`: Authentication and onboarding
- Screens `013-025`: Business and branch management
- Screens `026-035`: Employees, roles and assignment
- Screens `036-045`: Lead management
- Screens `046-054`: WhatsApp automation
- Screens `055-060`: AI model training
- Screens `061-070`: Customers, feedback and re-engagement
- Screens `071-080`: AI content and Meta setup
- Screens `081-085`: Campaign analytics and ad leads
- Screens `086-094`: Plans, credits and billing
- Screens `095-104`: Notifications, settings and support
- Screens `105-113`: Security, privacy and integrations
- Screens `114-120`: Role dashboards

## Required headers

- `Accept: application/json`
- `Authorization: Bearer {access_token}` on protected routes
- `X-Business-Id: {business_public_id}` for header-context dashboards
- `X-Branch-Id: {branch_public_id}` when a branch scope is selected
- `X-Request-Id: {ULID}` is optional; the server generates one when omitted
- `Idempotency-Key: {UUID-or-ULID}` on retried, billable, message, generation, payment, and export actions

## Authentication

Registration and login use hashed, expiring OTP records. Local-development OTP values are written only to the Laravel log with masked destinations. Access tokens use Laravel Sanctum. Refresh tokens are random 80-character secrets stored only as SHA-256 hashes and rotated on every use.

Authenticator-based 2FA uses RFC-6238 TOTP through `pragmarx/google2fa`. Provider secrets, OTP hashes, encrypted fields, internal numeric IDs, and raw webhook payloads are removed from API responses.

## External providers

WhatsApp, Meta, payment, and AI variables are documented in `.env.example`. Provider-dependent routes return `503 PROVIDER_NOT_CONFIGURED` until credentials are configured. Webhooks reject requests unless the configured HMAC signature matches `X-Signature`.

## Commands

```bash
php artisan migrate
php artisan db:seed
php artisan route:list --path=api/v1
php artisan test
```

## Verification

The feature suite checks the 230-operation route contract, response envelopes, request IDs, authentication, tenant isolation, idempotency requirements, platform administrator authorization, and explicit business context for role dashboards.
