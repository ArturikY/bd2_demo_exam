-- =====================================================
-- Тестовые данные для базы данных AviaTrans
-- =====================================================

-- Добавление летного персонала
INSERT INTO flight_personnel (surname, first_name, patronymic, age, position) VALUES
('Иванов', 'Иван', 'Иванович', 45, 'пилот'),
('Петров', 'Петр', 'Петрович', 38, 'второй_пилот'),
('Сидоров', 'Сидор', 'Сидорович', 42, 'бортмеханик'),
('Козлова', 'Анна', 'Сергеевна', 28, 'стюард'),
('Смирнова', 'Мария', 'Александровна', 30, 'стюард'),
('Новиков', 'Алексей', 'Дмитриевич', 40, 'пилот'),
('Волков', 'Дмитрий', 'Сергеевич', 35, 'второй_пилот'),
('Лебедев', 'Михаил', 'Андреевич', 39, 'бортмеханик'),
('Орлова', 'Елена', 'Владимировна', 27, 'стюард'),
('Федорова', 'Ольга', 'Игоревна', 29, 'стюард'),
('Соколов', 'Сергей', 'Викторович', 43, 'пилот'),
('Морозов', 'Андрей', 'Николаевич', 36, 'второй_пилот'),
('Павлов', 'Владимир', 'Борисович', 41, 'бортмеханик'),
('Васильева', 'Наталья', 'Сергеевна', 26, 'стюард'),
('Петрова', 'Татьяна', 'Александровна', 31, 'стюард');

-- =====================================================
-- Полезные запросы для проверки работы системы
-- =====================================================

-- Просмотр всего летного персонала
SELECT 
    personnel_id,
    surname || ' ' || first_name || COALESCE(' ' || patronymic, '') as full_name,
    age,
    position
FROM flight_personnel
ORDER BY position, surname;

-- Просмотр экипажей всех рейсов
SELECT 
    f.flight_id,
    f.scheduled_departure,
    r.departure_airport,
    r.arrival_airport,
    fp.surname || ' ' || fp.first_name as personnel_name,
    c.role_in_crew
FROM crew c
JOIN flights f ON c.flight_id = f.flight_id
JOIN routes r ON f.route_no = r.route_no
JOIN flight_personnel fp ON c.personnel_id = fp.personnel_id
ORDER BY f.scheduled_departure, c.role_in_crew;

-- Проверка рейсов конкретного сотрудника с временными интервалами
SELECT 
    f1.flight_id as previous_flight,
    f1.scheduled_arrival as previous_arrival,
    f2.flight_id as next_flight,
    f2.scheduled_departure as next_departure,
    EXTRACT(EPOCH FROM (f2.scheduled_departure - f1.scheduled_arrival))/3600 as hours_between,
    r1.arrival_airport as previous_arrival_airport,
    r2.departure_airport as next_departure_airport,
    CASE 
        WHEN EXTRACT(EPOCH FROM (f2.scheduled_departure - f1.scheduled_arrival))/3600 < 12 
        THEN 'Нарушение: менее 12 часов'
        ELSE 'OK'
    END as interval_check,
    CASE 
        WHEN r1.arrival_airport != r2.departure_airport 
        THEN 'Нарушение: разные аэропорты'
        ELSE 'OK'
    END as airport_check
FROM crew c1
JOIN flights f1 ON c1.flight_id = f1.flight_id
JOIN routes r1 ON f1.route_no = r1.route_no
JOIN crew c2 ON c1.personnel_id = c2.personnel_id AND c2.flight_id != c1.flight_id
JOIN flights f2 ON c2.flight_id = f2.flight_id
JOIN routes r2 ON f2.route_no = r2.route_no
WHERE f1.scheduled_arrival < f2.scheduled_departure
    AND NOT EXISTS (
        SELECT 1 FROM crew c3
        JOIN flights f3 ON c3.flight_id = f3.flight_id
        WHERE c3.personnel_id = c1.personnel_id
            AND f3.scheduled_arrival > f1.scheduled_arrival
            AND f3.scheduled_arrival < f2.scheduled_departure
    )
ORDER BY c1.personnel_id, f1.scheduled_arrival;

-- Статистика по должностям
SELECT 
    position,
    COUNT(*) as count,
    AVG(age)::INTEGER as avg_age,
    MIN(age) as min_age,
    MAX(age) as max_age
FROM flight_personnel
GROUP BY position
ORDER BY position;
