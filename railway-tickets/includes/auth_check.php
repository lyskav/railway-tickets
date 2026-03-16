<?php
require_once __DIR__ . '/../config/database.php';

function requireAuth() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Для доступа к этой странице необходимо авторизоваться";
        redirect('pages/login.php');
    }
}

function requireAdmin() {
    requireAuth();
    if (!isAdmin()) {
        $_SESSION['error'] = "У вас нет прав доступа к этой странице";
        redirect('index.php');
    }
}
?>