<?php require_once __DIR__ . '/../config/database.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'RailWay - Бронирование железнодорожных билетов'; ?></title>
    <link rel="stylesheet" href="<?php echo asset('css/style.css'); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Дополнительные стили */
        .notification {
            position: fixed;
            top: 100px;
            right: 2rem;
            padding: 1rem 1.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transform: translateX(150%);
            transition: transform 0.3s ease;
            z-index: 9999;
            border-left: 4px solid #2563eb;
        }
        .notification.show { transform: translateX(0); }
        .notification.success { border-left-color: #10b981; }
        .notification.error { border-left-color: #ef4444; }
        
        .page-content {
            padding-top: 100px;
            min-height: calc(100vh - 300px);
        }
        
        .card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #64748b;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #2563eb;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37,99,235,0.3);
        }
        
        .btn-outline {
            background: transparent;
            color: #1e293b;
            border: 2px solid #e2e8f0;
        }
        
        .btn-outline:hover {
            border-color: #2563eb;
            color: #2563eb;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }
        
        .alert-success {
            background: #efe;
            color: #3c3;
            border-left: 4px solid #3c3;
        }
        
        .status {
            display: inline-block;
            padding: 0.375rem 0.875rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-booked { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-completed { background: #d1ecf1; color: #0c5460; }
        .status-admin { background: #2563eb; color: white; }
        .status-user { background: #f1f5f9; color: #64748b; }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        th {
            font-weight: 600;
            color: #64748b;
            font-size: 0.875rem;
            text-transform: uppercase;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #e2e8f0;
            margin-bottom: 1rem;
        }
        
        .admin-sidebar {
            width: 280px;
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        
        .admin-sidebar ul {
            list-style: none;
            padding: 0;
        }
        
        .admin-sidebar li {
            margin-bottom: 0.5rem;
        }
        
        .admin-sidebar a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            border-radius: 12px;
            color: #64748b;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .admin-sidebar a:hover,
        .admin-sidebar a.active {
            background: #f1f5f9;
            color: #2563eb;
        }
        
        .admin-content {
            flex: 1;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            font-size: 2rem;
            color: #2563eb;
            margin-bottom: 0.5rem;
        }
        
        .stat-card p {
            color: #64748b;
            font-size: 0.875rem;
        }
        
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .admin-sidebar {
                width: 100%;
                position: static;
            }
        }
    </style>
</head>
<body>
    <header class="header <?php echo $lightHeader ? 'header-light' : ''; ?>">
        <div class="container">
            <nav class="navbar">
                <a href="<?php echo BASE_URL; ?>index.php" class="logo">
                    <i class="fas fa-train"></i>
                    <span>RailWay</span>
                </a>
                <ul class="nav-menu">
                    <li><a href="<?php echo BASE_URL; ?>index.php">Главная</a></li>
                    <li><a href="<?php echo BASE_URL; ?>search.php">Расписание</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="<?php echo page('profile.php'); ?>">Личный кабинет</a></li>
                        <?php if (isAdmin()): ?>
                            <li><a href="<?php echo admin('dashboard.php'); ?>">Админ</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                <div class="nav-actions">
                    <?php if (isLoggedIn()): ?>
                        <span style="margin-right: 1rem; color: #64748b;">
                            <?php echo sanitize($_SESSION['full_name']); ?>
                        </span>
                        <a href="<?php echo page('logout.php'); ?>" class="btn btn-outline">Выход</a>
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
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="notification error show" id="notif">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="notification success show" id="notif">
            <i class="fas fa-check-circle"></i>
            <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
    <?php endif; ?>
    
    <script>
        setTimeout(() => {
            const n = document.getElementById('notif');
            if (n) n.classList.remove('show');
        }, 3000);
    </script>