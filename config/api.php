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

];
