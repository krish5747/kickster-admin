<?php
class AdminProfileManager {
    private $conn;
    private $messages = [];

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getMessages() {
        return $this->messages;
    }

    public function getProfile($admin_id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM `admins` WHERE id = ?");
            $stmt->execute([$admin_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->messages[] = "Error fetching profile: " . $e->getMessage();
            return false;
        }
    }

    public function updateProfile($admin_id, $data) {
        try {
            // Update name
            $this->updateName($admin_id, $data['name']);

            // Handle password update if provided
            if (!empty($data['old_pass'])) {
                $this->updatePassword($admin_id, $data);
            }

            return true;
        } catch (PDOException $e) {
            $this->messages[] = "Error updating profile: " . $e->getMessage();
            return false;
        }
    }

    private function updateName($admin_id, $name) {
        $name = filter_var($name, FILTER_SANITIZE_STRING);
        $stmt = $this->conn->prepare("UPDATE `admins` SET name = ? WHERE id = ?");
        $stmt->execute([$name, $admin_id]);
        $this->messages[] = 'Username updated successfully!';
    }

    private function updatePassword($admin_id, $data) {
        $prev_pass = $data['prev_pass'];
        $old_pass = sha1($data['old_pass']);
        $new_pass = sha1($data['new_pass']);
        $confirm_pass = sha1($data['confirm_pass']);

        if ($old_pass != $prev_pass) {
            $this->messages[] = 'Old password not matched!';
            return false;
        }

        if (empty($data['new_pass'])) {
            $this->messages[] = 'Please enter a new password!';
            return false;
        }

        if (strlen($data['new_pass']) < 6) {
            $this->messages[] = 'Password must be at least 6 characters!';
            return false;
        }

        if ($new_pass != $confirm_pass) {
            $this->messages[] = 'Confirm password not matched!';
            return false;
        }

        $stmt = $this->conn->prepare("UPDATE `admins` SET password = ? WHERE id = ?");
        $stmt->execute([$confirm_pass, $admin_id]);
        $this->messages[] = 'Password updated successfully!';
        return true;
    }
}
?>