@echo off
chcp 65001 >nul
echo ========================================
echo Настройка базы данных AviaTrans
echo ========================================
echo.

REM Проверка наличия PostgreSQL
where psql >nul 2>&1
if %errorlevel% neq 0 (
    echo ОШИБКА: PostgreSQL не найден в PATH
    echo Убедитесь, что PostgreSQL установлен и добавлен в переменную PATH
    echo Или используйте полный путь к psql.exe
    pause
    exit /b 1
)

echo Укажите параметры подключения к PostgreSQL:
echo.

REM Запрос данных для подключения
set /p DB_USER="Имя пользователя (по умолчанию postgres): "
if "%DB_USER%"=="" set DB_USER=postgres

set /p DB_HOST="Хост (по умолчанию localhost): "
if "%DB_HOST%"=="" set DB_HOST=localhost

set /p DB_PORT="Порт (по умолчанию 5432): "
if "%DB_PORT%"=="" set DB_PORT=5432

echo.
set /p DB_NAME="Имя базы данных (по умолчанию avia_trans): "
if "%DB_NAME%"=="" set DB_NAME=avia_trans

echo.
echo ========================================
echo Шаг 1: Создание базы данных (если не существует)
echo ========================================
echo.

REM Создание базы данных
psql -U %DB_USER% -h %DB_HOST% -p %DB_PORT% -d postgres -c "CREATE DATABASE %DB_NAME%;" 2>nul
if %errorlevel% equ 0 (
    echo База данных '%DB_NAME%' успешно создана!
) else (
    echo База данных '%DB_NAME%' уже существует или произошла ошибка.
)

echo.
echo ========================================
echo Шаг 2: Выполнение SQL скрипта модификации
echo ========================================
echo.

REM Выполнение SQL скрипта
if exist "database_modification.sql" (
    echo Выполняется database_modification.sql...
    psql -U %DB_USER% -h %DB_HOST% -p %DB_PORT% -d %DB_NAME% -f database_modification.sql
    if %errorlevel% equ 0 (
        echo.
        echo Успешно! База данных модифицирована.
    ) else (
        echo.
        echo ОШИБКА при выполнении SQL скрипта!
        pause
        exit /b 1
    )
) else (
    echo ОШИБКА: Файл database_modification.sql не найден!
    pause
    exit /b 1
)

echo.
echo ========================================
echo Шаг 3: Добавление тестовых данных (опционально)
echo ========================================
echo.
set /p ADD_TEST_DATA="Добавить тестовые данные? (y/n): "
if /i "%ADD_TEST_DATA%"=="y" (
    if exist "test_data.sql" (
        echo Выполняется test_data.sql...
        psql -U %DB_USER% -h %DB_HOST% -p %DB_PORT% -d %DB_NAME% -f test_data.sql
        if %errorlevel% equ 0 (
            echo Тестовые данные успешно добавлены!
        ) else (
            echo Предупреждение: Ошибка при добавлении тестовых данных (возможно, они уже добавлены)
        )
    ) else (
        echo Файл test_data.sql не найден, пропускаем...
    )
)

echo.
echo ========================================
echo Настройка завершена!
echo ========================================
echo.
echo Не забудьте обновить параметры подключения в config.php:
echo   DB_NAME = %DB_NAME%
echo   DB_USER = %DB_USER%
echo   DB_PASS = ваш_пароль
echo.
pause
