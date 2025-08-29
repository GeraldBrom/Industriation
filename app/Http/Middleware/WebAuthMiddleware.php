<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class WebAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Проверяем токен из cookie или session
        $token = $request->cookie('auth_token')
               ?? $request->session()->get('auth_token')
               ?? ($_COOKIE['auth_token'] ?? null);

        if ($token) {
            // Проверяем валидность токена Sanctum
            $accessToken = PersonalAccessToken::findToken($token);

            if ($accessToken && ! $accessToken->expires_at?->isPast()) {
                // Устанавливаем пользователя для текущего запроса без использования Auth::login
                // который не работает с RequestGuard в Sanctum
                $request->setUserResolver(function () use ($accessToken) {
                    return $accessToken->tokenable;
                });
                $accessToken->update(['last_used_at' => now()]);
            }
        }

        return $next($request);
    }
}
