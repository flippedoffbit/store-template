# Admin panel configuration

The Filament admin panel (`/admin`) is driven entirely by
[`config/filament-admin.php`](../config/filament-admin.php). Every key is
env-overridable, so branding, navigation, features and security can be changed
per-environment without touching code. `App\Providers\Filament\AdminPanelProvider`
reads this config and wires each capability.

> After changing config or `.env`, run `php artisan config:clear` (or
> `config:cache`) for changes to take effect.

## Runtime branding — the Appearance page

`config/filament-admin.php` is the **build-time / per-environment** layer. For
day-to-day branding an admin can edit live (no `.env`, no deploy), use
**Settings → Appearance** (`App\Filament\Pages\Appearance`). It writes to the
`settings` table and is read back by `App\Support\StoreSettings`:

| Control | Setting key | Applies to |
| --- | --- | --- |
| Store name | `branding.site_name` | Storefront header/title/footer (falls back to `company.name`). |
| Tagline | `branding.tagline` | Storefront `<title>` / meta description. |
| Logo / dark logo | `branding.logo_path` / `branding.logo_dark_path` | Storefront header **and** the admin panel logo. |
| Favicon | `branding.favicon_path` | Storefront `<head>` **and** the admin panel favicon. |
| Primary colour | `theme.primary_color` (hex) | Storefront `--color-primary` **and** the admin panel `primary` colour. |
| Icon style | `theme.icon_pack` (`outline`/`solid`/`mini`) | Storefront heroicon variant. |
| Active theme | `theme.active` | Storefront theme folder (see `docs/THEME_GUIDE.md`). |
| Social links | `branding.socials` (repeater) | Storefront footer icons. |
| Announcement bar | `theme.announcement` (`enabled`/`text`/`url`) | Slim primary-colour banner above the storefront header. |
| Footer blurb | `branding.footer_description` | Short paragraph under the footer logo (falls back to the tagline). |
| Contact email / phone | `branding.contact_email` / `branding.contact_phone` | Footer "Get in touch" column. |
| Footer toggles | `theme.footer_show_contact` / `theme.footer_show_newsletter` | Show/hide the contact column and newsletter signup. |
| Copyright line | `branding.copyright_text` | Footer bottom bar (blank = auto "© {year} {site name}"). |

Footer **link columns** are not on this page: every menu assigned to the
`footer` location (Content → Menus) renders as its own titled column, so
admins add/reorder footer links — to CMS pages, categories, products or raw
URLs — without touching code.

Precedence: an explicit config/env value **wins** over the settings value, so
`FILAMENT_BRAND_LOGO`, `FILAMENT_FAVICON` and `FILAMENT_COLOR_PRIMARY` still
override the Appearance page when set. Leave those env keys unset to let the
Appearance page drive the panel. Panel logo/favicon/colour are resolved lazily
at render time, so changes apply immediately with **no `config:cache`** step.

## Branding (`branding`)

| Key | Env | Default | Effect |
| --- | --- | --- | --- |
| `brand_name` | `FILAMENT_BRAND_NAME` | *(store company name)* | Name in sidebar/topbar & tab title. Falls back to `StoreSettings::companyName()`. |
| `brand_logo` | `FILAMENT_BRAND_LOGO` | – | Logo asset path/URL shown instead of the name. |
| `dark_mode_brand_logo` | `FILAMENT_BRAND_LOGO_DARK` | – | Alternate logo for dark theme. |
| `brand_logo_height` | `FILAMENT_BRAND_LOGO_HEIGHT` | `1.5rem` | Logo height (CSS length). |
| `favicon` | `FILAMENT_FAVICON` | – | Favicon asset path. |
| `font` | `FILAMENT_FONT` | `Inter` | Google Font family for the panel. |
| `max_content_width` | `FILAMENT_MAX_CONTENT_WIDTH` | – | Content width. One of the `Filament\Support\Enums\Width` cases, e.g. `Full`, `ScreenExtraLarge`, `SevenExtraLarge`. |

## Colors (`colors`)

Each entry accepts a **named palette** (any constant on
`Filament\Support\Colors\Color`, e.g. `Amber`, `Blue`, `Rose`, `Emerald`) or a
**hex string** like `#f59e0b` (Filament generates the full shade ramp). Only
`primary` is required; null entries use Filament defaults.

| Key | Env | Default |
| --- | --- | --- |
| `primary` | `FILAMENT_COLOR_PRIMARY` | `Amber` |
| `danger` / `warning` / `success` / `info` / `gray` | `FILAMENT_COLOR_*` | – |

## Theme (`theme`)

| Key | Env | Default | Effect |
| --- | --- | --- | --- |
| `dark_mode` | `FILAMENT_DARK_MODE` | `true` | Shows the light/dark toggle. |
| `force` | `FILAMENT_FORCE_THEME` | – | `dark` or `light` locks the panel to that theme and hides the toggle. Overrides `dark_mode`. |

## Navigation (`navigation`)

| Key | Env | Default | Effect |
| --- | --- | --- | --- |
| `top_navigation` | `FILAMENT_TOP_NAVIGATION` | `false` | Move navigation to a top bar instead of the sidebar. |
| `sidebar_collapsible_desktop` | `FILAMENT_SIDEBAR_COLLAPSIBLE` | `true` | Allow collapsing the sidebar on desktop. |
| `sidebar_fully_collapsible` | `FILAMENT_SIDEBAR_FULLY_COLLAPSIBLE` | `false` | Allow hiding the sidebar entirely. |
| `groups` | – | *(10 groups)* | Ordered list of sidebar groups with `icon` (heroicon name) and `collapsible` flag. |

`groups` defines the **order, icon and collapse behaviour** of every sidebar
group. Resources reference these labels via their `$navigationGroup`, so they
slot into the matching group automatically — reorder groups here, not in each
resource. A resource whose group label is absent here still renders (appended,
undecorated).

## Features (`features`)

| Key | Env | Default | Effect |
| --- | --- | --- | --- |
| `spa` | `FILAMENT_SPA` | `true` | Single-page-app navigation (faster, no full reloads). |
| `unsaved_changes_alerts` | `FILAMENT_UNSAVED_CHANGES_ALERTS` | `true` | Warn before leaving a form with unsaved edits. |
| `global_search` | `FILAMENT_GLOBAL_SEARCH` | `true` | Global search box in the topbar. See “Global search” below. |
| `database_notifications` | `FILAMENT_DATABASE_NOTIFICATIONS` | `true` | Notification bell backed by the `notifications` table. |
| `notifications_polling` | `FILAMENT_NOTIFICATIONS_POLLING` | `30s` | How often the bell polls. Set empty to disable polling. |
| `broadcasting` | `FILAMENT_BROADCASTING` | `false` | Real-time notification push. Requires a running broadcast driver (Reverb/Pusher) and `BROADCAST_CONNECTION`. |

## Security (`security`)

| Key | Env | Default | Effect |
| --- | --- | --- | --- |
| `profile` | `FILAMENT_PROFILE` | `true` | Self-service profile/password page in the user menu. |
| `profile_simple` | `FILAMENT_PROFILE_SIMPLE` | `true` | Use Filament's simple (single-page) profile layout. |
| `login_throttle` | `FILAMENT_LOGIN_THROTTLE` | `5` | Failed login attempts per minute before lockout (via `App\Filament\Auth\Login`). |
| `password_reset` | `FILAMENT_PASSWORD_RESET` | `false` | Enable the “forgot password” flow (needs working mail). |
| `registration` | `FILAMENT_REGISTRATION` | `false` | Public admin self-registration. Usually leave off. |
| `email_verification` | `FILAMENT_EMAIL_VERIFICATION` | `false` | Require verified email before entering. **Needs follow-up work — see below.** |
| `two_factor` | `FILAMENT_TWO_FACTOR` | `false` | Authenticator-app 2FA. **Needs follow-up work — see below.** |

## Dashboard (`dashboard`)

| Key | Env | Default | Effect |
| --- | --- | --- | --- |
| `columns` | `FILAMENT_DASHBOARD_COLUMNS` | `2` | Widget grid column count. |
| `filters` | `FILAMENT_DASHBOARD_FILTERS` | `true` | Show the shared date-range filter bar. |
| `widgets.*` | – | *(see config)* | Per-widget on/off toggle; keys render in the order listed. |

Available widget keys: `account`, `revenue_overview`, `orders_by_status`,
`low_stock`, `stuck_payments`, `gateway_success_rate`, `filament_info`.
`revenue_overview` and `orders_by_status` respond to the date-range filter
(`App\Filament\Pages\Dashboard`).

## Global search

The topbar search box is enabled by `features.global_search`, but results only
appear for resources that declare searchable attributes. Currently enabled on:
**Products** (name/sku/slug), **Orders** (number/email/phone/coupon code),
**Categories**, **Brands** (name/slug) and **Coupons** (code/name).

To add another resource, give it a `$recordTitleAttribute` and override
`getGloballySearchableAttributes()` — see `ProductResource` for the pattern.

## Enabling 2FA / email verification later

These two flags are wired but need model/schema changes before they function:

**Two-factor (authenticator app):**
1. Add columns to the `users` table via a migration:
   `app_authentication_secret` (text, nullable) and
   `app_authentication_recovery_codes` (text, nullable), both encrypted casts.
2. Make `App\Models\User` implement `Filament\Models\Contracts\HasAppAuthentication`
   (and `HasAppAuthenticationRecovery` for recovery codes) and add the getter/setter
   methods returning those columns.
3. Set `FILAMENT_TWO_FACTOR=true`. Users then enrol from their profile page.

**Email verification:**
1. Make `App\Models\User` implement
   `Illuminate\Contracts\Auth\MustVerifyEmail`.
2. Ensure mail is configured (`MAIL_*`).
3. Set `FILAMENT_EMAIL_VERIFICATION=true`.
