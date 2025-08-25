<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Application\Services;

use App\Domain\Contacts\Application\DTOs\ContactFormDTO;
use App\Domain\Contacts\Infrastructure\Repositories\FormRepository;
use App\Domain\Contacts\Infrastructure\Services\EmailNotificationService;
use App\Domain\Contacts\Infrastructure\Services\FileUploadService;
use Illuminate\Support\Facades\Log;

class ContactService
{
    public function __construct(
        private EmailNotificationService $emailService,
        private FileUploadService $fileUploadService,
        private FormRepository $formRepository
    ) {}

    public function submitContactForm(ContactFormDTO $formData): bool
    {
        try {
            $uploadedFiles = [];
            $dataForJson = [];
            $formDataForDb = [
                'name' => $formData->name->getValue(),
                'phone' => $formData->phone->getValue(),
                'email' => $formData->email->getValue(),
            ];

            // Добавляем сообщение в JSON данные
            if ($formData->message) {
                $dataForJson['message'] = $formData->message;
            }

            // Ищем пользователя по номеру телефона
            $user = $this->formRepository->findUserByPhone($formData->phone->getValue());
            if ($user) {
                $formDataForDb['user_id'] = $user->id;
                Log::info('Найден пользователь по номеру телефона', [
                    'user_id' => $user->id,
                    'phone' => $formData->phone->getValue()
                ]);
            }

            // Загружаем файлы в S3 и получаем данные для БД
            if ($formData->specificationFile) {
                try {
                    $fileData = $this->fileUploadService->getFileDataForDatabase(
                        $formData->specificationFile, 
                        'specification'
                    );
                    
                    if ($fileData) {
                        $dataForJson['specification_file_original_name'] = $fileData['original_name'];
                        $dataForJson['specification_file_s3_path'] = $fileData['s3_path'];
                        
                        // Сохраняем полную информацию о файле для email
                        $uploadedFiles['specification'] = [
                            'original_name' => $fileData['original_name'],
                            's3_path' => $fileData['s3_path'],
                            'type' => 'specification'
                        ];
                    }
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
                    $fileData = $this->fileUploadService->getFileDataForDatabase(
                        $formData->requisitesFile, 
                        'requisites'
                    );
                    
                    if ($fileData) {
                        $dataForJson['requisites_file_original_name'] = $fileData['original_name'];
                        $dataForJson['requisites_file_s3_path'] = $fileData['s3_path'];
                        
                        // Сохраняем полную информацию о файле для email
                        $uploadedFiles['requisites'] = [
                            'original_name' => $fileData['original_name'],
                            's3_path' => $fileData['s3_path'],
                            'type' => 'requisites'
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error('Ошибка при загрузке файла реквизитов', [
                        'error' => $e->getMessage(),
                        'file_name' => $formData->requisitesFile->getClientOriginalName()
                    ]);
                    // Продолжаем обработку, даже если файл не загрузился
                }
            }

            // Добавляем JSON данные в массив для сохранения
            if (!empty($dataForJson)) {
                $formDataForDb['data'] = $dataForJson;
            }

            // Создаем заявку в базе данных
            $form = $this->formRepository->create($formDataForDb);
            
            Log::info('Заявка успешно создана в базе данных', [
                'form_id' => $form->id,
                'form_data' => $formDataForDb
            ]);

            // Отправляем уведомление на email с прикрепленными файлами
            $emailSent = $this->emailService->sendContactRequest($form, $uploadedFiles);

            if (!$emailSent) {
                // Если email не отправился, удаляем загруженные файлы
                $this->cleanupUploadedFiles($uploadedFiles);
                throw new \Exception('Не удалось отправить email уведомление');
            }

            Log::info('Успешно обработана заявка с сайта', [
                'form_id' => $form->id,
                'contact_data' => $formDataForDb,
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
