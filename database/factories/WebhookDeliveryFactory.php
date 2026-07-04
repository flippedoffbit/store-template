<?php

namespace Database\Factories;

use App\Enums\WebhookDeliveryStatus;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookDelivery>
 */
class WebhookDeliveryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'webhook_id' => Webhook::factory(),
            'event_id' => fake()->uuid(),
            'payload' => ['order_id' => 1],
            'status' => WebhookDeliveryStatus::Pending,
        ];
    }
}
