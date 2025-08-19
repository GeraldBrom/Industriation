<?php
$yamlContent = file_get_contents('resources/swagger/ShopOpenAPI.yaml');
$lines = explode("\n", $yamlContent);

$paths = [];
$lineNum = 0;

foreach ($lines as $line) {
    $lineNum++;
    // Ищем пути API (начинаются с пробелами и /api/)
    if (preg_match('/^  (\/api\/[^:]+):/', $line, $matches)) {
        $path = $matches[1];
        if (isset($paths[$path])) {
            echo "Дублированный путь найден: $path\n";
            echo "Первое вхождение: строка {$paths[$path]}\n";
            echo "Второе вхождение: строка $lineNum\n";
            echo "Строка: $line\n\n";
        } else {
            $paths[$path] = $lineNum;
        }
    }
}

if (empty($paths)) {
    echo "Дублированные пути не найдены\n";
} else {
    echo "Всего найдено путей: " . count($paths) . "\n";
}

// Попробуем также проверить YAML синтаксис
try {
    $yaml = yaml_parse_file('resources/swagger/ShopOpenAPI.yaml');
    if ($yaml === false) {
        echo "Ошибка парсинга YAML\n";
    } else {
        echo "YAML синтаксис корректен\n";
    }
} catch (Exception $e) {
    echo "Ошибка YAML: " . $e->getMessage() . "\n";
}
