<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Presentation\Controllers;

use App\Domain\Contacts\Application\DTOs\ContactFormDTO;
use App\Domain\Contacts\Application\Services\ContactService;
use App\Domain\Contacts\Presentation\Requests\ContactFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class ContactController extends Controller
{
    public function __construct(
        private ContactService $contactService
    ) {}

    public function submitForm(ContactFormRequest $request): JsonResponse
    {
        try {
            // Создаем DTO из валидированных данных
            $formData = ContactFormDTO::fromArray($request->validated());

            // Обрабатываем заявку
            $result = $this->contactService->submitContactForm($formData);

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Заявка успешно отправлена. Мы свяжемся с вами в ближайшее время.',
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Произошла ошибка при отправке заявки. Попробуйте еще раз.',
            ], 500);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации: '.$e->getMessage(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Неожиданная ошибка в ContactController', [
                'error' => $e->getMessage(),
                'request_data' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Произошла внутренняя ошибка сервера. Попробуйте позже.',
            ], 500);
        }
    }
}
