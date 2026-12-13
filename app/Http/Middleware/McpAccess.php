<?php

namespace App\Http\Middleware;

use App\Mcp\McpScope;
use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The door of the MCP server: closed when it is switched off (MCP_ENABLED), and on
 * /mcp/sites/{site} open only to who can open that site with that token. A site out of reach
 * answers 404, like one that does not exist.
 */
class McpAccess
{
    public function __construct(private readonly McpScope $scope) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('api.mcp.enabled', true), 404);

        $key = $request->route('site');
        $this->scope->bind(null);

        if ($key !== null) {
            $site = is_string($key) && Str::isUuid($key)
                ? $this->scope->sites()->where('public_key', $key)->first()
                : null;

            abort_unless($site instanceof Site, 404);

            $this->scope->bind($site);
        }

        return $next($request);
    }
}
