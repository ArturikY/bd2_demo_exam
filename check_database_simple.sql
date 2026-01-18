-- Простой SQL скрипт для проверки структуры базы данных
-- Запустите: psql -U postgres -d avia_trans -f check_database_simple.sql

-- Проверка новых таблиц
SELECT 
    'flight_personnel' as table_name,
    CASE 
        WHEN EXISTS (
            SELECT FROM information_schema.tables 
            WHERE table_schema = 'public' 
            AND table_name = 'flight_personnel'
        ) 
        THEN '✓ СУЩЕСТВУЕТ' 
        ELSE '✗ НЕ НАЙДЕНА' 
    END as status;

SELECT 
    'crew' as table_name,
    CASE 
        WHEN EXISTS (
            SELECT FROM information_schema.tables 
            WHERE table_schema = 'public' 
            AND table_name = 'crew'
        ) 
        THEN '✓ СУЩЕСТВУЕТ' 
        ELSE '✗ НЕ НАЙДЕНА' 
    END as status;

-- Проверка типа данных
SELECT 
    'personnel_position' as type_name,
    CASE 
        WHEN EXISTS (
            SELECT FROM pg_type 
            WHERE typname = 'personnel_position'
        ) 
        THEN '✓ СУЩЕСТВУЕТ' 
        ELSE '✗ НЕ НАЙДЕН' 
    END as status;

-- Показываем все таблицы
SELECT 
    'Все таблицы в базе:' as info;

SELECT 
    table_name,
    (SELECT COUNT(*) 
     FROM information_schema.columns 
     WHERE table_schema = 'public' 
     AND table_name = t.table_name) as columns_count
FROM information_schema.tables t
WHERE table_schema = 'public' 
ORDER BY table_name;

-- Детальная информация о новых таблицах (если они существуют)
\echo ''
\echo 'Структура таблицы flight_personnel (если существует):'
\d flight_personnel

\echo ''
\echo 'Структура таблицы crew (если существует):'
\d crew

\echo ''
\echo 'Значения типа personnel_position (если существует):'
SELECT enumlabel 
FROM pg_enum 
WHERE enumtypid = (
    SELECT oid FROM pg_type WHERE typname = 'personnel_position'
)
ORDER BY enumsortorder;
