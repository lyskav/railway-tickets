<?php
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $stmt = $pdo->prepare("
        INSERT INTO routes (train_id, departure_station_id, arrival_station_id, departure_time, arrival_time, price_economy, price_coupe, price_luxury)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $_POST['train_id'], $_POST['from_station'], $_POST['to_station'],
        $_POST['departure_time'], $_POST['arrival_time'],
        $_POST['price_economy'], $_POST['price_coupe'] ?: 0, $_POST['price_luxury'] ?: 0
    ]);
    $_SESSION['success'] = "Маршрут добавлен";
    redirect('admin/routes.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM routes WHERE id = ?")->execute([$_GET['delete']]);
    $_SESSION['success'] = "Маршрут удален";
    redirect('admin/routes.php');
}

$trains = $pdo->query("SELECT * FROM trains ORDER BY name")->fetchAll();
$stations = $pdo->query("SELECT * FROM stations ORDER BY city")->fetchAll();

$routes = $pdo->query("
    SELECT r.*, t.number as train_number, t.name as train_name,
           s1.city as from_city, s2.city as to_city
    FROM routes r
    JOIN trains t ON r.train_id = t.id
    JOIN stations s1 ON r.departure_station_id = s1.id
    JOIN stations s2 ON r.arrival_station_id = s2.id
    ORDER BY r.departure_time DESC
    LIMIT 50
")->fetchAll();

$pageTitle = 'Управление маршрутами - RailWay';
$lightHeader = true;
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <div style="display: flex; gap: 2rem;">
            <aside class="admin-sidebar">
                <h3 style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
                    Админ-панель
                </h3>
                <ul>
                    <li><a href="<?php echo admin('dashboard.php'); ?>"><i class="fas fa-chart-line"></i> Обзор</a></li>
                    <li><a href="<?php echo admin('trains.php'); ?>"><i class="fas fa-train"></i> Поезда</a></li>
                    <li><a href="<?php echo admin('routes.php'); ?>" class="active"><i class="fas fa-route"></i> Маршруты</a></li>
                    <li><a href="<?php echo admin('users.php'); ?>"><i class="fas fa-users"></i> Пользователи</a></li>
                </ul>
            </aside>
            
            <div class="admin-content">
                <h2 style="margin-bottom: 2rem;">Управление маршрутами</h2>
                
                <div class="card" style="margin-bottom: 2rem;">
                    <h4 style="margin-bottom: 1rem;">Добавить рейс</h4>
                    <form method="POST" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                        <div class="form-group">
                            <label>Поезд</label>
                            <select name="train_id" required>
                                <?php foreach ($trains as $t): ?>
                                <option value="<?php echo $t['id']; ?>"><?php echo $t['name']; ?> (№<?php echo $t['number']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Откуда</label>
                            <select name="from_station" required>
                                <?php foreach ($stations as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo $s['city']; ?> — <?php echo $s['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Куда</label>
                            <select name="to_station" required>
                                <?php foreach ($stations as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo $s['city']; ?> — <?php echo $s['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Отправление</label>
                            <input type="datetime-local" name="departure_time" required>
                        </div>
                        <div class="form-group">
                            <label>Прибытие</label>
                            <input type="datetime-local" name="arrival_time" required>
                        </div>
                        <div class="form-group">
                            <label>Цена плацкарт</label>
                            <input type="number" name="price_economy" required min="0">
                        </div>
                        <div class="form-group">
                            <label>Цена купе</label>
                            <input type="number" name="price_coupe" min="0">
                        </div>
                        <div class="form-group">
                            <label>Цена люкс</label>
                            <input type="number" name="price_luxury" min="0">
                        </div>
                        <div class="form-group">
                            <button type="submit" name="add" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem;">
                                <i class="fas fa-plus"></i> Добавить
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th>Поезд</th>
                                <th>Маршрут</th>
                                <th>Отправление</th>
                                <th>Прибытие</th>
                                <th>Цены</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($routes as $r): ?>
                            <tr>
                                <td><?php echo $r['train_name']; ?><br><small>№<?php echo $r['train_number']; ?></small></td>
                                <td><?php echo $r['from_city']; ?> → <?php echo $r['to_city']; ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($r['departure_time'])); ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($r['arrival_time'])); ?></td>
                                <td>
                                    П: <?php echo number_format($r['price_economy'], 0, '', ' '); ?> ₽<br>
                                    К: <?php echo number_format($r['price_coupe'], 0, '', ' '); ?> ₽<br>
                                    Л: <?php echo number_format($r['price_luxury'], 0, '', ' '); ?> ₽
                                </td>
                                <td>
                                    <a href="?delete=<?php echo $r['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Удалить?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>