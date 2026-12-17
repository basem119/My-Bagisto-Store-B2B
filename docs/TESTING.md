# Testing BagHub locally

How to load QA data, which accounts to sign in with, and how to run the automated tests. Everything here is for a local machine only.

## QA seeder

`MarketplaceQaSeeder` creates a small, known set of accounts and products for manual testing.

```bash
php artisan db:seed --class="Webkul\Marketplace\Database\Seeders\MarketplaceQaSeeder"
```

- It only runs when `APP_ENV` is `local` or `testing`. In any other environment, production included, it stops with an error and writes nothing.
- It is safe to run again: records are matched by email, vendor slug and SKU, then updated. Running it again resets every QA password to the one below.
- It writes records directly (it does not go through the vendor application flow), so it sends no emails.
- It needs a working Bagisto install (channel, locales, admin roles, inventory source 1). On an empty database, run the installer first.

## QA logins

All QA accounts share one password: **`BagHubQA-2026!`**

The `.test` domain never receives email, so these addresses cannot reach anyone.

| Who | Sign in at | Email | What it is for |
|---|---|---|---|
| Admin | `/admin` | `qa-admin@baghub.test` | Full-access Bagisto administrator: vendors, ownership, configuration. |
| Vendor owner | `/customer/login`, then `/vendor/baghub-qa-vendor/dashboard` | `qa-vendor-owner@baghub.test` | Storefront customer who owns the active vendor **BagHub QA Vendor**. Opens the vendor portal: orders, products, team, profile. |
| Vendor product console | `/admin` | `qa-vendor-console@baghub.test` | Admin account with the **Marketplace Vendor** role, linked to BagHub QA Vendor. Sees and edits only that vendor's products in Bagisto's product console. |
| Second vendor owner | `/customer/login`, then `/vendor/baghub-qa-supplier-2/dashboard` | `qa-vendor2-owner@baghub.test` | Owns **BagHub QA Supplier 2**, the second vendor for multi-vendor orders. |
| Second vendor product console | `/admin` | `qa-vendor2-console@baghub.test` | **Marketplace Vendor** admin account linked to BagHub QA Supplier 2. |
| Company buyer | `/customer/login` | `qa-company-buyer@baghub.test` | B2B company customer (`type = company`). Use it for marketplace checkout and the buyer fee line. |
| Plain customer | `/customer/login` | `qa-customer@baghub.test` | Ordinary customer with no company. Use it to check that non-company carts behave (story B2). |

## Sample products

Four simple products, owned by BagHub QA Vendor and listed (`active`), with English and Arabic names:

| SKU | English name | Price (EGP) | Stock |
|---|---|---|---|
| `QA-BAG-001` | Women's Leather Handbag, Black | 450 | 120 |
| `QA-BAG-002` | School Backpack 18 inch, Navy | 320 | 200 |
| `QA-BAG-003` | Travel Duffel Bag 55 cm | 610 | 80 |
| `QA-BAG-004` | Men's Bifold Wallet, Brown | 140 | 300 |

Three more products owned by **BagHub QA Supplier 2**, so a cart can mix both vendors:

| SKU | English name | Price (EGP) | Stock |
|---|---|---|---|
| `QA-SUP-001` | Laptop Messenger Bag 15 inch, Grey | 520 | 90 |
| `QA-SUP-002` | Canvas Tote Bag, Beige | 180 | 250 |
| `QA-SUP-003` | Hard-Shell Suitcase 24 inch, Black | 1350 | 40 |

The company buyer has Pay By Credit: an active 20,000 EGP credit limit and a payment policy of up to 90 days and up to 3 installments.

They show at `/marketplace`. To see the Arabic, right-to-left storefront, switch the locale to Arabic in the header (or add `?locale=ar`).

## Useful settings

- **Buyer fee:** Admin › Configuration › Marketplace › Financial Settings › Company platform fee rate. It is `0` at MVP (decision D2); the fee line in cart and checkout is hidden while it is 0. Set it above 0 to check that the line appears.
- **WhatsApp button:** Admin › Configuration › Marketplace › Storefront › WhatsApp number. Empty hides the footer button.
- **Brand files:** `public/themes/shop/baghub/`. The header uses `baghub-logo-horizontal.png`, the navy footer strip `baghub-logo-horizontal-white.png`. Tab and app icons: `favicon.ico` (falls back to `icon-192.png` while it is missing), `apple-touch-icon.png`, and `icon-192.png` / `icon-512.png` in the web app manifest at `/marketplace/manifest.webmanifest`. A favicon uploaded on the channel in the admin takes priority.
- **Home page banners:** the QA seeder also runs `BagHubStorefrontSeeder`, which replaces the home page image carousel slides with the two BagHub banners, both linking to `/marketplace`. It holds no accounts, so it can run on its own in any environment:

  ```
  php artisan db:seed --class="Webkul\Marketplace\Database\Seeders\BagHubStorefrontSeeder"
  ```

  On phones (up to 767 px wide) banner 1 switches to `home-banner-1-mobile.webp`. Saving the carousel in Admin › Appearance drops that mobile image; run the seeder again to restore it.

## Automated tests

Tests run against the separate test database `bagisto_b2b_test`, configured in the git-ignored `.env.testing`. They never touch the dev database.

```bash
# Rebuild the test database from the dev database (content purged)
php scripts/prepare-test-database.php

# Marketplace feature tests
php artisan test packages/Webkul/Marketplace/tests
```

Each test runs inside a database transaction that is rolled back, so the tests also exercise the QA seeder without leaving its data behind.
