<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Contacts\Application\DTOs\ContactFormDTO;
use App\Domain\Contacts\Application\Services\ContactService;
use Illuminate\Console\Command;

class TestContactForm extends Command
{
    protected $signature = 'contact:test {--name=Тестовый пользователь} {--phone=+79991234567} {--email=test@example.com} {--message=Тестовое сообщение для проверки работы формы заявки}';

    protected $description = 'Тестирование функционала отправки контактной формы';

    public function __construct(
        private ContactService $contactService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Начинаем тестирование контактной формы...');
        
        try {
            // Получаем параметры из опций команды
            $name = $this->option('name');
            $phone = $this->option('phone');
            $email = $this->option('email');
            $message = $this->option('message');

            $this->info("Тестовые данные:");
            $this->line("Имя: {$name}");
            $this->line("Телефон: {$phone}");
            $this->line("Email: {$email}");
            $this->line("Сообщение: {$message}");
            $this->newLine();

            // Создаем DTO
            $formData = ContactFormDTO::fromArray([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'message' => $message,
            ]);

            $this->info('DTO создан успешно');

            // Отправляем заявку
            $this->info('Отправляем заявку...');
            $result = $this->contactService->submitContactForm($formData);

            if ($result) {
                $this->info('✅ Заявка успешно отправлена!');
                $this->info('Проверьте почту: ' . config('contact.recipient_email'));
                return Command::SUCCESS;
            } else {
                $this->error('❌ Не удалось отправить заявку');
                return Command::FAILURE;
            }

        } catch (\InvalidArgumentException $e) {
            $this->error('❌ Ошибка валидации: ' . $e->getMessage());
            return Command::FAILURE;
            
        } catch (\Exception $e) {
            $this->error('❌ Неожиданная ошибка: ' . $e->getMessage());
            $this->error('Трассировка: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}

