
# Исправленный search.php с правильными путями CSS

fixed_search_php = '''<?php
require_once 'config/database.php';

$pageTitle = 'Расписание - RailWay';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <!-- ИСПРАВЛЕННЫЕ ПУТИ К CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Дополнительные стили для страницы расписания */
        .search-header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .search-form-horizontal {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .search-form-horizontal .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .search-form-horizontal label {
            display: block;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }
        
        .search-form-horizontal input,
        .search-form-horizontal select {
            width: 100%;
            padding: 0.875rem 1rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
        }
        
        .results-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 1024px) {
            .results-container {
                grid-template-columns: 1fr;
            }
        }
        
        .filter-sidebar {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            height: fit-content;
        }
        
        .filter-group {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .filter-group:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .filter-group h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: #1e293b;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            margin-bottom: 0.75rem;
            font-size: 0.9375rem;
            color: #64748b;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 1.25rem;
            height: 1.25rem;
            accent-color: #2563eb;
        }
        
        .train-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .train-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .train-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #e2e8f0;
            margin-bottom: 1rem;
        }
    </style>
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
                    <li><a href="<?php echo BASE_URL; ?>search.php" class="active">Расписание</a></li>
                </ul>
                <div class="nav-actions">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?php echo BASE_URL; ?>pages/profile.php" class="btn btn-outline">
                            <i class="fas fa-user"></i> <?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Профиль'; ?>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>pages/login.php" class="btn btn-outline">Войти</a>
                        <a href="<?php echo BASE_URL; ?>pages/register.php" class="btn btn-primary">Регистрация</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <section class="search-header">
        <div class="container">
            <h1 style="margin-bottom: 1.5rem; font-size: 2rem;">Расписание поездов</h1>
            <form action="" method="GET" class="search-form-horizontal">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Откуда</label>
                    <input type="text" name="from" placeholder="Город отправления" 
                           value="<?php echo htmlspecialchars($_GET['from'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Куда</label>
                    <input type="text" name="to" placeholder="Город назначения"
                           value="<?php echo htmlspecialchars($_GET['to'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Дата</label>
                    <input type="date" name="date" 
                           value="<?php echo $_GET['date'] ?? date('Y-m-d'); ?>"
                           min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.875rem;">
                        <i class="fas fa-search"></i> Найти
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="search-results" style="padding: 2rem 0;">
        <div class="container">
            <div class="results-container">
                <!-- Фильтры -->
                <aside class="filter-sidebar">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3 style="font-size: 1.125rem;"><i class="fas fa-filter"></i> Фильтры</h3>
                        <button class="btn btn-text" onclick="resetFilters()" style="font-size: 0.875rem;">Сбросить</button>
                    </div>
                    
                    <div class="filter-group">
                        <h4>Время отправления</h4>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Утро (06:00 - 12:00)
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> День (12:00 - 18:00)
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Вечер (18:00 - 00:00)
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox"> Ночь (00:00 - 06:00)
                        </label>
                    </div>
                    
                    <div class="filter-group">
                        <h4>Тип поезда</h4>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Сапсан
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Фирменный
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Экспресс
                        </label>
                    </div>
                    
                    <div class="filter-group">
                        <h4>Класс</h4>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Плацкарт
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Купе
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" checked> Люкс
                        </label>
                    </div>
                </aside>

                <!-- Результаты -->
                <div class="results-content">
                    <?php
                    if (!empty($_GET['from']) || !empty($_GET['to'])):
                        // Поиск поездов
                        $sql = "
                            SELECT r.*, t.number, t.name as train_name, t.type,
                                   s1.city as from_city, s2.city as to_city,
                                   s1.name as from_station, s2.name as to_station
                            FROM routes r
                            JOIN trains t ON r.train_id = t.id
                            JOIN stations s1 ON r.departure_station_id = s1.id
                            JOIN stations s2 ON r.arrival_station_id = s2.id
                            WHERE 1=1
                        ";
                        $params = [];
                        
                        if (!empty($_GET['from'])) {
                            $sql .= " AND s1.city LIKE ?";
                            $params[] = "%{$_GET['from']}%";
                        }
                        if (!empty($_GET['to'])) {
                            $sql .= " AND s2.city LIKE ?";
                            $params[] = "%{$_GET['to']}%";
                        }
                        if (!empty($_GET['date'])) {
                            $sql .= " AND DATE(r.departure_time) = ?";
                            $params[] = $_GET['date'];
                        }
                        
                        $sql .= " ORDER BY r.departure_time LIMIT 20";
                        
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $trains = $stmt->fetchAll();
                        
                        if (empty($trains)):
                    ?>
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <h3>Поезда не найдены</h3>
                            <p>Попробуйте изменить параметры поиска</p>
                            <a href="<?php echo BASE_URL; ?>search.php" class="btn btn-primary" style="margin-top: 1rem;">
                                Сбросить фильтры
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                            <h2>Найдено <?php echo count($trains); ?> рейсов</h2>
                            <select class="form-control" style="padding: 0.5rem 1rem; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <option>Сортировать по времени</option>
                                <option>Сортировать по цене</option>
                                <option>Сортировать по длительности</option>
                            </select>
                        </div>
                        
                        <div class="train-list">
                            <?php foreach ($trains as $train): 
                                $duration = strtotime($train['arrival_time']) - strtotime($train['departure_time']);
                                $hours = floor($duration / 3600);
                                $minutes = floor(($duration % 3600) / 60);
                            ?>
                            <div class="train-card">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                    <div style="display: flex; align-items: center; gap: 1rem;">
                                        <span style="font-size: 1.25rem; font-weight: 700;">№ <?php echo htmlspecialchars($train['number']); ?></span>
                                        <span style="padding: 0.25rem 0.75rem; background: rgba(37,99,235,0.1); color: #2563eb; border-radius: 6px; font-size: 0.75rem; font-weight: 600;">
                                            <?php echo $train['type'] === 'sapsan' ? 'Сапсан' : ($train['type'] === 'firmenny' ? 'Фирменный' : 'Экспресс'); ?>
                                        </span>
                                    </div>
                                    <div style="color: #f59e0b;">
                                        <i class="fas fa-star"></i> <?php echo number_format(4 + rand(0, 9) / 10, 1); ?>
                                    </div>
                                </div>
                                
                                <div style="display: flex; align-items: center; gap: 2rem; margin-bottom: 1.5rem;">
                                    <div style="flex: 1;">
                                        <div style="font-size: 1.5rem; font-weight: 700;"><?php echo date('H:i', strtotime($train['departure_time'])); ?></div>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($train['from_city']); ?></div>
                                        <div style="font-size: 0.875rem; color: #94a3b8;"><?php echo htmlspecialchars($train['from_station']); ?></div>
                                    </div>
                                    <div style="text-align: center; color: #64748b;">
                                        <div style="font-size: 0.875rem;"><?php echo $hours; ?>ч <?php echo $minutes; ?>м</div>
                                        <i class="fas fa-arrow-right" style="font-size: 1.25rem; margin: 0.25rem 0;"></i>
                                    </div>
                                    <div style="flex: 1; text-align: right;">
                                        <div style="font-size: 1.5rem; font-weight: 700;"><?php echo date('H:i', strtotime($train['arrival_time'])); ?></div>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($train['to_city']); ?></div>
                                        <div style="font-size: 0.875rem; color: #94a3b8;"><?php echo htmlspecialchars($train['to_station']); ?></div>
                                    </div>
                                </div>
                                
                                <div style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                                    <?php if ($train['price_economy'] > 0): ?>
                                    <div style="flex: 1; padding: 1rem; background: #f8fafc; border-radius: 12px; text-align: center;">
                                        <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.25rem;">Плацкарт</div>
                                        <div style="font-size: 1.25rem; font-weight: 700; color: #2563eb;"><?php echo number_format($train['price_economy'], 0, '', ' '); ?> ₽</div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($train['price_coupe'] > 0): ?>
                                    <div style="flex: 1; padding: 1rem; background: #f8fafc; border-radius: 12px; text-align: center;">
                                        <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.25rem;">Купе</div>
                                        <div style="font-size: 1.25rem; font-weight: 700; color: #2563eb;"><?php echo number_format($train['price_coupe'], 0, '', ' '); ?> ₽</div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <a href="<?php echo BASE_URL; ?>pages/booking.php?route=<?php echo $train['id']; ?>&class=economy" class="btn btn-primary" style="width: 100%;">
                                    Выбрать место
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; else: ?>
                        <div class="empty-state">
                            <i class="fas fa-train"></i>
                            <h3>Введите параметры поиска</h3>
                            <p>Укажите города отправления и назначения, чтобы найти поезда</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom" style="text-align: center; padding: 2rem 0;">
                <p>&copy; 2024 RailWay. Все права защищены.</p>
            </div>
        </div>
    </footer>

    <script>
    function resetFilters() {
        document.querySelectorAll('.filter-sidebar input[type="checkbox"]').forEach(cb => {
            cb.checked = true;
        });
    }
    </script>
</body>
</html>