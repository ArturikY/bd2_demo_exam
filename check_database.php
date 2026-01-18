<?php
/**
 * Скрипт для проверки структуры базы данных
 * Помогает понять, какие таблицы существуют и загружен ли SQL файл
 */

require_once 'config.php';

echo "=== Проверка базы данных AviaTrans ===\n\n";

try {
    $pdo = getDbConnection();
    echo "✓ Подключение к базе данных успешно!\n\n";
    
    // Получаем имя базы данных
    $stmt = $pdo->query("SELECT current_database()");
    $db_name = $stmt->fetchColumn();
    echo "База данных: {$db_name}\n\n";
    
    echo str_repeat("=", 60) . "\n";
    echo "ПРОВЕРКА ИСХОДНЫХ ТАБЛИЦ (должны существовать):\n";
    echo str_repeat("=", 60) . "\n";
    
    $required_tables = [
        'bookings',
        'tickets', 
        'ticket_flights',
        'boarding_passes',
        'flights',
        'routes',
        'airports_data',
        'aircrafts_data',
        'seats'
    ];
    
    $existing_tables = [];
    $missing_tables = [];
    
    foreach ($required_tables as $table) {
        $stmt = $pdo->query("
            SELECT EXISTS (
                SELECT FROM information_schema.tables 
                WHERE table_schema = 'public' 
                AND table_name = '$table'
            )
        ");
        $exists = $stmt->fetchColumn();
        
        if ($exists) {
            echo "✓ Таблица '$table' существует\n";
            $existing_tables[] = $table;
        } else {
            echo "✗ Таблица '$table' НЕ найдена\n";
            $missing_tables[] = $table;
        }
    }
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "ПРОВЕРКА НОВЫХ ТАБЛИЦ (должны быть созданы через SQL):\n";
    echo str_repeat("=", 60) . "\n";
    
    $new_tables = [
        'flight_personnel' => [
            'description' => 'Летный персонал',
            'required_columns' => ['personnel_id', 'surname', 'first_name', 'age', 'position']
        ],
        'crew' => [
            'description' => 'Экипаж рейсов',
            'required_columns' => ['crew_id', 'flight_id', 'personnel_id', 'role_in_crew']
        ]
    ];
    
    $all_new_tables_exist = true;
    
    foreach ($new_tables as $table => $info) {
        $stmt = $pdo->query("
            SELECT EXISTS (
                SELECT FROM information_schema.tables 
                WHERE table_schema = 'public' 
                AND table_name = '$table'
            )
        ");
        $exists = $stmt->fetchColumn();
        
        if ($exists) {
            echo "✓ Таблица '$table' ({$info['description']}) существует\n";
            
            // Проверяем колонки
            $stmt = $pdo->query("
                SELECT column_name 
                FROM information_schema.columns 
                WHERE table_schema = 'public' 
                AND table_name = '$table'
                ORDER BY ordinal_position
            ");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            echo "  Колонки: " . implode(', ', $columns) . "\n";
            
            // Проверяем наличие обязательных колонок
            foreach ($info['required_columns'] as $req_col) {
                if (in_array($req_col, $columns)) {
                    echo "    ✓ Колонка '$req_col' присутствует\n";
                } else {
                    echo "    ✗ Колонка '$req_col' ОТСУТСТВУЕТ!\n";
                }
            }
            
            // Подсчитываем записи
            $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
            $count = $stmt->fetchColumn();
            echo "  Записей в таблице: $count\n";
            
        } else {
            echo "✗ Таблица '$table' ({$info['description']}) НЕ найдена!\n";
            echo "  ⚠️  ВАЖНО: Выполните database_modification.sql!\n";
            $all_new_tables_exist = false;
        }
        echo "\n";
    }
    
    // Проверка типа данных
    echo str_repeat("=", 60) . "\n";
    echo "ПРОВЕРКА ТИПА ДАННЫХ:\n";
    echo str_repeat("=", 60) . "\n";
    
    $stmt = $pdo->query("
        SELECT EXISTS (
            SELECT FROM pg_type 
            WHERE typname = 'personnel_position'
        )
    ");
    $type_exists = $stmt->fetchColumn();
    
    if ($type_exists) {
        echo "✓ Тип данных 'personnel_position' существует\n";
        
        // Получаем значения ENUM
        $stmt = $pdo->query("
            SELECT enumlabel 
            FROM pg_enum 
            WHERE enumtypid = (
                SELECT oid FROM pg_type WHERE typname = 'personnel_position'
            )
            ORDER BY enumsortorder
        ");
        $enum_values = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "  Значения: " . implode(', ', $enum_values) . "\n";
    } else {
        echo "✗ Тип данных 'personnel_position' НЕ найден!\n";
        echo "  ⚠️  Выполните database_modification.sql!\n";
    }
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "РЕЗУЛЬТАТ ПРОВЕРКИ:\n";
    echo str_repeat("=", 60) . "\n";
    
    if ($all_new_tables_exist && $type_exists) {
        echo "✓✓✓ ВСЕ НОВЫЕ ТАБЛИЦЫ И ТИПЫ СОЗДАНЫ УСПЕШНО!\n";
        echo "\nБаза данных готова к использованию.\n";
    } else {
        echo "✗✗✗ ОБНАРУЖЕНЫ ПРОБЛЕМЫ!\n\n";
        
        if (!$all_new_tables_exist) {
            echo "ДЕЙСТВИЕ: Выполните SQL скрипт:\n";
            echo "  psql -U postgres -d avia_trans -f database_modification.sql\n\n";
        }
        
        if (!$type_exists) {
            echo "ДЕЙСТВИЕ: Выполните SQL скрипт для создания типа данных.\n\n";
        }
    }
    
    // Показываем все таблицы в базе
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "ВСЕ ТАБЛИЦЫ В БАЗЕ ДАННЫХ:\n";
    echo str_repeat("=", 60) . "\n";
    
    $stmt = $pdo->query("
        SELECT table_name 
        FROM information_schema.tables 
        WHERE table_schema = 'public' 
        ORDER BY table_name
    ");
    $all_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($all_tables as $table) {
        echo "  - $table\n";
    }
    
    echo "\nВсего таблиц: " . count($all_tables) . "\n";
    
} catch (PDOException $e) {
    echo "✗ ОШИБКА: " . $e->getMessage() . "\n";
    echo "\nПроверьте:\n";
    echo "1. Правильность настроек в config.php\n";
    echo "2. Существует ли база данных 'avia_trans'\n";
    echo "3. Правильность логина и пароля\n";
}
?>
