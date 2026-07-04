<?php

namespace Database\Factories;

use App\Models\HsnCode;
use App\Models\TaxRateOverride;
use App\Models\TaxZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxRateOverride>
 */
class TaxRateOverrideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'hsn_code_id' => HsnCode::factory(),
            'tax_zone_id' => TaxZone::factory(),
            'rate_bps' => fake()->randomElement([0, 500, 1200, 1800, 2800]),
            'effective_from' => now()->subDay()->toDateString(),
        ];
    }
}
