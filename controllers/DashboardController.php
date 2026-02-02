<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Sale.php';

class DashboardController {
    private $productModel;
    private $saleModel;

    public function __construct() {
        $this->productModel = new Product();
        $this->saleModel = new Sale();
    }

    public function index() {
        AuthController::requireAuth();
        
        $data = [
            'todayStats' => $this->saleModel->getTodayStats(),
            'allProducts' => $this->productModel->getAll(),
            'lowStockProducts' => $this->productModel->getLowStockProducts(),
            'recentSales' => $this->saleModel->getAll(10)
        ];
        
        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
?>