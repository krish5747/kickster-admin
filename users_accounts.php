<?php
include '../components/connect.php';
include 'usermanager.php';

session_start();

$admin_id = $_SESSION['admin_id'];

if (!isset($admin_id)) {
   header('location:admin_login.php');
   exit;
}

$userManager = new UserManager($conn);

// Handle user deletion
if (isset($_GET['delete'])) {
    $delete_id = filter_var($_GET['delete'], FILTER_SANITIZE_NUMBER_INT);
    if ($userManager->deleteUser($delete_id)) {
        header('location:users_accounts.php');
        exit;
    }
    // If deletion fails, messages will be displayed
}

$users = $userManager->getAllUsers();
$messages = $userManager->getMessages();
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>User Accounts | Admin</title>

   <!-- Font Awesome -->
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
   
   <!-- Google Font -->
   <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
   <link rel="stylesheet" href="../css/user_account.css">
   
</head>
<body>

   <?php include '../components/admin_navbar.php'; ?>

   <?php if (!empty($messages)): ?>
      <?php foreach ($messages as $msg): ?>
         <div class="message">
            <span><?= htmlspecialchars($msg) ?></span>
            <i class="fas fa-times" onclick="this.parentElement.remove();"></i>
         </div>
      <?php endforeach; ?>
   <?php endif; ?>

   <section class="accounts">
      <h1 class="heading">User Accounts</h1>

      <div class="box-container">
         <?php if ($users && $users->rowCount() > 0): ?>
            <?php while ($user = $users->fetch(PDO::FETCH_ASSOC)): ?>
            <div class="box">
               <p><strong>User ID:</strong> <span><?= $user['id']; ?></span></p>
               <p><strong>Username:</strong> <span><?= htmlspecialchars($user['name']); ?></span></p>
               <p><strong>Email:</strong> <span><?= htmlspecialchars($user['email']); ?></span></p>
               <a href="users_accounts.php?delete=<?= $user['id']; ?>" class="delete-btn" 
                  onclick="return confirm('Delete this account? All associated data will be removed.')">
                  Delete
               </a>
            </div>
            <?php endwhile; ?>
         <?php else: ?>
            <p class="empty">No user accounts found.</p>
         <?php endif; ?>
      </div>
   </section>

   <script src="../js/admin_script.js"></script>
</body>
</html>