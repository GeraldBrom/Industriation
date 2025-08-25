<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Infrastructure\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FileUploadService
{
    private const S3_PATH = 'shop/contact-form/';
    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
    private const MAX_FILE_SIZE = 10240; // 10MB в KB

    public function uploadFile(UploadedFile $file, string $type): ?array
    {
        try {
            // Проверяем расширение файла
            $extension = strtolower($file->getClientOriginalExtension());
            if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
                throw new \InvalidArgumentException("Недопустимое расширение файла: {$extension}");
            }

            // Проверяем размер файла
            if ($file->getSize() > self::MAX_FILE_SIZE * 1024) {
                throw new \InvalidArgumentException("Файл слишком большой. Максимальный размер: " . (self::MAX_FILE_SIZE / 1024) . "MB");
            }

            // Генерируем уникальное имя файла
            $fileName = $this->generateFileName($file, $type);
            $filePath = self::S3_PATH . $fileName;

            // Загружаем файл в S3
            $uploaded = Storage::disk('s3')->put($filePath, file_get_contents($file->getRealPath()), 'private');

            if (!$uploaded) {
                throw new \Exception('Не удалось загрузить файл в S3');
            }

            // Получаем URL файла (используем config для базового URL)
            $s3BaseUrl = config('filesystems.disks.s3.url');
            $fileUrl = $s3BaseUrl ? rtrim($s3BaseUrl, '/') . '/' . $filePath : null;

            Log::info('Файл успешно загружен в S3', [
                'original_name' => $file->getClientOriginalName(),
                's3_path' => $filePath,
                's3_url' => $fileUrl,
                'size' => $file->getSize(),
                'type' => $type
            ]);

            return [
                'original_name' => $file->getClientOriginalName(),
                's3_path' => $filePath,
                's3_url' => $fileUrl,
                'size' => $file->getSize(),
                'extension' => $extension,
                'type' => $type
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при загрузке файла в S3', [
                'error' => $e->getMessage(),
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'file_type' => $type
            ]);

            throw $e;
        }
    }

    /**
     * Получить данные файла для сохранения в базу данных
     */
    public function getFileDataForDatabase(UploadedFile $file, string $type): ?array
    {
        try {
            $uploadResult = $this->uploadFile($file, $type);
            
            if (!$uploadResult) {
                return null;
            }

            // Возвращаем только данные, необходимые для базы данных
            return [
                'original_name' => $uploadResult['original_name'],
                's3_path' => $uploadResult['s3_path'],
            ];

        } catch (\Exception $e) {
            Log::error('Ошибка при получении данных файла для БД', [
                'error' => $e->getMessage(),
                'file_name' => $file->getClientOriginalName(),
                'type' => $type
            ]);

            return null;
        }
    }

    private function generateFileName(UploadedFile $file, string $type): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $randomString = Str::random(8);
        $extension = strtolower($file->getClientOriginalExtension());
        
        return "{$type}_{$timestamp}_{$randomString}.{$extension}";
    }

    public function deleteFile(string $s3Path): bool
    {
        try {
            if (Storage::disk('s3')->exists($s3Path)) {
                Storage::disk('s3')->delete($s3Path);
                Log::info('Файл удален из S3', ['s3_path' => $s3Path]);
                return true;
            }
            return false;
        } catch (\Exception $e) {
            Log::error('Ошибка при удалении файла из S3', [
                'error' => $e->getMessage(),
                's3_path' => $s3Path
            ]);
            return false;
        }
    }
}
