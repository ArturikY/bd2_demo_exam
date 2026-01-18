@echo off
chcp 65001 >nul
echo ========================================
echo Автоматическое включение pdo_pgsql
echo ========================================
echo.

REM Проверка наличия PHP
where php >nul 2>&1
if %errorlevel% neq 0 (
    echo ОШИБКА: PHP не найден в PATH
    echo Добавьте PHP в переменную PATH или используйте полный путь
    pause
    exit /b 1
)

echo Проверка текущей конфигурации PHP...
echo.

REM Получение пути к php.ini
for /f "tokens=*" %%i in ('php --ini') do (
    set line=%%i
    echo %%i | findstr /C:"Loaded Configuration File" >nul
    if !errorlevel! equ 0 (
        for /f "tokens=2 delims=:" %%j in ("%%i") do set PHP_INI=%%j
    )
)

REM Удаление пробелов
set PHP_INI=%PHP_INI: =%

if "%PHP_INI%"=="" (
    echo ОШИБКА: Не удалось найти php.ini
    echo Запустите: php --ini
    pause
    exit /b 1
)

echo Найден php.ini: %PHP_INI%
echo.

REM Проверка существования файла
if not exist "%PHP_INI%" (
    echo ОШИБКА: Файл php.ini не найден: %PHP_INI%
    pause
    exit /b 1
)

echo Проверка расширения pdo_pgsql...
php -m | findstr /i "pdo_pgsql" >nul
if %errorlevel% equ 0 (
    echo ✓ Расширение pdo_pgsql уже включено!
    echo.
    php -m | findstr /i "pdo"
    pause
    exit /b 0
)

echo Расширение НЕ включено. Попытка включить...
echo.

REM Создание резервной копии
set BACKUP=%PHP_INI%.backup_%date:~-4,4%%date:~-7,2%%date:~-10,2%_%time:~0,2%%time:~3,2%%time:~6,2%
set BACKUP=%BACKUP: =0%
copy "%PHP_INI%" "%BACKUP%" >nul
echo Создана резервная копия: %BACKUP%

REM Поиск и раскомментирование extension=pdo_pgsql
powershell -Command "(Get-Content '%PHP_INI%') -replace ';extension=pdo_pgsql', 'extension=pdo_pgsql' | Set-Content '%PHP_INI%.tmp'"
if exist "%PHP_INI%.tmp" (
    move /y "%PHP_INI%.tmp" "%PHP_INI%" >nul
    echo ✓ Строка extension=pdo_pgsql раскомментирована
) else (
    echo Попытка добавить строку вручную...
    REM Если строка не найдена, добавляем её
    echo. >> "%PHP_INI%"
    echo ; Added by enable_pdo_pgsql.bat >> "%PHP_INI%"
    echo extension=pdo_pgsql >> "%PHP_INI%"
    echo ✓ Строка extension=pdo_pgsql добавлена
)

echo.
echo Проверка наличия файла php_pdo_pgsql.dll...

REM Получение пути к папке PHP
for %%i in ("%PHP_INI%") do set PHP_DIR=%%~dpi

REM Проверка наличия DLL в разных местах
set DLL_FOUND=0

if exist "%PHP_DIR%ext\php_pdo_pgsql.dll" (
    echo ✓ Файл найден: %PHP_DIR%ext\php_pdo_pgsql.dll
    set DLL_FOUND=1
) else if exist "ext\php_pdo_pgsql.dll" (
    echo ✓ Файл найден: ext\php_pdo_pgsql.dll
    set DLL_FOUND=1
) else (
    echo ✗ Файл php_pdo_pgsql.dll НЕ найден в папке ext
    echo   Проверьте папку: %PHP_DIR%ext\
)

echo.
echo ========================================
echo Настройка завершена!
echo ========================================
echo.
echo ВАЖНО: Перезапустите веб-сервер или PHP!
echo.
echo Проверка:
php -m | findstr /i "pdo"
echo.
pause
