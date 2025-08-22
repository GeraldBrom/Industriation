<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Application\Services;

use App\Domain\Contacts\Application\DTOs\ContactFormDTO;
use App\Domain\Contacts\Domain\Entities\ContactRequest;
use App\Domain\Contacts\Infrastructure\Services\EmailNotificationService;
use App\Domain\Contacts\Infrastructure\Services\FileUploadService;
use Illuminate\Support\Facades\Log;

class ContactService
{
    public function __construct(
        private EmailNotificationService $emailService,
        private FileUploadService $fileUploadService
    ) {}

    public function submitContactForm(ContactFormDTO $formData): bool
    {
        try {
            $uploadedFiles = [];

            // Загружаем файлы в S3, если они есть
            if ($formData->specificationFile) {
                try {
                    $uploadedFiles['specification'] = $this->fileUploadService->uploadFile(
                        $formData->specificationFile, 
                        'specification'
                    );
                } catch (\Exception $e) {
                    Log::error('Ошибка при загрузке файла спецификации', [
                        'error' => $e->getMessage(),
                        'file_name' => $formData->specificationFile->getClientOriginalName()
                    ]);
                    // Продолжаем обработку, даже если файл не загрузился
                }
            }

            if ($formData->requisitesFile) {
                try {
                    $uploadedFiles['requisites'] = $this->fileUploadService->uploadFile(
                        $formData->requisitesFile, 
                        'requisites'
                    );
                } catch (\Exception $e) {
                    Log::error('Ошибка при загрузке файла реквизитов', [
                        'error' => $e->getMessage(),
                        'file_name' => $formData->requisitesFile->getClientOriginalName()
                    ]);
                    // Продолжаем обработку, даже если файл не загрузился
                }
            }

            // Создаем сущность заявки
            $contactRequest = ContactRequest::create(
                name: $formData->name,
                phone: $formData->phone,
                email: $formData->email,
                message: $formData->message
            );

            // Отправляем уведомление на email с прикрепленными файлами
            $emailSent = $this->emailService->sendContactRequest($contactRequest, $uploadedFiles);

            if (!$emailSent) {
                // Если email не отправился, удаляем загруженные файлы
                $this->cleanupUploadedFiles($uploadedFiles);
                throw new \Exception('Не удалось отправить email уведомление');
            }

            Log::info('Успешно обработана заявка с сайта', [
                'contact_data' => $contactRequest->toArray(),
                'uploaded_files' => $uploadedFiles
            ]);

            return true;

        } catch (\Exception $e) {
            // В случае ошибки удаляем загруженные файлы
            if (isset($uploadedFiles)) {
                $this->cleanupUploadedFiles($uploadedFiles);
            }

            Log::error('Ошибка при обработке заявки с сайта', [
                'error' => $e->getMessage(),
                'form_data' => $formData->toArray()
            ]);

            throw $e;
        }
    }

    private function cleanupUploadedFiles(array $uploadedFiles): void
    {
        foreach ($uploadedFiles as $fileInfo) {
            if (isset($fileInfo['s3_path'])) {
                try {
                    $this->fileUploadService->deleteFile($fileInfo['s3_path']);
                } catch (\Exception $e) {
                    Log::error('Не удалось удалить файл при очистке', [
                        's3_path' => $fileInfo['s3_path'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
    }
}
