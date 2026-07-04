# E-Commerce Platform — Build Plan & Database Schema

> **Status:** All phases complete — Phase 0 (foundation), Phase 1 (commerce domain schema), Phase 2 (pricing/tax/shipping/coupon engines), Phase 3 (payment layer + FakeGateway), Phase 4 (orders, inventory reservations, checkout orchestration), Phase 4.5 (digital goods & subscriptions, feature-flagged), Phase 5 (Filament admin), Phase 6 (theme system + default theme + THEME_GUIDE.md), Phase 7 (import pipeline), Phase 8 (notifications, SEO, invoices, health, polish), and Phase 8.5 (marketing, retention & developer API). Remaining work is limited to the deliberately-deferred bolt-ons in §5 (multi-vendor, memberships, bookings, etc.) — say the word if any of those become in-scope.
> **Last updated:** 2026-07-04

---

## 1. Stack (locked)

| Concern | Choice |
|---|---|
| Framework | Laravel 13.8, PHP 8.4 |
| Database | SQLite + WAL (`journal_mode=wal`, `busy_timeout=5000`, `foreign_keys=ON`) — **no SQLite-only SQL**, painless swap to MySQL/Postgres |
| Redis | queues, cache, sessions |
| Admin | Filament 4 |
| Storefront | Livewire 3 + Alpine.js + Tailwind CSS 4 |
| Search | Laravel Scout (DB driver now → Meilisearch later, config-only swap) |
| Tests | Pest |

## 2. Global conventions (enforced from line one)

- **Money:** every monetary column is `bigInteger` **paise (INR minor units)**, suffixed `_paise`, signed (allows refunds/adjustments), cast via `App\Support\MoneyCast` backed by an immutable `App\Support\Money` value object. **No floats, no decimals, anywhere.**
- **Enums:** stored as `string`, cast to PHP native enums. **No DB `enum` type** (portability).
- **Public IDs:** customer-facing tables (`orders`, `payments`, `refunds`, `subscriptions`, `gift_cards`) carry a `ulid` unique column beside the bigint PK. FKs use bigint PKs.
- **JSON:** `json` columns (portable SQLite 3.38+/MySQL 8/PG).
- **Timestamps** on every table; `softDeletes` on catalog, orders, payments where noted.
- **FKs** via `foreignId(...)->constrained()`, enforced by `PRAGMA foreign_keys=ON`.
- **Basis points (`_bps`)** for rates/percentages (integer, e.g. 1800 = 18%) — never store a percentage as a float.

---

## 3. Phase plan

Each phase ends with a green test suite and is independently reviewable. Phases 2, 3, 4, 4.5 are **hard money-correctness gates**.

### Phase 0 — Foundation & guardrails *(no domain code)*
Install Filament 4, Livewire 3, Scout, Pennant (gateway flags), Spatie Permission + Activitylog, DomPDF, Pest. Wire SQLite WAL/busy_timeout/foreign_keys in `AppServiceProvider::boot`. Build the `Money` value object + `MoneyCast`. Enum + portability conventions. `composer test` + Pint + a two-DB migration smoke test.

### Phase 1 — Commerce domain: migrations + models + factories + seeders *(no UI)*
Full schema (§4). `migrate:fresh --seed` yields a 30+ product demo catalog with variants, color/size swatches, images, categories, brands, HSN/tax, shipping zones, coupons. Relationship + Money-cast tests.

### Phase 2 — Pricing / tax / shipping / coupon engines *(services, no UI)*
Strategy interfaces (`TaxStrategy`, `ShippingStrategy`, `DiscountStrategy`) + `CartPricingService`. **Money-critical Pest tests:** GST CGST/SGST/IGST split by state, HSN rates, tax-inclusive vs exclusive display, coupon math (percentage/fixed/free-ship/min-cart/usage-limits/stackability/individual-use/exclude-sale/BOGO), shipping (flat/weight/cart-value/free-threshold/class-based), multi-currency display conversion.

### Phase 3 — Payment layer + FakeGateway *(over-engineered core)*
`PaymentGateway` interface, driver bases, config+DB registry, payments **state machine** with logged transitions + illegal-transition exceptions, raw-callback ingestion + idempotent processing job, proxy adapter layer (HMAC), reconciliation + expiry scheduled jobs. Drivers: Razorpay, RedirectGateway base, ManualGateway, **CodGateway**, FakeGateway (success/failure/delayed/duplicate/malformed/never-arrives). Payment-token vault + deposits/partial. Feature tests for every transition + every FakeGateway scenario.

### Phase 4 — Orders, inventory reservations, checkout orchestration *(services + tests)*
Order creation with full line-item snapshots, stock reservation on order creation, release-on-failure/expiry job, "order paid when any payment paid", order event timeline, order notes/fees, line-item partial refunds + restock, admin/draft/phone orders, local pickup + delivery slots, download-permission granting. End-to-end checkout test with FakeGateway.

### Phase 4.5 — Digital goods & Subscriptions *(money-critical gate, feature-flagged)*
Downloadable delivery (secure token, limits, expiry). Recurring engine: plans, subscriptions, renewals, dunning/retry, proration, trial→active, cancel-at-period-end, pause. **Own Pest suite.**

### Phase 5 — Filament admin
Domain resources; gateway management; manual-review screen (raw-callback history + verify-again + mark-paid/failed with mandatory reason, audit-logged); reconciliation dashboard; roles/permissions (owner/manager/support — support can't override payments); settings pages; audit log; page-section builder; gift cards / wallet / loyalty; Q&A moderation; CMS/menu/redirect managers; webhook management; dashboard widgets (revenue today/7d/30d, orders by status, gateway success rate, stuck-payment + low-stock alerts).

### Phase 6 — Theme system + `THEME_GUIDE.md` + default theme
`ThemeServiceProvider` resolves views to active theme with default fallback. Per-theme Vite entry + Tailwind config. View-model/composer contract documented in `THEME_GUIDE.md` (complete enough for an LLM to build a theme from it alone). Livewire components (cart drawer, variant/swatch picker, search, checkout steps) expose behavior, markup in theme layer. Default theme = exhaustive reference. Homepage from `page_sections`.

### Phase 7 — Import pipeline (Temu/Shein/CSV)
`ProductImportSource` interface; Csv/Json/ScraperApi drivers; `import_staging` tables (raw + normalized + errors); Filament diff/edit/approve/bulk/duplicate-detect; image-download job (no hotlinking); pluggable `TextRewriter` stub; price rules + currency conversion table.

### Phase 8 — Notifications, SEO, invoices, health, polish
Queued transactional mail (order confirmation, payment received/failed+retry, shipped+tracking, refund). Notification abstraction (WhatsApp/SMS-ready, log stub). Admin alerts (manual_review, reconciliation failures, import failures). SEO (slugs/canonical/OG/JSON-LD/sitemap/robots/redirects). GST invoice PDF via queued job. Checkout/payment rate limiting. `/up` health (DB/Redis/queue-depth).

### Phase 8.5 — Marketing, retention & developer API
Abandoned-cart recovery, back-in-stock waitlist, newsletter, referrals; outbound webhooks + REST API + analytics lookup rebuild jobs.

---

## 4. Database schema

### 4.1 Catalog — products & taxonomy

**`brands`** — `id`, `name`, `slug`⚿, `description`, `logo_path`, `website`, `is_active`, `meta_title`, `meta_description`, `sort_order`, softDeletes.

**`categories`** — `id`, `parent_id`(self-FK), `name`, `slug`⚿, `description`, `image_path`, `hsn_code_id`(FK), `tax_class_id`(FK), `is_active`, `sort_order`, `meta_title`, `meta_description`, `_lft`/`_rgt`/`depth`(nested-set), softDeletes.

**`products`** (SPU / parent) — `id`, `ulid`⚿, `brand_id`(FK), `product_type`(simple|variable|grouped|external|bundle|subscription|digital), `name`, `slug`⚿, `sku`(nullable, for simple), `short_description`, `description`, `hsn_code_id`(FK), `tax_class_id`(FK), `shipping_class_id`(FK), `is_active`, `is_featured`, `is_virtual`, `is_downloadable`, `is_sold_individually`, `is_gift_card`, `status`(draft|published|archived), `catalog_visibility`(visible|catalog_only|search_only|hidden), `weight_grams`, `min_order_qty`, `max_order_qty`, `external_url`, `button_text`, `purchase_note`, `min_price_paise`/`max_price_paise`(denormalized listing cache), `default_variant_id`(FK), `rating_avg`/`rating_count`(denormalized), `published_at`, `meta_title`, `meta_description`, `og_image_path`, `search_synonyms`(json), softDeletes.

### 4.2 Variants, attributes & swatches (colors/sizes/custom) — **detailed**

This is the WooCommerce global-attributes + per-product-variations model, with swatch support.

**`attributes`** (reusable global attributes) — `id`, `name`(Color/Size/Material), `slug`⚿, `type`(**select | color | image | button | text**), `is_variant_defining`(bool — can generate SKUs), `sort_order`, `product_id`(nullable — **null = global**, set = product-local custom attribute).
- `type=color` → renders a hex swatch, `type=image` → renders an image swatch, `type=button` → labelled pill, `type=select` → dropdown.

**`attribute_values`** (the options) — `id`, `attribute_id`(FK), `value`(Red / L / Cotton), `label`(display), `color_hex`(nullable — e.g. `#C0392B` for color swatch), `image_path`(nullable — for image swatch), `sort_order`. Uniq `(attribute_id, value)`.

**`product_attribute`** (per-product attribute config — WooCommerce "Attributes" tab) — `id`, `product_id`(FK), `attribute_id`(FK), `is_variation`(bool — participates in variant generation), `is_visible`(bool — show in "Additional Information"), `position`, `options`(json — the subset of `attribute_value` ids this product actually offers, e.g. only Red/Blue/Black of the global Color set). Uniq `(product_id, attribute_id)`.

**`product_variants`** (SKU — a concrete combination) — `id`, `ulid`⚿, `product_id`(FK), `sku`⚿, `name`(nullable, e.g. "Red / L"), `price_paise`, `compare_at_price_paise`(strike-through), `sale_price_paise`, `sale_starts_at`, `sale_ends_at`, `cost_paise`(margin), `weight_grams`(falls back to product), `barcode`, `image_id`(FK media — the swatch/hero image shown when this variant is selected), `is_active`, `position`, softDeletes.

**`product_attribute_value`** (variant ↔ its option, the combination that defines the SKU) — `id`, `product_variant_id`(FK), `attribute_id`(FK), `attribute_value_id`(FK). Uniq `(product_variant_id, attribute_id)`. Example: variant "Red / L" has two rows → (Color→Red), (Size→L).

**Variant selection UX support:**
- The Livewire **variant/swatch picker** reads `product_attribute` (ordered defining attributes + their `options`) to render swatches, and matches the user's selected option-set against `product_attribute_value` to resolve the exact `product_variant` (price, stock, image swap).
- Unavailable/out-of-stock combinations are computed from the reservation-aware `available` count and greyed out.
- Selecting a color with an `image_path` or a variant with `image_id` swaps the gallery.

**`media`** (polymorphic images/files) — `id`, `imageable_id`+`imageable_type`(product | variant | category | brand | review | post), `disk`, `path`, `alt`, `is_primary`, `sort_order`, `width`, `height`, `source_url`(import provenance). Index `(imageable_type, imageable_id, sort_order)`.

**`tags`** — `id`, `name`, `slug`⚿, `type`. **`taggables`** — `tag_id`, `taggable_id`, `taggable_type` (poly, uniq triple).

### 4.3 Product types, relations & content

**`grouped_product_items`** — `id`, `parent_product_id`(FK), `child_product_id`(FK), `sort_order`.
**`product_bundles`** — `id`, `bundle_product_id`(FK), `item_product_id`(FK), `item_variant_id`(FK), `quantity`, `is_optional`, `price_mode`(inherit|fixed|discount), `override_price_paise`, `discount_bps`, `sort_order`.
**`product_relations`** — `id`, `product_id`(FK), `related_product_id`(FK), `type`(related|cross_sell|up_sell), `sort_order`.
**`product_tabs`** — `id`, `product_id`(FK), `title`, `content`, `sort_order`.

### 4.4 Digital / downloadable goods

**`downloadable_files`** — `id`, `product_id`(FK), `product_variant_id`(FK), `name`, `disk`, `path`, `download_limit`, `expiry_days`, `file_hash`.
**`download_permissions`** — `id`, `ulid`, `order_id`(FK), `order_item_id`(FK), `user_id`(FK), `downloadable_file_id`(FK), `access_token`⚿, `downloads_remaining`, `download_count`, `expires_at`, `granted_at`, `revoked_at`.
**`download_logs`** — `id`, `download_permission_id`(FK), `ip`, `user_agent`, `downloaded_at`.

### 4.5 Inventory

**`inventory_items`** — `id`, `product_variant_id`(FK, uniq), `on_hand`, `reserved`, `safety_stock`, `backorderable`, `low_stock_threshold`. Available = `on_hand − reserved`.
**`stock_reservations`** — `id`, `inventory_item_id`(FK), `order_id`(FK), `cart_id`(FK), `quantity`, `status`(active|released|committed|expired), `expires_at`, `released_at`, `reason`. Index `(status, expires_at)`.
**`inventory_movements`** (ledger, append-only) — `id`, `inventory_item_id`(FK), `type`(receipt|sale|return|adjustment|reservation|release), `quantity`(signed), `reference_type`+`reference_id`(poly), `actor_id`(FK), `note`, `created_at`.
**`stock_notifications`** (back-in-stock waitlist) — `id`, `product_variant_id`(FK), `email`, `user_id`(FK), `status`(pending|notified|cancelled), `notified_at`. Index `(product_variant_id, status)`.

### 4.6 Advanced pricing

**`price_tiers`** (bulk/quantity) — `id`, `product_variant_id`(FK), `customer_group_id`(FK), `min_quantity`, `price_paise`. Uniq `(variant, group, min_quantity)`.
**`price_lists`** — `id`, `name`, `customer_group_id`(FK), `currency`, `priority`, `is_active`.
**`price_list_items`** — `id`, `price_list_id`(FK), `product_variant_id`(FK), `price_paise`.

### 4.7 Cart & Wishlist

**`carts`** — `id`, `ulid`⚿, `user_id`(FK), `session_token`, `status`(active|merged|converted|abandoned), `currency`, `coupon_id`(FK), `notes`, `expires_at`. Index `session_token`, `user_id`.
**`cart_items`** — `id`, `cart_id`(FK), `product_variant_id`(FK), `quantity`, `unit_price_paise`(add-time snapshot; re-priced at checkout), `added_at`. Uniq `(cart_id, product_variant_id)`.
**`wishlists`** — `id`, `user_id`(FK), `name`, `is_public`, `share_token`.
**`wishlist_items`** — `id`, `wishlist_id`(FK), `product_id`(FK), `product_variant_id`(FK), `added_at`. Uniq triple.

### 4.8 Orders

**`orders`** — `id`, `ulid`⚿, `number`⚿, `user_id`(FK, nullable=guest), `email`, `phone`, `status`(pending|awaiting_payment|paid|processing|shipped|delivered|cancelled|refunded|partially_refunded), `currency`, `items_subtotal_paise`, `discount_total_paise`, `shipping_total_paise`, `tax_total_paise`, `fee_total_paise`, `grand_total_paise`, `paid_total_paise`, `refunded_total_paise`, `coupon_id`(FK), `coupon_code`(snapshot), `shipping_method`(snapshot), `created_via`(storefront|admin|api|import|subscription), `is_editable`, `customer_note`, `gift_message`, `parent_order_id`(FK — renewals/split), `pickup_location_id`(FK, nullable — Phase 4), `delivery_slot_id`(FK, nullable — Phase 4), `placed_at`, `cancelled_at`, `notes`, `meta`(json), softDeletes.
**`order_items`** — `id`, `order_id`(FK), `product_id`(FK nullable), `product_variant_id`(FK nullable), `name`, `variant_name`, `sku`, `image_path`, `hsn_code`, `unit_price_paise`, `quantity`, `line_subtotal_paise`, `discount_paise`, `tax_rate_bps`, `tax_paise`, `cgst_paise`, `sgst_paise`, `igst_paise`, `line_total_paise`, `attributes_snapshot`(json). **All product data snapshotted — later price/name/attr changes never touch past orders.**
**`order_addresses`** — `id`, `order_id`(FK), `type`(billing|shipping), snapshot: `name,line1,line2,city,state,state_code,pincode,country,phone,gstin`.
**`order_fees`** — `id`, `order_id`(FK), `name`, `amount_paise`, `tax_paise`, `taxable`.
**`order_notes`** — `id`, `order_id`(FK), `type`(private|customer), `note`, `author_id`(FK), `is_system`, `created_at`.
**`order_events`** (machine timeline) — `id`, `order_id`(FK), `type`(placed|payment_transition|status_change|email_sent|refund|note|shipment), `title`, `description`, `actor_type`(system|user|admin), `actor_id`, `data`(json), `created_at`. Index `(order_id, created_at)`.
**`shipments`** — `id`, `order_id`(FK), `carrier`, `tracking_number`, `tracking_url`, `status`, `shipped_at`, `delivered_at`, `meta`(json).

### 4.9 Payments (dedicated subsystem)

**`payment_gateways`** (DB registry) — `id`, `code`⚿, `driver`(razorpay|redirect|manual|cod|fake), `display_name`, `is_enabled`, `mode`(sandbox|live), `credentials`(json, encrypted), `config`(json), `supports_webhooks`, `supports_polling`, `fee_rules`(json), `sort_order`, `logo_path`.
**`payments`** — `id`, `ulid`⚿, `order_id`(FK), `payment_gateway_id`(FK), `gateway_code`(snapshot), `state`(created|initiated|processing|verifying|paid|failed|expired|manual_review), `amount_paise`, `fee_paise`, `currency`, `gateway_payment_id`, `gateway_order_id`, `idempotency_key`⚿, `payment_token_id`(FK), `is_partial`, `deposit_paise`, `attempt_number`, `initiated_at`, `paid_at`, `failed_at`, `expires_at`, `verify_attempts`, `last_verified_at`, `failure_reason`, `meta`(json). Index `order_id`, `state`, `(state, expires_at)`, `(state, last_verified_at)`.
**`payment_transitions`** — `id`, `payment_id`(FK), `from_state`, `to_state`, `actor_type`(system|admin|gateway|reconciliation), `actor_id`, `reason`, `context`(json), `created_at`.
**`payment_callbacks`** (raw ingestion) — `id`, `ulid`, `payment_gateway_id`(FK), `gateway_code`, `payment_id`(FK), `direction`(webhook|redirect|proxy|poll), `headers`(json verbatim), `body`(longtext/json verbatim), `signature`, `signature_valid`, `ip`, `received_at`, `processed_at`, `process_status`(pending|processed|failed|ignored|duplicate), `dedupe_hash`⚿, `error`, `replay_of_id`(self-FK). **Endpoint only stores + dispatches; processing idempotent on `dedupe_hash`; replayable from Filament.**
**`payment_proxies`** (confirmation-proxy adapters) — `id`, `code`⚿, `name`, `gateway_id`(FK), `transformer_class`, `shared_secret`(encrypted), `hmac_algo`, `hmac_header`, `is_active`, `config`(json).
**`payment_tokens`** (vault) — `id`, `ulid`, `user_id`(FK), `payment_gateway_id`(FK), `gateway_token`(encrypted), `type`(card|upi|netbanking), `brand`, `last_four`, `expiry_month`, `expiry_year`, `is_default`, `meta`(json).
**`refunds`** — `id`, `ulid`⚿, `payment_id`(FK), `order_id`(FK), `amount_paise`, `state`(requested|processing|completed|failed|cancelled), `reason`, `gateway_refund_id`, `requested_by`(FK), `idempotency_key`⚿, `processed_at`, `failure_reason`, `meta`(json).
**`refund_transitions`** — like `payment_transitions`, FK `refund_id`.
**`order_refund_items`** (line-level) — `id`, `refund_id`(FK), `order_item_id`(FK), `quantity`, `amount_paise`, `tax_paise`, `restock`.

**Payment rules:** redirect/return URLs NEVER mark paid → always server-to-server `verify()` first. An order has many payment attempts; order = paid when any payment reaches `paid`. Illegal state transitions throw. Initiated payments auto-expire (TTL) releasing reservations. Reconciliation job (every 5 min) polls `verify()` for stuck processing/verifying beyond threshold, escalates to `manual_review` after N attempts.

### 4.10 Subscriptions (feature-flagged)

**`subscription_plans`** — `id`, `product_id`(FK), `name`, `billing_interval`(day|week|month|year), `interval_count`, `price_paise`, `signup_fee_paise`, `trial_days`, `max_cycles`, `is_active`.
**`subscriptions`** — `id`, `ulid`⚿, `user_id`(FK), `subscription_plan_id`(FK), `initial_order_id`(FK), `payment_token_id`(FK), `status`(active|trialing|past_due|paused|cancelled|expired), `current_period_start`, `current_period_end`, `next_billing_at`, `cycles_completed`, `cancel_at_period_end`, `cancelled_at`, `paused_until`, `meta`(json). Index `(status, next_billing_at)`.
**`subscription_items`** — `id`, `subscription_id`(FK), `product_variant_id`(FK), `quantity`, `unit_price_paise`.
**`subscription_renewals`** — `id`, `subscription_id`(FK), `order_id`(FK), `payment_id`(FK), `status`(scheduled|processing|paid|failed|retrying), `attempt`, `scheduled_for`, `processed_at`, `failure_reason`.

### 4.11 Discounts & coupons

**`coupons`** — `id`, `code`⚿, `name`, `type`(percentage|fixed|free_shipping), `value`(bps for %, paise for fixed), `applies_to`(cart|category|product), `min_cart_subtotal_paise`, `max_discount_paise`(cap), `min_quantity`, `max_quantity`, `usage_limit_global`, `usage_limit_per_user`, `used_count`, `is_stackable`, `is_individual_use`, `exclude_sale_items`, `first_order_only`, `email_restrictions`(json), `bogo_config`(json), `is_active`, `starts_at`, `expires_at`, `meta`(json). Index `code`, `(is_active, starts_at, expires_at)`.
**`coupon_targets`** — `id`, `coupon_id`(FK), `target_type`(category|product|variant), `target_id`.
**`coupon_redemptions`** — `id`, `coupon_id`(FK), `user_id`(FK), `order_id`(FK), `discount_paise`, `redeemed_at`. Index `(coupon_id, user_id)`.

### 4.12 Tax (Indian GST, strategy-based)

**`tax_classes`** — `id`, `name`(Standard|Reduced|Zero|Exempt), `slug`, `is_default`.
**`tax_zones`** — `id`, `name`, `state_code`⚿(e.g. "27"), `state_name`, `is_union_territory`.
**`hsn_codes`** — `id`, `code`⚿, `description`, `gst_rate_bps`. CGST/SGST = half each intra-state; IGST = full inter-state; home state from `settings.tax.home_state_code`.
**`tax_rate_overrides`** — `id`, `hsn_code_id`(FK), `tax_zone_id`(FK), `rate_bps`, `effective_from`.
Tax display settings (in `settings`): `prices_include_tax`, `display_shop`, `display_cart`, `round_at`(line|subtotal).

### 4.13 Shipping

**`shipping_classes`** — `id`, `name`, `slug`, `description`.
**`shipping_zones`** — `id`, `name`, `type`(delivery|local_pickup), `strategy`(flat|weight|cart_value), `is_active`, `sort_order`, `free_shipping_threshold_paise`.
**`shipping_zone_pincodes`** — `id`, `shipping_zone_id`(FK), `pincode_start`, `pincode_end`, `priority`. Index `(pincode_start, pincode_end)`.
**`shipping_rates`** — `id`, `shipping_zone_id`(FK), `shipping_class_id`(FK), `name`, `min_weight_grams`, `max_weight_grams`, `min_cart_paise`, `max_cart_paise`, `rate_paise`, `no_class_cost_paise`, `sort_order`.
**`pickup_locations`** — `id`, `name`, `address`, `pincode`, `hours`(json), `is_active`.
**`delivery_slots`** — `id`, `shipping_zone_id`(FK), `date`, `start_time`, `end_time`, `capacity`, `booked_count`, `surcharge_paise`.

### 4.14 Customers

**`users`** (extend) — `phone`, `phone_verified_at`, `default_billing_address_id`(FK), `default_shipping_address_id`(FK), `gstin`, `is_admin`, `avatar_path`. Spatie roles/permissions.
**`addresses`** — `id`, `user_id`(FK), `label`, `name`, `line1`, `line2`, `city`, `state`, `state_code`, `pincode`, `country`, `phone`, `gstin`, `is_default_billing`, `is_default_shipping`.
**`customer_groups`** — `id`, `name`, `slug`, `discount_bps`, `tax_exempt`, `is_default`.
**`customer_group_user`** — pivot `customer_group_id`, `user_id`.

### 4.15 Wallet, loyalty & gift cards

**`wallets`** — `id`, `user_id`(FK, uniq), `balance_paise`, `currency`.
**`wallet_transactions`** — `id`, `ulid`, `wallet_id`(FK), `type`(credit|debit), `amount_paise`, `balance_after_paise`, `source`(refund|gift_card|admin|order|loyalty|referral), `reference_type`+`reference_id`(poly), `note`, `actor_id`, `created_at`.
**`loyalty_accounts`** — `id`, `user_id`(FK, uniq), `points_balance`, `lifetime_points`, `tier`.
**`loyalty_transactions`** — `id`, `loyalty_account_id`(FK), `type`(earn|redeem|expire|adjust), `points`(signed), `order_id`(FK), `expires_at`, `note`, `created_at`.
**`loyalty_rules`** — `id`, `event`(order_paid|signup|review|referral), `points_per_paise`, `fixed_points`, `is_active`, `conditions`(json).
**`gift_cards`** — `id`, `ulid`, `code`⚿(hashed), `initial_balance_paise`, `balance_paise`, `currency`, `status`(active|redeemed|expired|disabled), `purchaser_user_id`(FK), `recipient_email`, `message`, `issued_by`(admin|purchase), `order_id`(FK), `expires_at`, `activated_at`.
**`gift_card_transactions`** — `id`, `gift_card_id`(FK), `type`(issue|redeem|refund|adjust), `amount_paise`, `balance_after_paise`, `order_id`(FK), `created_at`.

### 4.16 Reviews & Q&A

**`reviews`** — `id`, `product_id`(FK), `user_id`(FK), `order_item_id`(FK — verified-purchase), `rating`(1–5), `title`, `body`, `status`(pending|approved|rejected), `is_verified_purchase`, `moderated_by`(FK), `moderated_at`, `helpful_count`. Index `(product_id, status)`.
**`review_images`** — `id`, `review_id`(FK), `disk`, `path`, `sort_order`.
**`product_questions`** — `id`, `product_id`(FK), `user_id`(FK), `body`, `status`, `answer_count`.
**`product_answers`** — `id`, `product_question_id`(FK), `body`, `author_id`(FK), `is_official`, `helpful_count`, `status`.

### 4.17 Marketing & retention

**`newsletter_subscribers`** — `id`, `email`⚿, `user_id`(FK), `status`(subscribed|unsubscribed|pending), `source`, `confirmed_at`, `unsubscribed_at`, `token`.
**`abandoned_carts`** — `id`, `cart_id`(FK), `email`, `recovered_order_id`(FK), `reminders_sent`, `last_reminder_at`, `recovered_at`.
**`referrals`** — `id`, `referrer_user_id`(FK), `referred_email`, `referred_user_id`(FK), `code`, `status`(pending|converted|rewarded), `order_id`(FK), `reward_paise`, `converted_at`.
**`product_views`** (recently-viewed + analytics) — `id`, `product_id`(FK), `user_id`(FK), `session_token`, `viewed_at`.

### 4.18 CMS, content & SEO

**`pages`** — `id`, `title`, `slug`⚿, `content`(blocks json), `status`(draft|published), `template`, `meta_title`, `meta_description`, `published_at`.
**`posts`** (blog) — `id`, `title`, `slug`⚿, `excerpt`, `content`, `author_id`(FK), `featured_image_path`, `status`, `published_at`, `meta_title`, `meta_description`.
**`post_category`** pivot; post tags via `taggables`.
**`faqs`** — `id`, `question`, `answer`, `category`, `sort_order`, `is_active`.
**`menus`** — `id`, `name`, `location`(header|footer|mobile). **`menu_items`** — `id`, `menu_id`(FK), `parent_id`, `label`, `link_type`(url|category|page|product), `link_target`, `sort_order`.
**`redirects`** — `id`, `from_path`⚿, `to_path`, `status_code`(301|302), `hits`, `is_active`.
**`page_sections`** (homepage builder) — `id`, `page`, `type`(hero|featured_products|category_grid|banner|testimonials|newsletter), `title`, `is_active`, `sort_order`, `settings`(json), `starts_at`, `ends_at`. Index `(page, sort_order)`.
**`testimonials`** — `id`, `author`, `role`, `avatar_path`, `body`, `rating`, `is_active`, `sort_order`.
**`banners`** — `id`, `title`, `image_path`, `link_url`, `position`, `is_active`, `starts_at`, `ends_at`.

### 4.19 Import pipeline

**`import_sources`** — `id`, `name`, `driver`(csv|json|scraper_api), `config`(json — endpoint/auth/field_mapping), `price_rule`(json — markup_pct|fixed_margin_paise), `source_currency`, `rewrite_descriptions`, `is_active`.
**`currency_rates`** (import cost conversion) — `id`, `from_currency`, `to_currency`, `rate_bps`, `effective_from`, `set_by`(FK).
**`import_batches`** — `id`, `import_source_id`(FK), `status`(pending|processing|completed|failed), `total_rows`, `staged_count`, `approved_count`, `rejected_count`, `error`, `started_at`, `finished_at`, `actor_id`.
**`import_staging`** — `id`, `import_batch_id`(FK), `import_source_id`(FK), `source_url`, `source_sku`, `raw_payload`(json verbatim), `normalized`(json), `validation_errors`(json), `status`(pending|approved|rejected|imported|duplicate), `duplicate_of_product_id`(FK), `dedupe_key`(index), `computed_price_paise`, `imported_product_id`(FK), `edited_by`(FK). **Nothing reaches `products` until approved.**

### 4.20 Settings, developer surface & analytics

**`settings`** — `id`, `group`(store|tax|shipping|theme|payment|seo), `key`, `value`(json), `is_encrypted`. Uniq `(group, key)`. Holds active theme, home-state code, tax display, etc.
**`currencies`** (display switcher; base = INR paise) — `id`, `code`⚿, `symbol`, `rate_to_base_bps`, `is_active`, `is_base`, `sort_order`. Money stays INR-paise; conversion is display-only, settlement in base.
**`webhooks`** (outbound) — `id`, `name`, `topic`, `delivery_url`, `secret`, `is_active`, `api_version`, `failure_count`.
**`webhook_deliveries`** — `id`, `webhook_id`(FK), `event_id`, `payload`(json), `response_code`, `response_body`, `duration_ms`, `status`(pending|success|failed), `attempt`, `delivered_at`.
**`api_credentials`** — `id`, `user_id`(FK), `label`, `key_id`⚿, `secret_hash`, `permissions`(json), `last_used_at`, `revoked_at`.
**`notification_logs`** — `id`, `channel`(mail|whatsapp|sms|database), `notifiable_type`+`id`, `type`, `status`(queued|sent|failed), `payload`(json), `provider_response`(json), `sent_at`, `error`.
**`order_stats`** (report lookup) — `id`, `order_id`(FK, uniq), `date`, `status`, `customer_id`, `gateway_code`, `net_total_paise`, `tax_paise`, `shipping_paise`, `discount_paise`, `refund_paise`, `num_items`.
**`product_lookup`** (report lookup) — `id`, `order_item_id`(FK, uniq), `product_id`, `variant_id`, `date`, `customer_id`, `quantity`, `net_revenue_paise`, `coupon_code`.
**Framework/package tables:** `jobs`, `job_batches`, `failed_jobs`, `cache`, `sessions`, `password_reset_tokens`, `personal_access_tokens`, Spatie `roles`/`permissions`/`model_has_*`, Spatie `activity_log`.

> ⚿ = unique. Scout uses existing tables + generated indexes (no dedicated table); `Product::toSearchableArray()` feeds price/attrs/category/availability filters.

---

## 5. Deliberately deferred (bolt-ons, not in current plan)

Multi-vendor/marketplace, memberships/content-gating, bookings/appointments, full rewards marketplace, multi-language content translation. Each is a clean addition; say the word.

---

## 6. Open decisions — RESOLVED (signed off 2026-07-04, all defaults approved)

1. **Category hierarchy:** nested-set. ✅
2. **Public IDs:** ULID. ✅
3. **Multi-warehouse:** single stock location for v1. ✅
4. **Guest checkout:** enabled. ✅
5. **Tax home-state:** stored in `settings`. ✅
6. **Subscriptions in v1:** included, flag-gated. ✅
7. **Wallet/gift cards/loyalty:** all three together. ✅
