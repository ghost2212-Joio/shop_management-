<?php
require_once __DIR__ . '/Database.php';

class User {
    private $db;
    private $table = 'users';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function create($data) {
        $query = "INSERT INTO {$this->table} (username, email, password, role, full_name, phone) 
                  VALUES (:username, :email, :password, :role, :full_name, :phone)";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':role' => $data['role'],
            ':full_name' => $data['full_name'],
            ':phone' => $data['phone'] ?? null
        ]);
        
        return $this->db->lastInsertId();
    }

    public function findByUsername($username) {
        $query = "SELECT * FROM {$this->table} WHERE username = :username AND is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':username' => $username]);
        return $stmt->fetch();
    }

    public function findById($id) {
        $query = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getAll() {
        $query = "SELECT id, username, email, role, full_name, phone, is_active, created_at 
                  FROM {$this->table} ORDER BY created_at DESC";
        $stmt = $this->db->query($query);
        return $stmt->fetchAll();
    }

    public function update($id, $data) {
        $query = "UPDATE {$this->table} 
                  SET username = :username, email = :email, role = :role, 
                      full_name = :full_name, phone = :phone 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':role' => $data['role'],
            ':full_name' => $data['full_name'],
            ':phone' => $data['phone'] ?? null
        ]);
    }

    public function updatePassword($id, $newPassword) {
        $query = "UPDATE {$this->table} SET password = :password WHERE id = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    public function delete($id) {
        $query = "UPDATE {$this->table} SET is_active = 0 WHERE id = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}
?>