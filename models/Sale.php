<?php
require_once __DIR__ . '/Database.php';

class Sale {
    private $db;
    private $table = 'sales';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($data, $items) {
        try {
            $this->db->beginTransaction();

            // Créer la vente
            $query = "INSERT INTO {$this->table} 
                      (customer_id, user_id, subtotal, discount, tax, total_amount, payment_method, status, notes) 
                      VALUES (:customer_id, :user_id, :subtotal, :discount, :tax, :total, :payment_method, :status, :notes)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                ':customer_id' => $data['customer_id'] ?? null,
                ':user_id' => $data['user_id'],
                ':subtotal' => $data['subtotal'],
                ':discount' => $data['discount'] ?? 0,
                ':tax' => $data['tax'] ?? 0,
                ':total' => $data['total_amount'],
                ':payment_method' => $data['payment_method'],
                ':status' => $data['status'] ?? 'completed',
                ':notes' => $data['notes'] ?? null
            ]);

            $saleId = $this->db->lastInsertId();

            // Ajouter les articles
            $itemQuery = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) 
                          VALUES (:sale_id, :product_id, :quantity, :unit_price, :total_price)";
            $itemStmt = $this->db->prepare($itemQuery);

            // Mettre à jour le stock
            $stockQuery = "UPDATE products SET quantity_in_stock = quantity_in_stock - :quantity WHERE id = :product_id";
            $stockStmt = $this->db->prepare($stockQuery);

            // Enregistrer mouvement de stock
            $movementQuery = "INSERT INTO stock_movements (product_id, movement_type, quantity, reference_type, reference_id, user_id) 
                              VALUES (:product_id, 'out', :quantity, 'sale', :sale_id, :user_id)";
            $movementStmt = $this->db->prepare($movementQuery);

            foreach ($items as $item) {
                $itemStmt->execute([
                    ':sale_id' => $saleId,
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':total_price' => $item['total_price']
                ]);

                $stockStmt->execute([
                    ':quantity' => $item['quantity'],
                    ':product_id' => $item['product_id']
                ]);

                $movementStmt->execute([
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':sale_id' => $saleId,
                    ':user_id' => $data['user_id']
                ]);
            }

            $this->db->commit();
            return $saleId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getAll($limit = null) {
        $query = "SELECT s.*, u.full_name as seller_name, c.name as customer_name 
                  FROM {$this->table} s 
                  LEFT JOIN users u ON s.user_id = u.id 
                  LEFT JOIN customers c ON s.customer_id = c.id 
                  ORDER BY s.sale_date DESC";
        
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
        $query = "SELECT s.*, u.full_name as seller_name, c.name as customer_name 
                  FROM {$this->table} s 
                  LEFT JOIN users u ON s.user_id = u.id 
                  LEFT JOIN customers c ON s.customer_id = c.id 
                  WHERE s.id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getSaleItems($saleId) {
        $query = "SELECT si.*, p.name as product_name 
                  FROM sale_items si 
                  JOIN products p ON si.product_id = p.id 
                  WHERE si.sale_id = :sale_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':sale_id' => $saleId]);
        return $stmt->fetchAll();
    }

    public function getTodayStats() {
        $query = "SELECT 
                    COUNT(*) as total_sales,
                    COALESCE(SUM(total_amount), 0) as total_revenue,
                    COALESCE(AVG(total_amount), 0) as average_sale
                  FROM {$this->table} 
                  WHERE DATE(sale_date) = CURDATE() AND status = 'completed'";
        $stmt = $this->db->query($query);
        return $stmt->fetch();
    }

    public function getSalesByDateRange($startDate, $endDate) {
        $query = "SELECT DATE(sale_date) as date, 
                         COUNT(*) as total_sales, 
                         SUM(total_amount) as revenue 
                  FROM {$this->table} 
                  WHERE sale_date BETWEEN :start AND :end AND status = 'completed' 
                  GROUP BY DATE(sale_date) 
                  ORDER BY date DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':start' => $startDate, ':end' => $endDate]);
        return $stmt->fetchAll();
    }
}
?>