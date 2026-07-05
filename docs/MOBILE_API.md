# Mobile App API (v1)

A REST API with full parity to the Livewire storefront, for a native mobile client. It reuses the **same models and Domain services** as the web — pricing, GST, coupons, stock reservation, checkout orchestration, and payment initiation all run through the identical code paths, so business rules can never drift between web and app.

- **Base URL:** `/api/mobile/v1`
- **Auth:** Laravel Sanctum personal-access tokens (`Authorization: Bearer {token}`).
- **Format:** JSON. Validation errors → `422` with `{message, errors}`. Auth failures → `401`. Ownership failures → `403`.
- **Money:** every monetary value is an object `{"paise": 123456, "formatted": "₹1,234.56"}`. Do all math on `paise` (integer). Never parse the formatted string.
- **Enums** are emitted as their string value. Public resources use **ULID/slug** in URLs (`{order:ulid}`, `{product:slug}`).
- **Throttling:** `120/min` per token or IP (`throttle:mobile`); auth endpoints `10/min` per IP; checkout has an additional `5 / 60s` per user/IP guard.

## Auth & tokens

| Method | Path | Notes |
|---|---|---|
| POST | `/auth/register` | `{name,email,password,password_confirmation,phone?,ref?,device_name?}` → `{token,user,cart_token}` (201). Honors referral `ref`. |
| POST | `/auth/login` | `{email,password,device_name?}` → `{token,user,cart_token}`. |
| POST | `/auth/logout` | Revokes the calling token. *(auth)* |
| GET | `/auth/me` | Current user. *(auth)* |
| POST | `/auth/forgot-password` | Sends reset link (never discloses account existence). |
| POST | `/auth/reset-password` | `{token,email,password,password_confirmation}`. |

## Guest carts — the `X-Cart-Token` header

The web keys guest carts on a cookie; the API uses a header instead. On the **first** cart write, send no token — the response returns `cart_token` (the cart's `session_token`). **Persist it and send it as `X-Cart-Token` on every subsequent cart/checkout request.** When the user logs in (with `X-Cart-Token` set), the guest cart is merged into their account cart automatically, exactly like the web login flow. Authenticated requests resolve the cart by identity and ignore the header.

## Endpoint groups (67 routes)

- **Catalog (public):** `/home`, `/products`, `/products/{slug}` (incl. `variant_picker` matrix, `related_products`, `reviews_summary`), `/recently-viewed`, `/categories`, `/categories/{slug}`, `/brands`, `/search`, `/search/suggest`, `/pages/{slug}`, `/menus`, `/menus/{location}`, `/faqs`, `/testimonials`.
- **Reviews & Q&A:** `GET /products/{slug}/reviews`, `GET /products/{slug}/questions` (public); `POST` versions *(auth)* — verified-purchase is auto-detected; both moderate to `pending`.
- **Cart (public, guest-safe):** `GET /cart`, `POST /cart/items`, `PATCH/DELETE /cart/items/{item}`, `POST/DELETE /cart/coupon`, `POST /cart/quote` (returns tax + shipping for a given address).
- **Checkout (public):** `GET /checkout/payment-gateways`, `GET /checkout/shipping-options?pincode=` (zone + delivery slots + pickup locations), `POST /checkout`, `GET /orders/{ulid}/status` (poll after payment). Payment settlement stays webhook/reconcile-driven; the app polls status.
- **Account (auth):** `/account/profile` (GET/PATCH), `/account/password`, `/account/overview`, `/account/addresses` (CRUD + `default-billing`/`default-shipping`), `/account/orders`, `/account/orders/{ulid}`, `/account/orders/{ulid}/invoice` (PDF), `/account/referrals` + `/invite`, `/account/wishlist` + items.
- **Value-adds:** `/wallet`, `/loyalty`, `/downloads`, `/subscriptions` (+ `pause`/`resume`/`cancel`), `POST /gift-cards/{code}/redeem` *(auth)*; `/gift-cards/{code}/balance`, `/newsletter/subscribe`, `/currencies` (public).

### Gift cards

`GET /gift-cards/{code}/balance` (public) checks a card. `POST /gift-cards/{code}/redeem` *(auth)* moves the card's remaining balance into the user's **wallet** as store credit (recording a `GiftCardTransaction` + closing the card), which is then spent at checkout via `use_store_credit`. This keeps all order-time money math on the single wallet path rather than adding a parallel gift-card tender.

### Machine-readable specs

- `docs/mobile-api.openapi.json` — OpenAPI 3.1 (import into Swagger UI, or generate a typed client).
- `docs/mobile-api.postman.json` — Postman collection. Set `{{base_url}}`, run **Auth → login** to get a token, then paste it into the `token` variable.

## Checkout request shape

```
POST /api/mobile/v1/checkout   (X-Cart-Token: <token>)
{
  "email": "guest@example.com",          // defaults to the user's email when authenticated
  "phone": "9998887776",                 // optional
  "billing":  { "name","line1","line2?","city","state","state_code?","pincode","phone?","gstin?" },
  "ship_to_billing": true,               // false → also send "shipping": {...}
  "payment_gateway_id": 1,
  "coupon_code": "SAVE10",               // optional
  "customer_note": "...",                // optional
  "use_store_credit": true,              // wallet applied for authenticated users
  "pickup_location_id": null,            // set for local pickup (skips shipping address)
  "delivery_slot_id": null               // optional booked slot
}
```
Response `201`: `{ order, payment: {gateway_order_id, gateway_payment_id, state, amount}, redirect_url, gateway: {code, driver, public_key} }`. For Razorpay, use `gateway.public_key` + `payment.gateway_order_id` with the native SDK; otherwise open `redirect_url`. Then poll `GET /orders/{ulid}/status`.

### Loyalty

`GET /loyalty` returns balance + history. `POST /loyalty/redeem` `{points}` *(auth)* converts points into **wallet** store credit at `settings(loyalty, redeem_paise_per_point)` — default **10 paise/point** (100 points = ₹10) — then spendable at checkout.

**Earning** is rule-driven (`LoyaltyEarningService`, wired via model observers): create an active `LoyaltyRule` in admin for an event and points are awarded automatically. Recognised events: `signup`, `order_paid` (idempotent per order; guests earn nothing), `review_submitted`. Points = `fixed_points` + `floor(basis_paise / points_per_paise)`, where **`points_per_paise` is the paise needed per point** (e.g. `10000` → 1 point per ₹100 spent). With no active rule, nothing is awarded — the feature stays dormant until enabled.

## Not exposed (deliberately)

- **Subscription signup** is omitted (requires a vaulted payment-token flow); management (pause/resume/cancel) is exposed.

See `docs/BUILD_PLAN.md` for the domain model and `routes/mobile.php` for the authoritative route list.
