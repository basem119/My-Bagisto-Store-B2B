# BagHub MVP backlog

As of 2026-12-14 (branch `phase-4/b2b-foundation`, HEAD `6e4ed82`). Source of truth for what is left before BagHub opens on **Thursday 2027-07-01**. Dates come from the launch plan ("BagHub launch plan: social channels, vendors and sales team", Claude Doc) and the code audit in [`architecture/current-project-status.md`](architecture/current-project-status.md).

## Platform milestones

These are the dates the business plan depends on. Each later story's deadline is set to land before the milestone it serves.

| # | Date | What the platform must do by then | Why (launch plan) |
|---|---|---|---|
| M0 | 2026-12-24 | Link page + vendor and buyer lead forms live (can be outside Bagisto) | Week 2: "link page and forms live" |
| M1 | 2027-02-28 | Core order flow stable for the chosen MVP payment and delivery model | Week 12: "delivery and payment decided" |
| M2 | 2027-03-18 | Staging demo: branded, Arabic, vendor page, catalog, import | Mar 21: vendor onboarding sessions "show you the platform" |
| M3 | 2027-04-15 | Production on baghubeg.com, ready for vendors' products | Apr 18: "Product listing started" |
| M4 | 2027-05-20 | Closed beta ready: buyers register, order, vendors fulfil | May 23: "Closed beta opens; 50 to 100 buyers invited" |
| M5 | 2027-06-24 | Code freeze; only launch fixes after this | Jun 27: "Final checks" |
| GO | 2027-07-01 | MVP opens: 50 vendors, 2,000+ products, 300 buyers | |

Sprints run Sunday to Thursday (Egyptian work week), two weeks each. Light weeks: Ramadan from ~Feb 8 (shorter days), Eid al-Fitr ~Mar 9–10, Eid al-Adha ~May 16–17.

## How Claude Code uses this file

1. Pick the first story (by deadline) with Status `Not started` whose **Depends on** stories are `Done` and whose decision is not `Blocked`.
2. One story = one commit (or a short series) on its own branch from `phase-4/b2b-foundation`. Follow the architecture rules in [`architecture/MARKETPLACE-PROGRESS.md`](architecture/MARKETPLACE-PROGRESS.md): Bagisto order stays canonical, ownership via `marketplace_vendor_products`, no Company↔Vendor link, Paymob untouched, never touch the B2C repo.
3. Every story adds or extends a feature test in `packages/Webkul/Marketplace/tests/Feature` and runs on `bagisto_b2b_test` (`.env.testing`).
4. When a story is done, set its Status here to `Done` with the commit hash, and update `architecture/current-project-status.md`.
5. A story marked `Blocked` waits for the decision named in the Decisions table; do not guess the decision.

Status values: `Done` · `In progress` · `Not started` · `Blocked`. Priority: **P0** = MVP cannot open without it · **P1** = should have by Jul 1, cut if late · **P2** = after MVP.

## Decisions that block stories

| ID | Decision | Needed by | Blocks | Recommendation |
|---|---|---|---|---|
| D1 | Delivery and payment at MVP | 2027-02-28 | B3, D3, E1 | Vendor-delivered orders; buyer pays cash on delivery or bank transfer. Buyer credit after MVP (launch plan says so). |
| D2 | Buyer platform fee (`company_fee_rate`) | 2027-01-14 | B2, B4 | 0% for MVP: the plan tells buyers registration is free and charges vendors only. |
| D3 | Buyer approval and price visibility | 2027-03-18 | D1, D2 | Guests browse without prices; approved buyers see prices and order. |
| D4 | Hosting provider and region | 2027-03-04 | C11, C12 | Your call: budget, EGP billing, latency to Egypt. |
| D5 | How vendors pay the 1% commission and package fee | 2027-04-15 | E1, E2 | Monthly statement, paid by bank transfer; record payment manually. |
| D6 | Multi-vendor RFQ by July, or soften the LinkedIn Jan 28 post | 2027-01-21 | D10 | Soften the post; build RFQ after MVP. |

## Done

| ID | Story | Commit |
|---|---|---|
| A1 | Bagisto 2.4.10, Laravel 12, PHP 8.3, B2B Suite 2.2, GraphQL patch | `a1d8080` |
| A2 | Vendor domain: apply, approve, reject, suspend, reactivate, status history, notifications | `6af7370`, `92c64bc` |
| A3 | Vendor portal: dashboard, profile, team members and roles | `92c64bc` |
| A4 | Company/Vendor boundary and `MarketplaceCompanyResolver` | `3f781c8` |
| A5 | Single product owner (Platform or vendor), vendor product console accounts, scoped admin console, ownership panel, audit command | `6e4ed82` |
| A6 | Marketplace discovery `/marketplace`, product page with "Sold by" | `15c67ed`, `6e4ed82` |
| A7 | Cart ownership guard, owner snapshot into order items | `ebef8ee`, `3528572`, `6e4ed82` |
| A8 | Vendor sees own order items (portal and admin vendor-orders) | `e109eb9` |
| A9 | Financial ledger service (not yet posted to) | `56a1c2b` |
| A10 | Order financialization: company fee + vendor commission snapshots, invoice fee allocation | `a619f1b` |
| A11 | Credit validation, payment policies, payment plans, manual payment service (services only, no UI) | `5c3828a` |

## Backlog

### Epic B: stabilise the core (M1, Feb 28)

| ID | Story | Pri | Status | Start | Deadline | Depends on |
|---|---|---|---|---|---|---|
| B1 | PayByCredit checkout arrangement (Full payment / Payment terms) | P1 | In progress | 2026-12-14 | 2026-12-24 | A11 |
| B2 | Scope marketplace listeners so guest, non-company and non-credit carts never throw | P0 | Not started | 2026-12-20 | 2026-12-31 | — |
| B3 | MVP payment methods: cash on delivery + bank transfer; PayByCredit behind a config flag, off at MVP | P0 | Blocked (D1) | 2027-01-03 | 2027-01-14 | B2 |
| B4 | Set buyer fee per D2 and hide the fee line when 0 | P0 | Blocked (D2) | 2027-01-10 | 2027-01-14 | B2 |
| B5 | Refresh `MARKETPLACE-PROGRESS.md` and status doc after B1–B4 | P1 | Not started | 2027-01-14 | 2027-01-14 | B1–B4 |

- **B1** Uncommitted files: `CreditArrangementController`, `EnsureMarketplaceCreditCheckout`, `ChargeCompanyCreditOnce`, `Payment/MarketplacePayByCredit`, `credit-arrangement.blade.php`, `MarketplaceCreditArrangementService`, `MarketplacePayByCreditCheckoutTest`. Done when the test suite passes and it is committed. After this, credit work stops until after Jul 1.
- **B2** `ApplyCompanyPlatformFeeToCart` and `FinancializeMarketplaceOrder` run on every cart/order and throw for guests, non-company customers and non-EGP. Done when a guest and a plain customer can add to cart and check out without exceptions, with tests for each.
- **B3** Use Bagisto's built-in `cashondelivery` and `moneytransfer`. Done when a company buyer can complete an order with each, and PayByCredit is hidden while `marketplace.credit.enabled` is off.

### Epic C: vendor onboarding and catalog (M2 Mar 18, M3 Apr 15)

| ID | Story | Pri | Status | Start | Deadline | Depends on |
|---|---|---|---|---|---|---|
| C1 | Admin menu entries for all Marketplace pages | P0 | Not started | 2027-01-03 | 2027-01-07 | — |
| C2 | Vendor packages: Basic / Full Service / Gold, product limits 100 / 150 / unlimited, default commission 1% | P0 | Not started | 2027-01-10 | 2027-01-21 | C1 |
| C3 | Wholesale attributes: minimum order quantity, lead time (days); shown on product page, MOQ enforced in cart | P0 | Not started | 2027-01-24 | 2027-02-18 | B2 |
| C4 | Bulk catalog import from the BagHub Excel template, with owner vendor and listing status set on import | P0 | Not started | 2027-02-07 | 2027-03-04 | C3 |
| C5 | Listing review: new and imported products start `pending_review`; admin approves to `active`; vendor confirms team-built listings | P0 | Not started | 2027-02-21 | 2027-03-11 | C4 |
| C6 | Vendor storefront page `/marketplace/vendors/{slug}`: logo, banner, about, categories, catalog | P0 | Not started | 2027-03-07 | 2027-03-18 | — |
| C7 | Category browsing, search and filters on `/marketplace` (category, vendor, price, MOQ); bag category tree seeded | P0 | Not started | 2027-03-07 | 2027-04-01 | C3 |
| C8 | BagHub theme: logo, navy #0F2D5B / orange #F97316, IBM Plex Sans Arabic, home banners, footer, WhatsApp button | P0 | Not started | 2027-02-21 | 2027-03-18 | — |
| C9 | Arabic (RTL) for every Marketplace screen and email; Arabic as storefront default | P0 | Not started | 2027-03-07 | 2027-04-15 | C6, C7 |
| C10 | One admin action: approve vendor → create console account → email login link | P1 | Not started | 2027-03-21 | 2027-04-01 | C1 |
| C11 | Staging environment for the Mar 18 demo, seeded with 3–5 real vendors' sample products | P0 | Blocked (D4) | 2027-03-07 | 2027-03-18 | C6, C8 |
| C12 | Production on baghubeg.com: SSL, transactional mail, queue worker, cron, backups, image storage | P0 | Blocked (D4) | 2027-03-21 | 2027-04-15 | C11 |

- **C2** Launch plan pricing: 1% per order + Basic 5,000 / Full Service 10,000 / Gold 15,000 EGP a month. Store package on the vendor; block product create in the console past the limit. Fee billing is manual (E1).
- **C4** Template columns from the plan: product name, category, colours, price per piece, minimum order, stock, lead time, plus image file names. Today imported products get no owner and stay invisible (status doc §7). Ship the template as a downloadable file in the admin.
- **C5** The plan's KPI is "products listed and approved" (2,000 by Jun 13), so approval is a real step. Vendor accounts must no longer set `active` directly.
- **C6** The vendor pitch promises "your own vendor page with your catalog, wholesale prices and minimum order".

### Epic D: buyers and ordering (M4, May 20)

| ID | Story | Pri | Status | Start | Deadline | Depends on |
|---|---|---|---|---|---|---|
| D1 | Buyer registration: store name, governorate, store type, monthly bag spend, phone; admin approves | P0 | Blocked (D3) | 2027-04-04 | 2027-04-29 | B2 |
| D2 | Price visibility: guests browse, prices and ordering for approved buyers only | P0 | Blocked (D3) | 2027-04-18 | 2027-04-29 | D1 |
| D3 | Per-vendor fulfilment: vendor confirms, rejects, marks out for delivery and delivered; buyer sees status per vendor | P0 | Blocked (D1) | 2027-04-18 | 2027-05-13 | B3 |
| D4 | Notifications (Arabic + English): vendor new order, buyer confirmation, status changes, admin alerts | P0 | Not started | 2027-05-02 | 2027-05-13 | D3 |
| D5 | Cancellation: buyer before vendor confirms, vendor rejects; reverse fee and commission snapshots | P0 | Not started | 2027-05-02 | 2027-05-20 | D3, D6 |
| D6 | Post order financialization to the ledger (1% vendor commission receivable) | P0 | Not started | 2027-04-18 | 2027-05-13 | B3 |
| D7 | Beta gate: only invited buyers can place orders May 23 to Jun 30 | P1 | Not started | 2027-05-02 | 2027-05-20 | D1 |
| D8 | Launch offer for early registered buyers (cart rule or coupon, configured and documented) | P1 | Not started | 2027-06-13 | 2027-06-17 | D1 |
| D9 | "Chat on WhatsApp" with BagHub from product and vendor pages, pre-filled with product name | P1 | Not started | 2027-03-21 | 2027-04-01 | C6 |
| D10 | Corporate RFQ sent to several vendors (B2B Suite quotes routed to product owners) | P2 | Blocked (D6) | — | — | D3 |

- **D3** Phase 11 deferred shipments because Bagisto shipments are tied to global inventory sources. Model fulfilment as per-vendor status on order items, not Bagisto shipments, unless that proves simpler.
- **D10** The LinkedIn post planned for Jan 28 says corporate RFQ is coming "from July". Decide D6 before that post goes out.

### Epic E: money, quality and launch (M5, Jun 24)

| ID | Story | Pri | Status | Start | Deadline | Depends on |
|---|---|---|---|---|---|---|
| E1 | Monthly vendor statement: delivered orders × 1% + package fee; admin view and CSV export | P0 | Blocked (D5) | 2027-05-23 | 2027-06-10 | D6 |
| E2 | Record vendor payments to BagHub against statements | P1 | Not started | 2027-06-06 | 2027-06-17 | E1 |
| E3 | Admin KPI page: signed / live vendors, approved products, registered buyers, orders | P1 | Not started | 2027-06-06 | 2027-06-17 | C5, D1 |
| E4 | CMS pages in Arabic + English: buyer terms, vendor agreement, privacy, returns, FAQ | P0 | Not started | 2027-06-06 | 2027-06-17 | C9 |
| E5 | QA seed (company, buyers, 3 vendors, products) + manual QA checklist + feature tests for Phases 5–11 | P0 | Not started | 2027-04-04 | 2027-05-20 | — |
| E6 | Hardening: full-page cache, rate limits, error monitoring, backup restore test, load test for 2,000 products | P0 | Not started | 2027-06-06 | 2027-06-24 | C12 |
| E7 | Go-live checklist and code freeze | P0 | Not started | 2027-06-20 | 2027-06-24 | all P0 |

### Epic F: marketing support (not Bagisto code)

| ID | Story | Pri | Status | Start | Deadline | Owner |
|---|---|---|---|---|---|---|
| F1 | Link page (Join as vendor, Join as buyer, WhatsApp) and the two lead forms feeding the CRM sheet | P0 | Not started | 2026-12-20 | 2026-12-24 | You |
| F2 | Meta pixel and UTM capture on buyer registration, for lead-ad cost tracking | P1 | Not started | 2027-04-18 | 2027-04-29 | Claude Code |

F1 should not wait for the Bagisto site: the domain is bought last, so use Google Forms behind a simple page for now.

## After the MVP (P2, from July 2027)

- Buyer credit: payment policy, payment and allocation admin screens; overdue installment scheduler; full Phase 12D refunds.
- Automated vendor payouts (Paymob); vendor shipments through Bagisto inventory sources.
- Multi-vendor corporate RFQ (D10); GraphQL coverage for Marketplace; Gulf and export buyers.

## Sprint view

| Sprint | Dates | Stories |
|---|---|---|
| S1 | Dec 14 – Dec 24 | B1, B2, F1 |
| S2 | Dec 27 – Jan 7 | B2, C1, B3 |
| S3 | Jan 10 – Jan 21 | B3, B4, B5, C2 |
| S4 | Jan 24 – Feb 4 | C3 (social launch week, keep light) |
| S5 | Feb 7 – Feb 18 | C3, C4 |
| S6 | Feb 21 – Mar 4 | C4, C5, C8 |
| S7 | Mar 7 – Mar 18 | C5, C6, C7, C8, C11 → **M2 demo** |
| S8 | Mar 21 – Apr 1 | C7, C9, C10, C12, D9 |
| S9 | Apr 4 – Apr 15 | C9, C12, D1, E5 → **M3 production** |
| S10 | Apr 18 – Apr 29 | D1, D2, D3, D6, F2 |
| S11 | May 2 – May 13 | D3, D4, D5, D6, D7, E5 |
| S12 | May 16 – May 20 | D5, D7, E5 (Eid al-Adha) → **M4 beta** |
| S13 | May 23 – Jun 3 | Beta fixes, E1 |
| S14 | Jun 6 – Jun 17 | E1–E4, E6, D8 |
| S15 | Jun 20 – Jun 30 | E6, E7 → **M5 freeze Jun 24**, **GO Jul 1** |
