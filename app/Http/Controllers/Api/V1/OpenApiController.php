<?php

namespace App\Http\Controllers\Api\V1;

use App\Api\OpenApi;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * The OpenAPI description of the API: public, so tools can read it before they have a token.
 */
class OpenApiController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()
            ->json(OpenApi::document(url('/api/v1'), (string) config('app.version')), 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Access-Control-Allow-Origin', '*');
    }
}
