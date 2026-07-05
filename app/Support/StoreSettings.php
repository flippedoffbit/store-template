<?php

namespace App\Support;

use App\Models\Setting;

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

    private function get(string $group, string $key, mixed $default): mixed
    {
        $setting = Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }
}
