<?php
/**
 * Конфигурация подключения к базе данных PostgreSQL
 */

// Параметры подключения к БД
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'avia_trans'); // Имя вашей базы данных
define('DB_USER', 'postgres');   // Пользователь БД
define('DB_PASS', '');           // Пароль (установите свой)

// DSN для PDO
define('DB_DSN', 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME);

/**
 * Создание подключения к БД
 * @return PDO объект подключения
 */
function getDbConnection() {
    // Проверка наличия расширения pdo_pgsql
    if (!extension_loaded('pdo_pgsql')) {
        die('
        <html>
        <head><title>Ошибка: Расширение не установлено</title></head>
        <body style="font-family: Arial; padding: 40px; background: #f5f5f5;">
            <div style="max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h1 style="color: #d32f2f;">❌ Ошибка: Расширение pdo_pgsql не установлено</h1>
                <p>Для работы с PostgreSQL необходимо установить расширение PHP <strong>pdo_pgsql</strong>.</p>
                
                <h2>Как исправить:</h2>
                <ol>
                    <li><strong>Найдите файл php.ini</strong> (запустите: <code>php --ini</code>)</li>
                    <li><strong>Откройте php.ini</strong> и найдите строку: <code>;extension=pdo_pgsql</code></li>
                    <li><strong>Раскомментируйте</strong> её (удалите точку с запятой): <code>extension=pdo_pgsql</code></li>
                    <li><strong>Сохраните</strong> файл и <strong>перезапустите</strong> веб-сервер</li>
                </ol>
                
                <p><strong>Или используйте автоматический скрипт:</strong> Запустите <code>enable_pdo_pgsql.bat</code></p>
                
                <p><strong>Подробная инструкция:</strong> См. файл <code>INSTALL_PDO_PGSQL.md</code></p>
                
                <hr style="margin: 20px 0;">
                <p style="color: #666; font-size: 12px;">
                    Доступные PDO драйверы: ' . implode(', ', PDO::getAvailableDrivers()) . '
                </p>
            </div>
        </body>
        </html>');
    }
    
    try {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die('Ошибка подключения к базе данных: ' . $e->getMessage());
    }
}
?>
