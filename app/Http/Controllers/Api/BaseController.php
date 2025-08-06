<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Traits\ChecksStaffRole;
use App\Http\Traits\ClearsCacheAfterMutation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BaseController extends ApiController
{
    use ChecksStaffRole;
    use ClearsCacheAfterMutation;

    /**
     * @var bool Флаг, указывающий, что пользователь не имеет прав персонала
     */
    protected bool $notStaff = false;

    /**
     * Проверка прав персонала для операций создания, обновления и удаления
     */
    public function __construct(protected Request $request)
    {
        $method = $request->method();
        
        // Проверяем доступ только для методов POST, PUT, PATCH, DELETE
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            if ($request->user() && !$request->user()->isStaff()) {
                $this->notStaff = true;
            }
        }
    }
    
    /**
     * Проверка прав доступа перед выполнением методов контроллера
     */
    protected function checkAccess(): ?JsonResponse
    {
        if ($this->notStaff) {
            return response()->json([
                'success' => false,
                'message' => 'Недостаточно прав для выполнения операции',
            ], Response::HTTP_FORBIDDEN);
        }
        
        return null;
    }
    
    /**
     * Очищает кэш после успешной операции изменения данных
     */
    protected function clearCacheAfterSuccessfulMutation(string $type, ?int $id = null): void
    {
        $this->clearCacheAfterMutation($type, $id);
    }
}
