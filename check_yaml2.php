<?php
$yamlContent = file_get_contents('resources/swagger/ShopOpenAPI.yaml');

// Попробуем найти проблему с помощью Symfony YAML компонента
// Но сначала найдем дублированные ключи вручную

$lines = explode("\n", $yamlContent);
$keys = [];
$lineNum = 0;

foreach ($lines as $line) {
    $lineNum++;
    
    // Проверяем ключи первого уровня (начинаются без отступов)
    if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*):/', $line, $matches)) {
        $key = $matches[1];
        if (isset($keys[$key])) {
            echo "Дублированный ключ первого уровня: $key\n";
            echo "Первое вхождение: строка {$keys[$key]}\n";
            echo "Второе вхождение: строка $lineNum\n";
        } else {
            $keys[$key] = $lineNum;
        }
    }
    
    // Проверяем пути API
    if (preg_match('/^  (\/[^:]+):/', $line, $matches)) {
        $path = $matches[1];
        if (isset($keys[$path])) {
            echo "Дублированный путь: $path\n";
            echo "Первое вхождение: строка {$keys[$path]}\n";
            echo "Второе вхождение: строка $lineNum\n";
        } else {
            $keys[$path] = $lineNum;
        }
    }
}

echo "Проверка завершена\n";
