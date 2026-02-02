<?php
require_once __DIR__ . '/Database.php';

class Product {
    private $db;
    private $table = 'products';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($data) {
        $query = "INSERT INTO {$this->table} 
                  (name, description, category_id, sku, barcode, purchase_price, 
                   selling_price, quantity_in_stock, min_stock_level, image_url) 
                  VALUES (:name, :description, :category_id, :sku, :barcode, 
                          :purchase_price, :selling_price, :quantity, :min_stock, :image)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':category_id' => $data['category_id'] ?? null,
            ':sku' => $data['sku'] ?? null,
            ':barcode' => $data['barcode'] ?? null,
            ':purchase_price' => $data['purchase_price'],
            ':selling_price' => $data['selling_price'],
            ':quantity' => $data['quantity'] ?? 0,
            ':min_stock' => $data['min_stock_level'] ?? 10,
            ':image' => $data['image_url'] ?? null
        ]);
        
        return $this->db->lastInsertId();
    }

    public function getAll() {
        $query = "SELECT p.*, c.name as category_name 
                  FROM {$this->table} p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.is_active = 1 
                  ORDER BY p.created_at DESC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $query = "SELECT p.*, c.name as category_name 
                  FROM {$this->table} p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function update($id, $data) {
        $query = "UPDATE {$this->table} 
                  SET name = :name, description = :description, category_id = :category_id,
                      sku = :sku, barcode = :barcode, purchase_price = :purchase_price,
                      selling_price = :selling_price, min_stock_level = :min_stock 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':category_id' => $data['category_id'] ?? null,
            ':sku' => $data['sku'] ?? null,
            ':barcode' => $data['barcode'] ?? null,
            ':purchase_price' => $data['purchase_price'],
            ':selling_price' => $data['selling_price'],
            ':min_stock' => $data['min_stock_level'] ?? 10
        ]);
    }

    public function updateStock($id, $quantity) {
        $query = "UPDATE {$this->table} SET quantity_in_stock = :quantity WHERE id = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':id' => $id, ':quantity' => $quantity]);
    }

    public function delete($id) {
        $query = "UPDATE {$this->table} SET is_active = 0 WHERE id = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    public function getLowStockProducts() {
        $query = "SELECT p.*, c.name as category_name 
                  FROM {$this->table} p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.quantity_in_stock <= p.min_stock_level AND p.is_active = 1 
                  ORDER BY p.quantity_in_stock ASC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll();
    }

    public function search($keyword) {
        $query = "SELECT p.*, c.name as category_name 
                  FROM {$this->table} p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE (p.name LIKE :keyword OR p.sku LIKE :keyword OR p.barcode LIKE :keyword) 
                  AND p.is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':keyword' => "%$keyword%"]);
        return $stmt->fetchAll();
    }
}
?>