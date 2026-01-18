# Как проверить, загружен ли SQL файл правильно

## Проблема
Вы выполнили SQL файл, но получаете ошибки типа "relation does not exist" или "table does not exist". Как понять, что пошло не так?

---

## Способ 1: PHP скрипт проверки (САМЫЙ ПРОСТОЙ)

Запустите скрипт проверки:

```cmd
php check_database.php
```

Этот скрипт покажет:
- ✓ Какие таблицы существуют
- ✗ Какие таблицы отсутствуют
- Структуру новых таблиц
- Количество записей
- Все ошибки и что делать дальше

---

## Способ 2: Проверка через SQL (через командную строку)

### Вариант А: Простой SQL скрипт

```cmd
psql -U postgres -d avia_trans -f check_database_simple.sql
```

### Вариант Б: Интерактивная проверка

1. Подключитесь к базе:
```cmd
psql -U postgres -d avia_trans
```

2. Выполните команды:

```sql
-- Проверка существования таблиц
\dt

-- Проверка конкретной таблицы
\d flight_personnel
\d crew

-- Проверка типа данных
\dT+ personnel_position

-- Список всех таблиц
SELECT table_name 
FROM information_schema.tables 
WHERE table_schema = 'public' 
ORDER BY table_name;
```

---

## Что должно быть после успешного выполнения SQL:

### ✅ Таблицы:
1. **flight_personnel** - должна существовать
   - Колонки: personnel_id, surname, first_name, patronymic, age, position
   
2. **crew** - должна существовать
   - Колонки: crew_id, flight_id, personnel_id, role_in_crew

### ✅ Тип данных:
- **personnel_position** (ENUM)
  - Значения: пилот, второй_пилот, бортмеханик, стюард

---

## Если таблицы НЕ найдены:

### Возможные причины:

1. **SQL файл не был выполнен**
   - Решение: Выполните снова
   ```cmd
   psql -U postgres -d avia_trans -f database_modification.sql
   ```

2. **Выполнен в другой базе данных**
   - Решение: Проверьте имя базы
   ```cmd
   psql -U postgres -l
   ```
   Убедитесь, что используете правильную базу: `avia_trans`

3. **Ошибки при выполнении**
   - Решение: Выполните с выводом ошибок
   ```cmd
   psql -U postgres -d avia_trans -f database_modification.sql 2>&1 | more
   ```

4. **Права доступа**
   - Решение: Убедитесь, что пользователь имеет права на создание таблиц

---

## Пошаговая диагностика:

### Шаг 1: Проверьте подключение
```cmd
psql -U postgres -d avia_trans -c "SELECT version();"
```
Если работает - подключение OK.

### Шаг 2: Проверьте существующие таблицы
```cmd
psql -U postgres -d avia_trans -c "\dt"
```
Вы должны увидеть список всех таблиц, включая `flight_personnel` и `crew`.

### Шаг 3: Если таблиц нет - выполните SQL снова
```cmd
psql -U postgres -d avia_trans -f database_modification.sql
```

### Шаг 4: Смотрите на вывод
- Если видите `CREATE TABLE` без ошибок - таблицы созданы
- Если видите ошибки - исправьте их

---

## Типичные ошибки:

### Ошибка: "relation 'flights' does not exist"
**Причина:** Исходная база данных AviaTrans не загружена  
**Решение:** Сначала импортируйте исходную базу данных AviaTrans

### Ошибка: "type 'personnel_position' already exists"
**Причина:** Тип данных уже создан (частичное выполнение)  
**Решение:** Это нормально, можно продолжить или использовать `CREATE TYPE IF NOT EXISTS`

### Ошибка: "permission denied"
**Причина:** Недостаточно прав у пользователя  
**Решение:** Используйте пользователя с правами суперпользователя или создайте БД от его имени

---

## Быстрая проверка одной командой:

```cmd
psql -U postgres -d avia_trans -c "SELECT 'flight_personnel: ' || CASE WHEN EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'flight_personnel') THEN 'OK' ELSE 'MISSING' END UNION ALL SELECT 'crew: ' || CASE WHEN EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'crew') THEN 'OK' ELSE 'MISSING' END;"
```

Это покажет статус обеих таблиц.

---

## После проверки:

Если всё OK:
- ✅ Таблицы созданы
- ✅ Можно переходить к использованию PHP приложения

Если что-то не так:
- ❌ Перечитайте сообщения об ошибках
- ❌ Выполните SQL файл снова
- ❌ Проверьте логи PostgreSQL
