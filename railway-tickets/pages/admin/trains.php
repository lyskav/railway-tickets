<?php
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $stmt = $pdo->prepare("INSERT INTO trains (number, name, type, carriages_count, seats_per_carriage, has_economy, has_coupe, has_luxury) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['number'], $_POST['name'], $_POST['type'],
        $_POST['carriages_count'], $_POST['seats_per_carriage'],
        isset($_POST['has_economy']), isset($_POST['has_coupe']), isset($_POST['has_luxury'])
    ]);
    $_SESSION['success'] = "Поезд добавлен";
    redirect('admin/trains.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM trains WHERE id = ?")->execute([$_GET['delete']]);
    $_SESSION['success'] = "Поезд удален";
    redirect('admin/trains.php');
}

$trains = $pdo->query("SELECT * FROM trains ORDER BY id DESC")->fetchAll();

$pageTitle = 'Управление поездами - RailWay';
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
                    <li><a href="<?php echo admin('trains.php'); ?>" class="active"><i class="fas fa-train"></i> Поезда</a></li>
                    <li><a href="<?php echo admin('routes.php'); ?>"><i class="fas fa-route"></i> Маршруты</a></li>
                    <li><a href="<?php echo admin('users.php'); ?>"><i class="fas fa-users"></i> Пользователи</a></li>
                </ul>
            </aside>
            
            <div class="admin-content">
                <h2 style="margin-bottom: 2rem;">Управление поездами</h2>
                
                <div class="card" style="margin-bottom: 2rem;">
                    <h4 style="margin-bottom: 1rem;">Добавить поезд</h4>
                    <form method="POST" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem;">
                        <div class="form-group">
                            <label>Номер</label>
                            <input type="text" name="number" required placeholder="001А">
                        </div>
                        <div class="form-group">
                            <label>Название</label>
                            <input type="text" name="name" required placeholder="Красная стрела">
                        </div>
                        <div class="form-group">
                            <label>Тип</label>
                            <select name="type" required>
                                <option value="sapsan">Сапсан</option>
                                <option value="firmenny">Фирменный</option>
                                <option value="express">Экспресс</option>
                                <option value="passenger">Пассажирский</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Вагонов</label>
                            <input type="number" name="carriages_count" required value="10" min="1">
                        </div>
                        <div class="form-group">
                            <label>Мест в вагоне</label>
                            <input type="number" name="seats_per_carriage" required value="54" min="1">
                        </div>
                        <div class="form-group" style="display: flex; gap: 1rem; align-items: center; padding-top: 1.5rem;">
                            <label><input type="checkbox" name="has_economy" checked> Плацкарт</label>
                            <label><input type="checkbox" name="has_coupe"> Купе</label>
                            <label><input type="checkbox" name="has_luxury"> Люкс</label>
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <button type="submit" name="add" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-plus"></i> Добавить
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th>№</th>
                                <th>Название</th>
                                <th>Тип</th>
                                <th>Вагонов</th>
                                <th>Мест</th>
                                <th>Классы</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($trains as $train): ?>
                            <tr>
                                <td><?php echo $train['number']; ?></td>
                                <td><?php echo $train['name']; ?></td>
                                <td><?php echo $train['type']; ?></td>
                                <td><?php echo $train['carriages_count']; ?></td>
                                <td><?php echo $train['seats_per_carriage']; ?></td>
                                <td>
                                    <?php 
                                    $classes = [];
                                    if ($train['has_economy']) $classes[] = 'Плацкарт';
                                    if ($train['has_coupe']) $classes[] = 'Купе';
                                    if ($train['has_luxury']) $classes[] = 'Люкс';
                                    echo implode(', ', $classes);
                                    ?>
                                </td>
                                <td>
                                    <a href="?delete=<?php echo $train['id']; ?>" 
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