<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Thin reader over the `settings` table (group/key/value json). Falls back to
 * sane defaults when a row hasn't been seeded, so pricing code never has to
 * null-check settings that "should" exist.
 */
class StoreSettings
{
    public function homeStateCode(): string
    {
        return (string) $this->get('tax', 'home_state_code', '27');
    }

    public function pricesIncludeTax(): bool
    {
        return (bool) $this->get('tax', 'prices_include_tax', false);
    }

    public function displayShop(): string
    {
        return (string) $this->get('tax', 'display_shop', 'excl');
    }

    public function displayCart(): string
    {
        return (string) $this->get('tax', 'display_cart', 'excl');
    }

    public function roundAt(): string
    {
        return (string) $this->get('tax', 'round_at', 'line');
    }

    public function checkoutReservationMinutes(): int
    {
        return (int) $this->get('store', 'checkout_reservation_minutes', 30);
    }

    public function paymentTtlMinutes(): int
    {
        return (int) $this->get('payment', 'ttl_minutes', 20);
    }

    public function adminAlertEmail(): string
    {
        return (string) $this->get('store', 'admin_alert_email', config('mail.from.address'));
    }

    public function companyName(): string
    {
        return (string) $this->get('company', 'name', config('app.name'));
    }

    public function companyGstin(): ?string
    {
        return $this->get('company', 'gstin', null);
    }

    public function companyAddressLine1(): string
    {
        return (string) $this->get('company', 'address_line1', '');
    }

    public function companyAddressLine2(): ?string
    {
        return $this->get('company', 'address_line2', null);
    }

    public function companyCity(): string
    {
        return (string) $this->get('company', 'city', '');
    }

    public function companyStateCode(): string
    {
        return (string) $this->get('company', 'state_code', $this->homeStateCode());
    }

    public function companyPincode(): string
    {
        return (string) $this->get('company', 'pincode', '');
    }

    public function abandonedCartThresholdHours(): int
    {
        return (int) $this->get('marketing', 'abandoned_cart_threshold_hours', 3);
    }

    public function abandonedCartMaxReminders(): int
    {
        return (int) $this->get('marketing', 'abandoned_cart_max_reminders', 3);
    }

    public function referralRewardPaise(): int
    {
        return (int) $this->get('marketing', 'referral_reward_paise', 10000);
    }

    /**
     * Store-credit value of one loyalty point, in paise. Default 10 paise/point
     * (100 points = ₹10). Set settings(loyalty, redeem_paise_per_point) to change.
     */
    public function loyaltyRedeemPaisePerPoint(): int
    {
        return (int) $this->get('loyalty', 'redeem_paise_per_point', 10);
    }

    // ── Branding & appearance (admin-editable via the Appearance page) ──────

    /**
     * Public storefront display name. Falls back to the legal company name
     * (and, in turn, `config('app.name')`) so the store always has a name.
     */
    public function siteName(): string
    {
        $name = (string) $this->get('branding', 'site_name', '');

        return $name !== '' ? $name : $this->companyName();
    }

    /** Short tagline shown under the name / in metadata. `''` when unset. */
    public function tagline(): string
    {
        return (string) $this->get('branding', 'tagline', '');
    }

    /** Public URL of the uploaded logo, or null when unset. */
    public function logoUrl(): ?string
    {
        return $this->assetUrl((string) $this->get('branding', 'logo_path', ''));
    }

    /** Public URL of the dark-mode logo variant, or null when unset. */
    public function logoDarkUrl(): ?string
    {
        return $this->assetUrl((string) $this->get('branding', 'logo_dark_path', ''));
    }

    /** Public URL of the uploaded favicon, or null when unset. */
    public function faviconUrl(): ?string
    {
        return $this->assetUrl((string) $this->get('branding', 'favicon_path', ''));
    }

    /**
     * Brand primary colour as a hex string. Defaults to gray-900 (`#111827`),
     * which matches the storefront's out-of-the-box `--color-primary`.
     */
    public function primaryColor(): string
    {
        $hex = (string) $this->get('theme', 'primary_color', '#111827');

        return $this->normalizeHex($hex) ?? '#111827';
    }

    /** A slightly darker shade of the primary colour, for hover states. */
    public function primaryHover(): string
    {
        return $this->shade($this->primaryColor(), -0.12);
    }

    /** Readable foreground (black or white) to place on the primary colour. */
    public function primaryForeground(): string
    {
        return $this->isLight($this->primaryColor()) ? '#111827' : '#ffffff';
    }

    /**
     * Storefront icon style: `outline`, `solid` or `mini`. Themes map this to
     * the matching Blade-icon variant (heroicon-o-* / -s-* / -m-*).
     */
    public function iconPack(): string
    {
        $pack = (string) $this->get('theme', 'icon_pack', 'outline');

        return in_array($pack, ['solid', 'mini'], true) ? $pack : 'outline';
    }

    /**
     * Footer social links as a list of `['platform' => ..., 'url' => ...]`,
     * with blank rows dropped.
     *
     * @return array<int, array{platform: string, url: string}>
     */
    public function socialLinks(): array
    {
        $links = $this->get('branding', 'socials', []);

        if (! is_array($links)) {
            return [];
        }

        return array_values(array_filter(array_map(function ($row): ?array {
            $platform = is_array($row) ? trim((string) ($row['platform'] ?? '')) : '';
            $url = is_array($row) ? trim((string) ($row['url'] ?? '')) : '';

            return $platform !== '' && $url !== '' ? ['platform' => $platform, 'url' => $url] : null;
        }, $links)));
    }

    /**
     * Announcement bar shown above the header. Always returns the full shape;
     * `enabled` is only true when there is also non-blank text to show.
     *
     * @return array{enabled: bool, text: string, url: ?string}
     */
    public function announcementBar(): array
    {
        $raw = $this->get('theme', 'announcement', []);
        $raw = is_array($raw) ? $raw : [];

        $text = trim((string) ($raw['text'] ?? ''));
        $url = trim((string) ($raw['url'] ?? ''));

        return [
            'enabled' => (bool) ($raw['enabled'] ?? false) && $text !== '',
            'text' => $text,
            'url' => $url !== '' ? $url : null,
        ];
    }

    /** Short paragraph shown under the logo in the footer. `''` when unset. */
    public function footerDescription(): string
    {
        return trim((string) $this->get('branding', 'footer_description', ''));
    }

    /**
     * Custom copyright line. `''` means "use the generated default"
     * (© {year} {site name}).
     */
    public function copyrightText(): string
    {
        return trim((string) $this->get('branding', 'copyright_text', ''));
    }

    /** Public contact email shown in the footer, or null when unset. */
    public function contactEmail(): ?string
    {
        $email = trim((string) $this->get('branding', 'contact_email', ''));

        return $email !== '' ? $email : null;
    }

    /** Public contact phone shown in the footer, or null when unset. */
    public function contactPhone(): ?string
    {
        $phone = trim((string) $this->get('branding', 'contact_phone', ''));

        return $phone !== '' ? $phone : null;
    }

    /** Whether the footer shows a newsletter signup form. Default on. */
    public function footerShowsNewsletter(): bool
    {
        return (bool) $this->get('theme', 'footer_show_newsletter', true);
    }

    /**
     * Whether the footer shows a "Get in touch" column (contact email/phone +
     * company address). Only rendered when there is something to show.
     */
    public function footerShowsContact(): bool
    {
        return (bool) $this->get('theme', 'footer_show_contact', true);
    }

    // ── Colour helpers ──────────────────────────────────────────────────────

    /** Resolve a stored public-disk path to a URL, or null when empty. */
    private function assetUrl(string $path): ?string
    {
        $path = trim($path);

        if ($path === '') {
            return null;
        }

        // Already an absolute URL (e.g. an externally-hosted asset).
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /** Normalise `#abc`/`abcdef`/`#ABCDEF` to `#rrggbb`, or null if invalid. */
    private function normalizeHex(string $hex): ?string
    {
        $hex = ltrim(trim($hex), '#');

        if (preg_match('/^[0-9a-fA-F]{3}$/', $hex)) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return preg_match('/^[0-9a-fA-F]{6}$/', $hex) ? '#'.strtolower($hex) : null;
    }

    /** Lighten (positive) or darken (negative) a hex colour by a 0–1 amount. */
    private function shade(string $hex, float $amount): string
    {
        [$r, $g, $b] = $this->rgb($hex);
        $adjust = fn (int $c): int => (int) max(0, min(255, round($c + ($amount * 255))));

        return sprintf('#%02x%02x%02x', $adjust($r), $adjust($g), $adjust($b));
    }

    /** Perceived-luminance test used to pick a readable foreground colour. */
    private function isLight(string $hex): bool
    {
        [$r, $g, $b] = $this->rgb($hex);

        // Rec. 601 luma; > ~0.6 of full scale reads as a "light" background.
        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        $hex = ltrim($this->normalizeHex($hex) ?? '#111827', '#');

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    private function get(string $group, string $key, mixed $default): mixed
    {
        $setting = Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }
}
