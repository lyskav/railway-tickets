
# Исправленный booking.php с проверкой сессии и исправленными полями

fixed_booking_php = '''<?php
// Проверка сессии ДО подключения auth_check.php
session_start();

require_once __DIR__ . '/../config/database.php';

// Проверяем авторизацию
if (!isLoggedIn()) {
    $_SESSION['error'] = "Для бронирования необходимо авторизоваться";
    redirect('login.php');
}

$route_id = filter_input(INPUT_GET, 'route', FILTER_VALIDATE_INT) ?: 0;
$class_type = filter_input(INPUT_GET, 'class', FILTER_SANITIZE_STRING) ?: 'economy';
$current_wagon = filter_input(INPUT_GET, 'wagon', FILTER_VALIDATE_INT) ?: 1;

// Получаем данные маршрута
$stmt = $pdo->prepare("
    SELECT r.*, t.*, s1.name as from_station, s1.city as from_city,
           s2.name as to_station, s2.city as to_city
    FROM routes r
    JOIN trains t ON r.train_id = t.id
    JOIN stations s1 ON r.departure_station_id = s1.id
    JOIN stations s2 ON r.arrival_station_id = s2.id
    WHERE r.id = ?
");
$stmt->execute([$route_id]);
$route = $stmt->fetch();

if (!$route) {
    $_SESSION['error'] = "Маршрут не найден";
    redirect('index.php');
}

// Определяем цену
$price = $route['price_' . $class_type] ?: $route['price_economy'];

// Обработка бронирования
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        $wagon = filter_input(INPUT_POST, 'wagon', FILTER_VALIDATE_INT);
        $seat = filter_input(INPUT_POST, 'seat', FILTER_SANITIZE_STRING);
        $passenger = trim(filter_input(INPUT_POST, 'passenger_name', FILTER_SANITIZE_STRING));
        $passport = trim(filter_input(INPUT_POST, 'passport', FILTER_SANITIZE_STRING));
        
        // Валидация
        if (empty($passenger) || empty($passport)) {
            throw new Exception("Заполните все обязательные поля");
        }
        
        if (!preg_match('/^\\d{4}\\s?\\d{6}$/', $passport)) {
            throw new Exception("Некорректный формат паспорта (4515 123456)");
        }
        
        // Проверка занятости места
        $stmt = $pdo->prepare("
            SELECT id FROM tickets 
            WHERE route_id = ? AND carriage_number = ? AND seat_number = ? AND status != 'cancelled'
            FOR UPDATE
        ");
        $stmt->execute([$route_id, $wagon, $seat]);
        
        if ($stmt->fetch()) {
            throw new Exception("Место уже занято, выберите другое");
        }
        
        // ПРОВЕРКА user_id
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            throw new Exception("Ошибка сессии. Пожалуйста, войдите снова.");
        }
        
        // Создание билета
        $stmt = $pdo->prepare("
            INSERT INTO tickets (user_id, route_id, passenger_name, passenger_passport,
                               seat_type, seat_number, carriage_number, price, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'booked')
        ");
        $stmt->execute([
            $_SESSION['user_id'], $route_id, $passenger, $passport,
            $class_type, $seat, $wagon, $price
        ]);
        
        $ticket_id = $pdo->lastInsertId();
        $pdo->commit();
        
        $_SESSION['success'] = "Билет успешно забронирован! Номер билета: #$ticket_id";
        redirect('profile.php');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
}

// Получаем занятые места
$stmt = $pdo->prepare("
    SELECT seat_number FROM tickets 
    WHERE route_id = ? AND carriage_number = ? AND status != 'cancelled'
");
$stmt->execute([$route_id, $current_wagon]);
$occupied = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Генерация схемы мест
$seatConfig = [
    'economy' => ['rows' => 9, 'seats_per_row' => 4],
    'coupe' => ['rows' => 9, 'seats_per_row' => 4],
    'luxury' => ['rows' => 6, 'seats_per_row' => 2]
];
$config = $seatConfig[$class_type] ?? $seatConfig['economy'];

$pageTitle = 'Бронирование - ' . htmlspecialchars($route['name']);
$lightHeader = true;

// Проверяем существование сессионных переменных
$fullName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="header header-light">
        <div class="container">
            <nav class="navbar">
                <a href="<?php echo BASE_URL; ?>index.php" class="logo">
                    <i class="fas fa-train"></i>
                    <span>RailWay</span>
                </a>
                <ul class="nav-menu">
                    <li><a href="<?php echo BASE_URL; ?>index.php">Главная</a></li>
                    <li><a href="<?php echo BASE_URL; ?>search.php">Расписание</a></li>
                </ul>
                <div class="nav-actions">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?php echo BASE_URL; ?>pages/profile.php" class="btn btn-outline">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($fullName); ?>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-outline">Войти</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <div class="page-content" style="padding-top: 100px; background: #f8fafc; min-height: 100vh;">
        <div class="container">
            <div style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem;">
                <div>
                    <!-- Информация о поезде -->
                    <div class="card" style="margin-bottom: 1.5rem;">
                        <h3 style="margin-bottom: 1rem;">
                            <?php echo htmlspecialchars($route['name']); ?> (№<?php echo htmlspecialchars($route['number']); ?>)
                        </h3>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-size: 1.5rem; font-weight: 700;">
                                    <?php echo date('H:i', strtotime($route['departure_time'])); ?>
                                </div>
                                <div><?php echo htmlspecialchars($route['from_city']); ?></div>
                                <div style="color: #94a3b8; font-size: 0.875rem;"><?php echo htmlspecialchars($route['from_station']); ?></div>
                            </div>
                            <div style="text-align: center; color: #64748b;">
                                <i class="fas fa-arrow-right" style="font-size: 1.5rem;"></i>
                                <?php 
                                $diff = strtotime($route['arrival_time']) - strtotime($route['departure_time']);
                                echo '<div style="font-size: 0.875rem;">' . floor($diff / 3600) . 'ч ' . floor(($diff % 3600) / 60) . 'м</div>';
                                ?>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 1.5rem; font-weight: 700;">
                                    <?php echo date('H:i', strtotime($route['arrival_time'])); ?>
                                </div>
                                <div><?php echo htmlspecialchars($route['to_city']); ?></div>
                                <div style="color: #94a3b8; font-size: 0.875rem;"><?php echo htmlspecialchars($route['to_station']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Выбор вагона -->
                    <div class="card" style="margin-bottom: 1.5rem;">
                        <h4 style="margin-bottom: 1rem;">Выбор вагона</h4>
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <?php for ($w = 1; $w <= $route['carriages_count']; $w++): ?>
                            <a href="?route=<?php echo $route_id; ?>&class=<?php echo $class_type; ?>&wagon=<?php echo $w; ?>"
                               class="btn <?php echo $w == $current_wagon ? 'btn-primary' : 'btn-outline'; ?>"
                               style="min-width: 80px;">
                                №<?php echo $w; ?>
                            </a>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <!-- Выбор места -->
                    <div class="card" style="margin-bottom: 1.5rem;">
                        <h4 style="margin-bottom: 1rem;">Выбор места в вагоне <?php echo $current_wagon; ?></h4>
                        
                        <div style="display: flex; gap: 2rem; margin-bottom: 1.5rem; justify-content: center;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <div style="width: 24px; height: 24px; border: 2px solid #e2e8f0; border-radius: 4px;"></div>
                                <span style="font-size: 0.875rem;">Свободно</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <div style="width: 24px; height: 24px; background: #e2e8f0; border-radius: 4px;"></div>
                                <span style="font-size: 0.875rem;">Занято</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <div style="width: 24px; height: 24px; background: #2563eb; border-radius: 4px;"></div>
                                <span style="font-size: 0.875rem;">Выбрано</span>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; max-width: 400px; margin: 0 auto;">
                            <?php 
                            $totalSeats = $config['rows'] * $config['seats_per_row'];
                            for ($i = 1; $i <= $totalSeats; $i++):
                                $seatNum = ceil($i/2) . ($i % 2 ? 'Н' : 'В');
                                $isOccupied = in_array($seatNum, $occupied);
                            ?>
                            <div class="seat-select <?php echo $isOccupied ? 'occupied' : ''; ?>" 
                                 data-seat="<?php echo $seatNum; ?>"
                                 onclick="selectSeat(this)"
                                 style="
                                    aspect-ratio: 1;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    border: 2px solid <?php echo $isOccupied ? '#e2e8f0' : '#e2e8f0'; ?>;
                                    border-radius: 8px;
                                    cursor: <?php echo $isOccupied ? 'not-allowed' : 'pointer'; ?>;
                                    background: <?php echo $isOccupied ? '#e2e8f0' : 'white'; ?>;
                                    color: <?php echo $isOccupied ? '#94a3b8' : '#1e293b'; ?>;
                                    font-size: 0.875rem;
                                    font-weight: 500;
                                    transition: all 0.2s;
                                    <?php echo $isOccupied ? 'text-decoration: line-through;' : ''; ?>
                                 ">
                                <?php echo $seatNum; ?>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <!-- Данные пассажира - ИСПРАВЛЕННАЯ ВЕРСИЯ -->
                    <div class="card">
                        <h4 style="margin-bottom: 1rem;">Данные пассажира</h4>
                        <form method="POST" id="bookingForm">
                            <input type="hidden" name="wagon" value="<?php echo $current_wagon; ?>" id="selectedWagon">
                            <input type="hidden" name="seat" id="selectedSeat">
                            
                            <div class="form-group" style="margin-bottom: 1.5rem;">
                                <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.5rem; color: #64748b;">ФИО *</label>
                                <input type="text" 
                                       name="passenger_name" 
                                       required 
                                       value="<?php echo htmlspecialchars($fullName); ?>"
                                       style="width: 100%; padding: 0.875rem 1rem; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 1rem;">
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 1.5rem;">
                                <label style="display: block; font-size: 0.875rem; font-weight: 500; margin-bottom: 0.5rem; color: #64748b;">Паспорт (серия и номер) *</label>
                                <input type="text" 
                                       name="passport" 
                                       required 
                                       placeholder="4515 123456"
                                       pattern="\\d{4}\\s?\\d{6}"
                                       style="width: 100%; padding: 0.875rem 1rem; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 1rem;">
                            </div>
                            
                            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;" id="submitBtn" disabled>
                                <i class="fas fa-check"></i> Подтвердить бронирование
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Сайдбар -->
                <div>
                    <div class="card" style="position: sticky; top: 100px;">
                        <h3 style="margin-bottom: 1.5rem;">Ваш заказ</h3>
                        
                        <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span style="font-weight: 600;"><?php echo htmlspecialchars($route['from_city']); ?> → <?php echo htmlspecialchars($route['to_city']); ?></span>
                            </div>
                            <div style="font-size: 0.875rem; color: #64748b;">
                                <?php echo date('d.m.Y', strtotime($route['departure_time'])); ?>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>Класс</span>
                                <strong>
                                    <?php echo $class_type === 'economy' ? 'Плацкарт' : ($class_type === 'coupe' ? 'Купе' : 'Люкс'); ?>
                                </strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span>Вагон</span>
                                <strong id="summaryWagon">-</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span>Место</span>
                                <strong id="summarySeat" style="color: #2563eb;">-</strong>
                            </div>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 1.25rem; font-weight: 700;">
                            <span>Итого</span>
                            <span style="color: #2563eb;"><?php echo number_format($price, 0, '', ' '); ?> ₽</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <a href="<?php echo BASE_URL; ?>index.php" class="footer-logo">
                        <i class="fas fa-train"></i>
                        <span>RailWay</span>
                    </a>
                    <p>Современный сервис бронирования железнодорожных билетов</p>
                </div>
                <div class="footer-col">
                    <h4>Контакты</h4>
                    <ul class="contact-info">
                        <li><i class="fas fa-phone"></i> 8 (800) 555-35-35</li>
                        <li><i class="fas fa-envelope"></i> info@railway.ru</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 RailWay. Все права защищены.</p>
            </div>
        </div>
    </footer>

    <script>
    function selectSeat(element) {
        if (element.classList.contains('occupied')) return;
        
        document.querySelectorAll('.seat-select').forEach(s => {
            if (!s.classList.contains('occupied')) {
                s.style.background = 'white';
                s.style.color = '#1e293b';
                s.style.borderColor = '#e2e8f0';
            }
        });
        
        element.style.background = '#2563eb';
        element.style.color = 'white';
        element.style.borderColor = '#2563eb';
        
        document.getElementById('selectedSeat').value = element.dataset.seat;
        document.getElementById('summaryWagon').textContent = '<?php echo $current_wagon; ?>';
        document.getElementById('summarySeat').textContent = element.dataset.seat;
        document.getElementById('submitBtn').disabled = false;
    }
    </script>
</body>
</html>