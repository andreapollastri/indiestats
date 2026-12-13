<?php

use App\Api\TokenAbility;
use App\Http\Middleware\McpAccess;
use App\Http\Middleware\SetUserPreferences;
use App\Mcp\Servers\IndieStatsServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP server
|--------------------------------------------------------------------------
|
| For AI clients (Claude Code, Cursor, VS Code…), with a personal access
| token (Settings → API tokens) in the `Authorization: Bearer …` header.
| A token never reads more than its owner sees in the interface.
|
|   /mcp                every site the token reaches
|   /mcp/sites/{site}   one site: the endpoint to keep in the repository
|                       of the website it measures
|
*/

$middleware = ['auth:sanctum', SetUserPreferences::class, 'ability:'.TokenAbility::StatsRead, 'throttle:api', McpAccess::class];

Mcp::web('/mcp', IndieStatsServer::class)->middleware($middleware)->name('mcp');

Mcp::web('/mcp/sites/{site}', IndieStatsServer::class)->middleware($middleware)->name('mcp.site');
