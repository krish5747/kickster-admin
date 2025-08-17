<?php
include '../components/connect.php';
include 'product_manager.php'; // Include the ProductManager class

session_start();

$admin_id = $_SESSION['admin_id'];

if(!isset($admin_id)) {
   header('location:admin_login.php');
   exit();
}

$productManager = new ProductManager($conn);

// Handle form submission
if(isset($_POST['update'])) {
    $productManager->updateProduct($_POST, $_FILES);
    $messages = $productManager->getMessages();
}

// Get product to update
$update_id = isset($_GET['update']) ? $_GET['update'] : '';
$product = $productManager->getProductById($update_id);

if(!$product) {
    echo '<p class="empty">No product found!</p>';
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Update Product</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
   <link rel="stylesheet" href="../css/updateproduct.css">
</head>
<body>

<?php include '../components/admin_navbar.php'; ?>

<?php
if(isset($messages)) {
    foreach($messages as $msg) {
        echo '<div class="message"><span>'.htmlspecialchars($msg).'</span><i class="fas fa-times" onclick="this.parentElement.remove();"></i></div>';
    }
}
?>

<section class="update-product">
   <h1 class="heading">Update Product</h1>

   <form action="" method="post" enctype="multipart/form-data">
      <input type="hidden" name="pid" value="<?= htmlspecialchars($product['id']) ?>">
      <input type="hidden" name="old_image_01" value="<?= htmlspecialchars($product['image_01']) ?>">
     
      <div class="image-container">
         <div class="main-image">
            <img src="../uploaded_img/<?= htmlspecialchars($product['image_01']) ?>" alt="">
         </div>
         <div class="sub-image">
            <img src="../uploaded_img/<?= htmlspecialchars($product['image_01']) ?>" alt="">
            
         </div>
      </div>
      
      <span>Update name</span>
      <input type="text" name="name" required class="box" maxlength="100" 
             placeholder="Enter product name" value="<?= htmlspecialchars($product['name']) ?>"
             pattern="[A-Za-z][A-Za-z0-9 ]*" title="Product name must start with a letter">
      
      <span>Update price</span>
      <input type="number" name="price" required class="box" min="0" max="9999999999" 
             placeholder="Enter product price" step="0.01" 
             value="<?= htmlspecialchars($product['price']) ?>">
      
      <span>Update details</span>
      <textarea name="details" class="box" required cols="30" rows="10"><?= htmlspecialchars($product['details']) ?></textarea>
      
      <span>Update image</span>
      <input type="file" name="image_01" accept="image/jpg, image/jpeg, image/png, image/webp" class="box">
      
     
      
      <div class="flex-btn">
         <input type="submit" name="update" class="btn" value="Update">
         <a href="products.php" class="option-btn">Go Back</a>
      </div>
   </form>
</section>

<script src="../js/admin_script.js"></script>
</body>
</html>