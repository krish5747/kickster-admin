<?php
class UserManager {
    private $conn;
    private $messages = [];

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getMessages() {
        return $this->messages;
    }

    public function getAllUsers() {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM `users`");
            $stmt->execute();
            return $stmt;
        } catch (PDOException $e) {
            $this->messages[] = "Error fetching users: " . $e->getMessage();
            return false;
        }
    }

    public function deleteUser($user_id) {
        try {
            $this->conn->beginTransaction();
            
            // Delete related data first
            $tables = ['orders', 'messages', 'cart', 'wishlist'];
            foreach ($tables as $table) {
                $stmt = $this->conn->prepare("DELETE FROM `$table` WHERE user_id = ?");
                $stmt->execute([$user_id]);
            }
            
            // Delete the user
            $stmt = $this->conn->prepare("DELETE FROM `users` WHERE id = ?");
            $stmt->execute([$user_id]);
            
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            $this->messages[] = "Error deleting user: " . $e->getMessage();
            return false;
        }
    }
}
?>