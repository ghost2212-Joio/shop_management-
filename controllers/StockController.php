<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Database.php';

class StockController {
    private $productModel;

    public function __construct() {
        $this->productModel = new Product();
    }

    public function index() {
        AuthController::requireRole('manager');
        require_once __DIR__ . '/../views/stock/index.php';
    }
}
?>