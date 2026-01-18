<?php
/**
 * Валидатор для проверки правил формирования экипажа
 */

require_once 'config.php';

class CrewValidator {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Проверка правил формирования экипажа
     * 
     * Правила:
     * 1. Между двумя рейсами одного экипажа должно пройти не менее 12 часов
     * 2. Следующий рейс должен начинаться из того же аэропорта вылета, что и предыдущий
     * 
     * @param int $flight_id ID рейса
     * @param array $personnel_ids Массив ID сотрудников для экипажа
     * @return array Результат проверки: ['valid' => bool, 'errors' => []]
     */
    public function validateCrew($flight_id, $personnel_ids) {
        $errors = [];
        
        // Получаем информацию о текущем рейсе
        $flight_info = $this->getFlightInfo($flight_id);
        if (!$flight_info) {
            return [
                'valid' => false,
                'errors' => ['Рейс не найден']
            ];
        }
        
        // Проверяем каждое правило для каждого сотрудника
        foreach ($personnel_ids as $personnel_id) {
            // Правило 1: Проверка интервала 12 часов
            $interval_check = $this->checkMinimumInterval($personnel_id, $flight_info);
            if (!$interval_check['valid']) {
                $errors[] = $interval_check['message'];
            }
            
            // Правило 2: Проверка аэропорта вылета
            $airport_check = $this->checkDepartureAirport($personnel_id, $flight_info);
            if (!$airport_check['valid']) {
                $errors[] = $airport_check['message'];
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Получение информации о рейсе
     */
    private function getFlightInfo($flight_id) {
        $stmt = $this->pdo->prepare("
            SELECT 
                f.flight_id,
                f.scheduled_departure,
                f.scheduled_arrival,
                f.route_no,
                r.departure_airport,
                r.arrival_airport,
                ad_dep.airport_name as departure_airport_name,
                ad_dep.city as departure_city
            FROM flights f
            JOIN routes r ON f.route_no = r.route_no
            JOIN airports_data ad_dep ON r.departure_airport = ad_dep.airport_code
            WHERE f.flight_id = :flight_id
        ");
        $stmt->execute(['flight_id' => $flight_id]);
        return $stmt->fetch();
    }
    
    /**
     * Проверка правила 1: минимум 12 часов между рейсами
     */
    private function checkMinimumInterval($personnel_id, $current_flight) {
        // Получаем последний рейс данного сотрудника перед текущим
        $stmt = $this->pdo->prepare("
            SELECT 
                f.flight_id,
                f.scheduled_departure,
                f.scheduled_arrival,
                r.departure_airport,
                r.arrival_airport
            FROM crew c
            JOIN flights f ON c.flight_id = f.flight_id
            JOIN routes r ON f.route_no = r.route_no
            WHERE c.personnel_id = :personnel_id
                AND f.scheduled_arrival < :current_departure
            ORDER BY f.scheduled_arrival DESC
            LIMIT 1
        ");
        
        $stmt->execute([
            'personnel_id' => $personnel_id,
            'current_departure' => $current_flight['scheduled_departure']
        ]);
        
        $last_flight = $stmt->fetch();
        
        if ($last_flight) {
            // Вычисляем разницу во времени
            $last_arrival = new DateTime($last_flight['scheduled_arrival']);
            $current_departure = new DateTime($current_flight['scheduled_departure']);
            $interval = $last_arrival->diff($current_departure);
            
            $hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);
            
            if ($hours < 12) {
                $personnel_name = $this->getPersonnelName($personnel_id);
                return [
                    'valid' => false,
                    'message' => "Нарушение правила 1: Для сотрудника {$personnel_name} между предыдущим рейсом (#{$last_flight['flight_id']}) и текущим (#{$current_flight['flight_id']}) прошло только {$hours} часов. Требуется минимум 12 часов."
                ];
            }
        }
        
        return ['valid' => true];
    }
    
    /**
     * Проверка правила 2: следующий рейс из того же аэропорта вылета
     */
    private function checkDepartureAirport($personnel_id, $current_flight) {
        // Получаем последний рейс данного сотрудника перед текущим
        $stmt = $this->pdo->prepare("
            SELECT 
                f.flight_id,
                f.scheduled_departure,
                f.scheduled_arrival,
                r.departure_airport,
                r.arrival_airport,
                ad_dep.airport_name as departure_airport_name,
                ad_dep.city as departure_city
            FROM crew c
            JOIN flights f ON c.flight_id = f.flight_id
            JOIN routes r ON f.route_no = r.route_no
            JOIN airports_data ad_dep ON r.departure_airport = ad_dep.airport_code
            WHERE c.personnel_id = :personnel_id
                AND f.scheduled_arrival < :current_departure
            ORDER BY f.scheduled_arrival DESC
            LIMIT 1
        ");
        
        $stmt->execute([
            'personnel_id' => $personnel_id,
            'current_departure' => $current_flight['scheduled_departure']
        ]);
        
        $last_flight = $stmt->fetch();
        
        if ($last_flight) {
            // Проверяем, что аэропорт вылета текущего рейса совпадает с аэропортом прилета предыдущего
            if ($last_flight['arrival_airport'] != $current_flight['departure_airport']) {
                $personnel_name = $this->getPersonnelName($personnel_id);
                return [
                    'valid' => false,
                    'message' => "Нарушение правила 2: Для сотрудника {$personnel_name} предыдущий рейс (#{$last_flight['flight_id']}) завершился в аэропорту '{$last_flight['arrival_airport']}', а текущий рейс (#{$current_flight['flight_id']}) начинается из аэропорта '{$current_flight['departure_airport']}'. Аэропорты должны совпадать."
                ];
            }
        }
        
        return ['valid' => true];
    }
    
    /**
     * Получение имени сотрудника
     */
    private function getPersonnelName($personnel_id) {
        $stmt = $this->pdo->prepare("
            SELECT surname, first_name, patronymic
            FROM flight_personnel
            WHERE personnel_id = :personnel_id
        ");
        $stmt->execute(['personnel_id' => $personnel_id]);
        $person = $stmt->fetch();
        
        if ($person) {
            $name = $person['surname'] . ' ' . $person['first_name'];
            if ($person['patronymic']) {
                $name .= ' ' . $person['patronymic'];
            }
            return $name;
        }
        
        return "ID:{$personnel_id}";
    }
}
?>
