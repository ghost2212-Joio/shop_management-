<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                $_SESSION['error'] = "Veuillez remplir tous les champs";
                header('Location: ' . SITE_URL . '/public/index.php?page=login');
                exit;
            }

            $user = $this->userModel->findByUsername($username);

            if ($user && $this->userModel->verifyPassword($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['success'] = "Connexion réussie!";
                
                header('Location: ' . SITE_URL . '/public/index.php?page=dashboard');
                exit;
            } else {
                $_SESSION['error'] = "Identifiants incorrects";
                header('Location: ' . SITE_URL . '/public/index.php?page=login');
                exit;
            }
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function logout() {
        session_destroy();
        header('Location: ' . SITE_URL . '/public/index.php?page=login');
        exit;
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function requireAuth() {
        if (!self::isLoggedIn()) {
            header('Location: ' . SITE_URL . '/public/index.php?page=login');
            exit;
        }
    }

    public static function requireRole($role) {
        self::requireAuth();
        if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
            $_SESSION['error'] = "Accès non autorisé";
            header('Location: ' . SITE_URL . '/public/index.php?page=dashboard');
            exit;
        }
    }
}
?>