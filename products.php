<?php
include '../components/connect.php';

session_start();

$admin_id = $_SESSION['admin_id'];

if(!isset($admin_id)) {
   header('location:admin_login.php');
   exit();
}

class ProductManager {
    private $conn;
    private $messages = [];

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getMessages() {
        return $this->messages;
    }

    public function addProduct($name, $price, $details, $image) {
        // Validate product name starts with alphabet
        if (!preg_match('/^[a-zA-Z]/', $name)) {
            $this->messages[] = 'Product name must start with a letter.';
            return false;
        }

        // Check if product exists
        $stmt = $this->conn->prepare("SELECT * FROM `products` WHERE name = ?");
        $stmt->execute([$name]);
        
        if($stmt->rowCount() > 0) {
            $this->messages[] = 'Product name already exists!';
            return false;
        }

        // Process image
        $image_name = $this->processImage($image);
        if (!$image_name) {
            return false;
        }

        // Insert product
        try {
            $stmt = $this->conn->prepare("INSERT INTO `products`(name, details, price, image_01) VALUES(?,?,?,?)");
            $stmt->execute([$name, $details, $price, $image_name]);
            $this->messages[] = 'New product added!';
            return true;
        } catch (PDOException $e) {
            $this->messages[] = 'Error adding product.';
            return false;
        }
    }

    private function processImage($image) {
        $uploadDir = '../uploaded_img/';
        $maxSize = 2000000; // 2MB
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if ($image['error'] !== UPLOAD_ERR_OK) {
            $this->messages[] = 'Error uploading image.';
            return false;
        }

        if ($image['size'] > $maxSize) {
            $this->messages[] = 'Image size is too large (max 2MB).';
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $image['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedTypes)) {
            $this->messages[] = 'Only JPG, PNG, and WEBP formats are allowed.';
            return false;
        }

        $ext = pathinfo($image['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;

        if (move_uploaded_file($image['tmp_name'], $uploadDir . $filename)) {
            return $filename;
        }

        $this->messages[] = 'Failed to upload image.';
        return false;
    }

    public function deleteProduct($id) {
        try {
            // Get product info
            $stmt = $this->conn->prepare("SELECT * FROM `products` WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($product) {
                // Delete image file
                if (!empty($product['image_01'])) {
                    @unlink('../uploaded_img/' . $product['image_01']);
                }

                // Delete from database
                $this->conn->beginTransaction();
                
                $this->conn->prepare("DELETE FROM `products` WHERE id = ?")->execute([$id]);
                $this->conn->prepare("DELETE FROM `cart` WHERE pid = ?")->execute([$id]);
                $this->conn->prepare("DELETE FROM `wishlist` WHERE pid = ?")->execute([$id]);
                
                $this->conn->commit();
                return true;
            }
            return false;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            $this->messages[] = 'Error deleting product.';
            return false;
        }
    }

    public function getAllProducts() {
        $stmt = $this->conn->prepare("SELECT * FROM `products`");
        $stmt->execute();
        return $stmt;
    }
}

// Initialize ProductManager
$productManager = new ProductManager($conn);

// Handle form submissions
if(isset($_POST['add_product'])) {
    $productManager->addProduct(
        filter_var($_POST['name'], FILTER_SANITIZE_STRING),
        filter_var($_POST['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION),
        filter_var($_POST['details'], FILTER_SANITIZE_STRING),
        $_FILES['image_01']
    );
}

if(isset($_GET['delete'])) {
    $productManager->deleteProduct(filter_var($_GET['delete'], FILTER_SANITIZE_NUMBER_INT));
    header('location:products.php');
    exit();
}

$products = $productManager->getAllProducts();
$messages = $productManager->getMessages();
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Products Management</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
   <link rel="stylesheet" href="../css/admin_product.css">
</head>
<body>

<?php include '../components/admin_navbar.php'; ?>

<?php if(!empty($messages)): ?>
    <?php foreach($messages as $msg): ?>
        <div class="message">
            <span><?= htmlspecialchars($msg) ?></span>
            <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<section class="add-products">
   <h1 class="heading">Add Product</h1>

   <form action="" method="post" enctype="multipart/form-data" onsubmit="return validateProductForm()">
      <div class="flex">
         <div class="inputBox">
            <span>Product Name (must start with letter)</span>
            <input type="text" class="box" required maxlength="100" placeholder="Enter product name" name="name" 
                   pattern="[A-Za-z][A-Za-z0-9 ]*" 
                   title="Product name must start with a letter">
         </div>
         <div class="inputBox">
            <span>Product Price</span>
            <input type="number" min="0" class="box" required max="9999999999" 
                   placeholder="Enter product price" name="price" step="0.01">
         </div>
        <div class="inputBox">
            <span>Image (required, max 2MB)</span>
            <input type="file" name="image_01" accept="image/jpg, image/jpeg, image/png, image/webp" class="box" required>
        </div>
        
         <div class="inputBox">
            <span>Product Details (required)</span>
            <textarea name="details" placeholder="Enter product details" class="box" required maxlength="500" cols="30" rows="10"></textarea>
         </div>
      </div>
      
      <input type="submit" value="Add Product" class="btn" name="add_product">
   </form>
</section>

<section class="show-products">
   <h1 class="heading">Products Added</h1>

   <div class="box-container">
   <?php if($products->rowCount() > 0): ?>
      <?php while($product = $products->fetch(PDO::FETCH_ASSOC)): ?>
      <div class="box">
         <img src="../uploaded_img/<?= htmlspecialchars($product['image_01']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
         <div class="name"><?= htmlspecialchars($product['name']) ?></div>
         <div class="price">RS<span><?= number_format($product['price'], 2) ?></span>/-</div>
         <div class="details"><span><?= htmlspecialchars($product['details']) ?></span></div>
         <div class="flex-btn">
            <a href="update_product.php?update=<?= $product['id'] ?>" class="option-btn">Update</a>
            <a href="products.php?delete=<?= $product['id'] ?>" class="delete-btn" onclick="return confirm('Delete this product?');">Delete</a>
         </div>
      </div>
      <?php endwhile; ?>
   <?php else: ?>
      <p class="empty">No products added yet!</p>
   <?php endif; ?>
   </div>
</section>

<script>
   // Simple animation for the product boxes
   document.addEventListener('DOMContentLoaded', function() {
      const boxes = document.querySelectorAll('.box-container .box');
      boxes.forEach((box, index) => {
         box.style.opacity = '0';
         box.style.transform = 'translateY(20px)';
         box.style.transition = 'all 0.4s ease-out';
         
         setTimeout(() => {
            box.style.opacity = '1';
            box.style.transform = 'translateY(0)';
         }, 100 * index);
      });
   });

   // Client-side validation
   function validateProductForm() {
      const nameInput = document.querySelector('input[name="name"]');
      if (!/^[A-Za-z]/.test(nameInput.value)) {
         alert('Product name must start with a letter.');
         nameInput.focus();
         return false;
      }
      return true;
   }
</script>

<script src="../js/admin_script.js"></script>
</body>
</html>