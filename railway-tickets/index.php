<?php
require_once 'config/database.php';

// Получаем станции для автокомплита
$stmt = $pdo->query("SELECT * FROM stations ORDER BY city, name");
$stations = $stmt->fetchAll();

// AJAX поиск - возвращаем ТОЛЬКО содержимое результатов без обёртки
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    echo renderSearchResults($pdo, $_GET);
    exit;
}

// Обычная загрузка страницы
$searchPerformed = !empty($_GET['from']) || !empty($_GET['to']) || !empty($_GET['date']);

function renderSearchResults($pdo, $params) {
    $trains = [];
    
    if (!empty($params['from']) || !empty($params['to']) || !empty($params['date'])) {
        $sql = "
            SELECT r.*, t.number, t.name as train_name, t.type, t.carriages_count, t.seats_per_carriage,
                   s1.name as from_station, s1.city as from_city,
                   s2.name as to_station, s2.city as to_city,
                   (SELECT COUNT(*) FROM tickets WHERE route_id = r.id AND status != 'cancelled') as booked_count
            FROM routes r
            JOIN trains t ON r.train_id = t.id
            JOIN stations s1 ON r.departure_station_id = s1.id
            JOIN stations s2 ON r.arrival_station_id = s2.id
            WHERE 1=1
        ";
        $sqlParams = [];
        
        if (!empty($params['from'])) {
            $sql .= " AND (s1.city LIKE ? OR s1.name LIKE ?)";
            $like = "%{$params['from']}%";
            $sqlParams[] = $like;
            $sqlParams[] = $like;
        }
        
        if (!empty($params['to'])) {
            $sql .= " AND (s2.city LIKE ? OR s2.name LIKE ?)";
            $like = "%{$params['to']}%";
            $sqlParams[] = $like;
            $sqlParams[] = $like;
        }
        
        if (!empty($params['date'])) {
            $sql .= " AND r.departure_time BETWEEN DATE_SUB(?, INTERVAL 3 DAY) AND DATE_ADD(?, INTERVAL 3 DAY)";
            $sqlParams[] = $params['date'];
            $sqlParams[] = $params['date'];
        } else {
            $sql .= " AND r.departure_time BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)";
        }
        
        if (!empty($params['class_type'])) {
            switch($params['class_type']) {
                case 'economy': $sql .= " AND r.price_economy > 0"; break;
                case 'coupe': $sql .= " AND r.price_coupe > 0"; break;
                case 'luxury': $sql .= " AND r.price_luxury > 0"; break;
            }
        }
        
        if (!empty($params['date'])) {
            $sql .= " ORDER BY ABS(DATEDIFF(r.departure_time, ?)), r.departure_time";
            $sqlParams[] = $params['date'];
        } else {
            $sql .= " ORDER BY r.departure_time";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($sqlParams);
        $trains = $stmt->fetchAll();
    }
    
    ob_start();
    
    if (empty($trains)) {
        echo '
        <div class="empty-results">
            <i class="fas fa-search"></i>
            <h3>Поезда не найдены</h3>
            <p>Попробуйте изменить параметры поиска или выбрать другую дату</p>
            <button onclick="resetSearch()" class="btn btn-primary">
                <i class="fas fa-undo"></i> Сбросить фильтры
            </button>
        </div>';
    } else {
        // Группировка по датам
        $grouped = [];
        $targetDate = $params['date'] ?? date('Y-m-d');
        
        foreach ($trains as $train) {
            $date = date('Y-m-d', strtotime($train['departure_time']));
            if (!isset($grouped[$date])) $grouped[$date] = [];
            $grouped[$date][] = $train;
        }
        
        foreach ($grouped as $date => $dayTrains):
            $isTarget = ($date === $targetDate);
            $dateObj = new DateTime($date);
            $today = new DateTime();
            $tomorrow = (new DateTime())->modify('+1 day');
            
            $dateLabel = $dateObj->format('d.m.Y');
            if ($dateObj->format('Y-m-d') === $today->format('Y-m-d')) {
                $dateLabel = 'Сегодня, ' . $dateObj->format('d.m');
            } elseif ($dateObj->format('Y-m-d') === $tomorrow->format('Y-m-d')) {
                $dateLabel = 'Завтра, ' . $dateObj->format('d.m');
            } else {
                $days = ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'];
                $dateLabel = $dateObj->format('d.m.Y') . ' (' . $days[$dateObj->format('w')] . ')';
            }
        ?>
        <div class="date-group" data-date="<?php echo $date; ?>">
            <div class="date-header">
                <h3><?php echo $dateLabel; ?></h3>
                <span class="date-badge <?php echo $isTarget ? '' : 'alternative'; ?>">
                    <?php echo $isTarget ? 'Выбранная дата' : 'Альтернатива'; ?>
                </span>
                <span class="date-count"><?php echo count($dayTrains); ?> поездов</span>
            </div>
            
            <?php foreach ($dayTrains as $train): 
                $duration = strtotime($train['arrival_time']) - strtotime($train['departure_time']);
                $hours = floor($duration / 3600);
                $minutes = floor(($duration % 3600) / 60);
                $totalSeats = $train['carriages_count'] * $train['seats_per_carriage'];
                $available = max(0, $totalSeats - $train['booked_count']);
            ?>
            <div class="train-card-detailed" data-train-id="<?php echo $train['id']; ?>">
                <div class="train-header">
                    <div class="train-info-main">
                        <span class="train-number">№ <?php echo htmlspecialchars($train['number']); ?></span>
                        <span class="train-type-badge <?php echo $train['type']; ?>">
                            <?php 
                            echo $train['type'] === 'sapsan' ? 'Сапсан' : 
                                 ($train['type'] === 'firmenny' ? 'Фирменный' : 
                                  ($train['type'] === 'express' ? 'Экспресс' : 'Пассажирский'));
                            ?>
                        </span>
                    </div>
                    <div class="train-rating">
                        <i class="fas fa-star"></i>
                        <span><?php echo number_format(4.5 + rand(0, 40) / 100, 1); ?></span>
                    </div>
                </div>
                
                <div class="train-route">
                    <div class="station-info departure">
                        <div class="station-time"><?php echo date('H:i', strtotime($train['departure_time'])); ?></div>
                        <div class="station-city"><?php echo htmlspecialchars($train['from_city']); ?></div>
                        <div class="station-name"><?php echo htmlspecialchars($train['from_station']); ?></div>
                    </div>
                    
                    <div class="route-duration">
                        <div class="duration-time"><?php echo $hours; ?>ч <?php echo $minutes; ?>м</div>
                        <div class="duration-line"></div>
                        <div class="duration-stops">в пути</div>
                    </div>
                    
                    <div class="station-info arrival">
                        <div class="station-time"><?php echo date('H:i', strtotime($train['arrival_time'])); ?></div>
                        <div class="station-city"><?php echo htmlspecialchars($train['to_city']); ?></div>
                        <div class="station-name"><?php echo htmlspecialchars($train['to_station']); ?></div>
                    </div>
                </div>
                
                <div class="class-selection">
                    <?php if ($train['price_economy'] > 0): 
                        $econAvailable = max(0, $available - rand(5, 15));
                    ?>
                    <div class="class-box" onclick="selectClass(this, <?php echo $train['id']; ?>, 'economy', <?php echo $train['price_economy']; ?>)">
                        <div class="class-header">
                            <span class="class-name">Плацкарт</span>
                            <div class="class-icon"><i class="fas fa-bed"></i></div>
                        </div>
                        <div class="class-price"><?php echo number_format($train['price_economy'], 0, '', ' '); ?> ₽</div>
                        <div class="class-seats">
                            <div class="seats-dots">
                                <?php for($i=0; $i<5; $i++): ?>
                                <span class="seat-dot <?php echo $i < min(5, ceil($econAvailable/10)) ? 'available' : ''; ?>"></span>
                                <?php endfor; ?>
                            </div>
                            <?php echo $econAvailable; ?> мест
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($train['price_coupe'] > 0): 
                        $coupeAvailable = max(0, floor($available * 0.3) - rand(2, 8));
                    ?>
                    <div class="class-box" onclick="selectClass(this, <?php echo $train['id']; ?>, 'coupe', <?php echo $train['price_coupe']; ?>)">
                        <div class="class-header">
                            <span class="class-name">Купе</span>
                            <div class="class-icon"><i class="fas fa-door-closed"></i></div>
                        </div>
                        <div class="class-price"><?php echo number_format($train['price_coupe'], 0, '', ' '); ?> ₽</div>
                        <div class="class-seats">
                            <div class="seats-dots">
                                <?php for($i=0; $i<5; $i++): ?>
                                <span class="seat-dot <?php echo $i < min(5, ceil($coupeAvailable/5)) ? ($coupeAvailable < 5 ? 'few' : 'available') : ''; ?>"></span>
                                <?php endfor; ?>
                            </div>
                            <?php echo $coupeAvailable; ?> мест
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($train['price_luxury'] > 0): 
                        $luxAvailable = max(0, floor($available * 0.1) - rand(0, 3));
                    ?>
                    <div class="class-box" onclick="selectClass(this, <?php echo $train['id']; ?>, 'luxury', <?php echo $train['price_luxury']; ?>)">
                        <div class="class-header">
                            <span class="class-name">Люкс</span>
                            <div class="class-icon"><i class="fas fa-crown"></i></div>
                        </div>
                        <div class="class-price"><?php echo number_format($train['price_luxury'], 0, '', ' '); ?> ₽</div>
                        <div class="class-seats">
                            <div class="seats-dots">
                                <?php for($i=0; $i<5; $i++): ?>
                                <span class="seat-dot <?php echo $i < $luxAvailable ? 'available' : ''; ?>"></span>
                                <?php endfor; ?>
                            </div>
                            <?php echo $luxAvailable; ?> мест
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <a href="#" class="select-btn" id="btn-<?php echo $train['id']; ?>" onclick="return goToBooking(<?php echo $train['id']; ?>)">
                    Выбрать место
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php 
        endforeach;
    }
    
    return ob_get_clean();
}

$pageTitle = 'RailWay - Бронирование железнодорожных билетов';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="<?php echo asset('css/style.css'); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== ИСПРАВЛЕННЫЕ И УЛУЧШЕННЫЕ СТИЛИ ===== */
        
        /* Анимация загрузки */
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        @keyframes slideIn {
            from { transform: translateX(-100%); }
            to { transform: translateX(0); }
        }
        
        /* Улучшенный поисковый блок */
        .search-wrapper { 
            position: relative; 
        }
        
        .autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            margin-top: 4px;
            animation: fadeIn 0.2s ease;
        }
        
        .autocomplete-suggestions.active { display: block; }
        
        .suggestion-item {
            padding: 0.875rem 1.25rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .suggestion-item:last-child { border-bottom: none; }
        .suggestion-item:hover { background: #f8fafc; }
        .suggestion-item i { color: #2563eb; width: 20px; }
        .suggestion-item .city-name { font-weight: 600; color: #1e293b; }
        .suggestion-item .station-name { font-size: 0.875rem; color: #64748b; }
        
        /* Индикатор загрузки */
        .search-loading {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            display: none;
            z-index: 10;
        }
        .search-loading.active { display: block; }
        
        .spinner {
            width: 24px;
            height: 24px;
            border: 3px solid #e2e8f0;
            border-top-color: #2563eb;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        /* Улучшенные результаты поиска */
        .search-results {
            margin-top: 2rem;
            min-height: 200px;
            position: relative;
        }
        
        .search-results.loading::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }
        
        .date-group { 
            margin-bottom: 2.5rem; 
            animation: fadeIn 0.5s ease;
        }
        
        .date-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .date-header h3 { font-size: 1.25rem; font-weight: 600; color: #1e293b; }
        
        .date-badge {
            padding: 0.375rem 0.875rem;
            background: #2563eb;
            color: white;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }
        
        .date-badge.alternative { background: #f1f5f9; color: #64748b; }
        .date-count { margin-left: auto; color: #64748b; font-size: 0.875rem; }
        
        /* Быстрые фильтры */
        .quick-filters {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            animation: fadeIn 0.4s ease;
        }
        
        .quick-filter {
            padding: 0.625rem 1.25rem;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            color: white;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s;
            backdrop-filter: blur(10px);
        }
        
        .quick-filter:hover, .quick-filter.active {
            background: white;
            color: #2563eb;
            transform: translateY(-2px);
        }
        
        /* Улучшенные карточки поездов */
        .train-card-detailed {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            margin-bottom: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
        }
        
        .train-card-detailed:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
            border-color: #e2e8f0;
        }
        
        .train-card-detailed.selected {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }
        
        .train-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
        }
        
        .train-info-main { display: flex; align-items: center; gap: 1rem; }
        
        .train-number { font-size: 1.25rem; font-weight: 700; color: #1e293b; }
        
        .train-type-badge {
            padding: 0.375rem 0.875rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .train-type-badge.sapsan { background: rgba(37,99,235,0.1); color: #2563eb; }
        .train-type-badge.firmenny { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .train-type-badge.express { background: rgba(16,185,129,0.1); color: #10b981; }
        .train-type-badge.passenger { background: rgba(100,116,139,0.1); color: #64748b; }
        
        .train-rating { display: flex; align-items: center; gap: 0.375rem; color: #f59e0b; font-weight: 600; }
        
        /* Маршрут */
        .train-route {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .station-info { flex: 1; }
        .station-info.departure { text-align: left; }
        .station-info.arrival { text-align: right; }
        
        .station-time { font-size: 1.75rem; font-weight: 700; color: #1e293b; line-height: 1; }
        .station-city { font-size: 1.125rem; font-weight: 600; margin-top: 0.375rem; color: #334155; }
        .station-name { font-size: 0.875rem; color: #94a3b8; margin-top: 0.25rem; }
        
        .route-duration { text-align: center; min-width: 120px; position: relative; }
        .duration-time { font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 500; }
        
        .duration-line {
            height: 2px;
            background: linear-gradient(to right, #e2e8f0, #cbd5e1, #e2e8f0);
            position: relative;
            margin-bottom: 0.5rem;
        }
        
        .duration-line::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            border-left: 6px solid #cbd5e1;
            border-top: 4px solid transparent;
            border-bottom: 4px solid transparent;
        }
        
        .duration-stops { font-size: 0.75rem; color: #94a3b8; }
        
        /* Выбор класса */
        .class-selection {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        
        .class-box {
            padding: 1.25rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .class-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #2563eb;
            transform: scaleX(0);
            transition: transform 0.3s;
        }
        
        .class-box:hover:not(.unavailable) {
            border-color: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(37,99,235,0.1);
        }
        
        .class-box.selected {
            border-color: #2563eb;
            background: rgba(37,99,235,0.05);
        }
        
        .class-box.selected::before {
            transform: scaleX(1);
        }
        
        .class-box.unavailable { opacity: 0.5; cursor: not-allowed; background: #f8fafc; }
        
        .class-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }
        
        .class-name { font-weight: 600; font-size: 1rem; color: #1e293b; }
        
        .class-icon {
            width: 2.25rem;
            height: 2.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            border-radius: 8px;
            color: #2563eb;
            transition: all 0.3s;
        }
        
        .class-box:hover .class-icon {
            background: #2563eb;
            color: white;
        }
        
        .class-price { font-size: 1.5rem; font-weight: 700; color: #2563eb; margin-bottom: 0.5rem; }
        
        .class-seats {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: #64748b;
        }
        
        .seats-dots { display: flex; gap: 3px; }
        
        .seat-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #e2e8f0;
            transition: all 0.3s;
        }
        
        .seat-dot.available { background: #10b981; }
        .seat-dot.few { background: #f59e0b; }
        
        /* Кнопка выбора */
        .select-btn {
            width: 100%;
            padding: 0.875rem;
            background: #e2e8f0;
            color: #94a3b8;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: not-allowed;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .select-btn.active { 
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            cursor: pointer;
            box-shadow: 0 4px 6px -1px rgba(37,99,235,0.3);
        }
        
        .select-btn.active:hover { 
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37,99,235,0.4);
        }
        
        .select-btn.active::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .select-btn.active:active::after {
            width: 300px;
            height: 300px;
        }
        
        /* Пустые результаты */
        .empty-results {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            animation: fadeIn 0.5s ease;
        }
        
        .empty-results i { 
            font-size: 4rem; 
            color: #e2e8f0; 
            margin-bottom: 1.5rem;
            display: block;
        }
        .empty-results h3 { font-size: 1.5rem; margin-bottom: 0.75rem; color: #1e293b; }
        .empty-results p { color: #64748b; margin-bottom: 1.5rem; }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .class-selection { grid-template-columns: 1fr; }
            .train-route { flex-direction: column; gap: 1rem; }
            .station-info.departure, .station-info.arrival { text-align: center; }
            .route-duration { order: -1; width: 100%; }
            .duration-line { max-width: 100px; margin: 0 auto; }
            .hero-title { font-size: 2rem; }
            .quick-filters { justify-content: center; }
        }
        
        /* Уведомления */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transform: translateX(150%);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 9999;
            border-left: 4px solid #2563eb;
            max-width: 400px;
        }
        
        .toast.show { transform: translateX(0); }
        .toast.success { border-left-color: #10b981; }
        .toast.error { border-left-color: #ef4444; }
        .toast.warning { border-left-color: #f59e0b; }
        
        /* Скелетон загрузки */
        .skeleton {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            border-radius: 8px;
        }
        
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        .skeleton-card {
            height: 200px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <header class="header" id="header">
        <div class="container">
            <nav class="navbar">
                <a href="<?php echo BASE_URL; ?>index.php" class="logo">
                    <i class="fas fa-train"></i>
                    <span>RailWay</span>
                </a>
                <ul class="nav-menu">
                    <li><a href="<?php echo BASE_URL; ?>index.php" class="active">Главная</a></li>
                    <li><a href="<?php echo BASE_URL; ?>search.php">Расписание</a></li>
                </ul>
                <div class="nav-actions">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?php echo page('profile.php'); ?>" class="btn btn-outline">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['full_name']; ?>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo page('login.php'); ?>" class="btn btn-outline">Войти</a>
                        <a href="<?php echo page('register.php'); ?>" class="btn btn-primary">Регистрация</a>
                    <?php endif; ?>
                </div>
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="hero-background">
            <img src="<?php echo asset('images/hero-train.jpg'); ?>" alt="Поезд">
            <div class="hero-overlay"></div>
        </div>
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Найдите идеальный маршрут</h1>
                <p class="hero-subtitle">Умный поиск с автоматическим подбором ближайших дат</p>
                
                <div class="search-box" style="position: relative;">
                    <form id="searchForm" class="search-form" autocomplete="off">
                        <div class="form-row">
                            <div class="form-group search-wrapper">
                                <label><i class="fas fa-map-marker-alt"></i> Откуда</label>
                                <input type="text" name="from" id="fromInput" 
                                       placeholder="Город или станция" 
                                       value="<?php echo htmlspecialchars($_GET['from'] ?? ''); ?>">
                                <div class="autocomplete-suggestions" id="fromSuggestions"></div>
                            </div>
                            
                            <button type="button" class="swap-btn" id="swapBtn" title="Поменять местами">
                                <i class="fas fa-exchange-alt"></i>
                            </button>
                            
                            <div class="form-group search-wrapper">
                                <label><i class="fas fa-map-marker-alt"></i> Куда</label>
                                <input type="text" name="to" id="toInput" 
                                       placeholder="Город или станция"
                                       value="<?php echo htmlspecialchars($_GET['to'] ?? ''); ?>">
                                <div class="autocomplete-suggestions" id="toSuggestions"></div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-calendar-alt"></i> Дата</label>
                                <input type="date" name="date" id="dateInput"
                                       value="<?php echo $_GET['date'] ?? date('Y-m-d'); ?>"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-chair"></i> Класс</label>
                                <select name="class_type" id="classSelect">
                                    <option value="">Все классы</option>
                                    <option value="economy" <?php echo ($_GET['class_type'] ?? '') === 'economy' ? 'selected' : ''; ?>>Плацкарт</option>
                                    <option value="coupe" <?php echo ($_GET['class_type'] ?? '') === 'coupe' ? 'selected' : ''; ?>>Купе</option>
                                    <option value="luxury" <?php echo ($_GET['class_type'] ?? '') === 'luxury' ? 'selected' : ''; ?>>Люкс</option>
                                </select>
                            </div>
                        </div>
                    </form>
                    
                    <div class="search-loading" id="searchLoading">
                        <div class="spinner"></div>
                    </div>
                </div>

                <?php if ($searchPerformed): ?>
                <div class="quick-filters" id="quickFilters">
                    <button class="quick-filter active" data-filter="all">Все даты</button>
                    <button class="quick-filter" data-filter="exact">Точная дата</button>
                    <button class="quick-filter" data-filter="week">±3 дня</button>
                </div>
                <?php endif; ?>

                <!-- ИСПРАВЛЕННЫЙ КОНТЕЙНЕР РЕЗУЛЬТАТОВ -->
                <div id="searchResults" class="search-results">
                    <?php if ($searchPerformed): ?>
                        <?php echo renderSearchResults($pdo, $_GET); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="features" id="features">
        <div class="container">
            <div class="section-header">
                <h2>Почему выбирают RailWay</h2>
                <p>Мы делаем ваше путешествие комфортным и беззаботным</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-bolt"></i></div>
                    <h3>Быстрое бронирование</h3>
                    <p>Оформите билет за 2 минуты без очередей</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                    <h3>Безопасная оплата</h3>
                    <p>Защищенные платежи и возврат без комиссии</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-percent"></i></div>
                    <h3>Лучшие цены</h3>
                    <p>Скидки до 50% на популярные маршруты</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-mobile-alt"></i></div>
                    <h3>Электронный билет</h3>
                    <p>Получите билет на email</p>
                </div>
            </div>
        </div>
    </section>

    <section class="routes" id="routes">
        <div class="container">
            <div class="section-header">
                <h2>Популярные маршруты</h2>
                <p>Самые востребованные направления</p>
            </div>
            <div class="routes-grid">
                <?php
                $popular = [
                    ['from' => 'Москва', 'to' => 'Санкт-Петербург', 'price' => 'от 1 200 ₽', 'time' => '3ч 50м', 'img' => 'moscow.jpg'],
                    ['from' => 'Москва', 'to' => 'Казань', 'price' => 'от 2 400 ₽', 'time' => '11ч 30м', 'img' => 'kazan.jpg'],
                    ['from' => 'Москва', 'to' => 'Сочи', 'price' => 'от 3 800 ₽', 'time' => '23ч 15м', 'img' => 'sochi.jpg'],
                    ['from' => 'Москва', 'to' => 'Екатеринбург', 'price' => 'от 3 200 ₽', 'time' => '17ч 45м', 'img' => 'ekaterinburg.jpg'],
                    ['from' => 'Москва', 'to' => 'Новосибирск', 'price' => 'от 5 500 ₽', 'time' => '2д 2ч', 'img' => 'novosibirsk.jpg'],
                    ['from' => 'Москва', 'to' => 'Владивосток', 'price' => 'от 12 000 ₽', 'time' => '6д 12ч', 'img' => 'vladivostok.jpg'],
                ];
                foreach ($popular as $route):
                ?>
                <div class="route-card" onclick="setRoute('<?php echo $route['from']; ?>', '<?php echo $route['to']; ?>')">
                    <div class="route-image">
                        <img src="<?php echo asset('images/' . $route['img']); ?>" alt="<?php echo $route['to']; ?>" 
                             onerror="this.src='<?php echo asset('images/hero-train.jpg'); ?>'">
                    </div>
                    <div class="route-info">
                        <div class="route-cities">
                            <span class="city-from"><?php echo $route['from']; ?></span>
                            <i class="fas fa-arrow-right"></i>
                            <span class="city-to"><?php echo $route['to']; ?></span>
                        </div>
                        <div class="route-details">
                            <span class="route-time"><i class="fas fa-clock"></i> <?php echo $route['time']; ?></span>
                            <span class="route-price"><?php echo $route['price']; ?></span>
                        </div>
                        <button class="btn btn-route">Выбрать рейс</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <a href="<?php echo BASE_URL; ?>index.php" class="footer-logo">
                        <i class="fas fa-train"></i>
                        <span>RailWay</span>
                    </a>
                    <p>Современный сервис бронирования железнодорожных билетов</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-vk"></i></a>
                        <a href="#"><i class="fab fa-telegram"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Информация</h4>
                    <ul>
                        <li><a href="#">О компании</a></li>
                        <li><a href="#">Новости</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Помощь</h4>
                    <ul>
                        <li><a href="#">Как купить билет</a></li>
                        <li><a href="#">Возврат билетов</a></li>
                    </ul>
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

    <!-- Toast уведомления -->
    <div id="toast" class="toast"></div>

    <script>
    // ===== УЛУЧШЕННЫЙ JAVASCRIPT =====
    
    const stations = <?php echo json_encode($stations); ?>;
    const selectedClasses = {};
    const baseUrl = '<?php echo BASE_URL; ?>';
    let searchTimeout;
    let isSearching = false;

    // Инициализация
    document.addEventListener('DOMContentLoaded', function() {
        setupAutocomplete('fromInput', 'fromSuggestions');
        setupAutocomplete('toInput', 'toSuggestions');
        setupEventListeners();
        
        <?php if ($searchPerformed): ?>
        document.getElementById('searchResults').scrollIntoView({ behavior: 'smooth', block: 'start' });
        <?php endif; ?>
    });

    // Настройка автодополнения
    function setupAutocomplete(inputId, suggestionsId) {
        const input = document.getElementById(inputId);
        const suggestions = document.getElementById(suggestionsId);
        
        input.addEventListener('input', debounce(function() {
            const value = this.value.toLowerCase().trim();
            
            if (value.length < 1) {
                suggestions.classList.remove('active');
                triggerSearch();
                return;
            }
            
            const matches = stations.filter(s => 
                s.city.toLowerCase().includes(value) || 
                s.name.toLowerCase().includes(value)
            ).slice(0, 6);
            
            if (matches.length > 0) {
                suggestions.innerHTML = matches.map(s => `
                    <div class="suggestion-item" onclick="selectCity('${inputId}', '${escapeHtml(s.city)}', '${suggestionsId}')">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <div class="city-name">${escapeHtml(s.city)}</div>
                            <div class="station-name">${escapeHtml(s.name)}</div>
                        </div>
                    </div>
                `).join('');
                suggestions.classList.add('active');
            } else {
                suggestions.classList.remove('active');
            }
        }, 300));
        
        // Закрытие при клике вне
        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !suggestions.contains(e.target)) {
                suggestions.classList.remove('active');
            }
        });
        
        // Enter для поиска
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                suggestions.classList.remove('active');
                triggerSearch();
            }
        });
    }
    
    // Выбор города
    function selectCity(inputId, city, suggestionsId) {
        document.getElementById(inputId).value = city;
        document.getElementById(suggestionsId).classList.remove('active');
        triggerSearch();
    }
    
    // Обмен городами
    document.getElementById('swapBtn').addEventListener('click', function() {
        const from = document.getElementById('fromInput');
        const to = document.getElementById('toInput');
        
        // Анимация
        this.style.transform = 'rotate(180deg)';
        setTimeout(() => this.style.transform = '', 300);
        
        const temp = from.value;
        from.value = to.value;
        to.value = temp;
        
        triggerSearch();
    });
    
    // Триггер поиска
    function triggerSearch() {
        if (isSearching) return;
        
        const form = document.getElementById('searchForm');
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);
        const hasParams = Array.from(formData.values()).some(v => v.trim() !== '');
        
        // Обновляем URL
        const newUrl = window.location.pathname + (hasParams ? '?' + params.toString() : '');
        window.history.pushState({}, '', newUrl);
        
        // Показываем загрузку
        const loadingEl = document.getElementById('searchLoading');
        const resultsEl = document.getElementById('searchResults');
        
        loadingEl.classList.add('active');
        resultsEl.classList.add('loading');
        isSearching = true;
        
        // AJAX запрос
        fetch(baseUrl + 'index.php?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => {
            if (!r.ok) throw new Error('Ошибка загрузки');
            return r.text();
        })
        .then(html => {
            resultsEl.innerHTML = html;
            loadingEl.classList.remove('active');
            resultsEl.classList.remove('loading');
            isSearching = false;
            
            // Показываем фильтры если есть результаты
            updateQuickFiltersVisibility();
            
            // Скролл к результатам
            if (hasParams) {
                resultsEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        })
        .catch(err => {
            loadingEl.classList.remove('active');
            resultsEl.classList.remove('loading');
            isSearching = false;
            showToast('Ошибка при загрузке результатов', 'error');
            console.error(err);
        });
    }
    
    // Выбор класса
    function selectClass(element, trainId, classType, price) {
        const card = element.closest('.train-card-detailed');
        
        // Убираем выделение с других классов этого поезда
        card.querySelectorAll('.class-box').forEach(box => box.classList.remove('selected'));
        element.classList.add('selected');
        
        // Добавляем выделение карточке
        document.querySelectorAll('.train-card-detailed').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        
        // Сохраняем выбор
        selectedClasses[trainId] = { type: classType, price: price };
        
        // Обновляем кнопку
        const btn = document.getElementById('btn-' + trainId);
        btn.classList.add('active');
        btn.innerHTML = `Продолжить — ${price.toLocaleString('ru-RU')} ₽ <i class="fas fa-arrow-right"></i>`;
        
        // Эффект пульсации
        btn.style.animation = 'pulse 0.5s';
        setTimeout(() => btn.style.animation = '', 500);
    }
    
    // Переход к бронированию
    function goToBooking(trainId) {
        if (!selectedClasses[trainId]) {
            showToast('Выберите класс обслуживания', 'warning');
            return false;
        }
        
        const classType = selectedClasses[trainId].type;
        window.location.href = baseUrl + 'pages/booking.php?route=' + trainId + '&class=' + classType;
        return false;
    }
    
    // Установка маршрута
    function setRoute(from, to) {
        document.getElementById('fromInput').value = from;
        document.getElementById('toInput').value = to;
        
        // Анимация
        const fromInput = document.getElementById('fromInput');
        fromInput.style.background = 'rgba(37,99,235,0.1)';
        setTimeout(() => fromInput.style.background = '', 300);
        
        triggerSearch();
    }
    
    // Сброс поиска
    function resetSearch() {
        document.getElementById('fromInput').value = '';
        document.getElementById('toInput').value = '';
        document.getElementById('dateInput').value = '<?php echo date('Y-m-d'); ?>';
        document.getElementById('classSelect').value = '';
        
        // Очищаем результаты с анимацией
        const resultsEl = document.getElementById('searchResults');
        resultsEl.style.opacity = '0';
        setTimeout(() => {
            resultsEl.innerHTML = '';
            resultsEl.style.opacity = '1';
            document.getElementById('quickFilters').style.display = 'none';
        }, 300);
        
        window.history.pushState({}, '', window.location.pathname);
    }
    
    // Быстрые фильтры
    function setupEventListeners() {
        document.querySelectorAll('.quick-filter').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.quick-filter').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const targetDate = document.getElementById('dateInput').value;
                const groups = document.querySelectorAll('.date-group');
                
                groups.forEach(group => {
                    const date = group.dataset.date;
                    let show = true;
                    
                    if (filter === 'exact') {
                        show = (date === targetDate);
                    } else if (filter === 'week') {
                        const diff = Math.abs(new Date(date) - new Date(targetDate)) / (1000 * 60 * 60 * 24);
                        show = (diff <= 3);
                    }
                    
                    group.style.display = show ? 'block' : 'none';
                    if (show) {
                        group.style.animation = 'fadeIn 0.5s ease';
                    }
                });
            });
        });
        
        // Изменение даты и класса
        document.getElementById('dateInput').addEventListener('change', triggerSearch);
        document.getElementById('classSelect').addEventListener('change', triggerSearch);
        
        // Мобильное меню
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.querySelector('.nav-menu').classList.toggle('active');
        });
        
        // Скролл хедера
        window.addEventListener('scroll', throttle(function() {
            const header = document.getElementById('header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }, 100));
    }
    
    // Обновление видимости фильтров
    function updateQuickFiltersVisibility() {
        const filtersEl = document.getElementById('quickFilters');
        const hasResults = document.querySelectorAll('.date-group').length > 0;
        
        if (hasResults && filtersEl) {
            filtersEl.style.display = 'flex';
        }
    }
    
    // Toast уведомления
    function showToast(message, type = 'info') {
        const toast = document.getElementById('toast');
        toast.className = 'toast ' + type;
        
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        
        toast.innerHTML = `<i class="fas fa-${icons[type]}"></i><span>${message}</span>`;
        toast.classList.add('show');
        
        setTimeout(() => toast.classList.remove('show'), 3000);
    }
    
    // Утилиты
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func.apply(this, args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    function throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    </script>
</body>
</html>'''

