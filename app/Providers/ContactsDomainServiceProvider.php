<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Contacts\Application\Services\ContactService;
use App\Domain\Contacts\Infrastructure\Repositories\FormRepository;
use App\Domain\Contacts\Infrastructure\Services\EmailNotificationService;
use App\Domain\Contacts\Infrastructure\Services\FileUploadService;
use Illuminate\Support\ServiceProvider;

class ContactsDomainServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов в контейнере
     */
    public function register(): void
    {
        // Регистрируем FormRepository
        $this->app->bind(FormRepository::class, function ($app) {
            return new FormRepository();
        });

        // Регистрируем FileUploadService
        $this->app->bind(FileUploadService::class, function ($app) {
            return new FileUploadService();
        });

        // Регистрируем EmailNotificationService с конфигурацией
        $this->app->bind(EmailNotificationService::class, function ($app) {
            return new EmailNotificationService(
                recipientEmail: config('contact.recipient_email'),
                subjectPrefix: config('contact.subject_prefix'),
                fromName: config('contact.from_name')
            );
        });

        // Регистрируем ContactService
        $this->app->bind(ContactService::class, function ($app) {
            return new ContactService(
                $app->make(EmailNotificationService::class),
                $app->make(FileUploadService::class),
                $app->make(FormRepository::class)
            );
        });
    }

    /**
     * Загрузка сервисов
     */
    public function boot(): void
    {
        //
    }
}

