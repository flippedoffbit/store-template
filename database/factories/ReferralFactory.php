<?php

namespace Database\Factories;

use App\Enums\ReferralStatus;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Referral>
 */
class ReferralFactory extends Factory
{
    public function definition(): array
    {
        return [
            'referrer_user_id' => User::factory(),
            'referred_email' => fake()->safeEmail(),
            'code' => strtoupper(Str::random(8)),
            'status' => ReferralStatus::Pending,
        ];
    }
}
