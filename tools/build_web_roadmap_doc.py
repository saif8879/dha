from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.section import WD_SECTION
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

OUT = Path('docs/Dhanode_Laravel_Web_Development_Roadmap.docx')

NAVY = '062A5E'
BLUE = '0D6EFD'
LIGHT_BLUE = 'E8F1FF'
PALE = 'F4F7FB'
INK = '172033'
MUTED = '58677C'
WHITE = 'FFFFFF'
GREEN = '13795B'
AMBER = '9A6700'
RED = 'B42318'
BORDER = 'CAD5E2'

doc = Document()
sec = doc.sections[0]
sec.top_margin = Inches(0.72)
sec.bottom_margin = Inches(0.72)
sec.left_margin = Inches(0.78)
sec.right_margin = Inches(0.78)
sec.header_distance = Inches(0.35)
sec.footer_distance = Inches(0.35)

styles = doc.styles
normal = styles['Normal']
normal.font.name = 'Calibri'
normal.font.size = Pt(10.5)
normal.font.color.rgb = RGBColor.from_string(INK)
normal.paragraph_format.space_after = Pt(5)
normal.paragraph_format.line_spacing = 1.12

for name, size, color, before, after in [
    ('Title', 28, NAVY, 0, 8),
    ('Subtitle', 13, MUTED, 0, 12),
    ('Heading 1', 17, NAVY, 16, 8),
    ('Heading 2', 13.5, BLUE, 11, 5),
    ('Heading 3', 11.5, NAVY, 8, 3),
]:
    st = styles[name]
    st.font.name = 'Calibri'
    st.font.size = Pt(size)
    st.font.bold = name != 'Subtitle'
    st.font.color.rgb = RGBColor.from_string(color)
    st.paragraph_format.space_before = Pt(before)
    st.paragraph_format.space_after = Pt(after)
    st.paragraph_format.keep_with_next = True

def shade(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn('w:shd'))
    if shd is None:
        shd = OxmlElement('w:shd')
        tc_pr.append(shd)
    shd.set(qn('w:fill'), fill)

def cell_margins(cell, top=80, start=110, bottom=80, end=110):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcMar = tcPr.first_child_found_in('w:tcMar')
    if tcMar is None:
        tcMar = OxmlElement('w:tcMar')
        tcPr.append(tcMar)
    for m, v in [('top', top), ('start', start), ('bottom', bottom), ('end', end)]:
        node = tcMar.find(qn(f'w:{m}'))
        if node is None:
            node = OxmlElement(f'w:{m}')
            tcMar.append(node)
        node.set(qn('w:w'), str(v))
        node.set(qn('w:type'), 'dxa')

def set_cell_text(cell, text, bold=False, color=INK, size=9.2):
    cell.text = ''
    p = cell.paragraphs[0]
    p.paragraph_format.space_after = Pt(0)
    r = p.add_run(str(text))
    r.bold = bold
    r.font.name = 'Calibri'
    r.font.size = Pt(size)
    r.font.color.rgb = RGBColor.from_string(color)
    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    cell_margins(cell)

def table(headers, rows, widths=None, font_size=8.7):
    t = doc.add_table(rows=1, cols=len(headers))
    t.alignment = WD_TABLE_ALIGNMENT.CENTER
    t.autofit = False
    t.style = 'Table Grid'
    if widths is None:
        widths = [6.8 / len(headers)] * len(headers)
    for i, h in enumerate(headers):
        c = t.rows[0].cells[i]
        c.width = Inches(widths[i])
        shade(c, NAVY)
        set_cell_text(c, h, True, WHITE, 9)
    header_pr = t.rows[0]._tr.get_or_add_trPr()
    repeat = OxmlElement('w:tblHeader')
    repeat.set(qn('w:val'), 'true')
    header_pr.append(repeat)
    for ri, row in enumerate(rows):
        cells = t.add_row().cells
        for i, value in enumerate(row):
            cells[i].width = Inches(widths[i])
            if ri % 2:
                shade(cells[i], PALE)
            set_cell_text(cells[i], value, False, INK, font_size)
    for row in t.rows:
        row._tr.get_or_add_trPr().append(OxmlElement('w:cantSplit'))
    doc.add_paragraph().paragraph_format.space_after = Pt(1)
    return t

def bullet(text, level=0):
    p = doc.add_paragraph(style='List Bullet' if level == 0 else 'List Bullet 2')
    p.paragraph_format.space_after = Pt(3)
    p.add_run(text)
    return p

def number(text):
    p = doc.add_paragraph(style='List Number')
    p.paragraph_format.space_after = Pt(4)
    p.add_run(text)
    return p

def callout(title, text, fill=LIGHT_BLUE, accent=BLUE):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(0.12)
    p.paragraph_format.right_indent = Inches(0.12)
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(7)
    p.paragraph_format.keep_together = True
    p_pr = p._p.get_or_add_pPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:fill'), fill)
    p_pr.append(shd)
    borders = OxmlElement('w:pBdr')
    left = OxmlElement('w:left')
    left.set(qn('w:val'), 'single')
    left.set(qn('w:sz'), '24')
    left.set(qn('w:space'), '8')
    left.set(qn('w:color'), accent)
    borders.append(left)
    p_pr.append(borders)
    r = p.add_run(f'{title}\n')
    r.bold = True
    r.font.color.rgb = RGBColor.from_string(accent)
    r.font.size = Pt(10.5)
    r2 = p.add_run(text)
    r2.font.size = Pt(9.5)
def phase(title, objective, screens, data, integration, steps, acceptance, estimate):
    doc.add_heading(title, level=1)
    callout('Objective', objective)
    doc.add_heading('Web scope', level=2)
    for x in screens: bullet(x)
    doc.add_heading('Data and authorization', level=2)
    for x in data: bullet(x)
    doc.add_heading('Controller/API decision', level=2)
    for x in integration: bullet(x)
    doc.add_heading('Implementation sequence', level=2)
    for x in steps: number(x)
    doc.add_heading('Acceptance gate', level=2)
    for x in acceptance: bullet(x)
    p = doc.add_paragraph()
    r = p.add_run(f'Indicative effort: {estimate}')
    r.bold = True
    r.font.color.rgb = RGBColor.from_string(GREEN)

# Header/footer
header = sec.header
hp = header.paragraphs[0]
hp.text = 'DHANODE  |  Laravel Web Parity Roadmap'
hp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
for r in hp.runs:
    r.font.size = Pt(8.5); r.font.color.rgb = RGBColor.from_string(MUTED); r.bold = True
footer = sec.footer
fp = footer.paragraphs[0]
fp.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = fp.add_run('Dhanode Web Development Plan  |  Internal Engineering Use')
run.font.size = Pt(8); run.font.color.rgb = RGBColor.from_string(MUTED)

# Cover
p = doc.add_paragraph()
p.paragraph_format.space_before = Pt(70)
r = p.add_run('DHANODE')
r.bold = True; r.font.size = Pt(14); r.font.color.rgb = RGBColor.from_string(BLUE)
p = doc.add_paragraph(style='Title')
p.add_run('Laravel Web Application\nDevelopment Roadmap')
p = doc.add_paragraph(style='Subtitle')
p.add_run('Phase-wise plan to bring the complete Flutter application feature set to the web while retaining the same database, business rules, and API contracts')
callout('Architecture decision', 'Laravel Blade + dedicated Web controllers will own browser navigation and page composition. Existing API v1 endpoints and domain services remain the source of truth. New APIs are introduced only when the browser requires a genuinely new contract, asynchronous status channel, bulk operation, or web-specific payload.', fill='EEF4FF')
table(['Item', 'Decision'], [
    ('Primary stack', 'Laravel Blade, Laravel controllers, existing models/services, minimal Alpine.js or JavaScript for interactivity'),
    ('Database', 'Use the current production schema; no duplicate web database'),
    ('API strategy', 'Reuse existing API v1 contracts where practical; never duplicate core business rules in Blade controllers'),
    ('Tenancy', 'Every business-scoped query must pass business context and optional branch scope'),
    ('Security', 'Session auth for web, Sanctum for APIs, database-driven RBAC on every page and action'),
    ('Target parity', 'Same features and outcomes as the app; web interaction patterns may be responsive rather than pixel-identical'),
], [1.55, 5.25])
p = doc.add_paragraph('Prepared from the current repository structure, Flutter routes, Laravel web routes, API v1 contracts, controllers, views, and database migrations.')
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.runs[0].italic = True; p.runs[0].font.size = Pt(9); p.runs[0].font.color.rgb = RGBColor.from_string(MUTED)
doc.add_page_break()

doc.add_heading('1. Executive implementation strategy', level=1)
doc.add_paragraph('The repository already contains a broad Laravel business-admin panel under /admin, dedicated Web\\BusinessAdmin controllers, Blade screens, a super-admin surface, and more than 230 API v1 routes. Therefore the correct program is a controlled parity conversion: audit the existing web screen, connect it to the same domain behavior used by Flutter, remove static placeholders, and add only the missing web actions.')
callout('Golden rule', 'A web page may compose multiple services, but it must not create a second version of credits, permissions, tenant filtering, AI costing, WhatsApp state, lead conversion, or generation scheduling logic.')

doc.add_heading('1.1 Request flow', level=2)
table(['Layer', 'Responsibility', 'Rule'], [
    ('Blade / browser JS', 'Render state, forms, filters, optimistic UX, polling or WebSocket updates', 'No pricing, permission, status-transition, or tenant rules here'),
    ('Web controller', 'Session-authenticated page composition, validation, redirects, view models', 'Call application/domain services; do not clone API controller internals'),
    ('API controller', 'Mobile/external JSON contract', 'Keep backward compatible unless versioned'),
    ('Domain service/action', 'Shared business operation and transaction boundary', 'The single implementation called by Web and API'),
    ('Model/query object', 'Tenant-safe persistence and reporting queries', 'Business and branch scope mandatory where applicable'),
    ('Jobs/events', 'Long AI/media tasks, sync, notifications, audit records', 'Idempotent, retryable, observable'),
], [1.1, 2.8, 2.9], 8.4)

doc.add_heading('1.2 Reuse decision tree', level=2)
for text in [
    'GET page only needs data already available from models/services: use a new or existing Web controller and server-render the view.',
    'Browser action already has a stable API endpoint: call the shared domain service from Web controller, or call API with Sanctum only when SPA-like interaction materially benefits.',
    'API controller contains business rules: extract those rules to an Action/Service first; then call it from both controllers.',
    'New browser-only interaction changes no domain behavior: add a Web route/action, not a new public API.',
    'New domain capability is needed by app and web: add a versioned API endpoint plus shared service and feature tests.',
    'Long-running AI/image/video/sync operation: create job + status resource; browser must never hold a single request open until provider completion.',
]: number(text)

doc.add_heading('2. Current capability map', level=1)
table(['Domain', 'App capability', 'Existing Laravel surface', 'Parity approach'], [
    ('Authentication', 'OTP login/registration, optional 2FA, sessions', 'Authentication + registration Blade/controllers and API', 'Harden and align shared auth services'),
    ('Tenant setup', 'Business/branch create, switch, profile', 'Business setup and branch Blade screens', 'Remove static data; enforce context middleware'),
    ('Dashboard', 'Owner/manager/employee scoped KPIs', 'Three dashboard views/controllers', 'Shared aggregate query service'),
    ('Leads CRM', 'Dynamic leads, assignment, activity, remarks, close states', 'Lead views/controller plus API endpoints', 'API/service parity; responsive detail workflow'),
    ('WhatsApp', 'QR connect, inbox/search, chat/media, AI reply', 'WhatsApp views/controller and API', 'WebSocket/poll fallback; preserve history'),
    ('AI knowledge', 'Training, documents, Q&A, readiness', 'AI training views/controller', 'Shared training orchestration and free training policy'),
    ('Creative AI', 'Image, video, Motion Studio, schedules, libraries', 'AI content views/controller', 'Job-based shared generation API/services'),
    ('Catalog', 'Business/branch products and Q&A', 'Product catalog view and API', 'Dynamic filters and CRUD'),
    ('Brand ambassadors', 'Browse, preview, own, purchase', 'Brand ambassador view/API data', 'Marketplace and ownership rules'),
    ('Meta Ads', 'OAuth, four-step campaign, insights/leads', 'Meta Ads views/controller and API', 'Same OAuth and campaign services'),
    ('Billing', 'Plans, wallet, credit packs, ledger, invoices', 'Billing views/controller and API', 'Server-authoritative credits and idempotency'),
    ('Notifications', 'Unread/read-all, preferences, push token', 'Notification UI/API', 'Web database notifications + optional browser push'),
    ('Team/RBAC', 'Invite, roles, per-action permissions', 'Team access views and RBAC tables', 'One permission catalog for app and web'),
    ('Super admin', 'Platform controls', '/admin platform and /super-admin views', 'Separate guard, audit every mutation'),
], [1.05, 1.9, 2.0, 1.85], 8.0)

doc.add_heading('3. Cross-cutting foundation', level=1)
doc.add_heading('3.1 Route and controller convention', level=2)
bullet('Retain /admin/... as the authenticated business user panel and /admin/login for platform super-admin only if route naming remains unambiguous; preferably use /platform-admin for platform routes internally.')
bullet('Keep app JSON under /api/v1. Web controllers live under App\\Http\\Controllers\\Web\\BusinessAdmin and platform controllers under Web\\SuperAdmin.')
bullet('Name routes by domain and action. All POST/PUT/PATCH/DELETE forms require CSRF, FormRequest validation, authorization, and audit logging.')
bullet('Create ViewModel/DTO classes for pages that aggregate multiple repositories. Never pass unrestricted model collections directly to Blade.')

doc.add_heading('3.2 Tenant and branch context', level=2)
table(['Context case', 'Expected behavior'], [
    ('Owner + All branches', 'Aggregate every authorized branch plus business-level records; do not silently pick one branch'),
    ('Owner + selected branch', 'Filter all KPIs, leads, inbox, training, assets, credits display, and team lists consistently'),
    ('Branch manager', 'Lock business/branch context to assignments; hide business/branch creation even if URL is entered manually'),
    ('Employee', 'Show only permitted pages and assigned/eligible records'),
    ('No valid membership', 'Return 403 or context recovery page; never render a blank dashboard'),
], [1.85, 4.95])

doc.add_heading('3.3 RBAC enforcement pattern', level=2)
bullet('Use permissions table + role mappings + business/branch overrides + user overrides as the authoritative access graph.')
bullet('Each page needs view permission; each button/action separately needs create, update, delete, assign, publish, download, purchase, or configure permission.')
bullet('Blade uses @can or the existing permission-gate component only for presentation. Policies/middleware must enforce the same permission server-side.')
bullet('Cache effective permissions per user/business/branch; invalidate on role, membership, or override changes.')

doc.add_heading('3.4 Shared UI system', level=2)
bullet('Create one responsive authenticated layout with logo, credit balance, notification count, business selector, branch selector, global navigation, and logout.')
bullet('Reuse Blade components: page-header, data-table, filter-drawer, status-badge, empty-state, modal, activity-timeline, permission-gate, KPI card.')
bullet('Define loading, empty, unauthorized, validation, provider failure, queued, processing, completed, and retry states for every asynchronous screen.')
bullet('Default light theme; keyboard navigation, visible focus, labels, table responsiveness, and WCAG contrast are required.')

phase('Phase 0 - Audit, contract freeze, and delivery scaffolding',
      'Establish a safe parity baseline before functional changes.',
      ['Feature inventory matching every Flutter route to a web route/view.', 'Clickable parity matrix with status: working, static, partial, broken, missing.', 'Shared web layout and navigation prototype.'],
      ['Snapshot current schema and seed/master data.', 'Record business/branch scoping for every domain table.', 'Document current permission codes and role defaults.'],
      ['Freeze existing API v1 response contracts.', 'Add services/actions only when controllers contain duplicated rules.', 'Create web feature-test helpers for owner, manager, employee, and super-admin.'],
      ['Run route:list and classify every /admin and /api/v1 endpoint.', 'Exercise existing Blade pages and record static placeholders/500s.', 'Build module parity checklist from app routes.', 'Add CI jobs for PHPUnit, Pint, Blade compilation, route cache, and frontend assets.', 'Create staging fixtures covering multiple businesses and branches.'],
      ['No route-cache error.', 'Every page has an owner and target phase.', 'Baseline tests pass and production behavior remains unchanged.'], '3-5 working days')

phase('Phase 1 - Authentication, onboarding, and session security',
      'Deliver reliable browser registration/login while preserving app OTP and 2FA behavior.',
      ['Email/mobile login and OTP verification.', 'Registration with either email OTP or mobile OTP mandatory.', 'Organization onboarding and completion.', '2FA QR setup, verification, disable, recovery flow.', 'Active session/device list and revoke.'],
      ['Reuse users, otp_requests, registration_profiles, user_sessions, user_devices.', 'Rate-limit OTP and verification; hash or securely store OTP material.', 'Do not expose SMS/API credentials to Blade or JavaScript.'],
      ['Reuse authentication/account domain services behind both API and Web controllers.', 'Use Laravel session authentication for browser pages.', 'Create Web actions only for redirects/forms; avoid new public APIs.'],
      ['Align FormRequest validation with app API.', 'Implement PRG redirects and resumable onboarding state.', 'Add mandatory second challenge when 2FA is enabled.', 'Record device/session metadata and last activity.', 'Add success/failure mail/SMS observability without logging secrets.'],
      ['Registration works with either verified channel.', 'OTP resend/throttling and 2FA tests pass.', 'Login cannot bypass the second challenge.', 'Session revocation immediately blocks the revoked session.'], '5-7 working days')

phase('Phase 2 - Application shell, context, dashboard, and navigation',
      'Prevent blank dashboards and establish consistent business/branch-aware navigation.',
      ['Owner, branch-manager, and employee dashboards.', 'Business and branch selectors where authorized.', 'Dynamic credits and unread notification badges.', 'Responsive side/top navigation and logout.'],
      ['Aggregate from actual leads, WhatsApp, generation, credits, team, and notification data.', 'All-branches is a first-class aggregate context.', 'Role-appropriate navigation generated from effective permissions.'],
      ['Create DashboardQueryService shared by API and Web.', 'Web controller composes a dashboard ViewModel.', 'No API change unless missing aggregate fields are needed by app too.'],
      ['Normalize active business and branch in session.', 'Create role-aware dashboard resolver.', 'Implement KPI/date-range/filter queries.', 'Add explicit empty states and context-recovery state.', 'Add caching keyed by user + business + branch + date range.'],
      ['Known multi-business user sees correct all-branch totals.', 'Switching branch updates every widget consistently.', 'Unauthorized modules never appear and direct URL returns 403.'], '5-8 working days')

phase('Phase 3 - Business, branches, team invitations, and RBAC',
      'Bring all tenant administration and per-action access control to web.',
      ['Business profile, address, social links, working hours, settings.', 'Branch list/create/edit/details/team/performance.', 'Employee list, invitation, invitation acceptance, detail/edit.', 'Roles, permissions, custom roles, user overrides.'],
      ['Reuse businesses, branches, memberships, invitations, roles, permissions, overrides.', 'System roles remain fixed; custom roles are scoped by business or branch.', 'Branch code is generated server-side in DN001 format.'],
      ['Reuse Business, Branch, Employee, Role services/API semantics.', 'Web controllers own form rendering; domain Actions own mutations.', 'New API only if app also lacks a required permission/invitation capability.'],
      ['Replace static role/branch lists with scoped queries.', 'Apply field limits and validation for member invitations.', 'Send invitation mail and show pending/accepted/expired states.', 'Enforce owner-only business creation.', 'Build permission matrix editor with transactional updates.'],
      ['Invitation acceptance produces login-ready membership.', 'Manager cannot add business/branch.', 'Button-level and endpoint-level permission tests agree.'], '8-12 working days')

phase('Phase 4 - Leads CRM and dashboard integration',
      'Implement a completely database-driven web CRM matching app behavior.',
      ['Lead list/cards, search and business/branch filters.', 'Add/edit/detail, AI score, assignment, remarks, activity, follow-ups.', 'Won, Not Interested, Rejected terminal states.', 'Chat-derived lead information and hot-lead escalation.'],
      ['Reuse leads, activities, remarks, assignments, followups, statuses, sources, tags, custom fields.', 'Eligible employees must be dynamically calculated for selected scope.', 'Closed leads hide further close/status actions.'],
      ['Reuse Lead domain services and existing API contracts.', 'Extract assignment/status/convert rules from API controllers if necessary.', 'Create dedicated Web actions for form submissions and modal partials.'],
      ['Connect list filters and pagination.', 'Build detail view tabs/cards from complete lead payload.', 'Wire assign, remark, activity, follow-up, convert, reject actions.', 'Integrate conversation-derived fields and provenance.', 'Refresh dashboard aggregates after mutations.'],
      ['No static employee or activity data.', 'Remark domain validation errors are field-specific.', 'Terminal lead actions are idempotent and hidden after closure.'], '8-12 working days')

phase('Phase 5 - WhatsApp connections, inbox, media, and AI reply',
      'Deliver business/branch-scoped WhatsApp operations with persistent history and responsive chat.',
      ['Account list and QR connection by business or optional branch.', 'Inbox filters, dynamic unread count, instant search.', 'Conversation view, text/image/document send, preview and download.', 'AI auto-reply settings, human takeover, escalation.'],
      ['Reuse WhatsApp accounts, contacts, conversations, messages, reads, webhook events, takeovers.', 'Disconnecting an account must not delete conversation history.', 'Only messages after connection cutover are imported when configured.'],
      ['Reuse Evolution/provider services and WhatsApp API endpoints.', 'Use Laravel Reverb/WebSocket events with polling fallback.', 'New Web endpoints may return Blade partial/JSON for incremental messages.'],
      ['Implement QR session lifecycle and status updates.', 'Build inbox query with scope/account/filter/search/pagination.', 'Broadcast incoming/sent/status/media-ready events.', 'Resolve media through authenticated proxy or signed URL.', 'Pass relevant image/document context to approved AI vision/document pipeline.', 'Apply positive safety handling and transfer sample requests to human lead owner.'],
      ['Messages arrive without hard page refresh or scroll jump.', 'Images/documents open and download.', 'Unread count matches server state.', 'AI never claims to be AI or promises unavailable human actions.'], '10-15 working days')

phase('Phase 6 - AI training, knowledge base, business Q&A, and catalog',
      'Create a practical, free training workflow and dynamic business knowledge system.',
      ['Training scope, guided chat, percentage/readiness, history/edit answer.', 'PDF/DOCX upload, extraction status, knowledge sources/chunks.', 'Business Q&A with business/branch filters and AI suggestions.', 'Product catalog list, filters, add/edit/delete.'],
      ['Reuse training sessions/answers/questions, knowledge documents/chunks/sources, Q&A, catalog products.', 'Eight mandatory business-specific questions before completion; subsequent questions optional.', 'Training consumes zero customer credits.'],
      ['Reuse AI training/catalog services and APIs.', 'Long document processing runs as queued jobs.', 'Create web upload/status endpoints where multipart browser UX requires them.'],
      ['Generate questions from selected business/branch context.', 'Preserve answer language: English, Hindi, or Hinglish.', 'Keep chat anchored to latest message without full reload.', 'Add speech-to-text using browser capability with typed fallback.', 'Parse, chunk, embed, and audit uploaded documents.', 'Calculate readiness and accuracy from real coverage/evaluation data.'],
      ['No Dhanode platform content leaks into client business questions.', 'Training history is editable with audit trail and re-index.', 'Unsupported/unsafe documents fail clearly without corrupting training.'], '10-15 working days')

phase('Phase 7 - Image generation, collections, and scheduling',
      'Match app image generation using the same models, prompts, credits, jobs, and libraries.',
      ['Business/branch selection, owned ambassador choice, style, aspect ratio, dynamic model.', 'Prompt validation and enhancement.', 'Queued generation with progress and resilient completion.', 'Pinterest-style Library, preview, copy, download, next/previous.', 'Single/daily/weekly scheduling with date range and auto-prompt.'],
      ['Models and per-generation credits load from active database configuration.', 'Credits never go below zero; reserve then settle/refund transactionally.', 'Store input, enhanced prompt, provider request/response, tokens, cost, timing, model, style, asset.'],
      ['Call the exact shared generation service/API used by Flutter.', 'Browser initiates a job and subscribes/polls status; it must not wait for provider completion.', 'Scheduler invokes the same job command as manual generation.'],
      ['Build model/style/ambassador option endpoints or server view model.', 'Validate and enhance prompt with client business/training data only.', 'Lock selected style and selected ambassador references.', 'Implement credit reservation/idempotency.', 'Broadcast progress and completion notification.', 'Build cached, lazy-loaded gallery and detailed preview.'],
      ['Provider timeout does not show failure if background job is still running.', 'Selected style/ambassador/model appear in result metadata.', 'Download works and details scroll fully.', 'Scheduled assets appear in the same user library.'], '10-15 working days')

phase('Phase 8 - Video Generator and AI Motion Studio',
      'Provide two distinct video experiences while sharing the media job infrastructure.',
      ['Existing AI Video Generator preserved.', 'Separate AI Motion Studio based on the richer motion workflow.', 'Source image selection from user image library.', 'Aspect ratio, model, duration, prompt enhancement, progress, preview/play/download.', 'Single and recurring schedules.'],
      ['Reuse ai_generations, generated_assets, scheduled_jobs, audits, model/rate configuration.', 'Store thumbnails/posters and playable media URLs.', 'Business owner and permitted branch manager access through RBAC.'],
      ['Reuse shared generation API/service used by app.', 'Create provider adapter for Veo/Seedance-equivalent models configured in DB/env.', 'Use queued orchestration and callback/poll provider status.'],
      ['Separate routes, views, and navigation for Video Generator and Motion Studio.', 'Create robust source-image picker.', 'Enhance cinematic prompt without changing user intent.', 'Generate and persist thumbnail.', 'Provide HTML5 inline playback and download.', 'Reuse scheduler and notification pipeline.'],
      ['Motion Studio is not a renamed Video Generator.', 'Videos play inside supported browsers and have thumbnails.', 'A scheduled run is idempotent and visible in library/history.'], '10-15 working days')

phase('Phase 9 - Brand Ambassador marketplace',
      'Create a web e-commerce experience for previewing, purchasing, and using digital ambassadors.',
      ['Available marketplace, attractive full-image cards, image zoom, video playback.', 'Ambassador detail and credit purchase confirmation.', 'Owned collection separated from available products.', 'Owned-only dropdown in image/video generation.'],
      ['Reuse ambassadors and subscriptions/ownership tables.', 'Purchased or sold single-license ambassadors do not reappear as available.', 'Price, exclusivity, availability, media, and monthly terms come from DB.'],
      ['Reuse purchase/credit domain action and generation reference logic.', 'Web controller produces marketplace/detail ViewModels.', 'No direct purchase from listing; preview precedes purchase.'],
      ['Implement inventory query and cache stable media metadata.', 'Build detail gallery with zoom/video controls.', 'Reserve credits and atomically create ownership.', 'Invalidate marketplace cache after purchase.', 'Enforce owned reference in generation backend.'],
      ['Concurrent purchase cannot oversell.', 'Wrong/random face is rejected or retried when identity lock fails.', 'Previously purchased item appears only under Owned.'], '5-8 working days')

phase('Phase 10 - Meta connection, campaigns, ads, insights, and leads',
      'Bring the four-step Meta Ads workflow and connected-account management to web.',
      ['One-time Facebook connection, connected state, disconnect.', 'Dynamic ad accounts, pages, catalogs, products.', 'Four-step campaign/ad-set/creative/review flow.', 'Publish, performance dashboard, lead forms and lead ingestion.'],
      ['Reuse social accounts, OAuth states, ad accounts/campaigns/sets/ads/creatives/insights/leads.', 'Audience, budget, copy, destination, catalog, and schedule remain editable and stored.', 'Tokens are encrypted and never rendered to browser.'],
      ['Reuse MarketingController domain services and callback.', 'Web routes handle OAuth redirect/session state.', 'Graph sync/publish runs through jobs with retry and error records.'],
      ['Configure exact redirect URI and state/PKCE protection.', 'Build connection and asset sync views.', 'Implement step persistence/draft resume.', 'Validate budget/audience at server boundary.', 'Publish idempotently and sync insights/leads.', 'Display actionable provider errors.'],
      ['No manual Ad Account ID when connected data is available.', 'Draft survives navigation.', 'Published IDs and statuses reconcile with Meta.', 'Webhook lead creates/updates CRM record once.'], '12-18 working days')

phase('Phase 11 - Billing, subscriptions, credits, notifications, and support',
      'Complete the operational self-service layer with server-authoritative balances.',
      ['Plans, comparison, subscription, invoices.', 'Credit wallet, branch usage, packs, orders and ledger.', 'Notifications list, unread/read-all, preferences.', 'Profile/security placeholders or live actions according to approved scope.', 'Support tickets and product training bookings.'],
      ['Reuse plans, subscriptions, credit wallets/transactions/rate cards/reservations/orders/invoices.', 'One credit = configured commercial value; provider cost remains internal.', 'Notification count is always queried, never hardcoded.'],
      ['Reuse Billing, Notification, Support APIs/services.', 'Direct no-gateway credit purchase must be explicitly authorized/audited and not masquerade as paid settlement.', 'Web push is optional and separate from mobile push tokens.'],
      ['Connect every Blade card/list to DB.', 'Implement transactional credit mutation and idempotency.', 'Add read and read-all behavior.', 'Build support attachments/messages.', 'Make non-delivered settings explicitly show Coming Soon if that remains product decision.'],
      ['No negative credit balance under concurrency.', 'Ledger explains every debit/credit/reservation/refund.', 'Unread badge updates after read-all.', 'Invoice/download authorization is tenant-safe.'], '7-10 working days')

phase('Phase 12 - Super-admin operations',
      'Stabilize the separate platform control plane without leaking tenant access.',
      ['Platform dashboard, businesses/users/status controls.', 'Roles, model/provider/rate control, AI operations.', 'Credits, plans, revenue, audits, queues, scheduler, WhatsApp/Meta health.', 'Support and incident operations.'],
      ['Separate super-admin guard and roles.', 'All privileged mutations write immutable audit logs.', 'Provider keys remain encrypted and masked.'],
      ['Use dedicated Web\\SuperAdmin controllers.', 'Call platform services, never tenant Web controllers.', 'Expose no platform endpoint through ordinary business middleware.'],
      ['Fix dashboard query failures and add health-safe fallbacks.', 'Implement searchable/paginated directories.', 'Add feature flags and model/rate configuration validation.', 'Add queue/scheduler/provider health probes.', 'Add explicit confirmation and reason for destructive/financial actions.'],
      ['Ordinary users cannot access any platform route.', 'Every mutation records actor, target, before/after, reason, IP, and timestamp.', 'Dashboard degrades with warnings instead of HTTP 500.'], '10-15 working days')

phase('Phase 13 - Hardening, performance, observability, and launch',
      'Prove parity, preserve production behavior, and launch safely.',
      ['Cross-browser responsive QA.', 'Accessibility and error-state audit.', 'Operational dashboards and runbooks.'],
      ['Production-like anonymized fixtures.', 'Retention rules for AI payloads, WhatsApp media, audit logs, and exports.', 'Backup/restore drill before migrations.'],
      ['No contract-breaking API changes.', 'Feature flags for high-risk modules.', 'Blue/green or reversible deployment with database compatibility window.'],
      ['Run full PHPUnit feature suite and app API regression suite.', 'Load-test dashboard, inbox, gallery, and lead search.', 'Test queues, scheduler, WebSocket reconnect, provider failover, and credit concurrency.', 'Security-test tenant isolation, IDOR, CSRF, XSS, file upload, OAuth, rate limits.', 'Deploy to staging, UAT by role, then production canary.', 'Monitor errors, queue age, provider latency, job success, and credit reconciliation.'],
      ['Zero critical tenant-isolation/security defects.', 'All P0/P1 parity items accepted.', 'Rollback and incident response tested.', 'Production KPIs stable through launch window.'], '7-12 working days')

doc.add_heading('4. API reuse and controller creation matrix', level=1)
table(['Situation', 'Preferred implementation', 'New API?'], [
    ('Server-rendered list/detail', 'Web controller calls query service/repository and returns Blade ViewModel', 'No'),
    ('Browser form mutation matching app', 'Web controller validates, authorizes, calls shared Action used by API', 'No'),
    ('Highly interactive filter/search', 'JSON sub-route or existing API with session/Sanctum auth', 'Usually no'),
    ('Long AI/media/provider operation', 'Create job/status resource, queue job, broadcast/poll progress', 'Only if current API lacks job semantics'),
    ('Bulk admin operation', 'Dedicated Web action + Action class; versioned API only if app needs it', 'Maybe'),
    ('New feature required on app and web', 'Shared service + API v1 extension or v2 + Web integration', 'Yes'),
    ('Provider callback/webhook', 'Public signed/verified webhook route with idempotency', 'Yes, non-browser'),
], [1.7, 4.15, 0.95], 8.4)

doc.add_heading('5. Recommended Laravel folder structure', level=1)
for x in [
    'app/Http/Controllers/Web/BusinessAdmin/{Domain}Controller.php - page and form orchestration',
    'app/Http/Controllers/Api/V1/{Domain}Controller.php - stable app JSON contract',
    'app/Actions/{Domain}/{VerbNoun}.php - transactional business operation',
    'app/Services/{Domain}/... - provider integration and reusable orchestration',
    'app/Queries/{Domain}/... - tenant-safe reporting/list queries',
    'app/ViewModels/{Domain}/... - deliberate Blade payloads',
    'app/Policies/... and app/Http/Middleware/... - authorization/context enforcement',
    'app/Jobs/... + app/Events/... - asynchronous execution and live updates',
    'resources/views/admin/{domain}/... - pages and partials',
    'tests/Feature/Web/{Domain}/... and tests/Feature/Api/V1/{Domain}/... - parity/security tests',
]: bullet(x)

doc.add_heading('6. Test plan required in every phase', level=1)
table(['Test layer', 'Minimum coverage'], [
    ('Unit', 'Actions, cost calculation, status transitions, permission resolution, prompt policy, provider adapters'),
    ('Feature - Web', 'Session auth, CSRF, validation, redirects, Blade data, 403/404, tenant and branch isolation'),
    ('Feature - API', 'Existing response contracts, Sanctum, validation, idempotency, backward compatibility'),
    ('Queue/job', 'Retry, timeout, duplicate delivery, failure refund/release, notification and audit output'),
    ('Browser/E2E', 'Critical flows: login, context switch, lead, WhatsApp, training, generation, Meta connect, credits'),
    ('Security', 'IDOR, upload type/size, XSS, OAuth state, webhook signature, secret masking, rate limits'),
    ('Performance', 'P95 response/queue latency, pagination, N+1 detection, WebSocket fan-out, media delivery'),
], [1.35, 5.45])

doc.add_heading('7. Definition of Done for each web feature', level=1)
for x in [
    'Matches the app business outcome and uses real database data; no demo/static counts, people, branches, models, plans, or messages.',
    'Works for owner, branch manager, employee, and denied user according to database RBAC.',
    'Works in All branches, one branch, business-level, empty data, disconnected provider, and low-credit states.',
    'Uses a shared service/action for any rule also used by the API.',
    'Has validation, authorization, audit logging, loading/empty/error/retry states, and idempotency where needed.',
    'Has automated tests and no regression in existing app API contracts.',
    'Responsive on mobile browser, tablet, and desktop; keyboard accessible and visually consistent.',
    'Documented route, controller, service, permission, tables, background jobs, and operational metrics.',
]: bullet(x)

doc.add_heading('8. Suggested delivery sequence and milestones', level=1)
table(['Milestone', 'Included phases', 'Outcome'], [
    ('M1 Foundation', '0-3', 'Secure login, stable shell/context/dashboard, tenant setup, team/RBAC'),
    ('M2 Revenue Operations', '4-6', 'Leads, WhatsApp, AI training/Q&A/catalog fully dynamic'),
    ('M3 Creative Suite', '7-9', 'Image/video/motion generation, schedules, libraries, ambassadors'),
    ('M4 Marketing & Monetization', '10-11', 'Meta Ads, credits, subscriptions, notifications, support'),
    ('M5 Platform & Launch', '12-13', 'Super-admin, hardening, UAT, production rollout'),
], [1.45, 1.35, 4.0])
callout('Planning range', 'With one strong Laravel developer plus part-time QA/UI support, plan approximately 20-28 weeks. With two backend/web developers, one frontend/Blade specialist, and QA, phases can overlap and a controlled release is realistic in roughly 12-18 weeks. Estimates must be re-baselined after Phase 0 because many Blade screens already exist but their functional completeness varies.')

doc.add_heading('9. First 10 implementation tickets', level=1)
for x in [
    'Create the authoritative app-to-web parity matrix from Flutter routes and current Blade routes.',
    'Introduce shared ActiveTenantContext and test owner all-branches, branch-manager lock, and invalid membership.',
    'Build permission-driven navigation and server-side policy coverage.',
    'Refactor dashboard aggregation into a shared query service and eliminate blank-state failures.',
    'Replace all static unread/credit badges in the layout.',
    'Connect lead list/detail/assignment/activity/remarks to dynamic services and terminal statuses.',
    'Implement WebSocket inbox updates, authenticated media preview/download, and persistent history.',
    'Make AI training questions business-specific, free, language-consistent, editable, and document-aware.',
    'Convert image/video generation to job-first status flows with credit reservation and progress.',
    'Complete UAT fixtures and automated role/tenant isolation suite before exposing the next module.',
]: number(x)

doc.add_heading('10. Final architecture guardrails', level=1)
for x in [
    'Do not query by user ID alone when business or branch ownership is required.',
    'Do not trust business_id, branch_id, price, credits, model cost, role, or status from hidden browser fields.',
    'Do not call third-party AI/Meta/WhatsApp providers synchronously from a long browser request.',
    'Do not deduct credits without idempotency, reservation, and failure settlement.',
    'Do not store provider secrets or full sensitive payloads unencrypted; define retention/redaction policy.',
    'Do not make app-breaking response changes to existing API v1 endpoints for web convenience.',
    'Do not duplicate a domain rule across API controller, Web controller, job, and command.',
    'Do not mark parity complete until owner, branch manager, employee, empty state, and failure state are tested.',
]: bullet(x)

doc.add_paragraph()
end = doc.add_paragraph('END OF ROADMAP')
end.alignment = WD_ALIGN_PARAGRAPH.CENTER
end.runs[0].bold = True; end.runs[0].font.color.rgb = RGBColor.from_string(BLUE)

OUT.parent.mkdir(parents=True, exist_ok=True)
doc.save(OUT)
print(OUT.resolve())
