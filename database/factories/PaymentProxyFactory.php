<?php

namespace Database\Factories;

use App\Domain\Payments\Proxy\IdentityProxyTransformer;
use App\Models\PaymentGateway;
use App\Models\PaymentProxy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentProxy>
 */
class PaymentProxyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'proxy-'.fake()->unique()->numberBetween(1000, 9999),
            'name' => fake()->company().' Proxy',
            'gateway_id' => PaymentGateway::factory(),
            'transformer_class' => IdentityProxyTransformer::class,
            'shared_secret' => 'test-shared-secret',
            'hmac_algo' => 'sha256',
            'hmac_header' => 'x-proxy-signature',
            'is_active' => true,
        ];
    }
}
