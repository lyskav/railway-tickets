<?php
require_once __DIR__ . '/../config/database.php';

if (isLoggedIn()) {
    redirect('profile.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ? AND is_active = 1");
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['login'] = $user['login'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        
        $_SESSION['success'] = "Добро пожаловать, " . $user['full_name'] . "!";
        
        if ($user['role'] === 'admin') {
            redirect('admin/dashboard.php');
        } else {
            redirect('profile.php');
        }
    } else {
        $_SESSION['error'] = "Неверный логин или пароль";
    }
}

$pageTitle = 'Вход - RailWay';
$lightHeader = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <div class="card" style="max-width: 500px; margin: 4rem auto;">
            <h2 style="text-align: center; margin-bottom: 2rem;">
                <i class="fas fa-sign-in-alt" style="color: #2563eb;"></i>
                Вход в систему
            </h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Логин</label>
                    <input type="text" name="login" required autofocus>
                </div>
                
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;">
                    <i class="fas fa-sign-in-alt"></i> Войти
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 1.5rem;">
                Нет аккаунта? <a href="<?php echo BASE_URL; ?>pages/register.php" style="color: #2563eb;">Зарегистрируйтесь</a>
            </div>
            
            <div style="margin-top: 2rem; padding: 1rem; background: #f8fafc; border-radius: 12px; font-size: 0.875rem;">
                <strong>Демо-доступ:</strong><br>
                Логин: <code>admin</code> | Пароль: <code>admin123</code>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>