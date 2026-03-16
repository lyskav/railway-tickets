<?php
require_once __DIR__ . '/../config/database.php';

if (isLoggedIn()) {
    redirect('profile.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $passport = trim($_POST['passport']);
    
    $errors = [];
    
    if (strlen($login) < 3) $errors[] = "Логин минимум 3 символа";
    if (strlen($password) < 6) $errors[] = "Пароль минимум 6 символов";
    if ($password !== $password_confirm) $errors[] = "Пароли не совпадают";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Некорректный email";
    if (empty($full_name)) $errors[] = "Укажите ФИО";
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ? OR email = ?");
    $stmt->execute([$login, $email]);
    if ($stmt->fetch()) $errors[] = "Логин или email уже заняты";
    
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (login, password, email, full_name, phone, passport) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$login, $hash, $email, $full_name, $phone, $passport]);
        
        $_SESSION['success'] = "Регистрация успешна! Войдите в систему";
        redirect('login.php');
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

$pageTitle = 'Регистрация - RailWay';
$lightHeader = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <div class="card" style="max-width: 600px; margin: 2rem auto;">
            <h2 style="text-align: center; margin-bottom: 2rem;">
                <i class="fas fa-user-plus" style="color: #2563eb;"></i>
                Регистрация
            </h2>
            
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Логин *</label>
                        <input type="text" name="login" required minlength="3">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Пароль *</label>
                        <input type="password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Повторите пароль *</label>
                        <input type="password" name="password_confirm" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>ФИО *</label>
                    <input type="text" name="full_name" required placeholder="Иванов Иван Иванович">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Телефон</label>
                        <input type="tel" name="phone" placeholder="+7 (999) 123-45-67">
                    </div>
                    <div class="form-group">
                        <label>Паспорт</label>
                        <input type="text" name="passport" placeholder="4515 123456">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;">
                    <i class="fas fa-user-plus"></i> Зарегистрироваться
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 1.5rem;">
                Уже есть аккаунт? <a href="<?php echo BASE_URL; ?>pages/login.php" style="color: #2563eb;">Войдите</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>