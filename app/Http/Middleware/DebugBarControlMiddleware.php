<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Barryvdh\Debugbar\Facades\Debugbar;

class DebugBarControlMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // По умолчанию отключаем debugbar
        if (app()->bound('debugbar')) {
            Debugbar::disable();
        }

        // Включаем только если:
        // 1. Передан параметр ?dev=true
        // 2. Приложение в режиме отладки
        // 3. Запрос с локального IP или пользователь с ролью editor
        $shouldEnableDebugbar = $request->get('dev') === 'true' 
            && config('app.debug') 
            && ($this->isAllowedIP($request) || $this->hasEditorRole());

        if ($shouldEnableDebugbar && app()->bound('debugbar')) {
            Debugbar::enable();
            
            // Добавляем информацию о том, что debugbar активирован
            Debugbar::addMessage('🔧 Debug panel activated via ?dev=true', 'info');
            Debugbar::addMessage('Request time: ' . now()->format('Y-m-d H:i:s'), 'info');
            Debugbar::addMessage('User: ' . $this->getUserInfo(), 'info');
        }

        return $next($request);
    }

    /**
     * Проверка разрешенных IP адресов
     */
    private function isAllowedIP(Request $request): bool
    {
        $allowedIPs = [
            '127.0.0.1',
            '::1',
            '192.168.*', // Локальная сеть
            '10.*',      // Локальная сеть
            // Добавьте IP адреса вашей команды
        ];

        $clientIP = $request->ip();

        foreach ($allowedIPs as $allowedIP) {
            if (fnmatch($allowedIP, $clientIP)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Проверка роли editor у пользователя
     */
    private function hasEditorRole(): bool
    {
        return Auth::check() && Auth::user()->role === 'editor';
    }

    /**
     * Получение информации о пользователе для логов
     */
    private function getUserInfo(): string
    {
        if (Auth::check()) {
            return Auth::user()->email . ' (editor)';
        }
        
        return 'Guest (allowed IP)';
    }
}
