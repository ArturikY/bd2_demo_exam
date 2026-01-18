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
