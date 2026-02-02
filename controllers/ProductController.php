<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Database.php';

class ProductController {
    private $productModel;

    public function __construct() {
        $this->productModel = new Product();
    }

    public function index() {
        AuthController::requireAuth();
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            if ($_POST['action'] === 'delete' && isset($_POST['product_id'])) {
                if ($this->productModel->delete($_POST['product_id'])) {
                    $_SESSION['success'] = "Produit supprimé avec succès";
                } else {
                    $_SESSION['error'] = "Erreur lors de la suppression";
                }
                header('Location: ' . SITE_URL . '/public/index.php?page=products');
                exit;
            }
        }
        
        require_once __DIR__ . '/../views/products/index.php';
    }

    public function create() {
        AuthController::requireRole('manager');
        require_once __DIR__ . '/../views/products/create.php';
    }

    public function edit() {
        AuthController::requireRole('manager');
        
        if (!isset($_GET['id'])) {
            $_SESSION['error'] = "Produit non spécifié";
            header('Location: ' . SITE_URL . '/public/index.php?page=products');
            exit;
        }
        
        require_once __DIR__ . '/../views/products/edit.php';
    }
}
?>