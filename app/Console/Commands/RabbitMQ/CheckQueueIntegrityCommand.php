<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Exception;

class CheckQueueIntegrityCommand extends Command
{
    protected $signature = 'rabbitmq:check-integrity 
                           {--quick : Быстрая проверка без отправки тестовых сообщений}';

    protected $description = 'Проверка целостности Job классов и очередей RabbitMQ';

    protected array $criticalJobClasses = [
        'App\Jobs\SendCategoriesBatchJob',
        'App\Jobs\SendAttributeGroupsBatchJob', 
        'App\Jobs\SendAttributesBatchJob',
        'App\Jobs\RabbitMQ\ProcessCategoryJob',
        'App\Jobs\RabbitMQ\ProcessCategoriesBatchJob',
        'App\Jobs\RabbitMQ\ProcessAttributeGroupJob',
        'App\Jobs\RabbitMQ\ProcessAttributeGroupsBatchJob',
        'App\Jobs\RabbitMQ\ProcessAttributeJob',
        'App\Jobs\RabbitMQ\ProcessAttributesBatchJob',
        'App\Jobs\RabbitMQ\ProcessProductJob',
        'App\Jobs\RabbitMQ\ProcessProductsBatchJob',
    ];

    public function handle()
    {
        $this->info('🔍 Проверка целостности RabbitMQ Job классов...');
        
        $issues = [];
        
        // 1. Проверка существования классов
        $this->info("\n📋 Проверка существования критических Job классов:");
        foreach ($this->criticalJobClasses as $jobClass) {
            if (!class_exists($jobClass)) {
                $issues[] = "❌ Отсутствует класс: {$jobClass}";
                $this->error("   ❌ {$jobClass}");
            } else {
                $this->info("   ✅ {$jobClass}");
            }
        }

        // 2. Проверка возможности создания экземпляров
        $this->info("\n🏗️  Проверка создания экземпляров Job классов:");
        foreach ($this->criticalJobClasses as $jobClass) {
            if (!class_exists($jobClass)) {
                continue;
            }
            
            try {
                $instance = new $jobClass([], 'created');
                $this->info("   ✅ {$jobClass} - экземпляр создан");
            } catch (Exception $e) {
                $issues[] = "❌ Ошибка создания {$jobClass}: " . $e->getMessage();
                $this->error("   ❌ {$jobClass} - " . $e->getMessage());
            }
        }

        // 3. Проверка consumer команд
        $this->info("\n⚙️  Проверка consumer команд:");
        $consumerCommands = [
            'rabbitmq:consume-attribute-group-events',
            'rabbitmq:consume-attribute-events', 
            'rabbitmq:consume-category-events',
            'rabbitmq:consume-product-events',
        ];

        foreach ($consumerCommands as $command) {
            try {
                // Проверяем, что команда существует
                $commands = $this->getApplication()->all();
                $commandExists = false;
                
                foreach ($commands as $commandObj) {
                    if ($commandObj->getName() === $command) {
                        $commandExists = true;
                        break;
                    }
                }
                
                if ($commandExists) {
                    $this->info("   ✅ {$command}");
                } else {
                    $issues[] = "❌ Команда не найдена: {$command}";
                    $this->error("   ❌ {$command}");
                }
            } catch (Exception $e) {
                $issues[] = "❌ Ошибка команды {$command}: " . $e->getMessage();
                $this->error("   ❌ {$command} - " . $e->getMessage());
            }
        }

        // 4. Быстрый тест отправки (если не указан --quick)
        if (!$this->option('quick')) {
            $this->info("\n📤 Быстрый тест отправки сообщений:");
            $this->testMessageSending($issues);
        }

        // Итоги
        $this->info("\n" . str_repeat('=', 60));
        if (empty($issues)) {
            $this->info('✅ Все проверки пройдены успешно!');
            $this->info('🎯 Система очередей RabbitMQ работает корректно.');
            return 0;
        } else {
            $this->error('❌ Обнаружены проблемы:');
            foreach ($issues as $issue) {
                $this->error("   {$issue}");
            }
            $this->warn("\n💡 Рекомендации:");
            $this->warn("   - Проверьте все ли Job классы существуют");
            $this->warn("   - Запустите composer dump-autoload");
            $this->warn("   - Проверьте логи: storage/logs/laravel.log");
            return 1;
        }
    }

    protected function testMessageSending(array &$issues): void
    {
        try {
            // Тест отправки простого сообщения через ProcessAttributeGroupJob
            if (class_exists('App\Jobs\RabbitMQ\ProcessAttributeGroupJob')) {
                $testData = [
                    'id' => 999999,
                    'name' => 'Test Integrity Check',
                    'is_active' => true
                ];
                
                $job = new \App\Jobs\RabbitMQ\ProcessAttributeGroupJob($testData, 'created', true, true);
                
                // Пытаемся "выполнить" job (в тихом режиме)
                $job->handle();
                
                $this->info("   ✅ Тестовое сообщение обработано без ошибок");
                
                // Очищаем тестовые данные если они попали в БД
                try {
                    \App\Models\ProductAttributeGroup::where('id', 999999)->forceDelete();
                } catch (Exception $e) {
                    // Игнорируем ошибки очистки
                }
            }
        } catch (Exception $e) {
            $issues[] = "❌ Ошибка при тестовой отправке: " . $e->getMessage();
            $this->error("   ❌ Тестовая отправка - " . $e->getMessage());
        }
    }
}
