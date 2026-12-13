<?php

return [

    /*
    |--------------------------------------------------------------------------
    | REST API
    |--------------------------------------------------------------------------
    |
    | Requests a minute for each personal access token, and the largest page a
    | list answers with. The API is documented at /api/v1/openapi.json.
    |
    */

    'rate_limit' => (int) env('API_RATE_LIMIT', 120),

    'max_per_page' => 100,

    /*
    |--------------------------------------------------------------------------
    | MCP server
    |--------------------------------------------------------------------------
    |
    | For AI clients, with the same personal access tokens and the same limit
    | of requests as the REST API: /mcp answers every site the owner of the
    | token reaches, /mcp/sites/{key} one site. What it serves is aggregated:
    | no visitor identifiers.
    |
    */

    'mcp' => [
        'enabled' => (bool) env('MCP_ENABLED', true),
    ],

];
