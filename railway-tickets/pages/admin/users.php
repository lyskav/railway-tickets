<?php
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();

if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")->execute([$_GET['toggle']]);
    $_SESSION['success'] = "Статус изменен";
    redirect('admin/users.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$_GET['delete']]);
    $_SESSION['success'] = "Пользователь удален";
    redirect('admin/users.php');
}

$users = $pdo->query("
    SELECT u.*, COUNT(t.id) as tickets_count
    FROM users u
    LEFT JOIN tickets t ON u.id = t.user_id AND t.status != 'cancelled'
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();

$pageTitle = 'Управление пользователями - RailWay';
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
                    <li><a href="<?php echo admin('routes.php'); ?>"><i class="fas fa-route"></i> Маршруты</a></li>
                    <li><a href="<?php echo admin('users.php'); ?>" class="active"><i class="fas fa-users"></i> Пользователи</a></li>
                </ul>
            </aside>
            
            <div class="admin-content">
                <h2 style="margin-bottom: 2rem;">Управление пользователями</h2>
                
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Логин</th>
                                <th>ФИО</th>
                                <th>Email</th>
                                <th>Роль</th>
                                <th>Билетов</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo $u['id']; ?></td>
                                <td><?php echo $u['login']; ?></td>
                                <td><?php echo $u['full_name']; ?></td>
                                <td><?php echo $u['email']; ?></td>
                                <td>
                                    <span class="status <?php echo $u['role'] === 'admin' ? 'status-admin' : 'status-user'; ?>">
                                        <?php echo $u['role']; ?>
                                    </span>
                                </td>
                                <td><?php echo $u['tickets_count']; ?></td>
                                <td>
                                    <span class="status <?php echo $u['is_active'] ? 'status-paid' : 'status-cancelled'; ?>">
                                        <?php echo $u['is_active'] ? 'Активен' : 'Заблокирован'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($u['role'] !== 'admin'): ?>
                                    <a href="?toggle=<?php echo $u['id']; ?>" class="btn btn-outline btn-sm">
                                        <i class="fas <?php echo $u['is_active'] ? 'fa-ban' : 'fa-check'; ?>"></i>
                                    </a>
                                    <a href="?delete=<?php echo $u['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Удалить?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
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