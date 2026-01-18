<?php
/**
 * Главная страница - Формирование экипажа рейса
 */

require_once 'config.php';
require_once 'crew_validator.php';

$pdo = getDbConnection();
$validator = new CrewValidator($pdo);

$message = '';
$message_type = ''; // 'success' or 'error'

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'assign_crew') {
            $flight_id = intval($_POST['flight_id']);
            $personnel_ids = isset($_POST['personnel_ids']) ? array_map('intval', $_POST['personnel_ids']) : [];
            
            if (empty($personnel_ids)) {
                $message = 'Выберите хотя бы одного сотрудника для экипажа';
                $message_type = 'error';
            } else {
                // Проверяем правила
                $validation = $validator->validateCrew($flight_id, $personnel_ids);
                
                if ($validation['valid']) {
                    // Если проверка прошла, добавляем экипаж
                    try {
                        $pdo->beginTransaction();
                        
                        // Удаляем старый экипаж для этого рейса (если есть)
                        $stmt = $pdo->prepare("DELETE FROM crew WHERE flight_id = :flight_id");
                        $stmt->execute(['flight_id' => $flight_id]);
                        
                        // Добавляем новый экипаж
                        $stmt = $pdo->prepare("
                            INSERT INTO crew (flight_id, personnel_id, role_in_crew)
                            VALUES (:flight_id, :personnel_id, 
                                (SELECT position FROM flight_personnel WHERE personnel_id = :personnel_id))
                        ");
                        
                        foreach ($personnel_ids as $personnel_id) {
                            $stmt->execute([
                                'flight_id' => $flight_id,
                                'personnel_id' => $personnel_id
                            ]);
                        }
                        
                        $pdo->commit();
                        $message = 'Экипаж успешно сформирован!';
                        $message_type = 'success';
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $message = 'Ошибка при формировании экипажа: ' . $e->getMessage();
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Ошибки при проверке правил:<br>' . implode('<br>', $validation['errors']);
                    $message_type = 'error';
                }
            }
        }
    }
}

// Получаем список рейсов
$flights_stmt = $pdo->query("
    SELECT 
        f.flight_id,
        f.scheduled_departure,
        f.scheduled_arrival,
        f.status,
        r.route_no,
        ad_dep.airport_name as departure_airport_name,
        ad_dep.city as departure_city,
        ad_arr.airport_name as arrival_airport_name,
        ad_arr.city as arrival_city
    FROM flights f
    JOIN routes r ON f.route_no = r.route_no
    JOIN airports_data ad_dep ON r.departure_airport = ad_dep.airport_code
    JOIN airports_data ad_arr ON r.arrival_airport = ad_arr.airport_code
    ORDER BY f.scheduled_departure DESC
    LIMIT 100
");
$flights = $flights_stmt->fetchAll();

// Получаем список летного персонала
$personnel_stmt = $pdo->query("
    SELECT personnel_id, surname, first_name, patronymic, age, position
    FROM flight_personnel
    ORDER BY position, surname, first_name
");
$personnel = $personnel_stmt->fetchAll();

// Группируем персонал по должностям
$personnel_by_position = [];
foreach ($personnel as $person) {
    $position = $person['position'];
    if (!isset($personnel_by_position[$position])) {
        $personnel_by_position[$position] = [];
    }
    $personnel_by_position[$position][] = $person;
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Формирование экипажа рейса - AviaTrans</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 30px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-size: 28px;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        
        select, input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        select:focus, input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .personnel-group {
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .personnel-group h3 {
            margin-bottom: 15px;
            color: #333;
            font-size: 18px;
        }
        
        .personnel-item {
            display: flex;
            align-items: center;
            padding: 10px;
            margin-bottom: 8px;
            background: white;
            border-radius: 5px;
            transition: background-color 0.2s;
        }
        
        .personnel-item:hover {
            background: #e9ecef;
        }
        
        .personnel-item input[type="checkbox"] {
            margin-right: 12px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .personnel-item label {
            margin: 0;
            cursor: pointer;
            flex: 1;
            font-weight: normal;
        }
        
        .personnel-info {
            font-size: 13px;
            color: #666;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            width: 100%;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .rules-info {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
        }
        
        .rules-info h3 {
            margin-bottom: 10px;
            color: #1976D2;
        }
        
        .rules-info ul {
            margin-left: 20px;
            color: #555;
        }
        
        .rules-info li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✈️ Формирование экипажа рейса</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="rules-info">
            <h3>Правила формирования экипажа:</h3>
            <ul>
                <li>Между двумя рейсами, обслуживаемыми одним и тем же экипажем, должно пройти не менее 12 часов</li>
                <li>Следующий рейс, обслуживаемый одним и тем же экипажем, должен начинаться из того же города (аэропорта), что и предыдущий</li>
                <li>Экипаж должен состоять из: 1 пилот, 1 второй пилот, 1 бортмеханик, 1 или более стюардов</li>
            </ul>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="assign_crew">
            
            <div class="form-section">
                <div class="form-group">
                    <label for="flight_id">Выберите рейс:</label>
                    <select name="flight_id" id="flight_id" required>
                        <option value="">-- Выберите рейс --</option>
                        <?php foreach ($flights as $flight): ?>
                            <option value="<?php echo htmlspecialchars($flight['flight_id']); ?>">
                                Рейс #<?php echo htmlspecialchars($flight['flight_id']); ?> 
                                (<?php echo htmlspecialchars($flight['departure_city']); ?> → <?php echo htmlspecialchars($flight['arrival_city']); ?>)
                                - <?php echo date('d.m.Y H:i', strtotime($flight['scheduled_departure'])); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-section">
                <h2 style="margin-bottom: 20px; color: #333;">Выберите состав экипажа:</h2>
                
                <?php
                $position_names = [
                    'пилот' => 'Пилот (обязательно 1)',
                    'второй_пилот' => 'Второй пилот (обязательно 1)',
                    'бортмеханик' => 'Бортмеханик (обязательно 1)',
                    'стюард' => 'Стюард (минимум 1)'
                ];
                
                foreach ($position_names as $position_key => $position_title):
                    if (isset($personnel_by_position[$position_key])):
                ?>
                    <div class="personnel-group">
                        <h3><?php echo $position_title; ?></h3>
                        <?php foreach ($personnel_by_position[$position_key] as $person): ?>
                            <div class="personnel-item">
                                <input type="checkbox" 
                                       name="personnel_ids[]" 
                                       value="<?php echo $person['personnel_id']; ?>" 
                                       id="personnel_<?php echo $person['personnel_id']; ?>">
                                <label for="personnel_<?php echo $person['personnel_id']; ?>">
                                    <strong><?php echo htmlspecialchars($person['surname'] . ' ' . $person['first_name'] . ($person['patronymic'] ? ' ' . $person['patronymic'] : '')); ?></strong>
                                    <span class="personnel-info">(Возраст: <?php echo $person['age']; ?> лет)</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php
                    endif;
                endforeach;
                ?>
            </div>
            
            <button type="submit" class="btn">Сформировать экипаж</button>
        </form>
    </div>
</body>
</html>
