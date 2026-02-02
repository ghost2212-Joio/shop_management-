<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AuthController.php';

// Routing simple
$page = $_GET['page'] ?? 'login';

switch ($page) {
    case 'login':
        $controller = new AuthController();
        $controller->login();
        break;

    case 'logout':
        $controller = new AuthController();
        $controller->logout();
        break;

    case 'dashboard':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/dashboard/index.php';
        break;

    case 'products':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/products/index.php';
        break;

    case 'products-create':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/products/create.php';
        break;

    case 'products-edit':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/products/edit.php';
        break;

    case 'sales':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/sales/index.php';
        break;

    case 'sales-create':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/sales/create.php';
        break;

    case 'purchases':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/purchases/index.php';
        break;

    case 'customers':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/customers/index.php';
        break;

    case 'stock':
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/stock/index.php';
        break;

    case 'reports':
        AuthController::requireRole('admin');
        require_once __DIR__ . '/../views/reports/index.php';
        break;

    case 'users':
        AuthController::requireRole('admin');
        require_once __DIR__ . '/../views/users/index.php';
        break;

    case 'settings':
        AuthController::requireRole('admin');
        require_once __DIR__ . '/../views/settings/index.php';
        break;

    default:
        if (AuthController::isLoggedIn()) {
            header('Location: ' . SITE_URL . '/public/index.php?page=dashboard');
        } else {
            header('Location: ' . SITE_URL . '/public/index.php?page=login');
        }
        exit;
}
?>