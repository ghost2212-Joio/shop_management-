<?php
require_once __DIR__ . '/Database.php';

class Stock {
    private $db;
    private $table = 'stock_movements';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function recordMovement($data) {
        $query = "INSERT INTO {$this->table} 
                  (product_id, movement_type, quantity, reference_type, reference_id, user_id, notes) 
                  VALUES (:product_id, :movement_type, :quantity, :reference_type, :reference_id, :user_id, :notes)";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':product_id' => $data['product_id'],
            ':movement_type' => $data['movement_type'],
            ':quantity' => $data['quantity'],
            ':reference_type' => $data['reference_type'],
            ':reference_id' => $data['reference_id'] ?? null,
            ':user_id' => $data['user_id'] ?? null,
            ':notes' => $data['notes'] ?? null
        ]);
    }

    public function getMovementsByProduct($productId, $limit = null) {
        $query = "SELECT sm.*, u.full_name as user_name 
                  FROM {$this->table} sm 
                  LEFT JOIN users u ON sm.user_id = u.id 
                  WHERE sm.product_id = :product_id 
                  ORDER BY sm.created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare($query);
            $stmt->execute([':product_id' => $productId]);
        }
        
        return $stmt->fetchAll();
    }

    public function getRecentMovements($limit = 50) {
        $query = "SELECT sm.*, p.name as product_name, u.full_name as user_name 
                  FROM {$this->table} sm 
                  JOIN products p ON sm.product_id = p.id 
                  LEFT JOIN users u ON sm.user_id = u.id 
                  ORDER BY sm.created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>