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
        <h2>Новая заявка с сайта</h2>
        <p>Получена новая заявка на подбор оборудования</p>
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

        @if($data['message'])
        <div class="field">
            <div class="field-label">Комментарий:</div>
            <div class="field-value message-field">{{ $data['message'] }}</div>
        </div>
        @endif

        <div class="field">
            <div class="field-label">Дата и время:</div>
            <div class="field-value">{{ $data['created_at'] }}</div>
        </div>
    </div>

    <div class="footer">
        <p>Это автоматическое уведомление с сайта "Промышленная автоматизация"</p>
    </div>
</body>
</html>

