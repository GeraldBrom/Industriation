<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Contacts\Application\DTOs\ContactFormDTO;
use App\Domain\Contacts\Application\Services\ContactService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TestContactForm extends Command
{
    protected $signature = 'contact:test 
        {--name=Тестовый пользователь} 
        {--phone=+79991234567} 
        {--email=test@example.com} 
        {--message=Тестовое сообщение для проверки работы формы заявки}
        {--spec-file=}
        {--req-file=}
        {--generate-files : Создать случайные тестовые файлы}';

    protected $description = 'Тестирование функционала отправки контактной формы (с поддержкой файлов)';

    public function __construct(
        private ContactService $contactService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Начинаем тестирование контактной формы...');
        
        $tempFiles = []; // Массив для отслеживания созданных временных файлов
        
        try {
            // Получаем параметры из опций команды
            $name = $this->option('name');
            $phone = $this->option('phone');
            $email = $this->option('email');
            $message = $this->option('message');
            $specFile = $this->option('spec-file');
            $reqFile = $this->option('req-file');
            $generateFiles = $this->option('generate-files');

            $this->info("Тестовые данные:");
            $this->line("Имя: {$name}");
            $this->line("Телефон: {$phone}");
            $this->line("Email: {$email}");
            $this->line("Сообщение: {$message}");
            $this->line("Файл спецификации: " . ($specFile ?: 'не указан'));
            $this->line("Файл реквизитов: " . ($reqFile ?: 'не указан'));
            $this->line("Генерировать файлы: " . ($generateFiles ? 'да' : 'нет'));
            $this->newLine();

            // Создаем массив данных для DTO
            $formDataArray = [
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'message' => $message,
            ];

            // Если указана опция генерации файлов, создаем случайные тестовые файлы
            if ($generateFiles) {
                $this->info('Создаем случайные тестовые файлы...');
                
                $specFile = $this->createRandomTestFile('specification', 'pdf');
                $reqFile = $this->createRandomTestFile('requisites', 'xlsx');
                
                // Добавляем файлы в список для последующей очистки
                $tempFiles[] = $specFile;
                $tempFiles[] = $reqFile;
                
                $this->line("Создан файл спецификации: {$specFile}");
                $this->line("Создан файл реквизитов: {$reqFile}");
            }

            // Добавляем файлы, если они указаны или созданы
            if ($specFile && file_exists($specFile)) {
                $this->info("Загружаем файл спецификации: {$specFile}");
                $formDataArray['specification_file'] = $this->createUploadedFile($specFile, 'specification');
            }

            if ($reqFile && file_exists($reqFile)) {
                $this->info("Загружаем файл реквизитов: {$reqFile}");
                $formDataArray['requisites_file'] = $this->createUploadedFile($reqFile, 'requisites');
            }

            // Создаем DTO
            $formData = ContactFormDTO::fromArray($formDataArray);
            $this->info('DTO создан успешно');

            // Отправляем заявку
            $this->info('Отправляем заявку...');
            $result = $this->contactService->submitContactForm($formData);

            if ($result) {
                $this->info('✅ Заявка успешно отправлена!');
                $this->info('Проверьте почту: ' . config('contact.recipient_email'));
                
                // Очищаем созданные тестовые файлы только после успешной отправки
                if (!empty($tempFiles)) {
                    $this->cleanupTestFiles($tempFiles);
                }
                
                return Command::SUCCESS;
            } else {
                $this->error('❌ Не удалось отправить заявку');
                
                // Очищаем созданные тестовые файлы в случае неудачи
                if (!empty($tempFiles)) {
                    $this->cleanupTestFiles($tempFiles);
                }
                
                return Command::FAILURE;
            }

        } catch (\InvalidArgumentException $e) {
            $this->error('❌ Ошибка валидации: ' . $e->getMessage());
            
            // Очищаем созданные тестовые файлы в случае ошибки
            if (!empty($tempFiles)) {
                $this->cleanupTestFiles($tempFiles);
            }
            
            return Command::FAILURE;
            
        } catch (\Exception $e) {
            $this->error('❌ Неожиданная ошибка: ' . $e->getMessage());
            $this->error('Трассировка: ' . $e->getTraceAsString());
            
            // Очищаем созданные тестовые файлы в случае ошибки
            if (!empty($tempFiles)) {
                $this->cleanupTestFiles($tempFiles);
            }
            
            return Command::FAILURE;
        }
    }

    private function createUploadedFile(string $filePath, string $type): UploadedFile
    {
        $fileName = basename($filePath);
        $mimeType = mime_content_type($filePath);
        $size = filesize($filePath);
        
        $this->line("Создаем UploadedFile для {$type}: {$fileName} ({$mimeType}, {$size} байт)");
        
        return new UploadedFile(
            $filePath,
            $fileName,
            $mimeType,
            $size,
            false, // test
            false  // move - оставляем false, чтобы файл не перемещался
        );
    }

    private function createRandomTestFile(string $type, string $extension): string
    {
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $fileName = "test_{$type}_" . now()->format('Y-m-d_H-i-s') . "_{$extension}.{$extension}";
        $filePath = $tempDir . '/' . $fileName;

        // Создаем содержимое файла в зависимости от типа
        $content = $this->generateFileContent($type, $extension);
        
        file_put_contents($filePath, $content);
        
        return $filePath;
    }

    private function generateFileContent(string $type, string $extension): string
    {
        return match ($extension) {
            'pdf' => $this->generatePdfContent($type),
            'doc', 'docx' => $this->generateDocContent($type),
            'xls', 'xlsx' => $this->generateXlsContent($type),
            default => "Тестовый файл {$type} создан " . now()->format('Y-m-d H:i:s')
        };
    }

    private function generatePdfContent(string $type): string
    {
        // Простое PDF-подобное содержимое для тестирования
        return "%PDF-1.4\n1 0 obj\n<<\n/Type /Catalog\n/Pages 2 0 R\n>>\nendobj\n2 0 obj\n<<\n/Type /Pages\n/Kids [3 0 R]\n/Count 1\n>>\nendobj\n3 0 obj\n<<\n/Type /Page\n/Parent 2 0 R\n/MediaBox [0 0 612 792]\n/Contents 4 0 R\n>>\nendobj\n4 0 obj\n<<\n/Length 44\n>>\nstream\nBT\n/F1 12 Tf\n72 720 Td\n(Тестовая спецификация) Tj\nET\nendstream\nendobj\nxref\n0 5\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000111 00000 n \n0000000204 00000 n \ntrailer\n<<\n/Size 5\n/Root 1 0 R\n>>\nstartxref\n297\n%%EOF";
    }

    private function generateDocContent(string $type): string
    {
        // Простое DOC-подобное содержимое для тестирования
        return "Тестовый документ {$type}\n\nСоздан: " . now()->format('Y-m-d H:i:s') . "\n\nЭто тестовый файл для проверки функционала загрузки файлов в контактную форму.\n\nСодержимое:\n- Тип файла: {$type}\n- Размер: небольшой\n- Назначение: тестирование\n\nКонец документа.";
    }

    private function generateXlsContent(string $type): string
    {
        // Простое XLS-подобное содержимое для тестирования
        return "Тестовая таблица {$type}\n\nДата создания\t" . now()->format('Y-m-d H:i:s') . "\nТип файла\t{$type}\nРазмер\tнебольшой\nНазначение\tтестирование\n\nДанные:\nПоле\tЗначение\nИмя\tТестовый пользователь\nEmail\ttest@example.com\nТелефон\t+79991234567\n\nКонец таблицы.";
    }

    private function cleanupTestFiles(array $files): void
    {
        $this->info('Очищаем тестовые файлы...');
        
        foreach ($files as $file) {
            if (file_exists($file)) {
                unlink($file);
                $this->line("Удален файл: " . basename($file));
            }
        }
        
        // Удаляем временную директорию, если она пуста
        $tempDir = storage_path('app/temp');
        if (is_dir($tempDir) && count(scandir($tempDir)) <= 2) { // . и ..
            rmdir($tempDir);
            $this->line("Удалена временная директория");
        }
    }
}

