<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

abstract class Controller
{
    /**
     * Resolve the authenticated user from a Bearer token without requiring
     * the auth:sanctum middleware. Used on public routes that optionally
     * expose user-specific flags (is_voted, is_supported, etc.).
     */
    protected function resolveOptionalViewer(Request $request): ?User
    {
        $token = $request->bearerToken();

        if (!$token) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($token);

        if (!$accessToken) {
            return null;
        }

        $tokenable = $accessToken->tokenable;

        return $tokenable instanceof User ? $tokenable : null;
    }
}
