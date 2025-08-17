<?php
// Start session
session_start();

// Include database connection
require_once '../components/connect.php';

class AdminLogin {
    private $conn;
    private $messages = [];
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    public function handleLogin() {
        if(isset($_POST['submit'])) {
            $name = $this->sanitizeInput($_POST['name']);
            $pass = sha1($this->sanitizeInput($_POST['pass']));
            
            if($this->validateCredentials($name, $pass)) {
                $_SESSION['admin_id'] = $this->getAdminId($name);
                header('location:dashboard.php');
                exit();
            } else {
                $this->messages[] = 'Incorrect username or password!';
            }
        }
    }
    
    private function sanitizeInput($input) {
        return filter_var(trim($input), FILTER_SANITIZE_STRING);
    }
    
    private function validateCredentials($name, $pass) {
        try {
            $stmt = $this->conn->prepare("SELECT id FROM `admins` WHERE name = ? AND password = ?");
            $stmt->execute([$name, $pass]);
            return $stmt->rowCount() > 0;
        } catch(PDOException $e) {
            $this->messages[] = 'Database error occurred';
            error_log("Login error: " . $e->getMessage());
            return false;
        }
    }
    
    private function getAdminId($name) {
        try {
            $stmt = $this->conn->prepare("SELECT id FROM `admins` WHERE name = ?");
            $stmt->execute([$name]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['id'] ?? null;
        } catch(PDOException $e) {
            error_log("Admin ID fetch error: " . $e->getMessage());
            return null;
        }
    }
    
    public function displayMessages() {
        if(!empty($this->messages)) {
            foreach($this->messages as $message) {
                echo '<div class="message">
                    <span>'.$message.'</span>
                    <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
                </div>';
            }
        }
    }
    
    public function renderForm() {
        ?>
        <section class="form-container">
            <form action="" method="post">
                <h3><b>Admin Login</b></h3>
                
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="name" required placeholder="Enter the username" maxlength="20" class="box" 
                           oninput="this.value = this.value.replace(/\s/g, '')">
                </div>
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="pass" required placeholder="Enter the password" maxlength="20" class="box" 
                           oninput="this.value = this.value.replace(/\s/g, '')">
                </div>
                
                <input type="submit" value="Login Now" class="btn" name="submit">
            </form>
        </section>
        <?php
    }
}

// Initialize and use the AdminLogin class
$adminLogin = new AdminLogin($conn);
$adminLogin->handleLogin();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="../css/admin_login.css">
</head>
<body>
    <?php 
    $adminLogin->displayMessages();
    $adminLogin->renderForm(); 
    ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const formContainer = document.querySelector('.form-container');
            formContainer.style.opacity = '0';
            formContainer.style.transform = 'translateY(20px)';
            formContainer.style.transition = 'all 0.4s ease-out';
            
            setTimeout(() => {
                formContainer.style.opacity = '1';
                formContainer.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>