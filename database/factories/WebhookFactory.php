<?php

namespace Database\Factories;

use App\Models\Webhook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Webhook>
 */
class WebhookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company().' webhook',
            'topic' => 'order.paid',
            'delivery_url' => 'https://example.test/webhooks/incoming',
            'secret' => fake()->sha256(),
            'is_active' => true,
        ];
    }
}
