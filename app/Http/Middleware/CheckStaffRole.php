<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckStaffRole
{
    /**
     * Проверяет, имеет ли пользователь права персонала (admin или manager).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'Пользователь не аутентифицирован'
            ], 401);
        }

        if (!$request->user()->isStaff()) {
            return response()->json([
                'success' => false,
                'message' => 'Недостаточно прав для выполнения операции'
            ], 403);
        }

        return $next($request);
    }
}
