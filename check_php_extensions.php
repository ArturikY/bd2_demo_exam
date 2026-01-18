<?php
/**
 * Скрипт для проверки установленных расширений PHP
 */

echo "=== Проверка расширений PHP ===\n\n";

echo "Версия PHP: " . PHP_VERSION . "\n\n";

echo "Проверка расширений:\n";
echo str_repeat("=", 50) . "\n";

// Проверка PDO
if (extension_loaded('pdo')) {
    echo "✓ PDO: установлен\n";
    echo "  Доступные драйверы PDO: " . implode(', ', PDO::getAvailableDrivers()) . "\n\n";
} else {
    echo "✗ PDO: НЕ установлен\n\n";
}

// Проверка PDO_PGSQL
if (extension_loaded('pdo_pgsql')) {
    echo "✓ pdo_pgsql: установлен\n\n";
} else {
    echo "✗ pdo_pgsql: НЕ установлен\n";
    echo "  Это расширение необходимо для работы с PostgreSQL!\n\n";
}

// Проверка pgsql (альтернативное расширение)
if (extension_loaded('pgsql')) {
    echo "✓ pgsql: установлен\n\n";
} else {
    echo "✗ pgsql: НЕ установлен\n\n";
}

echo str_repeat("=", 50) . "\n\n";

// Проверка файла php.ini
echo "Путь к php.ini: " . php_ini_loaded_file() . "\n";
echo "Дополнительные ini файлы: " . php_ini_scanned_files() . "\n\n";

echo "=== Инструкция по установке ===\n\n";
echo "1. Найдите файл php.ini (указан выше)\n";
echo "2. Найдите строку: ;extension=pdo_pgsql\n";
echo "3. Удалите точку с запятой: extension=pdo_pgsql\n";
echo "4. Если строки нет, добавьте её в конец файла\n";
echo "5. Перезапустите веб-сервер или PHP-FPM\n\n";

echo "Для Windows также убедитесь, что:\n";
echo "- Файл libpq.dll доступен (обычно в папке ext PHP)\n";
echo "- PostgreSQL установлен и файлы находятся в PATH\n";
?>
