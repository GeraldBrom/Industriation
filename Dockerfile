FROM php:8.3-fpm

# Информация о контейнере
LABEL maintainer="industriation-team"
LABEL description="Industriation Backend API - Laravel DDD E-commerce"
LABEL version="1.0.0"

# Установим системные зависимости и расширения PHP
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev libpng-dev libonig-dev libxml2-dev \
    libmemcached-dev zlib1g-dev curl gnupg cron procps \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql mbstring zip exif pcntl bcmath gd xml sockets \
    && pecl install redis \
    && pecl install memcached \
    && docker-php-ext-enable redis memcached

# Настройка PHP с увеличенным лимитом памяти и загрузки файлов
RUN echo "memory_limit = 2G" > /usr/local/etc/php/conf.d/memory-limit.ini
RUN echo "upload_max_filesize = 100M" > /usr/local/etc/php/conf.d/upload-limits.ini
RUN echo "post_max_size = 102M" >> /usr/local/etc/php/conf.d/upload-limits.ini
RUN echo "max_execution_time = 600" >> /usr/local/etc/php/conf.d/upload-limits.ini
RUN echo "max_input_time = 600" >> /usr/local/etc/php/conf.d/upload-limits.ini
RUN echo "max_file_uploads = 50" >> /usr/local/etc/php/conf.d/upload-limits.ini

# Дополнительные настройки для оптимизации производительности
RUN echo "realpath_cache_size = 32M" >> /usr/local/etc/php/conf.d/performance.ini
RUN echo "realpath_cache_ttl = 600" >> /usr/local/etc/php/conf.d/performance.ini
RUN echo "opcache.max_wasted_percentage = 5" >> /usr/local/etc/php/conf.d/opcache.ini
RUN echo "opcache.use_cwd = 1" >> /usr/local/etc/php/conf.d/opcache.ini
RUN echo "opcache.save_comments = 0" >> /usr/local/etc/php/conf.d/opcache.ini

# Настройки для работы с файлами
# RUN echo "auto_detect_line_endings = On" >> /usr/local/etc/php/conf.d/file-handling.ini
RUN echo "default_socket_timeout = 300" >> /usr/local/etc/php/conf.d/file-handling.ini
RUN echo "max_input_nesting_level = 128" >> /usr/local/etc/php/conf.d/file-handling.ini

# Установим Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Создаем рабочую директорию
WORKDIR /var/www

# Установка Supervisor
RUN apt-get update && apt-get install -y supervisor

# Создаем простой crontab только для Laravel scheduler
RUN echo "# Laravel Scheduler\n\
* * * * * root cd /var/www && /usr/local/bin/php artisan schedule:run >> /var/log/cron.log 2>&1" > /etc/cron.d/industriation-back \
    && chmod 0644 /etc/cron.d/industriation-back \
    && touch /var/log/cron.log

# Копируем конфигурацию Supervisor
COPY supervisord.conf /etc/supervisor/conf.d/industriation-back.conf

# Создаем простой entrypoint скрипт
RUN echo '#!/bin/bash\n\
cd /var/www\n\
if [ ! -d "vendor" ] || [ -z "$(ls -A vendor 2>/dev/null)" ]; then\n\
    echo "Installing Composer dependencies..."\n\
    composer install --optimize-autoloader --no-dev\n\
fi\n\
\n\
# Создаем папки кеша и устанавливаем права только на них\n\
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache\n\
chmod -R 777 storage/framework storage/logs bootstrap/cache\n\
\n\
# Запускаем cron daemon для Laravel scheduler\n\
echo "Starting cron daemon for Laravel scheduler..."\n\
cron\n\
\n\
# Создаем директории для логов supervisor\n\
mkdir -p /var/log/supervisor\n\
\n\
# Запускаем supervisor для RabbitMQ consumers и queue worker\n\
echo "Starting supervisor for RabbitMQ consumers and queue worker..."\n\
supervisord -c /etc/supervisor/conf.d/industriation-back.conf &\n\
\n\
# Ждем немного чтобы supervisor успел запуститься\n\
sleep 5\n\
\n\
# Показываем статус supervisor\n\
supervisorctl status\n\
\n\
echo "Industriation Backend initialization complete. Starting PHP-FPM..."\n\
exec php-fpm' > /entrypoint.sh && chmod +x /entrypoint.sh

EXPOSE 9000
CMD ["/entrypoint.sh"]
