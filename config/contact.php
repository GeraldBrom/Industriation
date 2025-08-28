<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Настройки контактных форм
    |--------------------------------------------------------------------------
    |
    | Здесь настраиваются параметры для обработки контактных форм и заявок
    |
    */

    'recipient_email' => env('CONTACT_RECIPIENT_EMAIL', 'support@industriation.ru'),

    'subject_prefix' => env('CONTACT_SUBJECT_PREFIX', '[Заявка с сайта]'),

    'from_name' => env('CONTACT_FROM_NAME', 'Сайт Промышленная автоматизация'),

    'admin_email' => env('ADMIN_EMAIL', 'support@industriation.ru'),
];
