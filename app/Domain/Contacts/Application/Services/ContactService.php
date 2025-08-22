<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Application\Services;

use App\Domain\Contacts\Application\DTOs\ContactFormDTO;
use App\Domain\Contacts\Domain\Entities\ContactRequest;
use App\Domain\Contacts\Infrastructure\Services\EmailNotificationService;
use Illuminate\Support\Facades\Log;

class ContactService
{
    public function __construct(
        private EmailNotificationService $emailService
    ) {}

    public function submitContactForm(ContactFormDTO $formData): bool
    {
        try {
            // Создаем сущность заявки
            $contactRequest = ContactRequest::create(
                name: $formData->name,
                phone: $formData->phone,
                email: $formData->email,
                message: $formData->message
            );

            // Отправляем уведомление на email
            $emailSent = $this->emailService->sendContactRequest($contactRequest);

            if (!$emailSent) {
                throw new \Exception('Не удалось отправить email уведомление');
            }

            Log::info('Успешно обработана заявка с сайта', [
                'contact_data' => $contactRequest->toArray()
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Ошибка при обработке заявки с сайта', [
                'error' => $e->getMessage(),
                'form_data' => $formData->toArray()
            ]);

            throw $e;
        }
    }
}
