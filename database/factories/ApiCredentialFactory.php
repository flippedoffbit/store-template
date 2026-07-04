<?php

namespace Database\Factories;

use App\Models\ApiCredential;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApiCredential>
 */
class ApiCredentialFactory extends Factory
{
    /**
     * Fixed plaintext so tests can authenticate as "{key_id}.test-secret".
     */
    public const PLAINTEXT_SECRET = 'test-secret';

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->words(2, true),
            'key_id' => Str::random(24),
            'secret_hash' => Hash::make(self::PLAINTEXT_SECRET),
            'permissions' => [],
        ];
    }
}
