<?php

namespace Tests\Feature\Api;

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class DocumentationTest extends ApiTestCase
{
    public function test_the_openapi_description_is_public(): void
    {
        $this->getJson('/api/v1/openapi.json')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('openapi', '3.1.0')
            ->assertJsonPath('info.title', 'IndieStats API')
            ->assertJsonPath('servers.0.url', url('/api/v1'))
            ->assertJsonPath('components.securitySchemes.token.scheme', 'bearer');
    }

    public function test_every_route_of_the_api_is_described_with_the_ability_it_asks_for(): void
    {
        $document = $this->getJson('/api/v1/openapi.json')->json();

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route): bool => Str::startsWith($route->uri(), 'api/v1/') && $route->uri() !== 'api/v1/openapi.json');

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $path = '/'.Str::after($route->uri(), 'api/v1/');
            $path = $path === '/sites/{site}/' ? '/sites/{site}' : rtrim($path, '/');

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $operation = $document['paths'][$path][strtolower($method)] ?? null;
                $this->assertNotNull($operation, "{$method} {$path} is not in the OpenAPI description.");

                $ability = collect($route->gatherMiddleware())->first(fn ($middleware): bool => is_string($middleware) && str_starts_with($middleware, 'ability:'));
                if ($ability !== null) {
                    $this->assertSame(Str::after($ability, 'ability:'), $operation['x-ability'] ?? null, "{$method} {$path} names another ability.");
                }
            }
        }
    }
}
