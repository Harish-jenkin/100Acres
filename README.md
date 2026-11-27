# 100Acres — Real Estate Property Marketplace

**100Acres** is a full-featured, all-India real estate property marketplace (inspired in spirit by portals such as 99acres.com) built as a **two-sided marketplace**:

- **Supply side** — Property *Owners, Agents and Builders* publish listings through a moderated, multi-step posting wizard.
- **Demand side** — *Buyers/Tenants* browse, search, shortlist, enquire and book site visits — **no login required** for browsing approved listings.
- **Control plane** — An *Admin* panel moderates every listing before it goes public, manages taxonomy (states/districts/localities, categories, amenities), users, abuse reports and CSV exports.

---

## Table of Contents

1. [Tech Stack](#tech-stack)
2. [Architecture & Project Structure](#architecture--project-structure)
3. [Feature Overview](#feature-overview)
4. [Backend (Laravel 12 REST API)](#backend-laravel-12-rest-api)
5. [Frontend (React 19 SPA)](#frontend-react-19-spa)
6. [Database](#database)
7. [SEO](#seo)
8. [Payments (Phase 2)](#payments-phase-2)
9. [Security & Cross-Cutting Concerns](#security--cross-cutting-concerns)
10. [Getting Started (How to Run)](#getting-started-how-to-run)
11. [Test Credentials](#test-credentials)
12. [Verification & Testing](#verification--testing)
13. [Known Gaps / Next Steps](#known-gaps--next-steps)
14. [Documentation](#documentation)

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | **Laravel 12** (PHP ≥ 8.2) — REST API, Sanctum token auth |
| Database | **MySQL / MariaDB** (database name: `100acres`) |
| Frontend | **React 19** + **Vite 8** + **Bootstrap 5** (no jQuery), Axios, React Router 7 |
| Images | Intervention Image — WebP variants (thumb 400 / card 800 / detail 1600), optional watermarking |
| Payments | Razorpay (order / verify / signature-verified webhook; mock checkout when keys absent) |
| Email | Laravel notifications (SMTP in prod, `log` mailer locally), signed-URL email verification |
| OTP | Pluggable `OtpService` adapter (log provider for dev, Msg91 stub for prod) |
| Dev environment | XAMPP 8.2.4 (Apache + PHP + MySQL) on Windows |

---

## Architecture & Project Structure

```
100acres/
├── backend/     # Laravel 12 — REST API (/api/v1), media pipeline, SEO, scheduler
│   ├── app/Http/Controllers/Api/V1/     # API controllers (incl. Admin/ namespace)
│   ├── app/Services/                    # Wizard, Search, Media, EmailDelivery, Watermark, OTP
│   ├── app/Models/                      # Eloquent models (properties, enquiries, visits, plans…)
│   ├── app/Notifications/               # DB + mail notifications (verify, status, enquiry, visit)
│   ├── app/Jobs/                        # Queued jobs (SendNotificationEmail)
│   ├── database/migrations/             # All schema (users, locations, properties, phase-2 tables)
│   ├── database/seeders/                # Admin/roles, India locations, categories, demo properties
│   ├── resources/views/emails/          # Branded HTML email templates
│   ├── routes/api.php                   # All API routes (v1)
│   ├── public/spa/                      # Built React SPA emitted here (same-origin serving)
│   └── tests/Feature/                   # PHPUnit feature tests
├── frontend/    # React 19 SPA (Vite) — dev proxy to Laravel, build output → backend/public/spa
│   └── src/
│       ├── api/                         # Axios client (token injection, 401 auto-logout)
│       ├── components/                  # layout/, common/, property/
│       └── features/                    # auth/, dashboards/, post-property/, property/, admin/
├── docs/        # 01_SRS.md (full requirements spec) · 02_PROGRESS.md (progress report)
└── README.md
```

**Request flow:** React SPA → Axios → Laravel REST API (`/api/v1`) → MySQL. In production the built SPA is served **same-origin** by Laravel (`backend/public/spa/`), so there is no CORS/hardcoded-host issue; SEO meta is injected server-side into the SPA HTML.

---

## Feature Overview

### Public (Guest — no account needed)
- Hero search with **Buy / Rent / PG / Commercial** intent tabs and **cascading State → District → Locality** filters
- All-India location data: **36 states/UTs, ~730 districts, 9,480+ localities with real PIN codes + lat/lng**
- Filter sidebar: budget, BHK, area, furnishing, property age, facing, construction status, posted-by, amenities (AND-combined), fulltext keyword search
- 5 sort options, pagination; **only `approved` listings are ever visible** (enforced via query scope)
- Property details: gallery, ₹ Lakh/Crore formatted pricing, category-aware specs, amenities, advertiser card (RERA/agency shown), show-number, enquiry form, site-visit request, report-listing, similar properties
- SEO URLs: `/properties/{city}/{slug}-{id}` with **301 redirect on stale slugs**; district landing pages `/in/{state}/{district}`

### Registered Users
| Role | Capabilities |
|---|---|
| **Buyer/Tenant** | Saved properties, my enquiries, my visit requests, notifications, KPI dashboard |
| **Owner / Agent / Builder** | 10-step posting wizard (server-persisted drafts), my-properties with status filters and mark sold/rented/inactive/reactivate, enquiries inbox, visits inbox, KPIs + agent analytics (views/enquiries/visits bars), subscription & plans |
| **Admin** | Moderation queue (approve/reject with reason codes, **bulk actions ≤ 100 items**), feature toggle, deactivate, audit log, users management (role change, activate/deactivate), masters CRUD (states/districts/localities/categories/amenities), bulk locality CSV import, abuse-report takedown, CSV exports (listings/users/enquiries), platform KPIs |

### Key Workflows
1. **Posting** — register → verify email (signed URL, 24 h) → 5-section wizard (Basics → Location → Details & Price → Photos & Amenities → Description & Contact) → submit → admin approval → public.
2. **Enquiry** — buyer submits (honeypot + validation, self-enquiry blocked) → advertiser inbox → status flow *new → contacted → closed → spam* → notifications to both sides.
3. **Site visits** — request (date rules: tomorrow…+60 days) → advertiser confirms / reschedules / declines / completes; requester may cancel.
4. **Moderation** — approved edits auto re-moderate; duplicate-listing heuristic blocks same mobile + locality + ±10 % price.

---

## Backend (Laravel 12 REST API)

Base URL: `/api/v1` — uniform envelope `{ success, message, data, meta?, errors? }` via an `ApiResponse` trait.

### Endpoint map (see `backend/routes/api.php`)

| Module | Endpoints |
|---|---|
| **Auth** | `register`, `login`, `logout`, `me`, `forgot-password`, `reset-password`, `verify-email/{id}/{hash}` (signed), `resend-verification`, `posting-eligibility`, `mobile/send-otp`, `mobile/verify` |
| **Profile** | `GET/PUT profile`, `PUT profile/password`, `DELETE profile/sessions` (revoke all devices) |
| **Master data** | `states`, `cities`, `districts?state_id=`, `localities?district_id=`, `groups`, `categories`, `amenities` |
| **Public catalog** | `properties/search`, `properties/{id}/similar`, `properties/{id}/view` (deduped per session/day), `properties/{property}/reports`, SEO detail `properties/{citySlug}/{slugAndId}` |
| **Property wizard** (owner/agent) | create draft → `PUT steps/{1..10}` (per-step FormRequest validation) → `submit` (blocks on missing data / no photo / duplicate) |
| **Property CRUD** | `GET my/properties`, show/update/delete, `status` change (state machine: sold / rented / inactive / reactivate) |
| **Media** | upload / delete / attach — MIME sniffing, 4 MB image / 50 MB video caps, WebP variants, orphan cleanup |
| **Saved** | list, save, unsave |
| **Enquiries** | create, `my/enquiries`, `advertiser/enquiries`, status update |
| **Site visits** | request, `my/visits`, `advertiser/visits`, status update |
| **Notifications** | list, mark read, mark all read |
| **Dashboards** | `dashboard/stats` (role-aware), `dashboard/agent-analytics`, `admin/stats` |
| **Billing (Phase 2)** | `GET plans`, `GET my/subscription`, `POST subscriptions`, `POST subscriptions/confirm`, `POST payments/webhook` (signature-verified) |
| **Admin** | moderation (approve/reject/feature/deactivate/bulk-action), moderation-logs, reports queue, `exports/{type}` (listings/users/enquiries), users CRUD, `masters/{resource}` CRUD, `localities/bulk-import` |

### Services & background jobs

| Service | Responsibility |
|---|---|
| `PropertyWizardService` | 10-step state machine, auto title + slug generation (*"3 BHK Apartment / Flat for Sale in Kazipet, Warangal (Urban)"*), listing-type derivation, duplicate heuristic |
| `SearchService` | All filters/sorts, public-scope enforcement |
| `MediaService` | Upload pipeline, WebP variants, variant cleanup |
| `EmailDeliveryService` | Transactional email delivery + delivery log (`email_deliveries` table, public tracking endpoint) |
| `WatermarkService` | Optional photo watermark stamping the contact number (`WATERMARK_PHOTOS=true`) |
| `OtpService` | Mobile OTP adapter (hashed, 10-min TTL, cache-backed) |
| Scheduler | Nightly orphan-media removal · nightly 90-day listing expiry with owner notification |

### Seeders

| Seeder | Contents |
|---|---|
| `RoleAndAdminSeeder` | Demo accounts for all 4 roles (see [Test Credentials](#test-credentials)) |
| `IndiaLocationSeeder` | 36 states, ~730 districts, 9,480+ localities with PIN codes & coordinates |
| `GroupCategorySeeder` | 3 property groups, 13 categories (with per-category JSON spec-field config), 34 amenities |
| `DemoPropertySeeder` | 14 demo properties across 7 states, all categories & statuses, with generated placeholder images |
| `PlanSeeder` | 4 subscription plans for the billing module |

---

## Frontend (React 19 SPA)

### Infrastructure
- Axios client: token injection, error normalization, 401 auto-logout
- `AuthContext`: login / register / logout, role helpers
- Vite dev proxy (`/api`, `/storage` → Laravel at `:8000`); production build emitted to `backend/public/spa/` (same-origin)
- Custom **blue & white theme** (`src/index.css`): hero, search card, property cards, badges, wizard stepper, stat cards, gallery

### Pages & components

| Area | What's included |
|---|---|
| **Layout** | `PublicLayout` (navbar with intent links, role-aware buttons, notifications bell, footer — shown on *every* page including dashboards and admin), `DashboardLayout`, `AdminLayout` (sidebar: overview / moderation / users / masters / reports / exports) |
| **Home** | Hero with intent tabs + cascading State → District search, browse-by-type tiles, featured & newly-listed cards, post-property CTA |
| **Search** | Filter sidebar, result cards, pagination |
| **Property card** | Cover image, ₹ L/Cr price, specs, featured/verified badges, save toggle, view count |
| **Details** | Gallery with thumbnails, price block, specs grid, amenities, advertiser card, show-number, enquiry form, visit modal, report listing, similar properties |
| **Auth** | Login, Register with role tiles (buyer/owner/agent) + agent org field, field-level API errors |
| **Post-property wizard** | 5 sections, horizontal icon progress bar with checkmarks, live *"Your listing so far"* summary sidebar, card-style choice tiles, amenity chips, dashed upload dropzone with per-photo remove + auto cover badge, digit-only inputs, server-persisted drafts |
| **Owner/Agent dashboard** | KPI cards, my-properties table with status filters and mark sold/rented/reactivate, enquiries inbox, visits inbox, analytics tab |
| **Buyer dashboard** | Stats, saved properties, my enquiries, my visits |
| **Admin** | Overview KPIs + users-by-role; Moderation (queue with checkboxes, detail review, single + bulk approve/reject); Users; Masters (tabs + CSV locality import); Reports; Exports |
| **Plans** | `/plans` pricing page with mock/live Razorpay checkout and payment history |
| **Profile** | Personal + advertiser fields, privacy toggle, change password, mobile OTP verification card, log out all devices |

---

## Database

MySQL `100acres`. Key table groups:

| Group | Tables |
|---|---|
| Core | `users` (role, mobile, org, RERA, privacy flags), `personal_access_tokens` (Sanctum), `sessions` |
| Locations (all-India) | `states` (36), `districts` (~730), `localities` (9,480+ with PINs/lat-lng), `pincodes`, legacy `cities` |
| Taxonomy | `property_groups` (3), `property_categories` (13, JSON `spec_field_config`), `amenities` (34) |
| Properties | `properties` (~70 columns: specs, pricing, workflow status, contact, geo, fulltext + composite indexes, soft deletes), `property_media`, `property_amenity_values` |
| Engagement | `enquiries`, `site_visits`, `saved_properties`, `property_views` (deduped), `moderation_logs` (audit), `reports` |
| Notifications | `notifications` (Laravel DB channel), `email_deliveries` |
| Billing (Phase 2 reserved) | `plans`, `subscriptions`, `payments` |

All vocabularies (Role, PropertyStatus, TransactionType, ListingType, Furnishing, Facing, AgeBand, AreaUnit, RentPeriod, OwnershipType, EnquiryStatus, VisitStatus, MediaType) are backed by **PHP enums**.

---

## SEO

- `/sitemap.xml` — 45+ URLs (intent combos, state/district landing pages, live listings)
- Server-rendered meta shell: property & home routes inject `<title>`, description, canonical, OpenGraph and **JSON-LD `RealEstateListing`** into the SPA HTML
- Slug-based property URLs with 301 redirect on stale slugs; district landing pages `/in/{state}/{district}`

---

## Payments (Phase 2)

- 4 seeded plans; **Free plan activates instantly without payment**
- Razorpay order → checkout → verify → **signature-verified webhook**
- **Mock checkout**: a clearly-labelled dev-mode confirm dialog runs when `RAZORPAY_KEY_ID` / `RAZORPAY_KEY_SECRET` are absent — the flow is live once real keys are added to `.env`

---

## Security & Cross-Cutting Concerns

- **RBAC**: `role:` middleware + `PropertyPolicy` (object-level) + SPA route guards
- **Rate limiting**: 120/min API-wide, throttled auth endpoints
- **Validation**: per-step FormRequests in the wizard, strict MIME/size media validation (uploads are never served raw/unvalidated)
- **Email verification** is enforced server-side (403 on submit) until the signed-URL verification is done
- **OTP**: hashed, 10-minute TTL, cache-backed
- **Audit trail**: `moderation_logs` for every admin action
- **Honeypot + validation** on public enquiry forms; self-enquiry blocked
- **Privacy flags** on user profile control advertiser contact visibility
- BCrypt 12 rounds; sessions & cache & queue on database drivers

---

## Getting Started (How to Run)

Prerequisites: PHP ≥ 8.2, Composer, MySQL (XAMPP), Node ≥ 20.

```powershell
# 1. Database — migrate + seed (MySQL on 127.0.0.1, root, no password, db: 100acres)
cd backend
php artisan migrate:fresh --seed

# 2. Serve the API + built SPA (one origin, SEO meta included)
php artisan serve          # → http://127.0.0.1:8000

# 3a. Development SPA with hot reload
cd ..\frontend
npm install
npm run dev                # → http://localhost:5173 (proxies /api to :8000)

# 3b. Production build of the SPA into Laravel
npm run build              # output → backend/public/spa/
```

Optional env flags (`.env`): `WATERMARK_PHOTOS=true` (stamp contact number on photos), `RAZORPAY_KEY_ID` / `RAZORPAY_KEY_SECRET` (live payments), `OTP_PROVIDER=msg91` + credentials (real SMS), SMTP credentials for real email.

---

## Test Credentials

| Role | Email | Password |
|---|---|---|
| Admin | `admin@100acres.test` | `Admin@12345` |
| Owner | `owner@100acres.test` | `Owner@12345` |
| Agent | `agent@100acres.test` | `Agent@12345` |
| Buyer | `buyer@100acres.test` | `Buyer@12345` |

---

## Verification & Testing

| Method | Coverage |
|---|---|
| **API smoke tests** (scripted) | register → wizard steps → submit-block-without-image (422) → admin approve → buyer save + enquiry → owner inbox → filtered/sorted searches → dashboards |
| **PHPUnit feature tests** (`backend/tests/Feature/`) | owner property management, email verification resend, and more |
| **Browser automation** (headless Chromium) | Home render, search, details, admin flows, full wizard submit, moderation, notifications, profile, all-India cascades — **0 console errors, 0 failed requests** |
| Manual checks | sitemap contents, JSON-LD/canonical injection, WebP variants, storage symlink |

---

## Known Gaps / Next Steps

| Item | Status |
|---|---|
| Live Razorpay keys | ⏳ Add `RAZORPAY_KEY_ID`/`RAZORPAY_KEY_SECRET` to `.env` — mock mode runs until then |
| SMS provider account | ⏳ Set `OTP_PROVIDER=msg91` + credentials when ready |
| Real SMTP mail server | ⏳ Local dev currently uses the `log` mailer |
| Mobile native apps | Phase 3 — REST API is already mobile-ready |

---

## Documentation

- [`docs/01_SRS.md`](docs/01_SRS.md) — full Software Requirements Specification: 19 functional modules, 12 non-functional requirements, roles & permission matrix, sitemap, workflow diagrams, architecture, ERD, API module list, roadmap, risks.
- [`docs/02_PROGRESS.md`](docs/02_PROGRESS.md) — detailed progress report per sprint, endpoint map, seeders, verification log.
