<?php
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();

$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'tickets' => $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn(),
    'routes' => $pdo->query("SELECT COUNT(*) FROM routes WHERE departure_time > NOW()")->fetchColumn(),
    'revenue' => $pdo->query("SELECT COALESCE(SUM(price), 0) FROM tickets WHERE status = 'paid'")->fetchColumn()
];

$recent = $pdo->query("
    SELECT t.*, u.full_name as user_name, r.departure_time,
           s1.city as from_city, s2.city as to_city
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    JOIN routes r ON t.route_id = r.id
    JOIN stations s1 ON r.departure_station_id = s1.id
    JOIN stations s2 ON r.arrival_station_id = s2.id
    ORDER BY t.booking_date DESC
    LIMIT 10
")->fetchAll();

$pageTitle = 'Админ-панель - RailWay';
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
                    <li><a href="<?php echo admin('dashboard.php'); ?>" class="active"><i class="fas fa-chart-line"></i> Обзор</a></li>
                    <li><a href="<?php echo admin('trains.php'); ?>"><i class="fas fa-train"></i> Поезда</a></li>
                    <li><a href="<?php echo admin('routes.php'); ?>"><i class="fas fa-route"></i> Маршруты</a></li>
                    <li><a href="<?php echo admin('users.php'); ?>"><i class="fas fa-users"></i> Пользователи</a></li>
                </ul>
            </aside>
            
            <div class="admin-content">
                <h2 style="margin-bottom: 2rem;">Обзор системы</h2>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><?php echo number_format($stats['users']); ?></h3>
                        <p><i class="fas fa-users"></i> Пользователей</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo number_format($stats['tickets']); ?></h3>
                        <p><i class="fas fa-ticket-alt"></i> Билетов</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo number_format($stats['routes']); ?></h3>
                        <p><i class="fas fa-route"></i> Активных рейсов</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo number_format($stats['revenue'], 0, '', ' '); ?> ₽</h3>
                        <p><i class="fas fa-ruble-sign"></i> Выручка</p>
                    </div>
                </div>
                
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;">Последние бронирования</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Пользователь</th>
                                <th>Маршрут</th>
                                <th>Дата</th>
                                <th>Сумма</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent as $ticket): ?>
                            <tr>
                                <td>#<?php echo $ticket['id']; ?></td>
                                <td><?php echo sanitize($ticket['user_name']); ?></td>
                                <td><?php echo $ticket['from_city']; ?> → <?php echo $ticket['to_city']; ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($ticket['departure_time'])); ?></td>
                                <td><?php echo number_format($ticket['price'], 0, '', ' '); ?> ₽</td>
                                <td>
                                    <span class="status status-<?php echo $ticket['status']; ?>">
                                        <?php echo $ticket['status']; ?>
                                    </span>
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