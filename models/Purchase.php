<?php
require_once __DIR__ . '/Database.php';

class Purchase {
    private $db;
    private $table = 'purchases';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($data, $items) {
        try {
            $this->db->beginTransaction();

            // Créer l'achat
            $query = "INSERT INTO {$this->table} 
                      (supplier_id, user_id, purchase_date, total_amount, status, notes) 
                      VALUES (:supplier_id, :user_id, :purchase_date, :total_amount, :status, :notes)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':supplier_id' => $data['supplier_id'] ?? null,
                ':user_id' => $data['user_id'],
                ':purchase_date' => $data['purchase_date'],
                ':total_amount' => $data['total_amount'],
                ':status' => $data['status'] ?? 'pending',
                ':notes' => $data['notes'] ?? null
            ]);

            $purchaseId = $this->db->lastInsertId();

            // Ajouter les articles
            $itemQuery = "INSERT INTO purchase_items (purchase_id, product_id, quantity, unit_price, total_price) 
                          VALUES (:purchase_id, :product_id, :quantity, :unit_price, :total_price)";
            $itemStmt = $this->db->prepare($itemQuery);

            // Mettre à jour le stock si status = completed
            if ($data['status'] === 'completed') {
                $stockQuery = "UPDATE products SET quantity_in_stock = quantity_in_stock + :quantity WHERE id = :product_id";
                $stockStmt = $this->db->prepare($stockQuery);

                $movementQuery = "INSERT INTO stock_movements (product_id, movement_type, quantity, reference_type, reference_id, user_id) 
                                  VALUES (:product_id, 'in', :quantity, 'purchase', :purchase_id, :user_id)";
                $movementStmt = $this->db->prepare($movementQuery);
            }

            foreach ($items as $item) {
                $itemStmt->execute([
                    ':purchase_id' => $purchaseId,
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':total_price' => $item['total_price']
                ]);

                if ($data['status'] === 'completed') {
                    $stockStmt->execute([
                        ':quantity' => $item['quantity'],
                        ':product_id' => $item['product_id']
                    ]);

                    $movementStmt->execute([
                        ':product_id' => $item['product_id'],
                        ':quantity' => $item['quantity'],
                        ':purchase_id' => $purchaseId,
                        ':user_id' => $data['user_id']
                    ]);
                }
            }

            $this->db->commit();
            return $purchaseId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getAll($limit = null) {
        $query = "SELECT p.*, s.name as supplier_name, u.full_name as buyer_name 
                  FROM {$this->table} p 
                  LEFT JOIN suppliers s ON p.supplier_id = s.id 
                  LEFT JOIN users u ON p.user_id = u.id 
                  ORDER BY p.purchase_date DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit";
            $stmt = $this->db->prepare($query);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->db->query($query);
        }
        
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $query = "SELECT p.*, s.name as supplier_name, u.full_name as buyer_name 
                  FROM {$this->table} p 
                  LEFT JOIN suppliers s ON p.supplier_id = s.id 
                  LEFT JOIN users u ON p.user_id = u.id 
                  WHERE p.id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getPurchaseItems($purchaseId) {
        $query = "SELECT pi.*, p.name as product_name 
                  FROM purchase_items pi 
                  JOIN products p ON pi.product_id = p.id 
                  WHERE pi.purchase_id = :purchase_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':purchase_id' => $purchaseId]);
        return $stmt->fetchAll();
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE {$this->table} SET status = :status WHERE id = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':id' => $id, ':status' => $status]);
    }
}
?>