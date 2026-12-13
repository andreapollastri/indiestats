<?php

namespace App\Mcp\Tools\Concerns;

use App\Mcp\McpScope;
use App\Models\Site;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * The `site` argument of a tool: asked for on /mcp, absent on /mcp/sites/{key}, where the
 * endpoint already says which site it is.
 */
trait WorksOnSite
{
    /**
     * @return array<string, Type>
     */
    protected function siteProperty(JsonSchema $schema): array
    {
        if (app(McpScope::class)->bound() instanceof Site) {
            return [];
        }

        return ['site' => $schema->string()->description('The site: a key from list-sites (its exact name or one of its domains works too). Leave it out when the token reaches one site only.')];
    }

    /**
     * @return array{key: string, name: string}
     */
    protected function siteHeading(Site $site): array
    {
        return ['key' => $site->public_key, 'name' => $site->name];
    }
}
