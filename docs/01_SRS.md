# 100ACRES — Software Requirements Specification (SRS)

**Project:** 100Acres — Real Estate Property Marketplace (Warangal & Hanamkonda, Telangana, India)
**Version:** 1.0 (Planning Phase — Step 1)
**Status:** Draft — awaiting client approval before Step 2 (design & scaffolding of features)
**Date:** 2026-11-25

---

## 1. Introduction

### 1.1 Purpose
This document specifies the functional and non-functional requirements, system architecture, data model, API surface, workflows and development roadmap for **100Acres**, a professional real estate property marketplace inspired in spirit by portals such as 99acres.com. It is the single source of truth for Step 1 of the project. **No code is produced in this step.**

### 1.2 Scope
The platform enables **owners, agents and builders** to publish property listings through a moderated multi-step posting workflow, and lets **buyers/tenants** search, view, shortlist and contact advertisers. It launches for **Warangal & Hanamkonda, Telangana**, and is architected to expand to other Indian cities (multi-city data model from day one).

### 1.3 Definitions & Acronyms
| Term | Meaning |
|---|---|
| SRS | Software Requirements Specification |
| Listing / Property | A single advertised real-estate unit |
| Advertiser | Owner, Agent or Builder user who posts a property |
| BHK | Bedroom-Hall-Kitchen configuration |
| PG | Paying Guest accommodation |
| RBAC | Role-Based Access Control |
| SPA | Single-Page Application (React) |
| API | REST API served by Laravel |
| Sanctioned Area | Built-up/plot area approved per records |

### 1.4 References
- 99acres.com (as design/UX inspiration only — **no copyrighted branding, logos or assets will be copied**).
- Laravel 12, React 19, Bootstrap 5.3 official documentation.

### 1.5 Out of scope (explicitly deferred)
- Online payments & subscription billing (Phase 2 — schema hooks only).
- Mobile native apps (Phase 3 — REST API is mobile-ready).
- MLS / broker network integration, loan calculators with lender APIs.
- Automated valuation / price-trend analytics.

---

## 2. Overall Description

### 2.1 Product Perspective
A classic **two-sided marketplace**:
- **Supply side:** Owners/Agents/Builders posting properties (gated, moderated).
- **Demand side:** Buyers/tenants searching public inventory (open, no login required).
- **Control plane:** Admin moderates content, manages taxonomy and users.

Client-SPA + API: the React SPA in `frontend/` consumes the REST API of the Laravel app in `backend/`. Both already exist as project skeletons (Laravel 12 / PHP 8.2; React 19 + Vite).

### 2.2 Product Functions (high level)
1. Public browsing & search of approved properties (no login).
2. Registration/login with role selection; Sanctum token auth.
3. Multi-step property posting (12 steps) with drafts.
4. Category-aware property specifications (different fields per category).
5. Photo/video uploads, amenities, contact details.
6. Admin approval/rejection with reasons.
7. Enquiries, site-visit requests, saved properties, notifications.
8. Role-specific dashboards (Owner, Agent, Buyer, Admin).
9. Future: subscription plans & payment management.

### 2.3 User Classes & Characteristics
| Class | Description | Tech assumption |
|---|---|---|
| Guest | Unauthenticated visitor; browse/search/view details, submit enquiry | Consumer-grade; mobile-heavy in Tier-2 cities → mobile-first responsive UI |
| Buyer / Tenant | Registered demand-side user; saved properties, enquiries, visit requests, dashboard | Same |
| Property Owner | Individual selling/renting own property | Low digital literacy expected → simplified posting wizard |
| Agent | Professional posting on behalf of owners; higher posting limits | Desktop + mobile |
| Builder | Posts projects with multiple units (modeled as Agent-tier user with `builder` organization) | Desktop |
| Admin | Platform staff; moderation, taxonomy, users, reports | Desktop |

### 2.4 Operating Environment
- **Server:** Apache (XAMPP 8.2.4 present locally) or Nginx; PHP ≥ 8.2; MySQL 8 / MariaDB; Composer; Node ≥ 20 + Vite for the SPA build.
- **Client:** Modern evergreen browsers (Chrome, Edge, Firefox, Safari iOS/Android), responsive down to 360px width.
- **Dev OS:** Windows (project currently under `c:\xampp8.2.4\htdocs\100acres`).

### 2.5 Design & Implementation Constraints
- REST API only; no server-side Blade rendering for app pages (Blade used only for API scaffolding).
- Sanctum SPA/token authentication.
- Bootstrap 5 (no jQuery), Axios for HTTP.
- All media stored via Laravel file storage (`storage/app/public` + public disk symlink); strict MIME/size validation; **no unvalidated user uploads executed/served raw**.
- SEO-friendly property URLs (`/property/{city-slug}/{slug}-{id}`) — implemented via SPA meta-injection + Laravel-served canonical meta or SSR-lite route for crawlers (see §9, R-07).
- MySQL as sole datastore in Phase 1.

### 2.6 Assumptions & Dependencies
1. Project operates initially in a single region (Warangal + Hanamkonda); city table seeded with these two.
2. Listings are free during Phase 1; subscription monetization comes later but the schema reserves `plan_id`/`subscription_id` FKs.
3. Admin moderates every listing before it goes public (mandatory pre-publish review).
4. Contact details of advertisers may be shown publicly only after admin approval (configurable flag).
5. Email/SMS: email notifications in Phase 1; SMS/WhatsApp integration later (adapter interface reserved).
6. INR currency, Indian number formats, `India/Kolkata` timezone.

---

## 3. Functional Requirements (by module)

> ID convention: `FR-<module#>.<seq>`. Priority: **M** = Must (Phase 1), **S** = Should (Phase 1), **C** = Could (Phase 2+).

### Module 1 — Homepage
- **FR-1.1 (M)** Homepage displays: hero search bar (Buy/Rent/PG/Commercial tabs), city quick links (Warangal, Hanamkonda), featured/newly-listed approved properties, property-type browse tiles, "Post your property" CTA, trust/why-us section, popular localities, footer with SEO links.
- **FR-1.2 (M)** Search bar performs keyword + locality autocomplete and redirects to search results with filters applied.
- **FR-1.3 (S)** Featured properties = listings flagged `is_featured` (admin-set; free flag in Phase 1, paid later).
- **FR-1.4 (C)** Locality landing pages with SEO content (e.g., "Flats for sale in Hanamkonda").

### Module 2 — Registration & Authentication
- **FR-2.1 (M)** Registration collects: full name, email, mobile (verified via OTP or deferred — see §12 R-02), password, role (**Buyer/Tenant**, **Owner**, **Agent**), and terms acceptance. Agents additionally provide agency name.
- **FR-2.2 (M)** Login via email+password; token issued via Laravel Sanctum. Rate-limited. Passwords hashed (bcrypt), password reset via email OTP/link.
- **FR-2.3 (M)** Logout revokes the current token; "logout all devices" revokes all.
- **FR-2.4 (S)** Mobile OTP verification (adapter-based, provider later). Unverified mobile accounts cannot publish listings.
- **FR-2.5 (M)** Role is chosen at registration and stored on the user; role changes require admin action (except Buyer→Owner self-upgrade request).
- **FR-2.6 (M)** Guest users can browse/search/view approved properties without any account (only enquiry/saving/posting require auth).
- **FR-2.7 (M)** Email verification enforced before posting a listing.

### Module 3 — User Profile Management
- **FR-3.1 (M)** Profile: name, email, mobile, photo, about, city; Owners/Agents/Builders also manage contact display name & advertiser phone shown on listings.
- **FR-3.2 (M)** Change password; manage active sessions/devices.
- **FR-3.3 (S)** Agents/Builders: logo, RERA ID, years in business, service areas.
- **FR-3.4 (M)** Account deactivation (soft, reversible) by user; full deletion only by admin (data-retention rule §4 NF-8).

### Module 4 — Property Posting (12-step wizard)
- **FR-4.1 (M)** Wizard steps exactly as specified:
  1. Transaction type: Sell / Rent / PG.
  2. Property category (from §5 taxonomy; filtered by transaction type — e.g., PG shows only PG/Co-living).
  3. Location: state → city → locality → project/society (optional) → PIN code. City/locality from seeded master data; free-text project name.
  4. Specifications — **category-dependent** (see §5.3 matrix): BHK, bedrooms, bathrooms, balconies, total & built-up/plot area + unit (sq.ft/sq.yd/acres), floor / total floors, furnishing (Unfurnished/Semi/Fully), age of property (New/0-1/1-5/5-10/10+ yrs), facing (N/S/E/W/NE/…), parking (open/covered + count), plus commercial fields (cabin count, conference room, washrooms, power backup KVA, entrance width) and PG fields (meals included, sharing type, gender restriction).
  5. Pricing: expected price / rent (INR), rent period (monthly/quarterly/yearly), price negotiable flag, security deposit (rent/PG), maintenance charges, price-per-sq-ft auto-derived, booking amount. PG: per-bed monthly rent.
  6. Media upload: up to 15 photos (JPG/PNG/WebP, ≤ 4 MB each), up to 1 video (MP4/WebM, ≤ 50 MB), drag-drop reorder, cover-photo selection, server-side MIME sniffing + image re-encode; mandatory ≥ 1 photo to submit.
  7. Amenities: multi-select from amenity master list, amenity availability depends on category group (residential vs commercial vs PG).
  8. Description: free text (min 30, max 4000 chars), guided prompts ("Describe the project, locality highlights…").
  9. Advertiser contact: name, mobile, alternate mobile, email, best time to call; "hide my number, show via portal" toggle.
  10. Preview full listing; actions: **Save as Draft** (any step), **Submit for Approval**.
  11. Admin reviews → Approve / Reject with reason (rejection email + dashboard notification; user may edit & resubmit).
  12. Approved listing goes public, appears in search, gets SEO URL, and enters the notification pipeline.
- **FR-4.2 (M)** Drafts auto-saved server-side per completed step; resumable; multiple drafts allowed.
- **FR-4.3 (M)** Edit of approved listing creates a new **moderation-pending revision**; public version remains until new version approved (no down-time, no vandalized public data).
- **FR-4.4 (M)** Owner/Agent/Builder can mark listing as **Sold/Rented/Deactivated**; it disappears from search but stays in dashboard.
- **FR-4.5 (M)** Validation server-side for every step (Laravel Form Requests), mirrored client-side; per-step API endpoints return field-level errors.
- **FR-4.6 (S)** Duplicate-listing heuristic (same mobile + same coordinates/plot area) warns the poster.

### Module 5 — Property Category Management (Admin)
- **FR-5.1 (M)** Admin CRUD for categories & sub-categories (Residential/Commercial/Rental groups → 15 types listed in §5), with active flag, sort order, icon.
- **FR-5.2 (M)** Each category defines which specification fields, amenity groups and pricing fields apply (metadata-driven forms; see §5.3).
- **FR-5.3 (M)** Category-specific slugs used in SEO URLs.

### Module 6 — Property Location Management
- **FR-6.1 (M)** Master data: States → Cities → Localities (Admin CRUD, seeded with Telangana → Warangal, Hanamkonda + their localities, e.g. Kazipet, Subedari, Doctor's Colony, Madikonda, Naim Nagar, Hanamkonda Chowrasta, JP Nagar, 7th Street area, and extendable).
- **FR-6.2 (M)** PIN code mapping per locality (may be many-to-many where a locality spans PINs).
- **FR-6.3 (S)** Latitude/longitude per locality/project; map-picker when creating listing; map view on details page (Leaflet + OpenStreetMap — no paid Google key required).
- **FR-6.4 (M)** Listing stores denormalized city/locality IDs + slug for fast filtering and URL generation.

### Module 7 — Property Image & Video Uploads
- **FR-7.1 (M)** Chunk-free direct upload endpoint returning media IDs; media attached to the listing at submission (orphan cleanup job).
- **FR-7.2 (M)** Generated variants: thumbnail (400px), card (800px), detail (1600px), watermark optional (admin config).
- **FR-7.3 (M)** Video: stored on disk, played via HTML5 player; poster frame auto-generated.
- **FR-7.4 (M)** Max counts & sizes enforced server-side; images re-encoded to strip metadata; video MIME verified (finfo) not just extension.
- **FR-7.5 (S)** Alt-text per image (SEO + a11y).

### Module 8 — Property Search & Filters
- **FR-8.1 (M)** Top-level intent tabs: **Buy / Rent / PG / Commercial** (Buy→residential+plot sale types; Rent→residential+commercial rent; PG→PG; Commercial→all commercial).
- **FR-8.2 (M)** Filters: city, locality (multi), category, min/max budget, BHK (multi), area min/max, furnishing, construction status (New/Resale/Under Construction), age band, posted-by (Owner/Agent/Builder), amenities (multi, AND semantics optional), availability, facing, verified-only.
- **FR-8.3 (M)** Sorting: Relevance (weighted score), Newest, Price ↑, Price ↓; plus Area ↓ (S).
- **FR-8.4 (M)** Cursor/offset pagination (20/page) with `meta`+`links` JSON (Laravel API resources).
- **FR-8.5 (M)** Only `approved` + `active` + `available` listings are publicly searchable; drafts/pending/rejected/sold are hidden from public queries (enforced at query scope level, not just UI).
- **FR-8.6 (S)** Autocomplete: locality, project, city suggest-as-you-type.
- **FR-8.7 (C)** Geo-radius and "properties near me".

### Module 9 — Property Details Page
- **FR-9.1 (M)** Shows: gallery with lightbox & video, price block, key specs grid, amenities, description, locality & map, advertiser card (Owner/Agent/Builder badge, RERA if agent), posted date, property ID, report-listing link, similar properties (same category + locality ±budget band), recent-viewed (client-side).
- **FR-9.2 (M)** Contact actions: **Show number** (click-to-reveal, tracked), **Enquire form**, **Request site visit**; guests are prompted to login/register before submitting (progressive auth).
- **FR-9.3 (M)** SEO URL: `/property/{city-slug}/{type-slug}-{title-slug}-{id}` (e.g. `/property/warangal/3-bhk-apartment-for-sale-in-kazipet-1234`), 301-redirect from plain URL, canonical tag, OpenGraph tags, JSON-LD `RealEstateListing` schema.
- **FR-9.4 (M)** View counter (deduped per session/day) feeding popularity signals.
- **FR-9.5 (M)** Sold/rented listings show status banner instead of contact CTAs.

### Module 10 — Saved Properties (Shortlist)
- **FR-10.1 (M)** Authenticated buyer can save/unsave any property; heart toggle on cards & details.
- **FR-10.2 (M)** Saved list in buyer dashboard with status changes ("a saved property got sold/price-changed" → notification).

### Module 11 — Customer Enquiries
- **FR-11.1 (M)** Enquiry form: name, mobile, email, message, preferred contact time; anti-spam (rate limit per user/IP + honeypot).
- **FR-11.2 (M)** Advertiser sees enquiries in dashboard with contact details; statuses: New / Contacted / Closed / Spam.
- **FR-11.3 (M)** Email notification to advertiser; dashboard notification to both parties.
- **FR-11.4 (M)** Admin can view all enquiries and mark spam/abuse.

### Module 12 — Site Visit Requests
- **FR-12.1 (M)** Buyer picks preferred date (≥ tomorrow, ≤ 60 days) + time slot + message; property must be active.
- **FR-12.2 (M)** Advertiser confirms/reschedules/declines; status flow: Pending → Confirmed/Rescheduled/Declined → Completed/Cancelled (both parties cancel with reason).
- **FR-12.3 (M)** Notifications (email + in-app) on each transition; calendar-ready summary text (ICS attach = S).

### Module 13 — Owner Dashboard
- **FR-13.1 (M)** Overview KPIs: active listings, pending, drafts, total views, enquiries (new), visit requests.
- **FR-13.2 (M)** My Properties: filter by status (draft/pending/approved/rejected/sold/rented/inactive); edit, resubmit, mark sold/rented, delete draft, view detail.
- **FR-13.3 (M)** Enquiries & Visit requests tabs with status actions.
- **FR-13.4 (M)** Profile & settings (Module 3).

### Module 14 — Agent Dashboard
- Owner dashboard **plus**:
- **FR-14.1 (M)** Bulk posting entry points; "post on behalf of owner" contact mode.
- **FR-14.2 (S)** Performance analytics: views/enquiries per listing over time; lead funnel (views → enquiries → visits).
- **FR-14.3 (S)** Team/secondary users (Phase 2).
- **FR-14.4 (M)** Agency profile with RERA ID (displayed publicly).

### Module 15 — Buyer / Tenant Dashboard
- **FR-15.1 (M)** Saved properties; my enquiries (threaded status); my visit requests; recommended properties (based on viewed/saved signals — heuristic in Phase 1); profile.

### Module 16 — Admin Dashboard
- **FR-16.1 (M)** KPIs: total/pending/approved/rejected listings, users by role, new today, views, enquiries, visits, spam rate.
- **FR-16.2 (M)** Moderation queue: list pending submissions with full preview; Approve / Reject(reason) / Request-changes; bulk actions; moderation audit log.
- **FR-16.3 (M)** All-properties manager (search, filter, force-deactivate/feature).
- **FR-16.4 (M)** User manager (view, verify mobile, deactivate, role change, impersonation-free).
- **FR-16.5 (M)** Category, amenity, locality, city masters management (Modules 5–6).
- **FR-16.6 (M)** Reports/exports (CSV): listings, users, enquiries.
- **FR-16.7 (M)** Reported listings queue with takedown.
- **FR-16.8 (S)** Notification templates editor; site settings (contact display policy, upload limits, featured pricing placeholder).

### Module 17 — Property Approval & Rejection
- **FR-17.1 (M)** States: `draft → pending → approved → (sold|rented|inactive)`, with `rejected` and `changes_requested` terminal-resubmit states. State machine enforced in model + policy.
- **FR-17.2 (M)** Rejection requires reason (free text + admin reason codes: incomplete info, poor images, wrong category, price unrealistic, duplicate, prohibited content).
- **FR-17.3 (M)** SLA display: "moderated within 24 hours" promise.
- **FR-17.4 (M)** All transitions emit notifications and are logged (who/when/what).

### Module 18 — Notifications
- **FR-18.1 (M)** In-app notification center (bell icon, unread count, mark-read).
- **FR-18.2 (M)** Email on: registration, verification, listing submitted/approved/rejected, new enquiry, visit status change, price/sold updates of saved properties.
- **FR-18.3 (S)** Digest option; SMS/WhatsApp adapter interface reserved (Phase 2).
- **FR-18.4 (M)** All notifications stored in `notifications` table (DB channel) for auditability.

### Module 19 — Subscription & Payment (Future Phase)
- **FR-19.1 (C)** Plans (e.g., free / silver / gold) limiting listings per month, featured slots, validity, contact-unlock credits.
- **FR-19.2 (C)** Razorpay integration (India-native), webhook-driven activation, invoice records.
- **FR-19.3 (C)** Payment history in dashboard; admin plan manager.
- Schema prepared with `plans`, `subscriptions`, `payments` entities and nullable FKs in Phase 1 so no destructive migration later.

---

## 4. Non-Functional Requirements

| ID | Requirement |
|---|---|
| NF-1 **Performance** | API p95 < 500 ms for search (20 rows) on shared XAMPP-grade hardware; homepage TTI < 3 s on 4G; images served as WebP variants; SPA code-split by route. |
| NF-2 **Scalability** | Stateless API; searchable fields indexed (composite indexes on `status, city_id, category_id, price, bhk`); pagination mandatory on all list endpoints; design supports 100k listings without schema change. |
| NF-3 **Security** | Sanctum token auth; RBAC via policies+middleware; server-side validation on every write; CSRF-safe (token API); file upload hardening (§FR-7.4); SQLi-safe via Eloquent; XSS-safe via React escaping + sanitizing rich text; rate limiting on auth, enquiry, upload endpoints; admin actions audit-logged; secrets in `.env`, never in VCS. |
| NF-4 **Privacy** | Phone-number masking option; advertiser consent for public display; user data export/delete on request (India DPDP Act readiness). |
| NF-5 **Reliability** | DB transactions for multi-step submits; media orphan cleanup scheduled job; daily DB backup policy documented. |
| NF-6 **Usability** | Mobile-first responsive (360px–1920px); wizard progress indicator & resume; accessibility: semantic HTML, alt text, WCAG AA contrast with the blue/white theme. |
| NF-7 **Compatibility** | Chrome/Edge/Firefox/Safari current-1 versions; iOS Safari ≥ 15; Android Chrome ≥ 100. |
| NF-8 **Maintainability** | PSR-12 + Pint; API Resources for consistent response envelopes; Form Requests for validation; service layer for workflows; seeders for all master data; React: feature-folders + reusable components; both codebases under git. |
| NF-9 **Internationalization-ready** | All strings via lang keys; INR/₹ and Indian digit grouping; `Asia/Kolkata` timezone; future Telugu/Hindi UI strings. |
| NF-10 **Auditability** | `moderation_logs`, notification history, enquiry/visit status timelines. |
| NF-11 **SEO** | Clean URLs, canonical, meta title/description per page, sitemap.xml (properties, localities), robots.txt, JSON-LD structured data. |
| NF-12 **Portability** | One-command local setup documented (migrate --seed); config via `.env`; no hardcoded host names. |

---

## 5. Property Category Taxonomy

### 5.1 Groups & Types
**Residential (sell/rent):** Apartment/Flat · Independent House · Villa · Residential Plot · Builder Floor · Farmhouse
**Commercial (sell/rent):** Office Space · Shop/Showroom · Warehouse · Industrial Building · Commercial Land · Commercial Apartment
**Rental-special:** Residential Rent · Commercial Rent · PG/Co-living

> Modeling note: `Residential Rent`/`Commercial Rent` are **transaction intents**, not physical types — they map to residential/commercial types with `listing_type=rent`. The physical category list is 12 types + PG; intent is a separate axis (§12, C-01).

### 5.2 Implementation
`property_groups` (residential/commercial/rental) → `property_categories` (15 rows as above, seeded) → `amenities` tagged with applicable groups.

### 5.3 Specification-field matrix (metadata-driven)

| Field | Apt/Flat | House/Villa | Plot | Builder Floor | Farmhouse | Office | Shop/Warehouse/Industrial | Comm. Land | PG |
|---|---|---|---|---|---|---|---|---|---|
| BHK / bedrooms | ✔ | ✔ | – | ✔ | ✔ | – | – | – | ✔ (sharing) |
| Bathrooms / balconies | ✔ | ✔ | – | ✔ | ✔ | – | ✔ | – | – |
| Area (built-up) | ✔ | ✔ | – | ✔ | ✔ | ✔ | ✔ | – | – |
| Area (plot) | – | ✔ | ✔ | – | ✔ | – | – | ✔ | – |
| Floor / total floors | ✔ | – | – | ✔ | – | ✔ | ✔ | – | – |
| Furnishing | ✔ | ✔ | – | ✔ | – | ✔ | ✔ | – | ✔ |
| Age / facing / parking | ✔ | ✔ | – | ✔ | ✔ | ✔ | ✔ | – | – |
| Cabins / washrooms / power | – | – | – | – | – | ✔ | ✔ | – | – |
| Boundary wall / gated | – | – | ✔ | – | ✔ | – | – | ✔ | – |
| Meals / sharing / gender | – | – | – | – | – | – | – | – | ✔ |
| Ownership type (Freehold/Lease) | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | – |

---

## 6. User Roles & Permission Matrix

Legend: ✔ allowed · ✖ forbidden · ◐ allowed with constraints.

| Capability | Guest | Buyer/Tenant | Owner | Agent/Builder | Admin |
|---|---|---|---|---|---|
| Browse/search/view approved properties | ✔ | ✔ | ✔ | ✔ | ✔ |
| Register / login / manage own profile | ✔ | ✔ | ✔ | ✔ | ✔ |
| Save/shortlist properties | ✖ | ✔ | ✔ | ✔ | ✔ |
| Submit enquiry / visit request | ◐ (auth-gated) | ✔ | ✖ on own listings | ✔ on own | ✔ |
| Post property (wizard) | ✖ | ✖ | ✔ (own) | ✔ (own/clients) | ✔ |
| Keep drafts | ✖ | ✖ | ✔ | ✔ | ✔ |
| Edit/resubmit own listing | ✖ | ✖ | ✔ | ✔ | ✔ (any) |
| Mark own listing sold/rented/inactive | ✖ | ✖ | ✔ | ✔ | ✔ |
| Approve/reject listings | ✖ | ✖ | ✖ | ✖ | ✔ |
| Manage categories/amenities/localities | ✖ | ✖ | ✖ | ✖ | ✔ |
| Manage users / change roles | ✖ | ✖ | ✖ | ✖ | ✔ |
| View all enquiries / moderation logs | ✖ | ✖ | own | own | ✔ |
| Feature/unfeature listing | ✖ | ✖ | ✖ | ✖ | ✔ |
| Report a listing | ✔ | ✔ | ✔ | ✔ | ✔ |
| Access admin dashboard | ✖ | ✖ | ✖ | ✖ | ✔ |

**Enforcement layers:** (1) route middleware `auth:sanctum` + role middleware; (2) Laravel Policies for object-level checks (e.g., "can update this listing" = owner_id matches OR admin); (3) Frontend route guards + conditional UI (defense in depth — API never trusts the client).

**Roles:** single `role` enum column on `users` (`admin|owner|agent|buyer`) + `organization_type` on the profile for Builder vs Agent. (A users↔roles pivot is reserved if multi-role is later required — see §12, C-03.)

---

## 7. Website Sitemap

```
/ (Public)
├── Home
├── /buy                    → search results (intent=buy)
├── /rent                   → search results (intent=rent)
├── /pg                     → search results (intent=pg)
├── /commercial             → search results (intent=commercial)
│     └── shared filter/sort/pagination UI
├── /property/{city}/{type-slug}-{title-slug}-{id}   [details]
├── /locality/{city}/{locality}                       [SEO landing, S]
├── /about, /contact, /faq, /terms, /privacy
├── /post-property          (auth: owner/agent/builder)
│     └── wizard steps 1–10 (draft resume)
├── /login  /register  /forgot-password  /reset-password
│
├── /dashboard              (auth; role-routed)
│   ├── Owner/Agent/Builder:
│   │   ├── /dashboard            (overview KPIs)
│   │   ├── /dashboard/properties (list, status filters)
│   │   ├── /dashboard/properties/{id}/edit
│   │   ├── /dashboard/enquiries
│   │   ├── /dashboard/visits
│   │   └── /dashboard/profile
│   ├── Buyer/Tenant:
│   │   ├── /dashboard            (overview)
│   │   ├── /dashboard/saved
│   │   ├── /dashboard/enquiries
│   │   ├── /dashboard/visits
│   │   └── /dashboard/profile
│   └── Admin:
│       ├── /admin                     (KPIs)
│       ├── /admin/moderation          (queue, approve/reject)
│       ├── /admin/properties
│       ├── /admin/users
│       ├── /admin/enquiries
│       ├── /admin/visits
│       ├── /admin/reports
│       ├── /admin/categories  /admin/amenities
│       ├── /admin/locations   (states/cities/localities/pins)
│       └── /admin/settings    (S)
├── /notifications          (all authed)
└── 404 / 403 / 500 pages
```

---

## 8. User Workflows & Process Flows

### 8.1 Visitor → Buyer enquiry
```
Browse/search → open property → click Enquire → (not logged in?) login/register modal
→ submit enquiry → advertiser notified → advertiser changes status (Contacted/Closed)
→ buyer sees status in dashboard; notifications on updates
```

### 8.2 Property posting (advertiser)
```
Login (Owner/Agent/Builder) → Post Property wizard
steps 1-9 → step 10: Preview → Save Draft OR Submit
→ status=pending → Admin queue → Approve → public + notifications
                                → Reject(reason) → owner notified → edit → resubmit → pending…
After approval: owner can Mark Sold/Rented/Inactive; edit creates pending revision
```

### 8.3 Site visit
```
Buyer → property → Request visit → date/slot → Pending
→ Owner/Agent: Confirm | Reschedule | Decline → notifications
→ Visit day: mark Completed | either party Cancels(reason)
```

### 8.4 Admin moderation
```
Login → /admin/moderation → review full listing (media, price sanity, category fit)
→ Approve → published + owner notified
→ Reject → reason form → owner notified → resubmission loop
→ Report queue: inspect → take down (listing → inactive + owner notified)
```

### 8.5 Registration
```
Choose role → form → email verification → (Owner/Agent: mobile OTP, S)
→ dashboard (role-routed) → Owner/Agent/Builder see "Post Property"; Buyer sees Saved/Search
```

### 8.6 Saved property lifecycle
```
Heart on card/detail → saved list → notifier fires on: sold/rented, price change, new photo
→ buyer acts (enquire/visit) or removes
```

---

## 9. Proposed System Architecture

### 9.1 Logical view
```
Browser (React SPA, Bootstrap 5, Axios)
      │  HTTPS / JSON, Bearer token (Sanctum)
      ▼
Laravel 12 REST API  ── routes/api.php
      │  Middleware: throttle → auth:sanctum → role → policies
      │  Controllers (thin) → FormRequests (validate) → Services (workflow) → Models/Eloquent
      │  Events/Listeners → Notifications (mail + database) → Queue (database driver)
      ▼
MySQL 8 (InnoDB)          Storage disk: storage/app/public/media (symlinked)
```

### 9.2 Key decisions
| Decision | Choice | Rationale |
|---|---|---|
| Auth | Sanctum personal access tokens + SPA cookie mode optional | Simple, secure, mobile-ready |
| Authorization | Gates + Policies + role middleware | Object-level RBAC without extra packages |
| Response format | `{ success, message, data, meta, errors }` envelope via API Resources + a base Controller helper | Uniform contract for SPA |
| Validation | Dedicated FormRequest per wizard step | Reusable, testable |
| Media | Local public disk + Intervation images; UUID filenames | No cloud dependency in Phase 1; S3 adapter later |
| Queue | Laravel `database` queue | Works on XAMPP without Redis; for emails/notifications |
| Maps | Leaflet + OpenStreetMap tiles | Free, no API key |
| SEO | Pre-rendered meta tags via server route for property URLs (see R-07) | Crawlable SPA |
| State on SPA | React Query (TanStack) or custom hooks + Context | Cache, pagination, retries |

### 9.3 Environments
Local (XAMPP, Vite dev server proxying `/api` to `http://localhost:8000`) → staging → production. `.env`-driven config for DB, mail, upload limits, frontend URL, CORS.

---

## 10. Project Folder Structure

### 10.1 Backend (Laravel 12) — additions to the existing skeleton
```
backend/
├── app/
│   ├── Enums/                      Role, ListingStatus, ListingType, Furnishing, Facing…
│   ├── Http/
│   │   ├── Controllers/Api/V1/     AuthController, PropertyController, MediaController,
│   │   │                           SearchController, EnquiryController, VisitController,
│   │   │                           SavedPropertyController, DashboardController, Admin/*Controller
│   │   ├── Requests/               Auth/*Request, Property/Step1..Step10Request, Admin/*Request
│   │   ├── Resources/              UserResource, PropertyResource, PropertyListItemResource,
│   │   │                           EnquiryResource, VisitResource, NotificationResource…
│   │   └── Middleware/             EnsureRole.php
│   ├── Models/                     User, Property, PropertyMedia, PropertyAmenity, Category,
│   │                               Group, Amenity, City, Locality, State, Pincode, Enquiry,
│   │                               SiteVisit, SavedProperty, Notification*, ModerationLog,
│   │                               Plan, Subscription, Payment
│   ├── Policies/                   PropertyPolicy, EnquiryPolicy, SiteVisitPolicy, UserPolicy
│   ├── Services/                   PropertyWizardService, SearchService, MediaService,
│   │                               ModerationService, NotificationService
│   ├── Events/ Observers/ Listeners/
│   └── Support/                    ApiResponse trait, Money formatter, Slug generator
├── database/
│   ├── migrations/                 grouped 01_core … 05_future
│   ├── seeders/                    RoleAndAdminSeeder, GroupCategorySeeder, AmenitySeeder,
│   │                               TelanganaLocationSeeder, DemoPropertySeeder
│   └── factories/
├── routes/api.php                  (v1 group, public/protected/admin sub-groups)
├── config/ .env                    cors, sanctum, filesystems, queue
└── storage/app/public/media/{property/{id}/photos|videos}
```

### 10.2 Frontend (React 19 + Vite)
```
frontend/src/
├── api/                    axios instance (interceptors: token, 401→login, error normalization)
├── app/                    router, providers (Auth, Toast, Query)
├── assets/                 images, fonts
├── components/
│   ├── common/             Button, Input, Select, Modal, Badge, Pagination, Loader, EmptyState
│   ├── property/           PropertyCard, Gallery, SpecGrid, Amenities, ContactCard, MapView,
│   │                       SearchBar, FilterSidebar, SortBar, SaveButton
│   └── layout/             PublicLayout, DashboardLayout, AdminLayout, Navbar, Footer, Breadcrumbs
├── features/
│   ├── auth/               Login, Register, ForgotPassword, VerifyEmail, AuthContext
│   ├── home/               Hero, FeaturedProperties, TypeTiles, LocalityLinks
│   ├── search/             SearchResults, FiltersDrawer, PropertyList
│   ├── property/           PropertyDetails, EnquiryForm, VisitForm, ReportForm
│   ├── post-property/      WizardStepper, Step1Transaction … Step10Preview, DraftList
│   ├── dashboards/         owner/, agent/, buyer/
│   ├── admin/              ModerationQueue, UsersTable, CategoryManager, LocationManager, Reports
│   └── notifications/
├── hooks/                  useAuth, useProperties, useDebounce, usePagination, useToast
├── utils/                  formatters (₹, area), constants, validators
└── styles/                 theme.scss (blue/white palette tokens), overrides.scss
```

---

## 11. Database Entities & Relationships

### 11.1 ERD (textual)
```
states 1─* cities 1─* localities 1─* pincodes
property_groups 1─* property_categories 1─* properties
users 1─* properties (poster)          properties *─1 cities, localities
properties 1─* property_media          properties 1─* property_amenity_values *─1 amenities
properties 1─* enquiries               users 1─* enquiries (enquirer; advertiser via property)
properties 1─* site_visits             users 1─* saved_properties *─1 properties (unique pair)
users 1─* notifications                properties 1─* moderation_logs
properties 1─* property_views          users 1─1 profiles (or columns on users)
plans 1─* subscriptions 1─* payments (future; nullable FKs reserved)
reports *─1 properties
```

### 11.2 Core tables (key columns)

**users** — id, name, email (unique), mobile (unique), password, role enum, mobile_verified_at, email_verified_at, is_active, avatar, about, organization_name, organization_type (agent|builder, nullable), rera_id, city_id FK, contact_display_name, show_contact_publicly bool, timestamps.

**states / cities / localities** — name, slug (unique per parent), is_active, sort_order; localities also lat, lng, city_id FK. **pincodes** — pincode char(6), locality_id FK (index).

**property_groups** — name, slug. **property_categories** — group_id FK, name, slug, icon, is_active, sort_order, spec_field_config JSON.

**properties** — id, public_ref (e.g., `PA100234`), user_id FK, category_id FK, city_id FK, locality_id FK, transaction_type enum(sell,rent,pg), listing_type enum(buy,rent,pg,commercial — derived, indexed), title, slug (unique), description, project_name, pincode, lat, lng, address,
*specs:* bhk tinyint null, bedrooms, bathrooms, balconies, area_value decimal(12,2), area_unit enum(sqft,sqyd,acre), plot_area_value, floor_no, total_floors, furnishing enum, age_band enum, facing enum, ownership_type enum, covered_parking int, open_parking int, cabins, washrooms, power_backup_kva, boundary_wall bool, gated bool, meals_included bool, sharing_type enum, gender_restriction enum,
*pricing:* price decimal(12,0) null, price_unit enum(lakh,cr,absolute — store absolute INR), rent_period enum, price_negotiable bool, security_deposit, maintenance_charges, booking_amount,
*state:* status enum(draft,pending,approved,rejected,changes_requested,sold,rented,inactive), rejection_reason, reason_code, is_featured bool, is_verified bool, published_at, views_count int, expires_at,
contact_name, contact_mobile, contact_alt_mobile, contact_email, best_time_to_call, hide_contact bool,
timestamps, soft-deletes.
Indexes: `(status, listing_type, city_id)`, `(category_id, price)`, `(bhk)`, `(locality_id)`, fulltext(title, description, project_name), unique(slug), unique(public_ref).

**property_media** — property_id FK, type enum(image,video), disk path, original_name, mime, size_kb, width, height, sort_order, is_cover bool, alt_text, timestamps.

**amenities** — name, slug, group_tag enum(residential,commercial,pg,all), icon. **property_amenity_values** — property_id FK, amenity_id FK, unique(property_id, amenity_id).

**enquiries** — property_id FK, user_id FK nullable (guest-auth-gated so effectively required), name, mobile, email, message, preferred_time, status enum(new,contacted,closed,spam), timestamps. Index (property_id, status).

**site_visits** — property_id FK, user_id FK, visit_date date, slot enum(morning,afternoon,evening), message, status enum(pending,confirmed,rescheduled,declined,completed,cancelled), reason, decided_by user_id FK nullable, timestamps.

**saved_properties** — user_id FK, property_id FK, unique(user_id, property_id), timestamps.

**notifications** (Laravel notifications table) + **moderation_logs** — property_id FK, admin_id FK, action enum, from_status, to_status, reason, created_at. **property_views** — property_id FK, session_hash, viewed_on date, unique(property_id, session_hash, viewed_on).

**reports** — property_id FK, user_id FK nullable, reason enum/wtext, details, status enum(open,actioned,dismissed), admin_id FK nullable.

**plans / subscriptions / payments** (Phase 2, created in Phase 1 with no active usage) — plans: name, slug, price, listing_quota, featured_quota, validity_days, is_active. subscriptions: user_id, plan_id, starts_at, ends_at, status, listings_used. payments: subscription_id, gateway, gateway_ref, amount, status, paid_at, raw_payload JSON.

**migrations/seeds:** every master table seeded (roles/admin user, groups, 15 categories, ~40 amenities, Telangana + 2 cities + ~20 localities + PINs, demo properties for each category & status).

### 11.3 Relationship summary
- 1:N state→city→locality→pincode.
- 1:N user→properties; N:1 property→category→group; N:1 property→city/locality.
- 1:N property→media/amenities/enquiries/visits/views/logs/reports.
- M:N user↔property via saved_properties (unique).
- 1:N user→enquiries (buyer side), user→visits, user→notifications.
- Future: user→subscriptions→payments→plans.

---

## 12. API Module List (REST, prefix `/api/v1`)

| # | Module | Endpoints (method path) | Auth |
|---|---|---|---|
| 1 | Auth | POST /auth/register · POST /auth/login · POST /auth/logout · POST /auth/forgot-password · POST /auth/reset-password · POST /auth/verify-email · GET /auth/me | mixed |
| 2 | Profile | GET/PUT /profile · PUT /profile/password · GET/POST/DELETE /profile/sessions | user |
| 3 | Master data (public read) | GET /groups · GET /categories · GET /amenities · GET /cities · GET /localities?city_id= · GET /states | public |
| 4 | Media | POST /media (multipart) · DELETE /media/{id} | owner/agent/admin |
| 5 | Property wizard | POST /properties (create draft) · PUT /properties/{id}/steps/{1..10} · POST /properties/{id}/submit · GET /properties/{id}/draft · POST /properties/{id}/media/attach | owner/agent |
| 6 | Property CRUD | GET /my/properties?status= · PUT /properties/{id} · DELETE /properties/{id} (draft only) · POST /properties/{id}/status (sold/rented/inactive) | owner/agent/admin |
| 7 | Search & public | GET /properties/search?intent&city&locality[]&category&min_price&max_price&bhk[]&furnishing&age&posted_by&amenities[]&sort&page · GET /properties/{city}/{slug} (public details) · GET /properties/{id}/similar · POST /properties/{id}/view | public |
| 8 | Saved | GET/POST/DELETE /saved-properties | user |
| 9 | Enquiries | POST /properties/{id}/enquiries · GET /my/enquiries · GET /advertiser/enquiries · PUT /enquiries/{id}/status | user / advertiser |
| 10 | Visits | POST /properties/{id}/visits · GET /my/visits · GET /advertiser/visits · PUT /visits/{id}/status | user / advertiser |
| 11 | Reports | POST /properties/{id}/reports | public |
| 12 | Notifications | GET /notifications · PUT /notifications/{id}/read · PUT /notifications/read-all | user |
| 13 | Dashboards | GET /dashboard/owner-stats · GET /dashboard/buyer-stats · GET /admin/stats | role |
| 14 | Admin — moderation | GET /admin/properties?status=pending · POST /admin/properties/{id}/approve · POST /admin/properties/{id}/reject · POST /admin/properties/bulk-action · GET /admin/moderation-logs | admin |
| 15 | Admin — users | GET /admin/users · PUT /admin/users/{id} (role/active) | admin |
| 16 | Admin — masters | CRUD /admin/categories · /admin/amenities · /admin/cities · /admin/localities · /admin/states · /admin/settings | admin |
| 17 | Admin — reports/exports | GET /admin/reports/* · GET /admin/exports/{type}.csv | admin |
| 18 | Future billing | CRUD /admin/plans · POST /subscriptions · POST /payments/webhook | admin/user |

Conventions: JSON only; envelope `{success, message, data, meta?, errors?}`; validation errors → 422 with field map; auth → 401; permission → 403; rate-limited per module; ETag-friendly GETs; all list endpoints paginated (`?page`, `?per_page≤50`).

---

## 13. Development Roadmap (with dependencies)

```
Sprint 0 (½ wk)  Setup & contracts ────────────────────────────────────┐
  DB schema finalization, enums, API envelope, CORS/Sanctum config,    │
  SPA router + axios + theme tokens, CI-less git flow                  │
                                                                      ▼
Sprint 1 (1 wk)  Auth & roles ─────────────────────────────────────────┐
  users migration, register/login/logout/reset, roles middleware,      │
  policy scaffolding, SPA auth context + guards, role-routed shells    │
                                                                      ▼
Sprint 2 (1 wk)  Masters & taxonomy ──────────────────────────────────┐
  groups/categories/amenities/states/cities/localities migrations +    │
  seeders, admin CRUD endpoints + screens, public master endpoints     │
                                                                      ▼
Sprint 3 (1.5 wk) Property wizard (depends: 1,2) ─────────────────────┐
  properties migration, 10-step endpoints, media upload pipeline,      │
  drafts/resume, SPA wizard with per-step validation                   │
                                                                      ▼
Sprint 4 (1 wk) Moderation & public catalog (depends: 3) ─────────────┐
  status machine, moderation queue UI, approval/rejection, public      │
  property resource, SEO URL + meta, details page                      │
                                                                      ▼
Sprint 5 (1 wk) Search & filters (depends: 4) ────────────────────────┐
  SearchService, filter/sort/pagination endpoints, results page,       │
  filter sidebar, autocomplete                                         │
                                                                      ▼
Sprint 6 (1 wk) Engagement (depends: 4) ──────────────────────────────┐
  saved properties, enquiries, visit requests, notifications,          │
  dashboards (owner/agent/buyer KPIs), home page assembly              │
                                                                      ▼
Sprint 7 (1 wk) Admin depth & hardening ──────────────────────────────┐
  user manager, masters UI, reports/exports, audit logs, rate limits,  │
  uploads hardening, feature flags                                     │
                                                                      ▼
Sprint 8 (1 wk) Polish & launch ──────────────────────────────────────┐
  SEO (sitemap, JSON-LD), empty/error states, mobile QA, seed demo     │
  content, backups, deployment runbook                                 │
                                                                      ▼
Phase 2  Mobile OTP/Razorpay/WhatsApp · Plans & payments · Analytics  (independent)
```
Critical path: **0 → 1 → 2 → 3 → 4 → 5/6 (parallel) → 8**. Payments (19) depends only on 1 and can start anytime after Sprint 1.

---

## 14. Risks, Missing Requirements, Conflicts & Recommendations

### 14.1 Identified conflicts
- **C-01 — "Residential Rent / Commercial Rent" as categories:** these are transaction intents, not property types, and overlap with "Rent" step-1 selection. **Resolution:** model intent (`transaction_type`) and physical type (`category`) as separate axes; keep the three Rental entries as search intents, not categories. PG stays a true category.
- **C-02 — Guest enquiries vs. authentication:** §3 says public visitors can browse without login; enquiry submission quality requires identity. **Resolution:** browse fully open; enquiry/visit/save auth-gated via a login modal (progressive authentication).
- **C-03 — "role-based" with 4 roles, but Builders appear only in workflow §6:** builder is treated as an agent-tier user with `organization_type=builder` so the permission matrix stays 4-role clean.
- **C-04 — Search sort "Relevance" undefined:** defined here as weighted score (verified > featured > photos > freshness > enquiries). Needs admin-tunable weights later.

### 14.2 Missing / incomplete requirements (proposed defaults)
- **R-01 Listing expiry:** not specified → propose 90-day validity with renewal reminder notifications.
- **R-02 Mobile verification:** not specified → Phase 1: optional; required before first listing publish; OTP via provider adapter in Phase 2.
- **R-03 Listing photos watermarking / contact spoofing:** recommended watermark of advertiser number for anti-scraping (config flag).
- **R-04 Duplicate/fake listings:** heuristic duplicate detection + admin report queue (included above).
- **R-05 Feature/monetization flags:** `is_featured` exists in Phase 1 as free admin flag; plan gating attaches in Phase 2 without schema change.
- **R-06 Regional language:** UI English-only Phase 1; i18n keys prepared (Telugu/Hindi later).
- **R-07 SPA SEO:** pure client-render hurts crawlers → implement server-served meta tags for property/locality routes (Laravel injects meta into the SPA shell for those URLs; optional Prerender later).
- **R-08 Data residency/backup:** nightly `mysqldump` + media sync; documented restore drill.
- **R-09 Rate-limit & anti-bot values:** auth 5/min/IP; enquiry 10/hour/user; upload 30/hour/user; expose in admin settings.
- **R-10 Legal:** Terms, Privacy, RERA-agent display requirement, DMCA-style report flow — include pages in Sprint 8.

### 14.3 Key risks & mitigations
| Risk | Impact | Mitigation |
|---|---|---|
| Upload abuse on shared XAMPP hosting | Disk fill, defacement | MIME sniff + re-encode, size caps, orphan cleanup, quotas, virus-scan hook point |
| Spam enquiries | Advertiser trust loss | Rate limits, honeypot, spam status, admin queue |
| Low moderation throughput at launch | Stale inventory | 24h SLA, bulk actions, auto-expiry, resubmission loop |
| SEO underperformance (SPA) | Low organic traffic | Server meta injection, sitemap, locality landing pages |
| Scope creep toward payments/OTP in Phase 1 | Delay | Firm Sprint 0–8 scope; Phase-2 backlog held separate |
| Single-region data model | Re-expansion pain | Cities/localities normalized from day 1; slugs everywhere |
| React 19 + Bootstrap 5 a11y pitfalls | Compliance/usability | Semantic components, contrast tokens, keyboard nav tests |

### 14.4 Recommendations summary
1. Treat **transaction type** and **category** as independent axes (C-01).
2. Auth-gate engagement actions, never browsing (C-02).
3. Ship moderation + reporting before launch; they protect the marketplace's trust core.
4. Build dashboards from one shared component set with role-conditional widgets to cut effort.
5. Keep payments/OTP as clean adapter interfaces reserved now, implemented in Phase 2.
6. Seed realistic Warangal/Hanamkonda demo data early — it drives design and QA.

---

## 15. Approval

**Awaiting client sign-off to proceed to Step 2** (database migrations, enums, API skeleton, SPA routing/theme scaffolding). Any change to §5 (categories), §6 (roles), §11 (schema) after approval becomes a change request.
