# Current Project Status

Snapshot of what the code on `phase-4/b2b-foundation` actually does, audited from source on 2026-12-11 at commit `cb36a43` ("phase 12C resolved"). It summarizes and links to the detailed phase documents rather than repeating them:

- [`marketplace-domain.md`](marketplace-domain.md): Phases 5 to 11 design decisions
- [`b2b-marketplace-integration.md`](b2b-marketplace-integration.md): Company vs Vendor boundary
- [`marketplace-financial-ledger-phase-12a.md`](marketplace-financial-ledger-phase-12a.md)
- [`marketplace-credit-payment-phase-12c.md`](marketplace-credit-payment-phase-12c.md)
- [`MARKETPLACE-PROGRESS.md`](MARKETPLACE-PROGRESS.md) (stale: last updated at Phase 11)
- [`../../PHASE-4-B2B-FOUNDATION-PROMOTION.md`](../../PHASE-4-B2B-FOUNDATION-PROMOTION.md): upgrade report
- Local setup: [`../setup/windows-development-setup.md`](../setup/windows-development-setup.md)

## 1. Purpose

A B2B multi-vendor marketplace for the Egyptian market. Buyers are **companies** (B2B Suite) that purchase on company credit with payment terms; sellers are **vendors** (custom Marketplace package) whose products are sold through one Bagisto storefront. Bagisto remains the canonical catalog, cart, order and invoice engine.

## 2. Technology stack

| Layer | Version / location |
|---|---|
| Bagisto | 2.4.10 (core packages vendored under `packages/Webkul/*`) |
| Laravel | 12.69.3 (locked) |
| PHP | `>=8.3 <8.5` |
| B2B Suite | `bagisto/b2b-suite` v2.2.0 (Composer, `vendor/bagisto/b2b-suite`) |
| GraphQL | `bagisto/graphql-api` v2.3.2 + `patches/bagisto-graphql-api-2.4-compat.patch` |
| Marketplace | custom, `packages/Webkul/Marketplace` (Concord module, registered in `config/concord.php`) |
| Paymob | custom, `packages/Webkul/Paymob` (untouched) |
| DB | MySQL 8.0 |
| Frontend | Vite 6 (root), committed theme builds in `public/themes/*` |

## 3. Git state

- Branch `phase-4/b2b-foundation`, tracking `origin/phase-4/b2b-foundation`, 0 ahead / 0 behind, clean tree.
- 18 commits; phase commits: `a1d8080` (Phase 4), `6af7370` (5), `92c64bc`/`6b50f20` (6), `3f781c8` (6.x boundary), `1541e8c` (7), `15c67ed` (8), `ebef8ee` (9), `3528572` (10), `e109eb9` (11), `56a1c2b` (12A), `a619f1b` (12B), `5c3828a` (12C), `cb36a43` (12C doc).

## 4. Phase-by-phase status

Legend: **Implemented** = code present and wired; **Partial** = code present with notable gaps; **Not implemented**.

### Phases 1 to 4: platform upgrade and B2B Suite: Implemented

- Bagisto 2.3.8 to 2.4.10, Laravel 11 to 12.69.3, PHP constraint `>=8.3 <8.5`.
- GraphQL compatibility via `cweagans/composer-patches` (needs `patch.exe` on Windows).
- B2B Suite registered last in `bootstrap/providers.php`; its migrations are auto-discovered.
- Tests: none in-repo specific to the upgrade (verified manually per the Phase 4 report).

### Phases 5 and 6: vendor domain, lifecycle, membership, portal: Implemented

- Models: `Vendor`, `VendorUser`, `VendorStatusHistory`, enums `VendorStatus` (pending/active/rejected/suspended), `VendorUserRole`, `VendorUserStatus`.
- Services: `VendorService` (apply, approve, reject, suspend, reactivate with guarded transitions + history + notifications), `VendorMembershipService`.
- Authorization: `VendorPolicy` (`view`, `update`, `manageMembers`, `manageProducts`), `EnsureVendorContext` middleware (`vendor.context`). Vendor users are Bagisto **customers** with a membership row; no separate guard.
- Tables: `marketplace_vendors`, `marketplace_vendor_users`, `marketplace_vendor_status_histories`.
- Routes: admin `GET /admin/marketplace/vendors`, `/{vendor}`, `POST .../approve|reject|suspend|reactivate|commission`; vendor `GET|POST /vendor/apply`, `/vendor/{slug}/dashboard|profile|team`.
- Admin ACL keys exist (`marketplace.*`) but **no admin menu entry** is registered; pages are reachable by URL only.
- Tests: none in-repo.

### Phase 6.x: B2B/Marketplace boundary: Implemented (documentation + resolver)

- Company and Vendor are independent; no Company to Vendor relation. `MarketplaceCompanyResolver` is the single customer-to-company resolver (rejects zero or multiple memberships and cart/company mismatch).

### Phases 7 and 8: vendor products and discovery: Replaced by the product-ownership correction (§7)

- The multi-vendor offer model (several vendors per product, offer price and offer stock) was replaced on 2026-12-11 by single ownership. See §7.
- `ProductDiscoveryService`: `/marketplace` lists top-level products that are enabled in the channel, listed, and owned by the Platform or an active vendor, with Bagisto's price and "Sold by". `/marketplace/products/{urlKey}` shows the one owner.

### Phases 9 to 11: cart, checkout, vendor orders: Implemented (cart reworked in §7)

- `POST /marketplace/cart/add` → `MarketplaceCartService` (validates ownership and owner status) → Bagisto `Cart::addProduct()` unchanged. Bagisto computes the price.
- `MarketplaceAware{Simple,Configurable,Virtual,Downloadable}` are bound over the core types only to deactivate cart lines whose owner is no longer sellable. They no longer change prices or cart line identity.
- Snapshot `additional.marketplace = {vendor_product_id, vendor_id, vendor_name, vendor_type, vendor_sku, vendor_price}` is written by `SyncMarketplaceCartSnapshot` and flows into `order_items.additional`. `vendor_price` is now Bagisto's price and `vendor_sku` is null. Old orders keep their offer-era values.
- One Bagisto order per checkout (no order splitting). `VendorOrderService` filters `order_items.additional->marketplace->vendor_id`; vendor routes `/vendor/{slug}/orders`, `/orders/{orderId}`; admin `/admin/marketplace/vendor-orders`; marketplace panel injected into admin order view.
- Not implemented: vendor shipments, vendor-side order status. (`VendorProduct.quantity` is legacy and unused; stock is Bagisto inventory only.)
- Tests: none in-repo.

### Phase 12A: financial ledger: Implemented, **not yet used**

- `FinancialTransactionService::post()` with validation, balanced entries, idempotency key, EGP-only, `DECIMAL(18,4)`, immutability (`FinancialRecordImmutableException`).
- Tables: `marketplace_financial_transactions`, `marketplace_financial_entries`. Accounts enum: `company_receivable`, `vendor_payable`, `platform_revenue`, `delivery_revenue`, `platform_cash`.
- `EgpAmount`, `FinancialRate` value types (integer minor/precision units).
- **No code outside the service calls `post()`**: orders, invoices and payments produce no ledger entries yet.
- Tests: `FinancialTransactionServiceTest` (11).

### Phase 12B: order financialization: Implemented

- `ApplyCompanyPlatformFeeToCart` (`checkout.cart.collect.totals.after`): adds the company platform fee (`marketplace.financial.company_fee_rate`) to cart grand total and stores a fee snapshot in a cart item.
- `FinancializeMarketplaceOrder` (`checkout.order.save.after`) → `MarketplaceOrderFinancializationService`: snapshots order header (`marketplace_order_financials`) and per-item vendor commission (`marketplace_order_item_financials`, rate = vendor `commission_rate` or default config) and reconciles to Bagisto `base_grand_total`.
- `AllocateCompanyFeeToInvoice` (`sales.invoice.save.after`): pro-rates the fee to invoices (`marketplace_invoice_financials`).
- Admin config: Configure → Marketplace → Financial (`company_fee_rate`, `default_vendor_commission_rate`).
- Tests: `MarketplaceOrderFinancializationTest` (6).

### Phase 12C: credit and payment plans: Implemented as services (no UI)

- `MarketplaceCreditValidationService`: locks B2B `b2b_company_credits` row, enforces hard limit (ignores `allow_exceed_limit`), EGP-only, requires B2B Suite + credit active.
- `MarketplaceCompanyPaymentPolicyService` (`marketplace_company_payment_policies`), `MarketplacePaymentPlanService` (`marketplace_payment_plans`, `marketplace_payment_installments`, idempotent per order, split in minor units, `markOverdueInstallments()` not scheduled).
- `MarketplacePaymentService::recordPayment()` (`marketplace_payments`, calls B2B `CreditManager::reimburse()`), `allocate()` (`marketplace_payment_allocations`).
- `CreateMarketplacePaymentPlan` listener: only for `payment.method === 'paybycredit'`, always 1 installment at the policy's maximum term (no customer choice is passed).
- No admin/company/vendor routes or screens; policies, payments and allocations can only be created from code/tinker.
- Tests: `MarketplaceCreditAndPaymentPlansTest` (30).

Total Marketplace automated tests: 55 (8 in `MarketplaceProductOwnershipTest`). On 2026-12-11 all 55 passed (210 assertions) on the dedicated test database `bagisto_b2b_test` (`.env.testing`).

## 5. Business flow (as implemented)

1. **Vendor registration:** a logged-in customer submits `/vendor/apply` → vendor `pending`, applicant becomes `owner` member → admin approves at `/admin/marketplace/vendors/{id}` → `active`.
2. **Vendor products:** the admin links a Bagisto admin account to the vendor ("product console account"). That account creates and edits its own products in Bagisto's product console (`/admin/catalog/products`) with the full form. Platform admins create products and pick the owner (Platform by default).
3. **Discovery:** `/marketplace` and `/marketplace/products/{urlKey}` show listed products owned by the Platform or an active vendor, at Bagisto's price.
4. **Cart:** `/marketplace/cart/add` (or Bagisto's own cart, for configurable products) adds the product through Bagisto. The owner snapshot is stored on the cart item.
5. **Checkout:** Bagisto one-page checkout. Every cart's totals pass through `ApplyCompanyPlatformFeeToCart`, which requires an EGP cart and a customer resolvable to exactly one B2B company.
6. **Company identification:** `MarketplaceCompanyResolver` (company account itself, or a single-company member).
7. **Credit validation:** only for `paybycredit` orders, inside the order transaction, via `MarketplacePaymentPlanService` → `MarketplaceCreditValidationService`.
8. **Order creation:** standard Bagisto order; B2B Suite's own listener performs `CreditManager::purchase()`.
9. **Financialization:** order and item snapshots with fee and commission.
10. **Payment plan:** one plan with installments (currently always one).
11. **Manual payments:** service-only; reimburses B2B credit, then allocated to installments.
12. **Vendor visibility:** vendor sees only its own items per order.
13. **Ledger:** foundation exists; no flow posts to it yet.

## 6. Table ownership

| Owner | Tables |
|---|---|
| Bagisto | `products`, `product_flat`, `product_inventories`, `inventory_sources`, `cart`, `cart_items`, `orders`, `order_items`, `order_payment`, `invoices`, `invoice_items`, `customers`, `customer_groups`, `channels`, `core_config`, etc. |
| B2B Suite | `b2b_company_credits`, company credit transactions, company/customer role, quote, requisition and approval tables (`b2b_*`); company is a `customers` row with `type = company` |
| Marketplace | `marketplace_vendors`, `marketplace_vendor_users`, `marketplace_vendor_status_histories`, `marketplace_vendor_products`, `marketplace_vendor_admins`, `marketplace_ownership_audit_log`, `marketplace_financial_transactions`, `marketplace_financial_entries`, `marketplace_order_financials`, `marketplace_order_item_financials`, `marketplace_invoice_financials`, `marketplace_company_payment_policies`, `marketplace_payment_plans`, `marketplace_payment_installments`, `marketplace_payments`, `marketplace_payment_allocations` |

## 7. Product ownership (implemented 2026-12-11, uncommitted)

Every Marketplace product has exactly one owner: the **Platform** or one regular vendor. `marketplace_vendor_products` is the only ownership relation. Bagisto's `products` table is unchanged (no `vendor_id`).

### Invariants

- Unique `product_id` in `marketplace_vendor_products`, non-null `vendor_id`. No product is duplicated to represent ownership.
- `marketplace_vendors.type` is `system` or `regular`. Exactly one system vendor exists: the Platform, slug `platform`, created by the migration and idempotently by `ProductOwnershipService::platformVendor()`. It cannot be suspended, approved or rejected, has no vendor portal (404), takes 100% commission on its own sales, and owns products created by Platform admins unless another owner is picked.
- A configurable parent and all its variants share one owner. Ownership is assigned on the parent; variants follow (`syncFamily` on every save). A variant cannot be assigned on its own.
- Regular vendors may own simple, configurable, virtual and downloadable products. Bundle, grouped and booking products are Platform-only.
- The listing status (`draft`, `active`, `inactive`) on the ownership row decides whether a product appears in the Marketplace. Bagisto's own product `status` still applies.

### How the product console is reused

Vendors use **Bagisto's own admin product console** (`/admin/catalog/products`): the same controllers, `ProductForm` validation, Vue components, media upload, configurable variant builder, inventory and datagrid. Nothing was copied.

Why not the customer-side vendor portal (`/vendor/{slug}`): Bagisto's product form only works inside the admin area. It is bound to the `admin` guard and layout, the admin Vite bundle, Bouncer ACL and about 15 hard-coded `admin.catalog.*` routes (variant builder, file uploads, inventory, search). Re-hosting it for customers would mean forking it.

The smallest compatible integration:

- **Product console accounts.** An admin links a Bagisto admin account to a vendor (vendor page → "Product console accounts", table `marketplace_vendor_admins`, ACL `marketplace.vendors.operators`). The account gets the restricted "Marketplace Vendor" role (products create/copy/edit/delete plus listing status). One account belongs to at most one vendor. The system vendor cannot have accounts.
- **`ScopeVendorOperatorProductConsole` middleware** (added to the `web` group through the HTTP kernel) enforces ownership on the backend for linked accounts:
  - only an allow-list of product-console routes (everything else returns 403, the dashboard redirects to products)
  - every product id they send must be owned by their vendor: route ids, mass-action `indices`, configurable `variants` keys, related/up-sell/cross-sell ids
  - product search results are filtered to their products
  - only the four supported product types can be created
  - an unlinked account that still holds the vendor role is refused
- **Platform admins** keep the full console. Their configurable updates may only touch that product's own variants (this closes a core Bagisto gap where any numeric `variants[id]` key was updated). The create dialog shows an "Owner" picker (needs ACL `marketplace.vendor_products.update`); the choice is validated before Bagisto creates the product.
- **Ownership panel** on the product edit page (view-render event `bagisto.admin.catalog.product.edit.before`): shows the owner (Platform/Vendor badge) and listing status. Admins can change the owner; vendor accounts can only change the listing status. Route `PUT /admin/marketplace/products/{id}/ownership`.
- **Product datagrid:** vendor accounts see only their products (query hook). Admins get an "Owner" filter. The grid's custom row template has no owner column, so the owner is shown on the edit panel and on `/admin/marketplace/vendor-products` (ownership overview with a per-vendor filter and the manual-review list).
- **Creation hook:** `catalog.product.create.after` assigns the owner for the admin create and copy routes (vendor account → its vendor; copy → the source's owner; admin → picked owner or Platform). Products created by imports or seeders get no owner and stay outside the Marketplace until an admin assigns one.
- The customer vendor portal products page is now a read-only list of the vendor's products with a link to the console.

### Price and stock source of truth

- **Price:** Bagisto's price (base price, special price, customer-group price, catalog rules) is the only price. `marketplace_vendor_products.price` is legacy and no longer read. The order snapshot's `vendor_price` is the Bagisto base price at add-to-cart time.
- **Stock:** Bagisto inventory (`product_inventories`, `product_ordered_inventories`) is the only stock. `marketplace_vendor_products.quantity` and `vendor_sku` are legacy and no longer read or written; the columns and their data were kept. Inventory is decremented once, by Bagisto's `OrderItemRepository::manageInventory`. Because only the owner can edit a product's inventory, a vendor cannot sell another vendor's stock. Inventory sources themselves are global (not per vendor). Platform products use normal Bagisto inventory.

### Catalog, cart and checkout

- Multi-vendor offers, `MIN(price)` and vendor counts were removed. The Marketplace shows Bagisto's price and "Sold by <owner>".
- Simple, virtual and downloadable products are added from the Marketplace page. Configurable products link to Bagisto's product page so its option picker and configurable add-to-cart are used.
- `GuardMarketplaceCartAdd` (`checkout.cart.add.before`) rejects products whose owner is a suspended, pending or rejected vendor, or that are unlisted, on every cart path (Marketplace route, Bagisto shop and API). `validateCartItem` deactivates such lines later, so checkout cannot complete with them. Platform products and products with no owner keep normal Bagisto behaviour.
- Historical snapshots are not migrated. Old order items keep `vendor_product_id`, `vendor_sku` and `vendor_price` from the offer era, and the admin order panel and financialization read only the snapshot.

### Migrations and data classification

| Migration | What it does |
|---|---|
| `2026_12_11_000001_add_type_to_marketplace_vendors_table` | adds `type` (default `regular`), inserts the Platform vendor. Fails without changes if slug `platform` is used by another vendor. Down refuses while the Platform owns products. |
| `2026_12_11_000002_enforce_single_owner_on_marketplace_vendor_products` | runs `ProductOwnershipAudit`, refuses to continue (no changes) if any product has two owners or a row points at a missing product/vendor, assigns safe cases, logs everything in `marketplace_ownership_audit_log`, then replaces unique `(vendor_id, product_id)` with unique `product_id`. Down restores the old index and removes only the rows it inserted. |
| `2026_12_11_000003_create_marketplace_vendor_admins_table` | product console accounts and the "Marketplace Vendor" role. |

Classification per product family (parent plus variants):

- No owner anywhere → Platform, listing `draft` (not shown until an admin lists it).
- One regular vendor owns some members, and owns every variant row that exists → missing rows created for that vendor.
- Already Platform → missing rows filled in as Platform.
- Two owners on one product, or different vendors inside one family → **not changed**, logged as `manual_review`.

Manual resolution: run `php artisan marketplace:ownership-audit` (read-only). For duplicates, delete the extra `marketplace_vendor_products` rows by hand after agreeing the owner with the vendors, then rerun the migration. For `manual_review` families, open `/admin/marketplace/vendor-products` and assign the owner from the product's ownership panel (this also aligns all variants).

On the local development database the migrations ran on an empty catalog (0 products, 0 offers), so nothing needed classification. Rollback and re-migration were both verified there.

### Tests

`MarketplaceProductOwnershipTest` (8 tests): single owner, Platform vendor, cross-vendor console requests, forged owner, configurable family, Bagisto cart price, single inventory decrement, historical snapshots. `MarketplaceOrderFinancializationTest` fixtures now create their own products instead of reusing an existing one (two vendors can no longer share a product). Results are in §4.

## 8. PayByCredit checkout visibility

`paybycredit` is **not** a Marketplace class. It is B2B Suite's `Webkul\B2BSuite\Payment\PayByCredit`, registered unconditionally by `B2BSuiteServiceProvider::register()` (merges `Config/payment-methods.php` into `payment_methods`). Bagisto's checkout lists it through `Payment::getPaymentMethods()`, which keeps only methods whose `isAvailable()` is true. Nothing in Marketplace or the theme's `checkout/onepage/payment.blade.php` filters it.

`PayByCredit::isAvailable()` returns false unless **all** of these hold:

1. `sales.payment_methods.paybycredit.active` is on for the channel (default on).
2. The cart exists and has only stockable items (Marketplace simple items qualify).
3. `b2b.credit.settings.active` is on. **Default is `false`** (B2B Suite `Config/admin/system.php`), so on any database where nobody switched it on, the method is hidden.
4. `CreditManager::companyCreditFor($cart->customer)` finds a `b2b_company_credits` row for the customer's company (company account itself, or `companies->first()` for a member).
5. That credit row has `status = 1`. B2B Suite's `CreditManager::getOrCreate()` creates rows with `status = false` and `credit_limit = 0`.

Over-limit carts still show the method (with an "insufficient credit" description) and are blocked by `EnsurePayByCreditWithinLimit` at order placement. Separately, Phase 12C also requires `b2b.general.settings.active` (default `false`) and an active `marketplace_company_payment_policies` row, otherwise the order fails in `CreateMarketplacePaymentPlan` after the method was selectable.

**Confirmed on the fresh local database (2026-12-11, read-only check):** `sales.payment_methods.paybycredit.active` is `true` (condition 1 passes), but `b2b.credit.settings.active` is `false` (default, no `core_config` row), there are 0 company customers and 0 `b2b_company_credits` rows. So the method is hidden by condition 3 first, and would still be hidden by 4 and 5 until an admin creates a company and an **active** credit account (`/admin/b2b/company-credits`). `b2b.general.settings.active` is `1` (set by `b2b-suite:install`) and the channel base currency is EGP. The same flags should be checked on the old development database; the code path is identical. The checkout UX has no "Full payment / Payment terms" choice, and `CreateMarketplacePaymentPlan` always passes no term/installment arguments, so every credit order gets one installment at the policy's maximum term.

## 9. Known limitations

- Store-wide coupling: `ApplyCompanyPlatformFeeToCart` and `FinancializeMarketplaceOrder` run for **every** cart/order, so guest carts, non-company customers and non-EGP channels throw.
- No ledger postings; no refunds, cancellations or reversals; no vendor settlement/withdrawal; no vendor platform fees; no guarantee exposure.
- No UI for payment policies, payments, allocations, plans; no overdue scheduler.
- No admin menu items for Marketplace pages.
- No vendor shipment/fulfilment actions.
- Few automated tests for Phases 5 to 11 (ownership, cart price and inventory are covered by MarketplaceProductOwnershipTest). Tests use .env.testing and the dedicated agisto_b2b_test database.
- `MARKETPLACE-PROGRESS.md` is stale.
- B2B Suite's provider queries config during boot, so a brand-new empty database cannot boot artisan without the workaround in the setup guide.
- Product ownership: owner is not a column in the product datagrid rows (filter only); Elasticsearch-mode admin search totals are not scoped for vendor accounts; inventory sources are global; bundle/grouped/booking are Platform-only; imported or seeded products have no owner until assigned; a disabled (unlinked) product console account stays blocked even if re-enabled until it is linked again; Arabic labels for the new screens fall back to English.

## 10. Outstanding work and recommended order

**Mandatory for MVP**

1. ~~Product-ownership correction~~: implemented 2026-12-11 (§7), not yet committed. Run the ownership audit on any database with real offers before migrating.
2. PayByCredit checkout correction (visible method, Full payment vs Payment terms, installments only if policy allows, pass the choice to `MarketplacePaymentPlanService`).
3. Scope the Marketplace cart/order listeners so non-marketplace or non-company flows do not throw (or make the store explicitly company-only with a clear message).
4. Admin screens: company payment policies, manual payment recording and allocation, plan/installment view; admin menu entries.
5. Ledger postings for order financialization and payments.
6. Phase 12D refunds and cancellation reversals (credit, plans, fee, commission, ledger).
7. Vendor settlement statements and withdrawals (manual payout first).
8. Overdue installment scheduler.
9. Manual QA checklist with seeded test company, vendor, admin accounts.

**Later enhancements**

- Vendor platform fees/subscriptions, guarantee exposure, automated payouts (e.g. Paymob), vendor shipments, vendor storefront pages, GraphQL coverage for Marketplace, reporting dashboards.

Recommended next step: the product-ownership correction, because cart, discovery, financial snapshots and every later vendor flow depend on it, followed by the PayByCredit checkout correction.
