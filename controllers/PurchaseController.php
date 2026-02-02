<?php
require_once __DIR__ . '/../models/Purchase.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Database.php';

class PurchaseController {
    private $purchaseModel;
    private $productModel;

    public function __construct() {
        $this->purchaseModel = new Purchase();
        $this->productModel = new Product();
    }

    public function index() {
        AuthController::requireRole('manager');
        require_once __DIR__ . '/../views/purchases/index.php';
    }

    public function create() {
        AuthController::requireRole('manager');
        require_once __DIR__ . '/../views/purchases/create.php';
    }
}
?>