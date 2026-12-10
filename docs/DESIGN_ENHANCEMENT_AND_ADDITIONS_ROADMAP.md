# Dhanode App - UI Design Alignment & Future Enhancements Roadmap

## 1. Overview & Context

This document outlines the visual transformation and architectural alignment of the Dhanode Flutter Mobile Application based on the 5 reference design mockups:
1. **Splash Screen**: Luminous abstract wave ribbons, starburst sparkles, gradient 3D Dhanode logo, brand typography.
2. **Welcome / Intro Screen**: AI hub ecosystem hero illustration, "Grow Every Customer Conversation" headline, primary "Create Account" & secondary outlined "Login" buttons, language selector pill.
3. **Step 1 of 4 (Account Details)**: Back button + Dhanode logo header, numbered connected circular stepper `(1)---(2)---(3)---(4)`, icon-adorned input fields, terms agreement, blue full-width button.
4. **Step 2 of 4 (Business Details)**: `(✓)---(2)---(3)---(4)` stepper, horizontal team size selector chips (`Just me`, `2–10`, `11–50`, `51–200`, `200+`), organization name, clean dropdowns, right arrow continue button.
5. **Step 4 of 4 (Review & Finish)**: `(✓)---(✓)---(✓)---(4)` stepper, 4 structured cards (Account Details, Business Details, Customer Sources, Active Tools) with pastel blue rounded icon container, "Edit ✏️" link, and blue trailing checkmarks.

> **Strict Constraint Applied**: No existing backend fields or dynamic state have been removed, and no fake static data has been injected. All current APIs, controllers, and state transitions remain 100% operational.

---

## 2. Current Implementation Scope (UI Enhancements Only)

The following enhancements are included in the immediate implementation without altering backend schemas or breaking existing data:

### 2.1 Unified Header & Clean App Bar
- **Legacy**: `OrganizationDetailsScreen`, `CustomerSourcesScreen`, and `AiToolsScreen` used an outdated solid dark blue header bar (`Color(0xFF0A1B39)`).
- **Enhanced**: Replaced with a unified, clean, elevated top bar featuring:
  - Back navigation button on the left (rounded square card with border `#E2E8F0` or direct arrow icon).
  - Centered Dhanode 3D emblem with "Dhanode" text and "Click. Connect. Continue." tagline.
  - Transparent/light background seamlessly blending into the screen.

### 2.2 Reusable Connected Circular Stepper
- **Legacy**: Flat horizontal colored lines (`_buildLineStepper`).
- **Enhanced**: A new `DhanodeStepper` widget rendering:
  - 4 interconnected circular nodes `(1) ------- (2) ------- (3) ------- (4)`.
  - **Completed Step**: Solid vibrant blue circle (`#0066FF`) with white checkmark `✓` (or blue outlined circle).
  - **Active Step**: Solid vibrant blue circle with white bold number.
  - **Upcoming Step**: Crisp light gray circle with gray number `#94A3B8`.
  - **Connecting Line**: Solid blue between completed/active steps; light gray (`#E2E8F0`) between upcoming steps.

### 2.3 Splash Screen Aesthetic
- **Legacy**: Basic wave custom painter with harsh lines.
- **Enhanced**:
  - Soft ice-blue gradient background (`#F2F6FE` to `#DCE8F8`).
  - Graceful layered curving ribbons painted with glowing paths, subtle floating translucent chat bubble watermarks, and luminous 4-point star sparkles (`✦`, `✧`).
  - Scale and fade entrance transitions for the central 3D "D" logo and brand typography.
  - "AI-Powered Business Growth" anchor at the bottom.

### 2.4 Welcome Screen & AI Ecosystem Hero
- **Legacy**: Basic static widgets with approximated positioning.
- **Enhanced**:
  - Pixel-accurate AI ecosystem diagram:
    - Glowing central gradient orb with "AI" text and soft pulse shadow.
    - Curved connection lines radiating to floating avatar cards, "New Lead" card, a modern laptop CRM dashboard, and a growth analytics chart.
  - Modern typography: Headline "Grow Every Customer Conversation" in `#0A1B39`, subtitle in `#64748B`.
  - Primary button: Solid blue `#0066FF` with 14px border radius.
  - Secondary button: White fill with `#0066FF` border and blue text.
  - Bottom language selector pill with globe icon `🌐`.

### 2.5 Form Input Fields & Selector Chips
- **Legacy**: Inconsistent border radiuses and mixed padding.
- **Enhanced**:
  - Input fields wrapped in 14px rounded cards with `#E2E8F0` borders, `#FFFFFF` background, leading icons (`person`, `mail`, `phone`, `card_giftcard`), and country code dropdown `+91 ⌄` with vertical separator.
  - Team Size in Step 2 styled as horizontal selector chips (`Just me`, `2–10`, `11–50`, `51–200`, `200+`):
    - Selected: Light blue background (`#EFF6FF`), `#0066FF` border (1.5px), `#0066FF` text.
    - Unselected: White background, `#E2E8F0` border, `#334155` text.

### 2.6 Step 4 (Review & Finish) Cards
- **Legacy**: Plain cards with text rows.
- **Enhanced**:
  - 4 distinct white cards (Account Details, Business Details, Customer Sources, Active Tools):
    - Top header row with a 36x36 rounded pastel-blue icon badge (`#EFF6FF`), bold category title, and "Edit ✏️" blue text button navigating to the corresponding step.
    - Account & Business Details render clean key-value rows.
    - Customer Sources & Active Tools render individual checklist rows with blue trailing checkmark icons (`✓`) on the right.
  - Terms of Service checkbox and primary "Create Workspace →" button.

---

## 3. Potential Additions & Backend Changes (For User Decision in Next Command)

The reference designs display a few items that differ slightly from the current database columns or API payloads. As instructed, these are **not added automatically** now, but documented below so the user can decide whether to implement them:

| Item | Mockup Reference | Current Backend State | Proposed Future Enhancement |
|---|---|---|---|
| **1. Preferred Language in Step 2** | Mockup Step 2 shows a dropdown "Preferred Language" (`Select language ⌄`). | Not present in `businesses` or `users` database table; only English is active. | Add `preferred_language` string column to `businesses` or `users` table; update `POST /api/v1/auth/register/organization` to accept `preferred_language`. |
| **2. Customer Source Options** | Mockup Step 4 lists `Website`, `Social Media`, `Referrals`, `Others`. | Current backend provides 8 sources: `Email`, `WhatsApp`, `Facebook`, `Instagram`, `Excel`, `Online`, `Offline`, `Others`. | Option A: Keep current 8 granular sources (recommended for CRM fidelity).<br>Option B: Consolidate sources to match mockup (Website, Social Media, Referrals, Others). |
| **3. Active Tools Selection** | Mockup Step 4 lists `CRM`, `Email Campaigns`, `Analytics`, `Live Chat`. | Current app lists 5 AI tools: `Lead Management`, `WhatsApp Automation`, `AI Customer Agent`, `Campaign Manager`, `Analytics & Reports`. | Align naming or add tool toggles in backend onboarding configuration. |
| **4. Step 3 (Screen 3 of 4) Dedicated Mockup** | Mockup 1 is Step 1, Mockup 0 is Step 2, Mockup 3 is Step 4. Step 3 mockup was not attached. | Step 3 currently captures Customer Sources, AI Tools, and Discovery Source before moving to Step 4 Review. | If user wants Step 3 split or redesigned differently, user can provide reference image or command in next prompt. |
| **5. Referral Code Validation** | Mockup Step 1 shows `Referral Code (Optional)`. | Backend supports referral code in registration payload. | Add live referral verification indicator (green tick if valid code entered). |

---

## 4. Summary

All current features, state persistence, OTP flows, and validation rules remain intact while the visual presentation directly matches the attached high-fidelity screenshots.
