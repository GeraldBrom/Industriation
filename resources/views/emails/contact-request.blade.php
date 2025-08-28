<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новая заявка с сайта</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .content {
            background-color: #ffffff;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }
        .field {
            margin-bottom: 15px;
        }
        .field-label {
            font-weight: bold;
            color: #495057;
        }
        .field-value {
            margin-top: 5px;
            padding: 8px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        .message-field {
            white-space: pre-wrap;
        }
        .files-section {
            margin-top: 20px;
            padding: 15px;
            background-color: #e3f2fd;
            border-radius: 8px;
            border-left: 4px solid #2196f3;
        }
        .file-item {
            margin-bottom: 10px;
            padding: 10px;
            background-color: #ffffff;
            border-radius: 4px;
            border: 1px solid #bbdefb;
        }
        .file-name {
            font-weight: bold;
            color: #1976d2;
        }
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>🔧 Новая заявка на подбор оборудования</h2>
        <p>Получена заявка с сайта "Промышленная автоматизация"</p>
    </div>

    <div class="content">
        <div class="field">
            <div class="field-label">Имя:</div>
            <div class="field-value">{{ $data['name'] }}</div>
        </div>

        <div class="field">
            <div class="field-label">Телефон:</div>
            <div class="field-value">{{ $data['phone'] }}</div>
        </div>

        <div class="field">
            <div class="field-label">Email:</div>
            <div class="field-value">{{ $data['email'] }}</div>
        </div>

        @if(isset($data['data']['message']) && $data['data']['message'])
        <div class="field">
            <div class="field-label">Описание нужного оборудования:</div>
            <div class="field-value message-field">{{ $data['data']['message'] }}</div>
        </div>
        @endif

        @if(!empty($uploadedFiles))
        <div class="files-section">
            <div class="field-label">Прикрепленные файлы:</div>
            
            @if(isset($uploadedFiles['specification']))
            <div class="file-item">
                <div class="file-name">📄 Спецификация: {{ $uploadedFiles['specification']['original_name'] }}</div>
                <div class="file-info">
                    Файл прикреплен к письму
                </div>
            </div>
            @endif
            
            @if(isset($uploadedFiles['requisites']))
            <div class="file-item">
                <div class="file-name">📋 Реквизиты: {{ $uploadedFiles['requisites']['original_name'] }}</div>
                <div class="file-info">
                    Файл прикреплен к письму
                </div>
            </div>
            @endif
            
            <div style="margin-top: 10px; font-size: 12px; color: #666;">
                <em>Файлы прикреплены к письму и также сохранены в облачном хранилище.</em>
            </div>
        </div>
        @endif

        <div class="field" style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; border-radius: 8px; margin: 20px 0;">
            <div class="field-label" style="color: #856404;">📋 Действия:</div>
            <div style="color: #856404; margin-top: 10px;">
                <p style="margin: 5px 0;">• Связаться с клиентом в течение 1 часа</p>
                <p style="margin: 5px 0;">• Подготовить коммерческое предложение</p>
                <p style="margin: 5px 0;">• Уточнить технические требования</p>
                <p style="margin: 5px 0;">• Предложить альтернативные варианты при необходимости</p>
            </div>
        </div>

        <div class="field">
            <div class="field-label">Дата и время:</div>
            <div class="field-value">
                @php
                    $dateTime = \Carbon\Carbon::parse($data['created_at'])->setTimezone('Europe/Moscow');
                    echo $dateTime->format('d.m.Y H:i:s') . ' (МСК)';
                @endphp
            </div>
        </div>

        @if(isset($data['user_id']))
        <div class="field">
            <div class="field-label">ID пользователя:</div>
            <div class="field-value">{{ $data['user_id'] }}</div>
        </div>
        @endif
    </div>

    <div class="footer">
        <p>Это автоматическое уведомление с сайта "Промышленная автоматизация"</p>
    </div>
</body>
</html>

