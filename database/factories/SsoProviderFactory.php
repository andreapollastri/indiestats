<?php

namespace Database\Factories;

use App\Models\SsoProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SsoProvider>
 */
class SsoProviderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(2);

        return [
            'slug' => $slug,
            'name' => 'Company SSO',
            'preset' => 'custom',
            'issuer' => 'https://idp.example.test',
            'client_id' => 'indiestats',
            'client_secret' => 'provider-secret',
            'scopes' => 'openid profile email',
            'email_claim' => 'email',
            'enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['enabled' => false]);
    }
}
