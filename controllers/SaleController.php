<?php
require_once __DIR__ . '/../models/Sale.php';
require_once __DIR__ . '/../models/Product.php';

class SaleController {
    private $saleModel;
    private $productModel;

    public function __construct() {
        $this->saleModel = new Sale();
        $this->productModel = new Product();
    }

    public function index() {
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/sales/index.php';
    }

    public function create() {
        AuthController::requireAuth();
        require_once __DIR__ . '/../views/sales/create.php';
    }
}
?>