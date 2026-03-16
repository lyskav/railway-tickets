<?php
require_once __DIR__ . '/../includes/auth_check.php';

if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $ticket_id = (int)$_GET['cancel'];
    
    $stmt = $pdo->prepare("SELECT id FROM tickets WHERE id = ? AND user_id = ? AND status IN ('booked', 'paid')");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    
    if ($stmt->fetch()) {
        $pdo->prepare("UPDATE tickets SET status = 'cancelled' WHERE id = ?")->execute([$ticket_id]);
        $_SESSION['success'] = "Билет отменен";
    }
    redirect('profile.php');
}

$stmt = $pdo->prepare("
    SELECT t.*, r.departure_time, r.arrival_time,
           s1.city as from_city, s2.city as to_city,
           tr.name as train_name, tr.number as train_number
    FROM tickets t
    JOIN routes r ON t.route_id = r.id
    JOIN stations s1 ON r.departure_station_id = s1.id
    JOIN stations s2 ON r.arrival_station_id = s2.id
    JOIN trains tr ON r.train_id = tr.id
    WHERE t.user_id = ?
    ORDER BY t.booking_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$tickets = $stmt->fetchAll();

$pageTitle = 'Личный кабинет - RailWay';
$lightHeader = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h2><?php echo sanitize($_SESSION['full_name']); ?></h2>
                    <p style="color: #64748b;">
                        <?php echo sanitize($_SESSION['login']); ?> | 
                        <span class="status <?php echo isAdmin() ? 'status-admin' : 'status-user'; ?>">
                            <?php echo isAdmin() ? 'Администратор' : 'Пользователь'; ?>
                        </span>
                    </p>
                </div>
                <a href="<?php echo BASE_URL; ?>pages/logout.php" class="btn btn-outline">Выйти</a>
            </div>
        </div>
        
        <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-ticket-alt"></i> Мои билеты</h3>
        
        <?php if (empty($tickets)): ?>
            <div class="card empty-state">
                <i class="fas fa-ticket-alt"></i>
                <h3>У вас пока нет билетов</h3>
                <a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary" style="margin-top: 1rem;">Найти билеты</a>
            </div>
        <?php else: ?>
            <div class="card">
                <table>
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Маршрут</th>
                            <th>Дата</th>
                            <th>Место</th>
                            <th>Цена</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td>#<?php echo $ticket['id']; ?></td>
                            <td>
                                <strong><?php echo $ticket['train_name']; ?></strong><br>
                                <small><?php echo $ticket['from_city']; ?> → <?php echo $ticket['to_city']; ?></small>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($ticket['departure_time'])); ?></td>
                            <td>
                                Вагон <?php echo $ticket['carriage_number']; ?>, место <?php echo $ticket['seat_number']; ?><br>
                                <small><?php 
                                    echo $ticket['seat_type'] === 'economy' ? 'Плацкарт' : 
                                         ($ticket['seat_type'] === 'coupe' ? 'Купе' : 'Люкс'); 
                                ?></small>
                            </td>
                            <td><?php echo number_format($ticket['price'], 0, '', ' '); ?> ₽</td>
                            <td>
                                <span class="status status-<?php echo $ticket['status']; ?>">
                                    <?php 
                                    $statuses = ['booked' => 'Забронирован', 'paid' => 'Оплачен', 
                                                'cancelled' => 'Отменен', 'completed' => 'Выполнен'];
                                    echo $statuses[$ticket['status']];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php if (in_array($ticket['status'], ['booked', 'paid']) && strtotime($ticket['departure_time']) > time()): ?>
                                    <a href="?cancel=<?php echo $ticket['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Отменить билет?')">
                                        <i class="fas fa-times"></i> Отменить
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>