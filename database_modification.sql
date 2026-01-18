-- =====================================================
-- Модификация базы данных AviaTrans
-- Добавление сущностей: Летный персонал и Экипаж
-- =====================================================

-- Создание типа для должностей
CREATE TYPE personnel_position AS ENUM (
    'пилот',
    'второй_пилот',
    'бортмеханик',
    'стюард'
);

-- =====================================================
-- Таблица: Летный персонал (flight_personnel)
-- =====================================================
CREATE TABLE IF NOT EXISTS flight_personnel (
    personnel_id SERIAL PRIMARY KEY,
    surname VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    patronymic VARCHAR(100),
    age INTEGER NOT NULL CHECK (age >= 18 AND age <= 70),
    position personnel_position NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Индексы для оптимизации запросов
CREATE INDEX idx_personnel_position ON flight_personnel(position);
CREATE INDEX idx_personnel_name ON flight_personnel(surname, first_name);

-- Комментарии к таблице и полям
COMMENT ON TABLE flight_personnel IS 'Летный персонал авиакомпании';
COMMENT ON COLUMN flight_personnel.personnel_id IS 'Уникальный идентификатор сотрудника';
COMMENT ON COLUMN flight_personnel.surname IS 'Фамилия';
COMMENT ON COLUMN flight_personnel.first_name IS 'Имя';
COMMENT ON COLUMN flight_personnel.patronymic IS 'Отчество';
COMMENT ON COLUMN flight_personnel.age IS 'Возраст';
COMMENT ON COLUMN flight_personnel.position IS 'Должность (пилот, второй_пилот, бортмеханик, стюард)';

-- =====================================================
-- Таблица: Экипаж (crew)
-- =====================================================
CREATE TABLE IF NOT EXISTS crew (
    crew_id SERIAL PRIMARY KEY,
    flight_id INTEGER NOT NULL,
    personnel_id INTEGER NOT NULL,
    role_in_crew personnel_position NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Внешние ключи
    CONSTRAINT fk_crew_flight 
        FOREIGN KEY (flight_id) 
        REFERENCES flights(flight_id) 
        ON DELETE CASCADE,
    CONSTRAINT fk_crew_personnel 
        FOREIGN KEY (personnel_id) 
        REFERENCES flight_personnel(personnel_id) 
        ON DELETE RESTRICT,
    
    -- Уникальность: один сотрудник может быть только один раз в экипаже рейса
    CONSTRAINT unique_crew_member_per_flight 
        UNIQUE (flight_id, personnel_id)
);

-- Индексы для оптимизации запросов
CREATE INDEX idx_crew_flight_id ON crew(flight_id);
CREATE INDEX idx_crew_personnel_id ON crew(personnel_id);
CREATE INDEX idx_crew_role ON crew(role_in_crew);
CREATE INDEX idx_crew_flight_personnel ON crew(flight_id, personnel_id);

-- Комментарии
COMMENT ON TABLE crew IS 'Экипаж рейса';
COMMENT ON COLUMN crew.crew_id IS 'Уникальный идентификатор записи об экипаже';
COMMENT ON COLUMN crew.flight_id IS 'Идентификатор рейса (FK -> flights)';
COMMENT ON COLUMN crew.personnel_id IS 'Идентификатор сотрудника (FK -> flight_personnel)';
COMMENT ON COLUMN crew.role_in_crew IS 'Роль в экипаже для данного рейса';

-- =====================================================
-- Функция проверки структуры экипажа
-- =====================================================
CREATE OR REPLACE FUNCTION check_crew_structure(p_flight_id INTEGER)
RETURNS BOOLEAN AS $$
DECLARE
    v_pilot_count INTEGER;
    v_co_pilot_count INTEGER;
    v_engineer_count INTEGER;
    v_steward_count INTEGER;
BEGIN
    -- Подсчет сотрудников по должностям
    SELECT COUNT(*) INTO v_pilot_count
    FROM crew
    WHERE flight_id = p_flight_id AND role_in_crew = 'пилот';
    
    SELECT COUNT(*) INTO v_co_pilot_count
    FROM crew
    WHERE flight_id = p_flight_id AND role_in_crew = 'второй_пилот';
    
    SELECT COUNT(*) INTO v_engineer_count
    FROM crew
    WHERE flight_id = p_flight_id AND role_in_crew = 'бортмеханик';
    
    SELECT COUNT(*) INTO v_steward_count
    FROM crew
    WHERE flight_id = p_flight_id AND role_in_crew = 'стюард';
    
    -- Проверка структуры
    IF v_pilot_count != 1 THEN
        RAISE EXCEPTION 'В экипаже должен быть ровно один пилот';
    END IF;
    
    IF v_co_pilot_count != 1 THEN
        RAISE EXCEPTION 'В экипаже должен быть ровно один второй пилот';
    END IF;
    
    IF v_engineer_count != 1 THEN
        RAISE EXCEPTION 'В экипаже должен быть ровно один бортмеханик';
    END IF;
    
    IF v_steward_count < 1 THEN
        RAISE EXCEPTION 'В экипаже должен быть хотя бы один стюард';
    END IF;
    
    RETURN TRUE;
END;
$$ LANGUAGE plpgsql;

-- =====================================================
-- Триггер для проверки структуры экипажа при вставке/обновлении
-- =====================================================
CREATE OR REPLACE FUNCTION trigger_check_crew_structure()
RETURNS TRIGGER AS $$
BEGIN
    PERFORM check_crew_structure(NEW.flight_id);
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Триггеры для проверки структуры экипажа
CREATE TRIGGER check_crew_structure_trigger
    AFTER INSERT OR UPDATE ON crew
    FOR EACH ROW
    EXECUTE FUNCTION trigger_check_crew_structure();

-- =====================================================
-- Примеры тестовых данных (опционально)
-- =====================================================
/*
-- Пример добавления летного персонала
INSERT INTO flight_personnel (surname, first_name, patronymic, age, position) VALUES
('Иванов', 'Иван', 'Иванович', 45, 'пилот'),
('Петров', 'Петр', 'Петрович', 38, 'второй_пилот'),
('Сидоров', 'Сидор', 'Сидорович', 42, 'бортмеханик'),
('Козлова', 'Анна', 'Сергеевна', 28, 'стюард'),
('Смирнова', 'Мария', 'Александровна', 30, 'стюард');
*/
