# Инструкция по настройке базы данных PostgreSQL

## Способ 1: Автоматический (рекомендуется)

Просто запустите файл `setup_database.bat` двойным кликом или из командной строки:
```cmd
setup_database.bat
```

Скрипт автоматически:
- Создаст базу данных (если её нет)
- Выполнит SQL скрипт модификации
- Предложит добавить тестовые данные

---

## Способ 2: Вручную через командную строку

### Шаг 1: Откройте командную строку (cmd) или PowerShell

Нажмите `Win + R`, введите `cmd` и нажмите Enter.

### Шаг 2: Перейдите в папку с проектом

```cmd
cd D:\vs-code\study\bd2\demo_exam
```

### Шаг 3: Подключитесь к PostgreSQL и создайте базу данных

```cmd
psql -U postgres
```

Если psql не найден, используйте полный путь:
```cmd
"C:\Program Files\PostgreSQL\15\bin\psql.exe" -U postgres
```
*(Замените 15 на вашу версию PostgreSQL)*

В командной строке PostgreSQL выполните:
```sql
CREATE DATABASE avia_trans;
\q
```

### Шаг 4: Выполните SQL скрипт модификации

Из командной строки Windows:
```cmd
psql -U postgres -d avia_trans -f database_modification.sql
```

Или с указанием пароля:
```cmd
set PGPASSWORD=ваш_пароль
psql -U postgres -d avia_trans -f database_modification.sql
```

Или с полным путем к psql:
```cmd
"C:\Program Files\PostgreSQL\15\bin\psql.exe" -U postgres -d avia_trans -f database_modification.sql
```

### Шаг 5: (Опционально) Добавьте тестовые данные

```cmd
psql -U postgres -d avia_trans -f test_data.sql
```

---

## Способ 3: Через psql интерактивно

### Подключение к базе данных:
```cmd
psql -U postgres -d avia_trans
```

### Выполнение SQL файла внутри psql:
```sql
\i database_modification.sql
```

Для Windows с полным путем:
```sql
\i D:/vs-code/study/bd2/demo_exam/database_modification.sql
```
*(Обратите внимание: используйте прямые слеши `/` вместо обратных `\`)*

---

## Устранение проблем

### Проблема: "psql не распознается как команда"

**Решение 1:** Добавьте PostgreSQL в PATH:
1. Найдите папку bin PostgreSQL (обычно `C:\Program Files\PostgreSQL\15\bin`)
2. Правый клик на "Этот компьютер" → "Свойства" → "Дополнительные параметры системы"
3. "Переменные среды" → В "Системные переменные" найдите "Path" → "Изменить"
4. Добавьте путь к папке bin PostgreSQL

**Решение 2:** Используйте полный путь к psql.exe

### Проблема: "Ошибка подключения: пароль"

**Решение:** Используйте переменную окружения:
```cmd
set PGPASSWORD=ваш_пароль
psql -U postgres -d avia_trans -f database_modification.sql
```

Или создайте файл `.pgpass`:
1. Создайте файл `C:\Users\ВашеИмя\pgpass.conf`
2. Добавьте строку: `localhost:5432:*:postgres:ваш_пароль`
3. Установите права доступа (только для чтения)

### Проблема: "База данных уже существует"

Это нормально. Просто продолжайте с выполнением SQL скрипта модификации.

### Проблема: "Ошибка: relation "flights" does not exist"

Это означает, что база данных AviaTrans еще не содержит исходных таблиц (flights, routes и т.д.).
Вам нужно сначала импортировать исходную базу данных AviaTrans, а затем выполнить модификацию.

---

## Проверка успешной установки

Подключитесь к базе данных и проверьте наличие новых таблиц:

```cmd
psql -U postgres -d avia_trans
```

```sql
-- Проверка таблиц
\dt

-- Проверка типа данных
\dT+ personnel_position

-- Проверка структуры таблицы
\d flight_personnel
\d crew
```

Должны появиться таблицы:
- `flight_personnel`
- `crew`

И тип данных:
- `personnel_position`

---

## Следующие шаги

После успешной настройки БД:

1. **Обновите config.php** с правильными параметрами подключения:
   ```php
   define('DB_NAME', 'avia_trans');
   define('DB_USER', 'postgres');
   define('DB_PASS', 'ваш_пароль');
   ```

2. **Запустите веб-приложение:**
   ```cmd
   php -S localhost:8000
   ```

3. **Откройте в браузере:**
   ```
   http://localhost:8000
   ```
