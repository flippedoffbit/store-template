# Theme Guide

This document is the complete contract for building a storefront theme for
this application. It's written to be sufficient on its own — a new theme
should be buildable from this guide without reading the storefront's PHP
source, only the domain services it calls out.

---

## 1. Directory structure

Every theme lives at `resources/themes/{name}/`:

```
resources/themes/{name}/
  views/
    layouts/
      app.blade.php       # main site chrome — header, footer, {{ $slot }}
      guest.blade.php      # auth pages — centered card, {{ $slot }}
    pages/                 # one view per full-page Livewire component
      home.blade.php
      category-show.blade.php
      product-show.blade.php
      blog-index.blade.php
      blog-show.blade.php
      cart.blade.php
      checkout.blade.php
      order-confirmation.blade.php
      page-show.blade.php
      faqs.blade.php
      search-results.blade.php
      auth/
        login.blade.php
        register.blade.php
        forgot-password.blade.php
        reset-password.blade.php
      account/
        overview.blade.php
        order-history.blade.php
        order-show.blade.php
        profile.blade.php
        addresses.blade.php
        wishlist.blade.php
    livewire/               # nested/partial component views
      cart-drawer.blade.php
      search.blade.php
      product-variant-picker.blade.php
    sections/               # one partial per PageSectionType value
      hero.blade.php
      featured_products.blade.php
      category_grid.blade.php
      banner.blade.php
      testimonials.blade.php
      newsletter.blade.php
    partials/
      menu.blade.php
      flash.blade.php
      account-nav.blade.php
  css/
    app.css                 # Tailwind entry (`@import 'tailwindcss';` + theme tokens)
  js/
    app.js                  # theme JS (Livewire/Alpine are auto-injected by
                             # @livewireStyles/@livewireScripts — you only
                             # need this file for extra theme-specific JS)
```

The `default` theme is the exhaustive reference implementation — every page
and component listed above exists there with real markup, not placeholders.

## 2. View resolution (`App\Providers\ThemeServiceProvider`)

The active theme's name comes from `App\Support\ActiveTheme::name()`, which
reads the `settings` table (`group='theme'`, `key='active'`), defaulting to
`'default'`. It's editable from the admin panel at **Settings → Theme**
(`App\Filament\Pages\Settings`) — the dropdown options are auto-populated
from the directory names under `resources/themes/`.

`ThemeServiceProvider::boot()` registers a `theme::` view namespace against
**two** paths, in this order:

1. `resources/themes/{active}/views`
2. `resources/themes/default/views`

Laravel's view finder searches a namespace's paths in array order and uses
the first match. This means: **a new theme only needs to override the views
it wants to change** — anything it doesn't define falls straight through to
the default theme's copy, with zero extra code. If your new theme is
`resources/themes/minimal/` and only defines `views/pages/home.blade.php`,
every other page (cart, checkout, account, …) is served from `default`
automatically.

All storefront code renders views through this namespace —
`view('theme::pages.home')`, never a bare `view('pages.home')`.

## 3. Asset pipeline (Vite)

`vite.config.js` scans `resources/themes/*/{css/app.css,js/app.js}` at build
time and feeds whatever it finds into `laravel-vite-plugin`'s `input` array.
**Adding a new theme's assets requires no changes to `vite.config.js`** —
just create `resources/themes/{name}/css/app.css` and/or `js/app.js` and
they're picked up on the next `npm run build`/`npm run dev`.

Layouts load the *active* theme's compiled assets via:

```blade
@vite(app(\App\Support\ActiveTheme::class)->viteEntries())
```

`ActiveTheme::viteEntries()` returns the active theme's own
`css/app.css`/`js/app.js` paths (filtered to only the ones that actually
exist on disk, so a JS-less theme doesn't 404).

Each theme's `css/app.css` is a self-contained Tailwind 4 entry:

```css
@import 'tailwindcss';
@source '../views/**/*.blade.php';   /* so Tailwind scans this theme's own views */

@theme {
    --font-sans: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
    /* theme-specific design tokens go here */
}
```

## 4. Cart & session identification

`App\Domain\Storefront\Services\CartResolver::resolve(): Cart` is the single
entry point for "what cart is this request for":

- **Authenticated**: the user's `status=active` `Cart` (created on first use).
- **Guest**: a `Cart` keyed by a long-lived cookie (`store_cart_token`, 1
  year, not tied to the session ID — survives session-driver changes/expiry).

On login (`Illuminate\Auth\Events\Login`, listened to in
`AppServiceProvider::boot()`), any guest cart matching the request's cookie
is merged into the newly-authenticated user's cart — duplicate variant lines
have their quantities summed, and the guest cart is marked `merged`. This
fires automatically for any code path that goes through `Auth::attempt()` or
`Auth::login()` — a theme's login/register components don't need to do
anything extra for this to work.

Every Livewire component that reads or mutates the cart should
`use App\Livewire\Concerns\HasCart;`, which exposes `$this->cart` as a
`#[Computed]` property already resolved for the current request.

## 5. Money & enum display conventions

Every `*_paise` column (and `CartTotals` field) is an `App\Support\Money`
value object. Render it with `->format()` (`₹1,234.56`) — never treat it as
a raw integer in a view. There's no dedicated Blade component for this;
`{{ $variant->price_paise->format() }}` is the idiom used throughout the
default theme.

Enum-cast columns (`$order->status`, `$payment->state`, …) are native PHP
backed enums — compare with `=== SomeEnum::Case`, render `->value` or a
human label as needed.

## 6. `PageSection` — the homepage builder contract

`App\Models\PageSection::active()->forPage('home')->orderBy('sort_order')->get()`
(both `active()` — is_active + starts_at/ends_at window — and `forPage()`
are query scopes on the model) returns the sections an admin configured via
**Settings → Page Sections** in Filament. The homepage view loops them and
includes a themed partial per type:

```blade
@foreach ($sections as $section)
    @include("theme::sections.{$section->type->value}", ['section' => $section])
@endforeach
```

Partial filenames match the `App\Enums\PageSectionType` string value exactly
(underscores, not kebab-case): `hero.blade.php`, `featured_products.blade.php`,
`category_grid.blade.php`, `banner.blade.php`, `testimonials.blade.php`,
`newsletter.blade.php`.

**Every section's `settings` JSON blob contains all types' keys
simultaneously** (a quirk of how the Filament admin form dehydrates hidden
fields — harmless, just means your partial should only read its own type's
keys and ignore the rest). Exact keys per type, as of the current
`App\Filament\Resources\PageSections\Schemas\PageSectionForm`:

| Type | Keys |
|---|---|
| `hero` | `hero_heading`, `hero_subheading`, `hero_image_path`, `hero_cta_label`, `hero_cta_url` |
| `featured_products` | `featured_heading`, `featured_product_ids` (array of Product IDs), `featured_limit` (int) |
| `category_grid` | `category_grid_heading`, `category_grid_category_ids` (array of Category IDs), `category_grid_columns` (int) |
| `banner` | `banner_image_path`, `banner_link_url`, `banner_heading` |
| `testimonials` | `testimonials_heading`, `testimonials_limit` (int) |
| `newsletter` | `newsletter_heading`, `newsletter_subheading`, `newsletter_placeholder_text` |

If this table and the actual `PageSectionForm` ever disagree, trust the form
— it's the single source of truth an admin edits against.

## 7. Menus & navigation

`App\Models\Menu::where('location', 'header'|'footer'|'mobile')->with('items')->first()`
returns a menu; `theme::partials.menu` renders its item tree (top-level items
with their immediate children as a dropdown). Each `MenuItem::resolvedUrl(): string`
resolves `link_target` per `link_type` (`url` → used as-is; `category`/`page`/`product`
→ looked up by slug against the matching storefront route) — always call
this rather than reading `link_target` directly.

Each `MenuItem` may also carry an optional `icon` (a Blade-icon name such as
`heroicon-o-home`, chosen from a curated list in the admin's menu editor).
`theme::partials.menu` renders it beside the label with `@svg($item->icon, …)`
when present. Footer links are just menus with `location = 'footer'`, edited
under **Menus** in the admin panel — no code change to add or reorder them.

Three menu partials cover the three surfaces:

- `theme::partials.menu` — horizontal header nav (children as hover dropdowns).
- `theme::partials.footer-menu` — one footer column per menu: the menu's
  `name` is the column heading, items a vertical link list. The default layout
  fetches **all** `footer`-location menus and renders one column each, so a
  store can have "Support", "Company", "Legal"… columns purely from admin data.
- `theme::partials.mobile-menu` — vertical list for the slide-over drawer the
  layout shows below `md:`. The drawer uses the `mobile`-location menu when one
  exists, else falls back to the `header` menu.

## 7a. Branding & appearance tokens (admin → Settings → Appearance)

`App\Support\StoreSettings` exposes runtime, admin-editable branding that the
`default` layout already consumes — a new theme gets it for free if it reuses
these hooks:

- **Name / tagline / logo / favicon**: `siteName()`, `tagline()`, `logoUrl()`,
  `logoDarkUrl()`, `faviconUrl()`. The layout renders the logo (with a
  `prefers-color-scheme: dark` variant) or falls back to the site name.
- **Primary colour**: the layout injects `--color-primary` /
  `--color-primary-hover` / `--color-primary-foreground` into a `<style>` block
  **after** the compiled CSS (so it overrides the theme's `@theme` default).
  Use `bg-primary` / `text-primary` / `hover:bg-primary-hover` /
  `text-primary-foreground` on brand touchpoints (buttons, links, active states)
  and they recolour automatically.
- **Icon style**: `iconPack()` returns `outline`, `solid` or `mini`. Render
  heroicons through `@include('theme::partials.icon', ['name' => 'shopping-bag',
  'class' => 'h-6 w-6'])` (base name, no `-o-`/`-s-`/`-m-` prefix) so the whole
  storefront follows the admin's chosen style. Pass `'pack' => 'outline'` to force one.
- **Social links**: `socialLinks()` returns `[['platform','url'], …]`;
  `theme::partials.social-icons` renders them with brand SVGs. Add a platform by
  extending both `Appearance::SOCIAL_PLATFORMS` and that partial's `@switch`.
- **Announcement bar**: `announcementBar()` returns
  `['enabled' => bool, 'text' => string, 'url' => ?string]` — `enabled` is only
  true when there's non-blank text. The default layout renders it as a
  `bg-primary` strip above the header (a link when `url` is set).
- **Footer content**: `footerDescription()` (blurb under the logo, falls back
  to the tagline), `contactEmail()` / `contactPhone()` plus the company address
  for the "Get in touch" column (gated by `footerShowsContact()`),
  `footerShowsNewsletter()` for the signup form
  (`livewire:storefront.newsletter-signup`), and `copyrightText()` for the
  bottom line (`''` = generate "© {year} {site name}").

## 8. Livewire component contract

All storefront components live under `app/Livewire/Storefront/` (namespace
`App\Livewire\Storefront`). Full-page components carry
`#[Layout('theme::layouts.app')]` (or `...guest` for the 4 auth pages) and
are routed directly (`Route::get($uri, ComponentClass::class)` in
`routes/web.php`) per Livewire 3's full-page-component convention — there
are no separate controllers. Nested components (`ProductVariantPicker`,
`CartDrawer`, `Search`) are mounted via `<livewire:storefront.kebab-name />`
tags inside a parent's Blade view.

**Cart event convention**: any mutation to the cart (add/remove/update
quantity, coupon apply/remove) calls `$this->dispatch('cart-updated')`.
`CartDrawer` listens via `#[On('cart-updated')]` and busts its `HasCart`
`#[Computed]` cache with `unset($this->cart)` to reflect the change
immediately — any new component that mutates the cart should dispatch this
same event so the header drawer stays in sync.

### Catalog & search

| Component | Route / mount | Contract |
|---|---|---|
| `Home` | `GET /` (`home`) | `#[Computed] sections()` — active `PageSection`s for `page=home`. `subscribeToNewsletter()` action (validates `newsletterEmail`, creates a `NewsletterSubscriber`). |
| `CategoryShow` | `GET /c/{category:slug}` (`category.show`) | Public `Category $category` (route-bound). `#[Computed] products()` — paginated, filtered by bound `minPrice`/`maxPrice`/`inStockOnly` properties (`updated()` hook resets pagination on filter change). |
| `ProductShow` | `GET /p/{product:slug}` (`product.show`) | Public `Product $product` (route-bound). Hosts `<livewire:storefront.product-variant-picker :product="$product" />`. |
| `ProductVariantPicker` | nested (no route) | `mount(Product $product)` precomputes a variant lookup table (attribute-value signature → variant id/price/`available()`) once. `selectOption(attributeId, valueId)`, `optionAvailable(attributeId, valueId): ?int`, `#[Computed] selectedVariant(): ?array`, `addToCart()` (uses `HasCart`, dispatches `cart-updated`). |
| `Search` | nested in `theme::layouts.app` header (no route) | Public `query` (`wire:model.live.debounce.300ms`). `#[Computed] results()` — top-5 `Product::search($query)` matches, only when non-empty. |
| `SearchResults` | `GET /search` (`search`) | Public `query` bound to the URL via `#[Url(as: 'q')]`. `updatedQuery()` resets pagination. Full paginated `Product::search($query)`. |

### Cart & checkout

| Component | Route / mount | Contract |
|---|---|---|
| `CartDrawer` | nested in `theme::layouts.app` header (no route) | `use HasCart`. `incrementItem`/`decrementItem`/`removeItem(itemId)`, all dispatch `cart-updated`. `#[On('cart-updated')] refreshCart()` busts the cart cache. Open/close is pure Alpine client state (no server round-trip). |
| `CartPage` | `GET /cart` (`cart`) | `use HasCart`. `updateQuantity(itemId, qty)` (deletes on 0), `removeItem(itemId)`, `applyCoupon()`/`removeCoupon()` (sets/clears `$cart->coupon_id`). `#[Computed] totals(): CartTotals` via `CartPricingService::price($this->cart)` (no address — shipping is priced at checkout, not here). |
| `Checkout` | `GET /checkout` (`checkout`) | Public `int $step` (1 = address, 2 = payment, 3 = review) via `goToStep()`. `mount()` redirects to `/cart` if empty. Billing/shipping address fields as public properties, a `shipToBillingAddress` toggle. `#[Computed] paymentGateways()` — enabled `PaymentGateway`s. `#[Computed] totals(): CartTotals` (priced with the shipping address once entered). `placeOrder(CheckoutService $checkoutService)` — the **only** call site that creates an `Order` (never build one manually), redirects to `orders.confirmation` on success. |
| `OrderConfirmation` | `GET /orders/{order:ulid}/confirmation` (`orders.confirmation`) | `mount(Order $order)` (explicit, eager-loads `items`/`payments`/`addresses`). `statusMessage(): string` — friendly copy keyed off `$order->payments->last()?->state`. **No ownership check** — the ULID is treated as a bearer credential (same pattern as `download_permissions.access_token`), so this page must stay reachable by an unauthenticated guest who just checked out. |

### Customer auth (`App\Livewire\Storefront\Auth`)

| Component | Route | Contract |
|---|---|---|
| `Login` | `GET /login` (`login`, `guest` middleware) | `#[Validate]` on `email`/`password` + a `remember` bool. `submit()` calls `Auth::attempt()`, then `session()->regenerate()` (use the `session()` helper, not `request()->session()` — the latter throws under `Livewire::test()`, which skips session middleware), then `redirect()->intended(route('home'))`. |
| `Register` | `GET /register` (`register`) | Validates unique email + `Password::default()` rule + confirmation. Creates the `User`, `Auth::login()`s it (this fires `Illuminate\Auth\Events\Login` same as `attempt()`, so cart-merge — §4 — happens automatically), redirects home. |
| `ForgotPassword` | `GET /forgot-password` (`password.request`) | `submit()` calls `Password::sendResetLink()`; always shows the same generic "if an account exists…" message regardless of outcome (no account-enumeration leak). |
| `ResetPassword` | `GET /reset-password/{token}` (`password.reset`) | `mount(string $token)`. `submit()` calls `Password::reset()`, dispatches `PasswordReset` event on success, redirects to login; shows one generic error message on any failure (invalid/expired token, etc.). |
| `Logout` | `POST /account/logout` (`account.logout`, `auth` middleware) | Plain invokable class (not a Livewire component) — `Auth::guard('web')->logout()` + session invalidation/token regeneration. |

### Account & CMS (`App\Livewire\Storefront\Account`, plus `PageShow`/`Faqs`)

All account routes are under `auth` middleware, prefix `/account`, name prefix `account.`.

| Component | Route | Contract |
|---|---|---|
| `Overview` | `GET /account` (`account.overview`) | Last 5 orders + quick links. |
| `OrderHistory` | `GET /account/orders` (`account.orders`) | Paginated `auth()->user()->orders()`. |
| `OrderShow` | `GET /account/orders/{order:ulid}` (`account.orders.show`) | `mount()` runs `abort_unless($this->order->user_id === auth()->id(), 403)` — unlike `OrderConfirmation`, this one **is** ownership-checked, since it's reached from the logged-in account area, not a bearer link. |
| `Profile` | `GET /account/profile` (`account.profile`) | `updateProfile()` (name/email/phone/gstin, email uniqueness ignoring self) and a separate `updatePassword()` (requires current-password `Hash::check()`). |
| `Addresses` | `GET /account/addresses` (`account.addresses`) | `addNew()`/`edit(id)`/`save()`/`delete(id)`/`cancel()`, plus `makeDefaultBilling(id)`/`makeDefaultShipping(id)` (unset-then-set in a `DB::transaction`, verifies address ownership before mutating). |
| `WishlistPage` | `GET /account/wishlist` (`account.wishlist`) | `removeItem(itemId)`. Handles a user having no `Wishlist` row yet (empty state, not an error). |
| `PageShow` | `GET /pages/{page:slug}` (`pages.show`) | `mount()` runs `abort_unless(status === PublishStatus::Published, 404)`. Renders `Page::$content` defensively (flat string array, or `{content:...}`/`{text:...}` objects — the schema has no fixed block format yet). |
| `Faqs` | `GET /faqs` (`faqs`) | Active FAQs ordered by `sort_order`; groups by `category` only if more than one distinct category is actually present in the data. |

## 9. Building a new theme — checklist

1. `mkdir -p resources/themes/{name}/{views,css,js}`.
2. Copy `resources/themes/default/css/app.css` as a starting point, adjust
   `@theme` tokens.
3. Override only the views you want to change under `views/` — anything
   else falls back to `default` automatically (§2).
4. `npm run build` (or `npm run dev`) — your theme's assets are picked up
   automatically (§3).
5. Set the active theme at **Settings → Theme** in the admin panel.
