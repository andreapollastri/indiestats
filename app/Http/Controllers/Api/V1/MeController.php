<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use DateTimeInterface;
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
        $expiresAt = $token?->expires_at;

        return response()->json([
            'data' => [
                'user' => new UserResource($request->user()),
                'token' => [
                    'name' => is_string($token?->name) ? $token->name : null,
                    'abilities' => is_array($token?->abilities) ? $token->abilities : [],
                    'expires_at' => $expiresAt instanceof DateTimeInterface ? $expiresAt->format(DATE_ATOM) : null,
                ],
            ],
        ]);
    }
}
