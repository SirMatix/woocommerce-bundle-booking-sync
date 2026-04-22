# WooCommerce Bundle Booking Sync

## Description
WooCommerce Bundle Booking Sync synchronizes stock between bundle products and linked session products (including booking-style session products). The plugin blocks bundle checkout when any linked session does not have enough stock, and it keeps bundle stock status aligned with session stock changes.

## What is covered
- Bundle stock validation during add-to-cart.
- Session stock reduction after paid/processing bundle orders.
- Bundle stock status auto-refresh after session stock changes.
- Guard against duplicate stock reduction with order-level idempotency flag.
- Query optimization for related bundles with WordPress object cache.

## Requirements
- PHP 7.4+
- WordPress 5.0+
- WooCommerce 4.0+
- WooCommerce Bookings (optional, when booking products are used)

## Installation
1. Upload plugin files to `/wp-content/plugins/woocommerce-bundle-booking-sync`.
2. Activate plugin in WordPress admin.
3. Ensure WooCommerce is installed and active.
4. Configure bundle product meta `_bundle_session_ids` as either:
   - serialized array of product IDs, or
   - comma-separated list of product IDs.

## Core behavior
1. **Bundle purchase validation**
   - If any linked session has stock lower than requested bundle quantity, add-to-cart is blocked.
2. **Bundle order stock sync**
   - On `processing` / `completed` status, each linked session stock is decreased by ordered bundle quantity.
   - Sync executes once per order due to `_wcbbs_stock_synced` meta flag.
3. **Session stock impact on bundles**
   - Whenever session stock changes, all related bundles are recalculated and set to `instock` / `outofstock`.

## Functional test checklist (manual)
1. Create sessions S1/S2 and bundle B linked to S1+S2.
2. Set S1=5, S2=5, add B to cart, place order (qty 1).
   - Expected: S1=4, S2=4.
3. Set S2=0, try adding B.
   - Expected: add-to-cart blocked with error notice.
4. Buy single session S1 until stock is 0.
   - Expected: linked bundle B stock status switches to out of stock.
5. Restock S1 above 0.
   - Expected: bundle B returns to in stock (if all linked sessions > 0).

## Compatibility test matrix (recommended)
- WordPress: 5.0, latest stable
- WooCommerce: 4.x baseline + latest stable
- WooCommerce Bookings: currently used store version + latest stable

## Notes for large stores
- Related-bundle lookups are cached for short periods (`wp_cache_*`).
- Product queries fetch only IDs and disable row counts to reduce query cost.
- Ensure persistent object cache (Redis/Memcached) for best performance at scale.
