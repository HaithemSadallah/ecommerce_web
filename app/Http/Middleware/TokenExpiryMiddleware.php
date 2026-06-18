<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TokenExpiryMiddleware
{
    // عدد الأيام بدون استخدام قبل ما يصير logout تلقائي
    const INACTIVE_DAYS = 2;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if (!$token) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $lastUsed = $token->last_used_at ?? $token->created_at;

        // إذا ما استخدم الـ token أكثر من يومين → احذفه وارجع 401
        if ($lastUsed && $lastUsed->diffInDays(now()) >= self::INACTIVE_DAYS) {
            $token->delete();
            return response()->json([
                'message'   => 'Session expired due to inactivity. Please login again.',
                'code'      => 'TOKEN_EXPIRED',
            ], 401);
        }

        return $next($request);
    }
}
