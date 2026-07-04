<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\SubscriptionRenewal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionRenewal>
 */
class SubscriptionRenewalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'status' => 'scheduled',
            'attempt' => 1,
            'scheduled_for' => now(),
        ];
    }
}
