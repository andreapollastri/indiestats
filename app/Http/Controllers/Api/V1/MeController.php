<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Who the token belongs to, and what it may do.
 */
class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        return response()->json([
            'data' => [
                'user' => new UserResource($request->user()),
                'token' => [
                    'name' => $token?->name,
                    'abilities' => $token?->abilities ?? [],
                    'expires_at' => $token?->expires_at?->toIso8601String(),
                ],
            ],
        ]);
    }
}
