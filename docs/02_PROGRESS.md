# 100Acres — Project Progress Report

**Project:** 100Acres — Real Estate Property Marketplace (all-India)
**Stack:** Laravel 12 (REST API, Sanctum) · React 19 + Vite + Bootstrap 5 · MySQL
**Last updated:** 2026-11-26
**Location of code:** `backend/` (Laravel API) · `frontend/` (React SPA) · `docs/` (planning documents)

---

## 1. Overall Status

| Phase | Status |
|---|---|
| Step 1 — SRS & planning documents | ✅ Complete |
| Sprint 0 — Setup, contracts, theming | ✅ Complete |
| Sprint 1 — Auth, roles, migrations, seeders | ✅ Complete |
| Sprint 3 — 10-step property wizard | ✅ Complete |
| Sprint 4 — Moderation & public catalog | ✅ Complete |
| Sprint 5 — Search, filters, sorting | ✅ Complete |
| Sprint 6 — Engagement (saved, enquiries, visits, notifications, dashboards) | ✅ Complete |
| Sprint 7 — Admin depth (users, masters, bulk actions, reports, exports) | ✅ Complete |
| Sprint 8 — SEO (sitemap, JSON-LD, meta injection), hardening | ✅ Complete |
| All-India expansion (states → districts → localities) | ✅ Complete |
| UX overhaul — 5-section posting wizard, header/footer on all pages | ✅ Complete |
| Phase 2 — Payments (Razorpay ready + mock flow), OTP adapter, email verification | ✅ Complete |
| Phase 2 remaining — live Razorpay keys, SMS provider, real mail server | ⏳ Config-only |

Everything listed as complete has been **verified by automated browser tests with 0 console errors and 0 failed network requests** unless noted otherwise.

---

## 2. Step 1 — Planning & SRS (`docs/01_SRS.md`)

Complete Software Requirements Specification delivered before any code, covering all 12 requested documents in one file:

1. Full SRS (purpose, scope, definitions, out-of-scope, assumptions)
2. Functional requirements for all **19 modules** with priority tags (M/S/C)
3. **12 non-functional requirements** (performance, security, DPDP privacy, SEO, i18n-readiness…)
4. **User roles & permission matrix** (Guest / Buyer / Owner / Agent-Builder / Admin)
5. Complete **website sitemap** (public, dashboards, admin)
6. **6 user workflow/process flows** (posting, enquiry, visit, moderation, registration, saved-listing lifecycle)
7. **System architecture** (SPA ↔ REST ↔ MySQL, decision table)
8. Folder structures for both codebases
9. **Database ERD + table-level schema**
10. **API module list** (18 modules, endpoint-by-endpoint)
11. **Development roadmap** (Sprint 0–8 with dependency graph)
12. **Risks, conflicts & recommendations** (e.g. resolved: "Residential/Commercial Rent" are intents, not categories; builders modeled as agent-tier users; relevance sort defined)

---

## 3. Backend (`backend/`) — Laravel 12 REST API

### 3.1 Database (MySQL `100acres`)

| Group | Tables |
|---|---|
| Core | `users` (role, mobile, org, RERA, privacy flags), Sanctum `personal_access_tokens`, `sessions` |
| Locations (all-India) | `states` (36), `districts` (~730), `localities` (935+), `pincodes`, legacy `cities` |
| Taxonomy | `property_groups` (3), `property_categories` (13, with JSON `spec_field_config`), `amenities` (34, group-tagged) |
| Properties | `properties` (~70 columns: specs, pricing, workflow status, contact, geo, fulltext + composite indexes, soft-deletes), `property_media`, `property_amenity_values` |
| Engagement | `enquiries`, `site_visits`, `saved_properties`, `property_views` (deduped), `moderation_logs` (audit), `reports` |
| Notifications | `notifications` (Laravel DB channel) |
| Phase-2 reserved | `plans`, `subscriptions`, `payments` (created now, no destructive migration later) |

### 3.2 API `/api/v1` — all working & smoke-tested

| Module | Endpoints |
|---|---|
| **Auth** | register (role-validated, terms accepted) · login · logout · me · forgot/reset password — Sanctum tokens, rate-limited |
| **Profile** | show · update · change password · revoke all sessions |
| **Master data** | states · districts (`?state_id=`) · cities · localities (`?district_id=`) · groups · categories · amenities |
| **Property wizard** | create draft → `PUT steps/{1..10}` (per-step FormRequest validation) → submit (blocks on missing data / no photo / duplicate) |
| **Property CRUD** | `GET /my/properties` (status filter) · update (approved edits → auto re-moderation) · delete draft · mark sold/rented/inactive/reactivate (state machine) |
| **Search (public)** | intent tabs (buy/rent/pg/commercial) · state/district/locality/city filters · budget, BHK, area, furnishing, age, facing, construction status, posted-by, amenities (AND) · fulltext keyword · 5 sorts · pagination · **only `approved` listings ever visible** (query-scope enforced) |
| **Public details** | SEO URL `/api/v1/properties/{city}/{slug}-{id}` with 301 stale-slug redirect · view tracking (deduped per session/day) · similar properties |
| **Saved** | list · save · unsave |
| **Enquiries** | create (honeypot + validation, self-enquiry blocked) · buyer list · advertiser inbox · status flow (new→contacted→closed→spam) |
| **Site visits** | request (date rules: tomorrow…60 days) · both inboxes · confirm/reschedule/decline/complete/cancel (requesters may only cancel) |
| **Notifications** | list · mark read · mark all read |
| **Dashboards** | role-aware stats (advertiser KPIs vs buyer KPIs) · admin stats |
| **Admin — moderation** | pending queue · approve / reject (reason + reason codes) · **bulk actions** (approve/reject/deactivate/feature, ≤100 items) · feature toggle · deactivate · audit log |
| **Admin — others** | users (role change, activate/deactivate) · masters CRUD (states/districts/localities/categories/amenities) · abuse-report queue with takedown · CSV exports (listings/users/enquiries) |

**Cross-cutting:**
- Uniform envelope `{ success, message, data, meta?, errors? }` via `ApiResponse` trait
- RBAC: `role:` middleware + `PropertyPolicy` (object-level) + SPA guards
- Rate limiting (120/min API), throttled auth
- Enums for all vocabularies (Role, PropertyStatus, TransactionType, ListingType, Furnishing, Facing, AgeBand, AreaUnit, RentPeriod, OwnershipType, EnquiryStatus, VisitStatus, MediaType)

### 3.3 Services & background jobs

| Service | What it does |
|---|---|
| `PropertyWizardService` | 10-step state machine, auto title+slug generation (`3 BHK Apartment / Flat for Sale in Kazipet, Warangal (Urban)`), listing-type derivation, duplicate-listing heuristic (same mobile + locality + ±10% price → blocked) |
| `SearchService` | All filters/sorts, public scope |
| `MediaService` | Upload pipeline: MIME sniffing, size caps (4 MB image / 50 MB video), **WebP variants** (thumb 400 / card 800 / detail 1600), variant cleanup; nightly **orphan cleanup** |
| Scheduler | Nightly orphan-media removal · nightly 90-day listing expiry with owner notification |

### 3.4 SEO (served by Laravel)

- `/sitemap.xml` — 45+ URLs (intents, state/district combos, live listings)
- Server-rendered meta shell: property & home routes inject `<title>`, description, canonical, OpenGraph and **JSON-LD `RealEstateListing`** into the SPA HTML
- Built SPA is emitted to `backend/public/spa/` and deep-link fallback serves it

### 3.5 Seeders

| Seeder | Contents |
|---|---|
| `RoleAndAdminSeeder` | admin@100acres.test / owner@ / agent@ / buyer@ (passwords `Admin@12345` / `Owner@12345` / `Agent@12345` / `Buyer@12345`) |
| `IndiaLocationSeeder` | 36 states, ~730 districts (from bundled dataset), 935+ localities incl. real localities for 50+ major cities; duplicate district slugs disambiguated by state |
| `GroupCategorySeeder` | 3 groups, 13 categories with per-category spec-field metadata, 34 amenities |
| `DemoPropertySeeder` | 14 properties across 7 states, all categories & statuses, with generated placeholder images |

---

## 4. Frontend (`frontend/`) — React 19 SPA

### 4.1 Infrastructure
- Axios client with token injection, error normalization, 401 auto-logout
- `AuthContext` (login/register/logout, role helpers)
- Vite dev proxy (`/api`, `/storage` → Laravel) + production build into `backend/public/spa/`
- Custom **blue & white theme** (`index.css`): hero, search card, property cards, badges, wizard stepper, stat cards, gallery

### 4.2 Pages & components

| Area | What exists |
|---|---|
| **Layout** | PublicLayout (navbar with intent links, role-aware buttons, notifications bell, footer), DashboardLayout, AdminLayout (sidebar: overview/moderation/users/masters/reports/exports) |
| **Home** | Hero with intent tabs + **cascading State → District** search, browse-by-type tiles, featured & newly-listed cards, post-property CTA |
| **Search** | Filter sidebar (State → District cascade, budget, BHK, sort), result cards, pagination |
| **Property card** | Cover image, price (₹ L/Cr formatting), specs, featured/verified badges, save toggle, views count |
| **Details** | Gallery with thumbnails, price block, specs grid, amenities, description, advertiser card (RERA/org shown), show-number, enquiry form, site-visit request, **report this listing**, similar properties, JSON-LD-ready |
| **Auth** | Login, Register with role tiles (buyer/owner/agent) + agent org field, field-level API errors |
| **Post-property wizard** | 10 steps with visual stepper, server-persisted drafts, category-aware spec fields, multi-photo/video upload with previews, amenity checkboxes, contact step with hide-number option, preview & submit |
| **Owner/Agent dashboard** | KPI cards (active/pending/drafts/views/enquiries/visits), my-properties table with status filters and mark sold/rented/reactivate, enquiries inbox with status buttons, visits inbox with confirm/decline |
| **Buyer dashboard** | Stats, saved properties (with remove), my enquiries, my visits |
| **Admin** | Overview KPIs + users-by-role; **Moderation** (queue with checkboxes, detail review, single + bulk approve/reject with reason); **Users** (role change, activate/deactivate, search); **Masters** (categories/amenities/cities/localities CRUD tabs); **Reports** (takedown/dismiss); **Exports** (3 CSV downloads) |
| **Notifications** | Paged list, mark read/all-read |
| **Profile** | Edit personal + advertiser fields, privacy toggle, change password, log out all devices |

---

## 5. All-India Expansion (latest milestone)

| Level | Count | Source |
|---|---|---|
| States/UTs | 36 | Bundled dataset (`storage/india_states_districts.json`) |
| Districts | ~730 | Same, with cross-state duplicate slugs disambiguated (e.g. `bilaspur-chhattisgarh`) |
| Localities | 935+ | Real localities for 50+ major cities + generic "Central {district}" fallback everywhere |

- Location model: **State → District → Locality** everywhere (DB FKs, API, wizard, filters, admin)
- Verified in browser: Telangana → 32 districts; Karnataka → 31 districts → Bengaluru (Urban) → 12 localities; all-India buy search returns listings from 7 states

---

## 6. Verification Performed

| Method | Coverage |
|---|---|
| API smoke tests (scripted) | register → wizard steps 1–9 → submit-block-without-image (422) → admin approve → buyer save + enquiry → owner inbox → filtered/sorted searches → dashboards |
| Browser automation (headless Chromium, screenshots reviewed) | Home render + images, search results, property details, admin login → dashboards, full 10-step wizard submit, moderation approve, notifications, profile, all-India cascades — **0 console errors, 0 failed requests** |
| Manual checks | sitemap.xml contents, JSON-LD/canonical injection, WebP variant generation, storage symlink & .htaccess restored after a Vite outDir mishap (now isolated to `public/spa/`) |

---

## 7. Test Credentials

| Role | Email | Password |
|---|---|---|
| Admin | admin@100acres.test | Admin@12345 |
| Owner | owner@100acres.test | Owner@12345 |
| Agent | agent@100acres.test | Agent@12345 |
| Buyer | buyer@100acres.test | Buyer@12345 |

---

## 8. How to Run

```powershell
# 1. Database (MySQL on 127.0.0.1, root, no password)
cd backend
php artisan migrate:fresh --seed

# 2. Serve API + built SPA (one origin, SEO meta included)
php artisan serve            # → http://127.0.0.1:8000

# 3a. Development SPA with hot reload
cd ..\frontend ; npm run dev # → http://localhost:5173 (proxies /api to :8000)

# 3b. Rebuild production SPA into Laravel
npm run build
```

---

## 9. Known Gaps / Next Steps

| Item | Notes |
|---|---|
| ~~Real PIN codes~~ ✅ | 9,480+ localities with real PINs + lat/lng imported (India-Post dataset) |
| ~~District SEO landing pages~~ ✅ | `/in/{state}/{district}` pages live, in sitemap, JSON-LD tagged |
| ~~Email verification~~ ✅ | Signed-URL verification on register; posting gated until verified |
| ~~Mobile OTP~~ ✅ | `OtpService` adapter (log provider for dev, Msg91 stub for prod); verify UI in Profile |
| ~~Payments (Phase 2)~~ ✅ | 4 seeded plans, Razorpay order/verify/webhook flow, mock checkout when keys absent, `/plans` page with payment history |
| ~~Agent analytics~~ ✅ | `/dashboard?tab=analytics` — views/enquiries/visits bars per listing |
| ~~Image watermarking~~ ✅ | `WatermarkService` + `WATERMARK_PHOTOS=true` flag (stamps contact number) |
| ~~Bulk locality import~~ ✅ | Admin → Masters → Localities CSV import (`district_id,name,slug,pincode`) |
| Live Razorpay keys | Add `RAZORPAY_KEY_ID`/`RAZORPAY_KEY_SECRET` to `.env` — mock mode runs until then |
| SMS provider account | Set `OTP_PROVIDER=msg91` + credentials when ready |
| Real SMTP | Mail notifications currently use the `log` mailer locally |

---

## 10. Late Milestone — UX Overhaul & Phase 2 (details)

### Header & footer everywhere
Dashboard (`/dashboard`) and Admin (`/admin/*`) now render **inside PublicLayout** — the site navbar and footer are visible on every page; the admin sidebar became a sticky card within the page flow.

### Posting wizard redesign (10 API steps → 5 sections)
Sections: **Basics** (txn + type) → **Location** (State→District→Locality) → **Details & Price** → **Photos & Amenities** → **Description & Contact → Submit**. Highlights:
- Horizontal icon progress bar with checkmarks
- Live "Your listing so far" summary sidebar (replaces the old preview step)
- Card-style choice tiles, amenity chips, dashed upload dropzone with per-photo remove + auto cover badge
- Digit-only mobile/PIN inputs, spinner feedback, disabled Continue with helper hint
- Header/footer always visible; scroll-to-top on section change

### Phase 2 features
| Feature | Where |
|---|---|
| Plans & pricing | `/plans` (nav footer link; "Upgrade Plan" button in owner dashboard) |
| Subscription APIs | `GET /plans`, `GET /my/subscription`, `POST /subscriptions`, `POST /subscriptions/confirm`, `POST /payments/webhook` (signature-verified) |
| Free plan | Activates instantly without payment |
| Mock checkout | Clearly labelled dev-mode confirm dialog when Razorpay keys are absent |
| Email verification | Signed URL (24h), resend from wizard banner & Profile, `/login?verified=1` redirect |
| Posting gate | `GET /auth/posting-eligibility` + server-side 403 on submit until verified |
| Mobile OTP | `POST /auth/mobile/send-otp` & `/verify` (hashed, 10-min TTL, cache-backed); verify card in Profile |

### API correctness fixes shipped with this milestone
- `submit()` requires `district_id` (not city) and derives legacy `city_id` for SEO URLs
- Admin masters moved to explicit `masters/{resource}` routes (apiResource didn't forward the segment)
- Production SPA uses **same-origin** `/api/v1` (`.env.production`), eliminating hardcoded-host 404s
- Added `Plan`/`Subscription`/`Payment` models + `User::subscriptions()`
