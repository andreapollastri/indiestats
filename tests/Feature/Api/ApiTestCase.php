<?php

namespace Tests\Feature\Api;

use App\Api\TokenAbility;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Acts as the owner of a token with the given abilities.
     *
     * @param  list<string>  $abilities
     */
    protected function token(?User $user = null, array $abilities = [TokenAbility::StatsRead]): User
    {
        $user ??= User::factory()->admin()->create(['timezone' => 'UTC', 'locale' => 'en']);
        Sanctum::actingAs($user, $abilities);

        return $user;
    }

    protected function site(User $owner, string $name = 'Blog'): Site
    {
        return $owner->ownedSites()->create(['name' => $name, 'allowed_domains' => strtolower($name).'.example']);
    }
}
